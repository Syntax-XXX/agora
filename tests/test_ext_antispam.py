"""Priority-1 extension moothold/anti-spam: flood, duplicate, link count, blocked domains via the post.validate veto."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
EXT = os.path.abspath(os.path.join(A.ROOT, "..", "moothold-extensions", "extensions", "moothold", "anti-spam"))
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

def count(c): return json.loads(c.req("/api/notifications/count")[1])["count"]

def main():
    assert os.path.isdir(EXT), EXT
    tmp = tempfile.mkdtemp(prefix="moothold-as-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "MN", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        anna, adm = A.Client(base), A.Client(base)
        reg(anna, "anna"); A.login(adm, "boss", PW)
        os.makedirs(os.path.join(app, "storage", "config"), exist_ok=True)
        json.dump({"flood_seconds": 2, "max_links": 2, "blocked_domains": ["evil.example"]}, open(os.path.join(app, "storage", "config", "anti-spam.json"), "w"))
        T = r"body|content|message|text"
        def post(c, url, text, title=None):
            f = [(T, text)] + ([(r"title", title)] if title else [])
            res, err = A.submit(c, url, r"title" if title else T, f)
            return res
        r = subprocess.run(["php", "bin/moothold", "ext", "install", EXT], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext install ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        r = subprocess.run(["php", "bin/moothold", "ext", "enable", "moothold/anti-spam"], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext enable ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        res = post(anna, "/new", "First post of anna", "Spam test")
        check("first thread accepted", res and "/t/" in res[2], str(res and res[2]))
        turl = res[2]
        res = post(anna, turl, "second right away")
        check("flood: immediate second post rejected", res and "too fast" in res[1], str(res and res[1][-300:]))
        check("flood: rejected post not stored", "second right away" not in anna.req(turl)[1])
        time.sleep(2.5)
        res = post(anna, turl, "a normal reply")
        check("after the flood window a post is accepted", "a normal reply" in anna.req(turl)[1])
        time.sleep(2.5)
        res = post(anna, turl, "a normal reply")
        check("duplicate rejected", res and "duplicate" in res[1].lower(), str(res and res[1][-200:]))
        time.sleep(2.5)
        res = post(anna, turl, "see http://evil.example/x")
        check("blocked domain rejected", res and "evil.example" in res[1] and "not allowed" in res[1], str(res and res[1][-200:]))
        time.sleep(2.5)
        res = post(anna, turl, "see http://cdn.evil.example/x")
        check("subdomain of blocked domain rejected", res and "not allowed" in res[1])
        time.sleep(2.5)
        post(anna, turl, "fine http://notevil.example/ok")
        check("lookalike domain accepted", "notevil.example" in anna.req(turl)[1])
        time.sleep(2.5)
        res = post(anna, turl, "http://a.example http://b.example http://c.example")
        check("too many links rejected", res and "Too many links" in res[1], str(res and res[1][-200:]))
        post(adm, turl, "admin one"); post(adm, turl, "admin two")
        pg = adm.req(turl)[1]
        check("admin is exempt (two quick posts accepted)", "admin one" in pg and "admin two" in pg)
        subprocess.run(["php", "bin/moothold", "ext", "disable", "moothold/anti-spam"], cwd=app, capture_output=True, text=True, timeout=120)
        time.sleep(0.5)
        post(anna, turl, "quick one"); post(anna, turl, "quick two")
        pg = anna.req(turl)[1]
        check("disabled: no flood control", "quick one" in pg and "quick two" in pg)
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
