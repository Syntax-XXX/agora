"""M15: edit own post with history - ownership, CSRF, markdown re-render, XSS, history page, staff may edit."""
import os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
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

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-pedit-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "PE", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        admin, anna, bob, guest = A.Client(base), A.Client(base), A.Client(base), A.Client(base)
        A.login(admin, "boss", PW); reg(anna, "anna"); reg(bob, "bob")
        res, err = A.submit(anna, "/new", r"title", [(r"title", "Edit me"), (r"body|content|message|text", "Original text")])
        if not res: fails.append('new thread'); print(err)
        assert res, err
        turl = res[2]
        st, tb, _, _ = anna.req(turl)
        m = re.search(r'href="(/post/(\d+)/edit)"', tb)
        check("author sees an Edit link", m is not None)
        if not m: raise SystemExit(1)
        edit_url, pid = m.group(1), m.group(2)
        check("bob (other member) sees no Edit link", f"/post/{pid}/edit" not in bob.req(turl)[1])
        check("guest GET edit -> login redirect/403", (lambda r: r[0] in (401, 403) or "/login" in r[2])(guest.req(edit_url)))
        check("bob GET edit -> 403", bob.req(edit_url)[0] == 403)
        st, body, _, _ = anna.req(edit_url)
        check("author GET edit -> 200 with textarea holding the text", st == 200 and "Original text" in body and "<textarea" in body, str(st))
        csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', body).group(1)
        check("POST without csrf -> 403", anna.req(edit_url, data={"content": "x"}, follow=False)[0] == 403)
        check("bob POST edit -> 403 and text unchanged", bob.req(edit_url, data={"csrf_token": csrf, "content": "HACKED"}, follow=False)[0] == 403 and "HACKED" not in anna.req(turl)[1])
        st, b, _, _ = anna.req(edit_url, data={"csrf_token": csrf, "content": "   "})
        check("empty content rejected (422)", st == 422 and "empty" in b.lower(), str(st))
        st, b, _, _ = anna.req(edit_url, data={"csrf_token": csrf, "content": "Edited **bold** <script>alert(1)</script>"})
        check("edit saved and markdown rendered, script escaped", st == 200 and "<strong>bold</strong>" in b and "<script>alert(1)</script>" not in b and "Original text" not in b, str(st))
        check("thread shows edited marker linking to history", f"/post/{pid}/history" in b)
        st, h, _, _ = bob.req(f"/post/{pid}/history")
        check("history page lists old + current, escaped", st == 200 and "Original text" in h and "Edited **bold**" in h and "<script>alert(1)</script>" not in h, str(st))
        st, b, _, _ = anna.req(edit_url, data={"csrf_token": csrf, "content": "Second edit"})
        h = anna.req(f"/post/{pid}/history")[1]
        check("two edits -> both old versions kept", "Original text" in h and "Edited **bold**" in h and "Second edit" in h)
        st, b, _, _ = admin.req(edit_url, data={"csrf_token": re.search(r'name="csrf_token"\s+value="([^"]+)"', admin.req(edit_url)[1]).group(1), "content": "Moderated by staff"})
        check("admin may edit any post", "Moderated by staff" in b)
        check("history 404 for unknown post", guest.req("/post/99999/history")[0] == 404)
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
