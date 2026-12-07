"""REVIEW 57: the group permission matrix is enforced (view_forum, post_thread, reply, report, moderate_posts)."""
import os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-pe-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "PE", "--admin-user", "boss",
                        "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
                       cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
    assert p.returncode == 0, p.stdout + p.stderr
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    for _ in range(50):
        try: socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError: time.sleep(0.1)
    try:
        admin, anna = A.Client(base), A.Client(base)
        A.login(admin, "boss", PW)
        fields = [(r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW), (r"mail", "anna@example.org"), (r"user|name", "anna"), (r"website|url|honey", "")]
        res, err = A.submit(anna, "/register", r"pass", fields)
        if res and re.search(r"too fast|wait|warte|zu schnell", res[1], re.I):
            time.sleep(3.5); A.submit(anna, "/register", r"pass", fields)
        A.login(anna, "anna", MPW)
        res, err = A.submit(admin, "/new", r"title", [(r"title", "Perm thread"), (r"body|content|message|text", "First post body")])
        turl = res[2]
        # no group: defaults allow reply, deny moderation
        r, err = A.submit(anna, turl, r"body|content|message|text", [(r"body|content|message|text", "Default reply ok")])
        check("member without group can reply (defaults)", r and r[0] == 200 and "Default reply ok" in r[1], err or "")
        st, _, _, _ = anna.req("/admin/reports"); check("member without group: /admin/reports 403", st == 403, str(st))
        st, tb0, _, _ = anna.req(turl)
        acsrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', tb0).group(1)
        reply_url = re.search(r'action="(/t/\d+/reply)"', tb0).group(1)
        # create group, add anna
        A.submit(admin, "/admin/groups", r"^badge$", [(r"name", "Locked"), (r"colour", "#3b82f6"), (r"badge", "LK")])
        res, err = A.submit(admin, "/admin/groups", r"username", [(r"username", "anna")])
        st, body, _, _ = admin.req("/admin/permissions")
        gid = re.search(r'name="perm\[(\d+)\]\[reply\]"', body).group(1)
        csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', body).group(1)
        def grant(*keys):
            d = {"csrf_token": csrf}
            for k in keys: d[f"perm[{gid}][{k}]"] = "1"
            r = admin.req("/admin/permissions/save", data=d); check(f"grant {keys}", r[0] == 200, str(r[0]))
        # group with only view_forum
        grant("view_forum")
        st, body, _, _ = anna.req("/admin/groups"); 
        st, b, _, _ = anna.req(turl); check("group view_forum: thread readable", st == 200, str(st))
        r = anna.req(turl, data={"csrf_token": "x", "body": "Blocked reply"})
        st, tb, _, _ = admin.req(turl); check("reply without grant: no post stored", "Blocked reply" not in tb)
        r = anna.req(reply_url, data={"csrf_token": acsrf, "body": "Blocked reply 2", "content": "Blocked reply 2"})
        check("reply without grant -> 403", r[0] == 403, str(r[0]))
        check("reply form hidden without grant", 'id="replyForm"' not in anna.req(turl)[1])
        st, tb, _, _ = admin.req(turl); check("reply without grant: nothing stored", "Blocked reply 2" not in tb)
        st, _, _, _ = anna.req("/new"); check("start thread without grant -> 403", st == 403, str(st))
        st, _, _, _ = anna.req("/admin/reports"); check("no moderate_posts: /admin/reports 403", st == 403, str(st))
        # grant reply + post_thread
        grant("view_forum", "reply", "post_thread")
        r, err = A.submit(anna, turl, r"body|content|message|text", [(r"body|content|message|text", "Granted reply")])
        check("reply after grant -> 200 and stored", r and r[0] == 200 and "Granted reply" in r[1], str(r and r[0]))
        st, _, _, _ = anna.req("/new"); check("start thread after grant -> 200", st == 200, str(st))
        # moderation
        grant("view_forum", "reply", "moderate_posts")
        st, _, _, _ = anna.req("/admin/reports"); check("moderate_posts: /admin/reports 200", st == 200, str(st))
        # no view_forum
        grant("reply")
        st, _, _, _ = anna.req("/latest"); check("no view_forum: /latest 403", st == 403, str(st))
        st, _, _, _ = anna.req(turl); check("no view_forum: thread 403", st == 403, str(st))
        st, _, _, _ = admin.req(turl); check("admin always allowed", st == 200, str(st))
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
