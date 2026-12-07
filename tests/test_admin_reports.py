"""A6 moderation reports: member reports a post, staff resolves/dismisses it, access control + CSRF."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW, MPW = "Adm1n-Pass-12345", "Memb3r-Pass-12345"
fails = []
def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-rep-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Rep", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        admin, member = A.Client(base), A.Client(base)
        A.login(admin, "boss", PW)
        fields = [(r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW), (r"mail", "anna@example.org"), (r"user|name", "anna"), (r"website|url|honey", "")]
        res, err = A.submit(member, "/register", r"pass", fields)
        if res and re.search(r"too fast|wait|warte|zu schnell", res[1], re.I):
            time.sleep(3.5); res, err = A.submit(member, "/register", r"pass", fields)
        A.login(member, "anna", MPW)
        title = "Report me thread"
        res, err = A.submit(member, "/new", r"title", [(r"title", title), (r"body|content|message|text", "Spam spam spam body text")])
        check("member created a thread", bool(res) and title in res[1], err or "")
        turl = res[2]; st, tbody, _, _ = member.req(turl)
        m = re.search(r'action="(/post/\d+/report)"', tbody)
        check("thread page has a report form for the post", m is not None)
        if not m: raise SystemExit(1)
        res, err = A.submit(member, turl, r"reason", [(r"reason", "This is spam, please remove")])
        check("member can submit a report", bool(res) and res[0] == 200, err or "")
        res, err = A.submit(member, turl, r"reason", [(r"reason", "again")])
        check("a second pending report is refused with a message", bool(res) and re.search(r"already reported", res[1], re.I) is not None, err or "")
        st, body, _, _ = admin.req("/admin/reports")
        check("staff sees the report on /admin/reports", st == 200 and "This is spam" in body and "anna" in body, f"{st}")
        st, body, url, _ = member.req("/admin/reports")
        check("a member cannot open /admin/reports", st == 403 or "/login" in url, f"{st}")
        st, body, url, _ = A.Client(base).req("/admin/reports")
        check("a guest cannot open /admin/reports", st == 403 or "/login" in url, f"{st}")
        rid = re.search(r"/admin/reports/(\d+)/resolve", admin.req("/admin/reports")[1]).group(1)
        st, body, _, _ = admin.req(f"/admin/reports/{rid}/resolve", data={"action": "none"})
        check("POST resolve without CSRF -> 403", st == 403, f"{st}")
        res, err = A.submit(admin, "/admin/reports", r"action", [(r"action", "hide_post")])
        check("admin resolves with 'hide post'", bool(res) and res[0] == 200 and "Report resolved" in res[1], err or (res and res[1][:200]))
        check("the report left the pending list", "This is spam" not in admin.req("/admin/reports")[1])
        check("it is listed under resolved", "This is spam" in admin.req("/admin/reports?status=resolved")[1])
        check("the post body is hidden for everyone", "Spam spam spam body text" not in A.Client(base).req(turl)[1])
        log.flush()
        check("no PHP errors in server log", not re.search(r"Fatal|Warning|Notice|Error", open(os.path.join(tmp, "server.log")).read()),
              re.findall(r".*(?:Fatal|Warning|Notice|Error).*", open(os.path.join(tmp, "server.log")).read())[:3].__str__())
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, 'server.log')).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % fails if fails else "ALL PASSED")
    sys.exit(1 if fails else 0)
main()
