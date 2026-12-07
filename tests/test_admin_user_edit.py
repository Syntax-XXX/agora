"""A3 admin profile edit: /admin/users/{id}/edit"""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-uedit-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Uedit", "--admin-user", "boss",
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
        res, err = A.submit(member, "/register", r"pass", [
            (r"confirm|repeat|again|password2|_confirmation", PW), (r"pass", PW),
            (r"mail", "bob@example.org"), (r"user|name", "bob"), (r"website|url|honey", "")])
        if res and res[0] == 200 and re.search(r"zu schnell|too fast|wait|warte", res[1], re.I):
            time.sleep(3.5)
            A.submit(member, "/register", r"pass", [
                (r"confirm|repeat|again|password2|_confirmation", PW), (r"pass", PW),
                (r"mail", "bob@example.org"), (r"user|name", "bob"), (r"website|url|honey", "")])
        st, body, _, _ = admin.req("/admin/users")
        m = re.search(r'bob@example.*?href="/admin/users/(\d+)/edit"', body, re.S)
        check("users list links to an edit page", bool(m), body[:200])
        uid = m.group(1) if m else "2"
        st, _, url, _ = guest.req(f"/admin/users/{uid}/edit")
        check("guest cannot open edit page", st == 403 or "/login" in url, f"{st}")
        st, body, _, _ = admin.req(f"/admin/users/{uid}/edit")
        check("admin edit page 200 with username field", st == 200 and 'name="username"' in body and 'name="email"' in body and 'name="bio"' in body, f"{st}")
        csrf = (re.search(r'name="csrf_token"\s+value="([^"]+)"', body) or [0, ""])[1]
        r = admin.req(urllib.parse.urljoin(base, f"/admin/users/{uid}/edit"), data={"username": "x", "email": "x@example.org", "bio": ""}, follow=False)
        check("POST without CSRF -> 403", r[0] == 403, f"{r[0]}")
        r = admin.req(f"/admin/users/{uid}/edit", data={"csrf_token": csrf, "username": "bobby", "email": "bobby@example.org", "bio": "Hello <b>there</b>"})
        check("save works", r[0] == 200 and "saved" in r[1].lower(), f"{r[0]} {r[1][:200]}")
        st, body, _, _ = admin.req("/admin/users")
        check("list shows new username", "bobby" in body)
        r = admin.req(f"/admin/users/{uid}/edit", data={"csrf_token": csrf, "username": "boss", "email": "bobby@example.org", "bio": ""})
        check("duplicate username rejected", "already" in r[1].lower() or "taken" in r[1].lower(), r[0:1].__str__() + " ".join(re.findall(r"alert[^<]*<[^<]*|name=\"username\"[^>]*", r[1]))[:500])
        r = admin.req(f"/admin/users/{uid}/edit", data={"csrf_token": csrf, "username": "bobby", "email": "not-an-email", "bio": ""})
        check("invalid email rejected", "email" in r[1].lower() and "invalid" in r[1].lower(), r[1][:200])
        st, body, _, _ = admin.req(f"/admin/users/{uid}/edit")
        check("bio is escaped", "<b>there</b>" not in body)
        st, _, url, _ = member.req(f"/admin/users/{uid}/edit")
        check("member cannot open edit page", st == 403 or "/login" in url, f"{st}")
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
