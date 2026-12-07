"""Debug: check if post.rendering event fires and reaction_count appears in thread page."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

TMP = tempfile.mkdtemp(prefix="smooth-debug-")
APP = os.path.join(TMP, "app")
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

shutil.copytree(ROOT, APP, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions", "tests", "__pycache__", ".hermes"))
os.makedirs(os.path.join(APP, "storage"), exist_ok=True)

PW = "Adm1n-Pass-12345"
r = subprocess.run(["php", "bin/moothold", "install", "--name", "Debug", "--admin-user", "boss",
                    "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
                   cwd=APP, input=PW + "\n", capture_output=True, text=True, timeout=120)
print("Install:", "OK" if r.returncode == 0 else "FAIL")
if r.returncode: print("  stderr:", r.stderr[-300:])

s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
log_f = open(os.path.join(TMP, "srv.log"), "w")
srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"],
                       cwd=APP, stdout=log_f, stderr=log_f)
base = f"http://127.0.0.1:{port}"
for _ in range(50):
    try:
        socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
    except OSError:
        time.sleep(0.1)

try:
    bob = A.Client(base)
    
    # Register Bob
    res, err = A.submit(bob, "/register", r"pass", [
        (r"confirm|repeat|again|password2|_confirmation", PW),
        (r"pass", PW), (r"mail", "bob@example.org"),
        (r"user|name", "bob"), (r"website|url|honey", "")])
    print(f"Register: {err or f'status={res[0] if res else None}'}")

    time.sleep(1)
    
    # Login Bob
    (st, body, url, _), err = A.login(bob, "bob", PW)
    print(f"Login: {err or f'status={st} url={url}'}")
    
    if "/login" in str(url):
        print("LOGIN FAILED! Page preview:", body[:300])
    else:
        # Create thread
        res, err = A.submit(bob, "/new", r"title", [
            (r"title", "Debug Thread"), (r"body|content|message|text", "Test post for debugging")])
        print(f"Create thread: {err or f'status={res[0] if res else None}'}")
        
        turl = res[2] if res else None
        if turl:
            print(f"Thread URL: {turl}")
            
            # Get thread page BEFORE ext
            thread_page = bob.req(turl)[1]
            if "reaction_count" in thread_page:
                print("  PASS: reaction_count in page before ext enable")
            else:
                print("  INFO: reaction_count NOT in page before ext enable")
            
            # Install and enable reactions
            ext_path = os.path.join(ROOT, "..", "moothold-extensions", "extensions", "moothold", "reactions")
            r = subprocess.run(["php", "bin/moothold", "ext", "install", ext_path], cwd=APP, capture_output=True, text=True, timeout=120)
            print(f"Ext install: rc={r.returncode}")
            
            r = subprocess.run(["php", "bin/moothold", "ext", "enable", "moothold/reactions"], cwd=APP, capture_output=True, text=True, timeout=120)
            print(f"Ext enable: rc={r.returncode}")
            if r.returncode:
                print("  stderr:", r.stderr[-300:])
            
            # Get thread page AFTER ext enable
            thread_page2 = bob.req(turl)[1]
            if "reaction_count" in thread_page2:
                print("  PASS: reaction_count in page after ext enable")
                idx = thread_page2.find("reaction_count")
                print(f"  Context: ...{thread_page2[max(0,idx-80):idx+80]}...")
            else:
                print("  FAIL: reaction_count NOT in page after ext enable")
                # Look for any JSON data in the page
                m = re.search(r'data-.*?="(\{[^}]+})"', thread_page2)
                if m:
                    print(f"  data attr: {m.group(1)[:200]}")
            
            # Check count API
            st, body, _, _ = bob.req("/reactions/count/1")
            print(f"Count API: st={st} body={body[:100]}")
            
            # Try toggle
            csrf = A.get_csrf(thread_page2) if 'get_csrf' in dir(A) else ''
            if not csrf:
                m = re.search(r'name="csrf_token"\s+value="([^"]+)"', thread_page2)
                csrf = m.group(1) if m else ''
            if csrf:
                st, body, _, _ = bob.req("/reactions/toggle", {'type': 'like', 'csrf_token': csrf})
                print(f"Toggle: st={st} body={body[:100]}")

    # Dump server log
    log_content = open(os.path.join(TMP, "srv.log")).read()
    errors = [l for l in log_content.split("\n") if "error" in l.lower() and "PHP" in l]
    if errors:
        print("\nPHP Errors:")
        for e in errors[-5:]:
            print(" ", e[:200])
    log_lines = log_content.strip().split("\n")[-20:]
    print("\nServer log (last 20):")
    for l in log_lines:
        print(" ", l[:200])

finally:
    log_f.flush()
    srv.terminate()
    try: srv.wait(timeout=10)
    except: srv.kill()
    shutil.rmtree(TMP, ignore_errors=True)
