"""M15 drafts: store and retrieve user drafts by key."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-drafts-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Uedit", "--admin-user", "boss", "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
                       cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
    assert p.returncode == 0, p.stdout + p.stderr
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"],
                           cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    for _ in range(50):
        try:
            socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError:
            time.sleep(0.1)
    try:
        admin, member, guest = A.Client(base), A.Client(base), A.Client(base)
        A.login(admin, "boss", PW)
        res, err = A.submit(member, "/register", r"pass", [
            (r"confirm|repeat|again|password2|_confirmation", PW), (r"pass", PW),
            (r"mail", "bob@example.org"), (r"user|name", "bob"), (r"website|url|honey", "")])
        if res and res[0] == 200 and re.search(r"zu schnell|too fast|wait|warte", res[1], re.I):
            time.sleep(3.5)
            A.submit(member, 
                path="/login", data={"user": "bob", "pass": PW})
        else:
            check("login successful", res[0] == 200, res[1])
        import json
        def get(c, key):
            st, body, _, _ = c.req("/draft?key=" + key)
            try: return st, json.loads(body)
            except Exception: return st, {}
        def post(c, data):
            return c.req("/draft", data=data)[0]
        check("guest GET /draft -> 401", get(guest, "new")[0] == 401)
        check("bad key -> 422", get(admin, "bad!!")[0] == 422)
        st, page, _, _ = admin.req("/new")
        m = re.search(r'name="csrf_token"\s+value="([^"]+)"', page)
        tok = m.group(1) if m else ""
        check("csrf token found", bool(tok))
        check("POST draft -> 200", post(admin, {"key": "new", "content": "hello", "csrf_token": tok}) == 200)
        st, j = get(admin, "new")
        check("GET returns hello", st == 200 and "hello" in json.dumps(j), str(j))
        check("20001 chars -> 422", post(admin, {"key": "new", "content": "x" * 20001, "csrf_token": tok}) == 422)
        check("blank content -> 200", post(admin, {"key": "new", "content": "   ", "csrf_token": tok}) == 200)
        st, j = get(admin, "new")
        check("draft deleted", "hello" not in json.dumps(j), str(j))
        check("POST without csrf -> 403", post(admin, {"key": "new", "content": "hello"}) == 403)
        check("POST guest -> 401", post(guest, {"key": "new", "content": "x", "csrf_token": tok}) in (401, 403))

        log.flush()
        txt = open(os.path.join(tmp, "server.log")).read()
        check("no PHP errors in server log", not re.search(r"Fatal|Warning|Notice|Error", txt), txt[-300:])
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[:1500])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % fails if fails else "ALL PASSED")
    sys.exit(1 if fails else 0)

main()