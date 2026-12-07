#!/usr/bin/env python3
"""Debug cookie/session + route flow with extension install."""
import tempfile, os, shutil, socket, subprocess, time, sys, json, http.cookiejar, urllib.request, urllib.parse, re

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath("tests")), "tests", "acceptance"))
import acceptance_forum as A

ROOT = "/mnt/Volume/devteam/forum"
EXT = os.path.abspath(os.path.join(ROOT, "..", "moothold-extensions", "extensions", "moothold", "reactions"))
assert os.path.isdir(EXT), f"Extensions dir not found: {EXT}"

tmp = tempfile.mkdtemp(prefix="debug-")
app = os.path.join(tmp, "app")
shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
os.makedirs(os.path.join(app, "storage"), exist_ok=True)

p = subprocess.run(["php", "bin/moothold", "install", "--name", "MN", "--admin-user", "boss", "--admin-email", "boss@example.org",
                    "--admin-password-stdin", "--flavor", "bare"], cwd=app, input="Adm1n-Pass-12345\n", capture_output=True, text=True, timeout=120)
print("Install:", p.returncode)

s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
log = open(os.path.join(tmp, "server.log"), "w")
srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
base = f"http://127.0.0.1:{port}"

for _ in range(50):
    try: socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
    except OSError: time.sleep(0.1)

# Register and login
bob = A.Client(base)
reg_result, reg_err = A.submit(bob, "/register", r"pass", [
    (r"confirm|repeat|again|password2|_confirmation", "Mem-Pass-12345-xyz"),
    (r"pass", "Mem-Pass-12345-xyz"),
    (r"mail", "bob@example.org"),
    (r"user|name", "bob"),
    (r"website|url|honey", "")
])
login_result, login_err = A.login(bob, "bob", "Mem-Pass-12345-xyz")
print("Register:", reg_result[0] if reg_result else "None")
print("Login:", login_result[0] if login_result else "None", login_result[2] if login_result else "None")

# Install extension
r = subprocess.run(["php", "bin/moothold", "ext", "install", EXT], cwd=app, capture_output=True, text=True, timeout=120)
print("Ext install:", r.returncode, r.stdout[-100:] if r.stdout else "", r.stderr[-100:] if r.stderr else "")

# Enable extension
r = subprocess.run(["php", "bin/moothold", "ext", "enable", "moothold/reactions"], cwd=app, capture_output=True, text=True, timeout=120)
print("Ext enable:", r.returncode, r.stdout[-100:] if r.stdout else "", r.stderr[-100:] if r.stderr else "")

# Check cookies
print("\nCookies:")
for h in bob.follow.handlers:
    if hasattr(h, 'cookiejar'):
        for c in h.cookiejar:
            print(f"  {c.name} = {c.value[:50]}")

# Create thread
T = r"body|content|message|text"
res, err = A.submit(bob, "/new", r"title", [(r"title", "Debug test"), (T, "Debug body")])
print("\nThread creation:", res[0] if res else "None", res[2] if res else "None")

if res and res[2]:
    page = bob.req(res[2])[1]
    csrf_match = re.search(r'name="csrf_token"\s+value="([^"]+)"', page)
    csrf = csrf_match.group(1) if csrf_match else "NONE"
    print(f"CSRF: {csrf[:30] if csrf != 'NONE' else 'NONE'}")
    
    # Try POST to toggle
    req_data = urllib.parse.urlencode({"post_id": "1", "type": "like", "csrf_token": csrf}).encode()
    req = urllib.request.Request(base + "/reactions/toggle", data=req_data, headers={"Content-Type": "application/x-www-form-urlencoded"})
    try:
        resp = bob.nofollow.open(req, timeout=10)
        body = resp.read().decode()
        print(f"\nToggle via nofollow: {resp.status} - {body[:200]}")
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", "replace")
        print(f"\nToggle via nofollow: {e.code} - {body[:200]}")
    
    # Try GET to count
    code, body, _, _ = bob.req("/reactions/count/1")
    print(f"\nCount API: {code} - {body[:200]}")

# Also try via direct curl
import subprocess
r = subprocess.run(["curl", "-s", "-o", "/dev/null", "-w", "%{http_code}", "-b", "session_debug.txt", base + "/reactions/toggle"], capture_output=True, text=True)
print("\nDirect curl status:", r.stdout)

log.flush()
srv.terminate()
srv.wait(timeout=10)
shutil.rmtree(tmp, ignore_errors=True)

if os.path.exists(os.path.join(tmp, "server.log")):
    log_content = open(os.path.join(tmp, "server.log")).read()[-500:]
    if "error" in log_content.lower() or "Exception" in log_content or "Fatal" in log_content:
        print("\nServer log (errors):")
        print(log_content)
