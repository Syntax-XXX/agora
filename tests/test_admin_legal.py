"""A10 legal pages editor: access control, CSRF, save + escape."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW, MPW = "Adm1n-Pass-12345", "Memb3r-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)


def main():
    tmp = tempfile.mkdtemp(prefix="moothold-legal-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Legal", "--admin-user", "boss",
                        "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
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
        guest = A.Client(base)

        st, _, url, _ = guest.req("/admin/legal")
        check("guest GET /admin/legal denied", st == 403 or "/login" in url, f"status {st}")
        st, body, _, _ = admin.req("/admin/legal")
        check("admin GET /admin/legal -> 200", st == 200 and "Legal pages" in body, f"status {st}")
        res = admin.req(base + "/admin/legal", data={"legal_imprint": "NoCsrf-Marker"}, follow=False)
        check("POST without CSRF rejected (4xx)", 400 <= res[0] < 500, f"status {res[0]}")
        st, body, _, _ = guest.req("/legal/imprint")
        check("no-CSRF text not stored", "NoCsrf-Marker" not in body)
        res, err = A.submit(admin, "/admin/legal", r"legal_imprint", [
            (r"legal_imprint", "Imprint-Marker-XYZ"), (r"legal_privacy", "<script>alert(1)</script>")])
        check("admin saves legal pages", res and res[0] == 200, err or (res and res[0]))
        st, body, _, _ = guest.req("/legal/imprint")
        check("imprint shows saved text", "Imprint-Marker-XYZ" in body)
        st, body, _, _ = guest.req("/legal/privacy")
        check("privacy text is escaped", "<script>alert(1)</script>" not in body and "&lt;script&gt;" in body)
        log.flush()
        check("no PHP errors in server log",
              not re.search(r"Fatal|Warning|Notice", open(os.path.join(tmp, "server.log")).read()))
    finally:
        log.flush()
        if fails:
            print(open(os.path.join(tmp, 'server.log')).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % fails if fails else "ALL PASSED")
    sys.exit(1 if fails else 0)

main()
