"""Hardening: /settings password change needs the current password; bio persists and is escaped."""
import os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; NEW = "Brand-New-Pass-777"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-sp-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "SP", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        c = A.Client(base); A.login(c, "boss", PW)
        def post(data):
            page = c.req("/settings")[1]
            csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', page).group(1)
            return c.req("/settings", data={"csrf_token": csrf, **data})
        st, b, _, _ = post({"bio": "x", "new_password": NEW})
        check("password change without current password refused", "current password" in b.lower(), str(st))
        st, b, _, _ = post({"bio": "x", "new_password": NEW, "current_password": "wrong"})
        check("password change with wrong current password refused", "current password is wrong" in b.lower())
        st, b, _, _ = post({"bio": "x", "new_password": "short", "current_password": PW})
        check("too short new password refused", "at least 10" in b)
        c2 = A.Client(base); A.login(c2, "boss", PW)
        check("old password still works after refused changes", "/login" not in c2.req("/settings")[2])
        st, b, _, _ = post({"bio": "My <b>bio</b> & more", "new_password": NEW, "current_password": PW})
        check("correct change accepted", "saved" in b.lower(), str(st))
        page = c.req("/settings")[1]
        check("bio is prefilled and escaped", "My &lt;b&gt;bio&lt;/b&gt; &amp; more" in page and "<b>bio</b>" not in page)
        c3 = A.Client(base); A.login(c3, "boss", NEW)
        check("new password works", "/login" not in c3.req("/settings")[2])
        c4 = A.Client(base); A.login(c4, "boss", PW)
        check("old password no longer works", "/login" in c4.req("/settings")[2])
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1200:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
