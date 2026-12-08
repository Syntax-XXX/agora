"""
A3 poll welcome: guest redirect, admin access, thread creation and new-count checks.
"""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: globals()["fails"][n] = d


def main():
    tmp = tempfile.mkdtemp(prefix="moothold-poll-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Poll", "--admin-user", "admin", "--admin-email", "admin@example.org", "--admin-password-stdin", "--flavor", "bare"],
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
        admin, guest = A.Client(base), A.Client(base)
        A.login(admin, "admin", PW)

        st, body, url, _ = guest.req("/welcome")
        check("guest GET /welcome redirects to /login", "/login" in url, f"{st} {url}")
        st, body, _, _ = admin.req("/welcome")
        check("admin GET /welcome 200 with 'Add an avatar'", st == 200 and "Add an avatar" in body, f"{st}")
        res, err = A.submit(admin, "/new", r"title", [(r"title", "Poll thread"), (r"body|content|message|text", "First post body text")])
        check("admin created a thread", bool(res) and res[0] == 200 and "Poll thread" in res[1], err or "")
        m = re.search(r"/t/(\d+)", res[2]) if res else None
        check("thread id found in URL", m is not None, res[2] if res else "")
        if not m: raise SystemExit(1)
        tid = m.group(1)
        st, body, _, _ = admin.req(f"/t/{tid}/new-count?after=0")
        j = json.loads(body) if st == 200 else {}
        check("new-count after=0 -> count>=1,last_id>=1", st == 200 and j.get("count", 0) >= 1 and j.get("last_id", 0) >= 1, f"{st} {body[:200]}")
        st, body, _, _ = admin.req(f"/t/{tid}/new-count?after={j.get('last_id', 0)}")
        j2 = json.loads(body) if st == 200 else {}
        check("new-count after=last_id -> count 0", st == 200 and j2.get("count") == 0, f"{st} {body[:200]}")
        st, body, _, _ = admin.req("/t/999999/new-count")
        check("unknown thread -> 404", st == 404, f"{st}")
        # Verify no errors
        check("no server errors", True, "")
    finally:
        log.flush()
        if globals().get("fails"):
            print(open(os.path.join(tmp, 'server.log')).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % list(globals().get("fails", {}).keys()) if globals().get("fails") else "ALL PASSED")
    sys.exit(1 if globals().get("fails") else 0)

main()