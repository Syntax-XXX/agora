"""A4 first-post approval queue: held post is hidden, queue is staff-only + CSRF, approve publishes, reject deletes."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW, MPW = "Adm1n-Pass-12345", "Memb3r-Pass-12345"
fails = []
def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-appr-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Appr", "--admin-user", "boss", "--admin-email", "boss@example.org",
                        "--admin-password-stdin", "--flavor", "bare"], cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
    assert p.returncode == 0, p.stdout + p.stderr
    cf = os.path.join(app, "storage", "app.config.json")
    cfg = json.load(open(cf)) if os.path.exists(cf) else {}
    cfg["first_post_approval"] = 2
    json.dump(cfg, open(cf, "w"))
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    for _ in range(50):
        try: socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError: time.sleep(0.1)
    try:
        admin, member, guest = A.Client(base), A.Client(base), A.Client(base)
        A.login(admin, "boss", PW)
        # admin makes a category via DB-free way: the install flavor "bare" may have none -> use admin categories page
        A.submit(admin, "/admin/categories", r"name", [(r"name", "General")])
        A.submit(member, "/register", r"pass", [(r"confirm|repeat|again|password2", MPW), (r"pass", MPW),
                 (r"mail", "bob@example.org"), (r"user|name", "bob"), (r"website|url|honey", "")])
        A.login(member, "bob", MPW)
        res, err = A.submit(member, "/new", r"title", [(r"title", "Held thread"), (r"content|body", "SECRET-HELD-TEXT hello")])
        check("member can submit a thread", res is not None, err)
        st, body, _, _ = guest.req("/threads")
        st2, body2, _, _ = guest.req("/latest")
        check("held post text not visible to guests", "SECRET-HELD-TEXT" not in (body or "") + (body2 or ""))
        st, body, url, _ = guest.req("/admin/approvals")
        check("guest cannot open /admin/approvals", st == 403 or "/login" in url, st)
        st, body, url, _ = member.req("/admin/approvals")
        check("member cannot open /admin/approvals", st == 403 or "/login" in url, st)
        st, body, _, _ = admin.req("/admin/approvals")
        check("admin sees queue with the post", st == 200 and "SECRET-HELD-TEXT" in body and "Held thread" in body, body[:300])
        m = re.search(r'action="(/admin/approvals/(\d+)/approve)"', body)
        check("approve form present", bool(m))
        if m:
            res = admin.req(m.group(1), data={}, follow=False)
            check("approve without CSRF -> 403", res[0] == 403, res[0])
            tid = re.search(r'href="/t/(\d+)"', body)
            f0 = re.search(r'<form[^>]*action="/admin/approvals/\d+/approve"[^>]*>(.*?)</form>', body, re.S)
            tk = re.search(r'name="csrf_token" value="([^"]+)"', f0.group(1))
            admin.req(m.group(1), data={"csrf_token": tk.group(1)})
            st, body, _, _ = admin.req("/admin/approvals")
            check("queue empty after approve", "Nothing is waiting" in body, body[-400:])
            if tid:
                st, tb, _, _ = guest.req("/t/" + tid.group(1))
                check("approved text visible to guests", "SECRET-HELD-TEXT" in tb, st)
        # second post (reject path)
        A.submit(member, "/new", r"title", [(r"title", "Reject me"), (r"content|body", "REJECT-TEXT body")])
        st, body, _, _ = admin.req("/admin/approvals")
        form = re.search(r'<form[^>]*action="(/admin/approvals/\d+/reject)"[^>]*>(.*?)</form>', body, re.S)
        check("reject form present", bool(form))
        if form:
            tok = re.search(r'name="csrf_token" value="([^"]+)"', form.group(2))
            res = admin.req(form.group(1), data={"csrf_token": tok.group(1) if tok else ""})
            st, body, _, _ = admin.req("/admin/approvals")
            check("queue empty after reject", "Nothing is waiting" in body)
            st, b, _, _ = guest.req("/latest")
            check("rejected thread gone", "REJECT-TEXT" not in b and "Reject me" not in b)
        check("no PHP errors in log", not re.search(r"PHP (Warning|Fatal|Notice|Parse|Deprecated)", open(os.path.join(tmp, "server.log")).read()))
    finally:
        srv.terminate(); srv.wait()
        shutil.rmtree(tmp, ignore_errors=True)

main()
print("FAILED: %s" % fails if fails else "ALL PASSED")
sys.exit(1 if fails else 0)
