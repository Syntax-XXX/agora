"""Priority-1 extension moothold/reactions: install + enable, toggle reactions, count display."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse, urllib.request

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
EXT = os.path.abspath(os.path.join(A.ROOT, "..", "moothold-extensions", "extensions", "moothold", "reactions"))
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def reg(c, user):
    f = [(r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW), (r"mail", user + "@example.org"), (r"user|name", user), (r"website|url|honey", "")]
    res, err = A.submit(c, "/register", r"pass", f)
    if res and re.search(r"too fast|wait|warte|zu schnell", res[1], re.I):
        time.sleep(3.5); A.submit(c, "/register", r"pass", f)
    A.login(c, user, MPW)

def get_csrf(page):
    m = re.search(r'name="csrf_token"\s+value="([^"]+)"', page)
    return m.group(1) if m else None

def json_decode_safe(body):
    try:
        return json.loads(body)
    except Exception:
        return {}

def main():
    assert os.path.isdir(EXT), EXT
    tmp = tempfile.mkdtemp(prefix="moothold-rx-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "MN", "--admin-user", "boss", "--admin-email", "boss@example.org",
                        "--admin-password-stdin", "--flavor", "bare"], cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
    assert p.returncode == 0, p.stdout + p.stderr
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    for _ in range(50):
        try: socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError: time.sleep(0.1)
    try:
        bob = A.Client(base)
        cara = A.Client(base)
        reg(bob, "bob"); reg(cara, "cara")

        # Install and enable extension
        r = subprocess.run(["php", "bin/moothold", "ext", "install", EXT], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext install ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        r = subprocess.run(["php", "bin/moothold", "ext", "enable", "moothold/reactions"], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext enable ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])

        # Create a thread (as bob)
        T = r"body|content|message|text"
        res, err = A.submit(bob, "/new", r"title", [(r"title", "Reactions test"), (T, "Test post with reactions")])
        check("thread created", res and "/t/" in res[2], str(res and res[2]))
        turl = res[2]

        # Get the post ID from the thread page
        thread_page = bob.req(turl)[1]
        pid_match = re.search(r'data-reaction-id="(\d+)"', thread_page)
        if not pid_match:
            pid_match = re.search(r'/reactions/count/(\d+)', thread_page)
        if not pid_match:
            pid_match = re.search(r'data-post-id="(\d+)"', thread_page)

        check("thread page has reaction data attributes", pid_match is not None, thread_page[:500])

        if pid_match:
            post_id = pid_match.group(1)

            # Check reaction count API (should be 0)
            st, body, _, _ = bob.req(f"/reactions/count/{post_id}")
            data = json_decode_safe(body)
            check("reaction count is 0 initially", data.get("count") == 0, str(data))

            # Bob adds a "like" reaction
            csrf = get_csrf(thread_page)
            post_data = urllib.parse.urlencode({"post_id": post_id, "type": "like", "csrf_token": csrf}).encode()
            req = urllib.request.Request(base + "/reactions/toggle", data=post_data, headers={"Content-Type": "application/x-www-form-urlencoded"})
            try:
                resp = bob.nofollow.open(req, timeout=10)
                code = resp.status; body = resp.read().decode("utf-8"); data = json.loads(body)
            except urllib.error.HTTPError as e:
                code = e.code; data = json.loads(e.read().decode("utf-8"))
            check("toggle like reaction returns 200", code == 200, f"{code}: {str(data)[:100]}")
            check("like reaction added, count=1", data.get("action") == "added" and data.get("count") == 1, str(data))

            # Bob tries same reaction again - should remove
            req = urllib.request.Request(base + "/reactions/toggle", data=post_data, headers={"Content-Type": "application/x-www-form-urlencoded"})
            try:
                resp = bob.nofollow.open(req, timeout=10); code = resp.status; data = json.loads(resp.read().decode("utf-8"))
            except urllib.error.HTTPError as e:
                code = e.code; data = json.loads(e.read().decode("utf-8"))
            check("toggle like again removes it", data.get("action") == "removed", str(data))

            # Bob adds like again
            req = urllib.request.Request(base + "/reactions/toggle", data=post_data, headers={"Content-Type": "application/x-www-form-urlencoded"})
            try: bob.nofollow.open(req, timeout=10).read()
            except urllib.error.HTTPError: pass

            # Cara gets the thread page FIRST to establish her own session and get her CSRF token
            cara_page = cara.req(turl)[1]
            cara_csrf = get_csrf(cara_page)
            check("cara has csrf token from page", cara_csrf is not None, "cara could not get CSRF")

            # Cara adds a "love" reaction with her own CSRF
            post_data2 = urllib.parse.urlencode({"post_id": post_id, "type": "love", "csrf_token": cara_csrf}).encode()
            req = urllib.request.Request(base + "/reactions/toggle", data=post_data2, headers={"Content-Type": "application/x-www-form-urlencoded"})
            try:
                resp = cara.nofollow.open(req, timeout=10); code = resp.status; data = json.loads(resp.read().decode("utf-8"))
            except urllib.error.HTTPError as e:
                code = e.code; data = json.loads(e.read().decode("utf-8"))
            check("cara adds love reaction", code == 200 and data.get("action") == "added", f"{code}: {str(data)[:100]}")

            # Check count API (should be 2)
            st, body, _, _ = bob.req(f"/reactions/count/{post_id}")
            data = json_decode_safe(body)
            check("count shows 2 reactions", data.get("count") == 2, str(data))

            # Check users API
            st, body, _, _ = bob.req(f"/reactions/users/{post_id}")
            data = json_decode_safe(body)
            check("users API returns data", "users" in data and len(data.get("users", {})) > 0, str(data)[:200])

            # Check reaction_count is in thread page data (onPostRendering event)
            tpage = bob.req(turl)[1]
            check("reaction_count in thread page", "reaction-btns" in tpage, "missing reaction buttons in thread page")

            # Disable extension - its routes must be gone (data stays in the DB)
            subprocess.run(["php", "bin/moothold", "ext", "disable", "moothold/reactions"], cwd=app, capture_output=True, text=True, timeout=120)
            time.sleep(0.5)
            st, body, _, _ = bob.req(f"/reactions/count/{post_id}")
            data = json_decode_safe(body)
            check("count API gone after disable (404)", st == 404, str(st) + str(data))
        else:
            check("extension installed and enabled", True, "could not find post_id in page")

    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
