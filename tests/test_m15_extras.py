"""M15: draft autosave API, new-replies poll API, welcome onboarding page."""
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
    tmp = tempfile.mkdtemp(prefix="moothold-m15x-")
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
        res, err = A.submit(anna, "/new", r"title", [(r"title", "Draft thread"), (r"body|content|message|text", "First post")])
        assert res, err
        turl = res[2]; tid = re.search(r"/t/(\d+)", turl).group(1)
        tb = anna.req(turl)[1]
        csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', tb).group(1)
        csrf_b = re.search(r'name="csrf_token"\s+value="([^"]+)"', bob.req(turl)[1]).group(1)
        # drafts
        check("draft key attr on reply form", f'data-draft-key="thread-{tid}"' in tb)
        check("guest GET /draft -> 401", guest.req("/draft?key=new")[0] == 401)
        st, b, _, _ = anna.req("/draft?key=new")
        check("empty draft", st == 200 and '"content":""' in b.replace(" ", ""), b)
        check("POST draft no csrf -> 403", anna.req("/draft", data={"key": "new", "content": "x"}, follow=False)[0] == 403)
        check("POST draft ok", anna.req("/draft", data={"csrf_token": csrf, "key": "new", "content": "hello <b>draft"}, follow=False)[0] == 200)
        check("draft restored", "hello" in anna.req("/draft?key=new")[1])
        check("draft isolated per user", "hello" not in bob.req("/draft?key=new")[1])
        check("bad key -> 422", anna.req("/draft", data={"csrf_token": csrf, "key": "x;y", "content": "a"}, follow=False)[0] == 422)
        check("too long -> 422", anna.req("/draft", data={"csrf_token": csrf, "key": "new", "content": "a" * 20001}, follow=False)[0] == 422)
        anna.req("/draft", data={"csrf_token": csrf, "key": "new", "content": "  "}, follow=False)
        check("empty content deletes draft", '"content":""' in anna.req("/draft?key=new")[1].replace(" ", ""))
        # new-count
        st, b, _, h = anna.req(f"/t/{tid}/new-count?after=0")
        import json
        j = json.loads(b)
        check("new-count after=0 >=1", st == 200 and j["count"] >= 1 and j["last_id"] >= 1, b)
        last = j["last_id"]
        check("new-count after=last is 0", json.loads(anna.req(f"/t/{tid}/new-count?after={last}")[1])["count"] == 0)
        check("banner element + last id on thread page", f'id="newRepliesBanner"' in tb and f'data-last-post-id="{last}"' in tb)
        bob.req(f"/t/{tid}/reply", data={"csrf_token": csrf_b, "content": "Bob reply"}, follow=False)
        check("new-count sees bob reply", json.loads(anna.req(f"/t/{tid}/new-count?after={last}")[1])["count"] == 1)
        check("new-count unknown thread 404", anna.req("/t/99999/new-count?after=0")[0] == 404)
        # welcome
        check("guest /welcome redirected", (lambda r: r[0] in (401, 403) or "/login" in r[2])(guest.req("/welcome")))
        st, b, _, _ = anna.req("/welcome")
        check("welcome page", st == 200 and re.search(r"Welcome,\s*(<[^>]+>)?anna", b) and "/settings/notifications" in b, str(st))
        c = A.Client(base)
        f = [(r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW), (r"mail", "carl@example.org"), (r"user|name", "carl"), (r"website|url|honey", "")]
        A.submit(c, "/register", r"pass", f)
        res, err = A.submit(c, "/login", r"pass", [(r"user|name|mail|ident", "carl"), (r"pass", MPW)])
        check("first login lands on /welcome", res is not None and res[2].rstrip("/").endswith("/welcome"), str(res and res[2]) + str(err))
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
