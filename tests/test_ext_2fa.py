"""Priority-1 extension moothold/auth-2fa: setup, login second step, replay, backup codes, brute-force limit, disable."""
import base64, hashlib, hmac, struct, json, os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
EXT = os.path.abspath(os.path.join(A.ROOT, "..", "moothold-extensions", "extensions", "moothold", "auth-2fa"))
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
    tmp = tempfile.mkdtemp(prefix="moothold-2fa-")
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
        def totp(secret, t=None):
            key = base64.b32decode(secret.upper() + "=" * (-len(secret) % 8))
            c = int((t or time.time()) // 30)
            h = hmac.new(key, struct.pack(">Q", c), hashlib.sha1).digest()
            o = h[19] & 15
            return "%06d" % ((struct.unpack(">I", h[o:o+4])[0] & 0x7fffffff) % 1000000)
        def tok(c, url):
            return re.search(r'name="csrf_token"\s+value="([^"]+)"', c.req(url)[1]).group(1)
        def logged_in(c): return c.req("/settings/notifications")[2].rstrip("/").endswith("/settings/notifications")
        anna = A.Client(base); reg(anna, "anna")
        r = subprocess.run(["php", "bin/moothold", "ext", "install", EXT], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext install ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        r = subprocess.run(["php", "bin/moothold", "ext", "enable", "moothold/auth-2fa"], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext enable ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        # no 2FA yet: plain login works
        c0 = A.Client(base); res, _ = A.login(c0, "anna", MPW)
        check("without 2FA login is unchanged", logged_in(c0))
        check("guest has no access to /settings/2fa", "/login" in A.Client(base).req("/settings/2fa")[2])
        st, b, _, _ = anna.req("/settings/2fa")
        check("settings page offers setup", st == 200 and "/settings/2fa/begin" in b, str(st))
        check("begin without csrf -> 403", anna.req("/settings/2fa/begin", data={})[0] == 403)
        st, b, _, _ = anna.req("/settings/2fa/begin", data={"csrf_token": tok(anna, "/settings/2fa")})
        m = re.search(r"<code[^>]*>([A-Z2-7]{32})</code>", b)
        check("begin shows a 32-char base32 secret", st == 200 and m is not None, b[-300:])
        secret = m.group(1)
        csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', b).group(1)
        st, b, _, _ = anna.req("/settings/2fa/enable", data={"csrf_token": csrf, "code": "000000"})
        check("enable with a wrong code -> 422", st == 422, str(st))
        st, b, _, _ = anna.req("/settings/2fa/enable", data={"csrf_token": csrf, "code": totp(secret)})
        backups = re.findall(r"\b[0-9a-f]{5}-[0-9a-f]{5}\b", b)
        check("enable with a right code shows 8 backup codes", st == 200 and len(set(backups)) == 8, str(st) + b[-200:])
        # login now needs the second step
        c1 = A.Client(base); res, _ = A.login(c1, "anna", MPW)
        check("password login lands on /2fa/verify", res[2].rstrip("/").endswith("/2fa/verify"), res[2])
        check("not logged in after password only", not logged_in(c1))
        check("verify without csrf -> 403", c1.req("/2fa/verify", data={"code": totp(secret, time.time() + 30)})[0] == 403)
        vt = tok(c1, "/2fa/verify")
        st, b, _, _ = c1.req("/2fa/verify", data={"csrf_token": vt, "code": "111111"})
        check("wrong code -> 422 and still not logged in", st == 422 and not logged_in(c1), str(st))
        good = totp(secret, time.time() + 30)
        st, b, u, _ = c1.req("/2fa/verify", data={"csrf_token": vt, "code": good})
        check("right code logs in", logged_in(c1), u)
        # replay of the same code
        c2 = A.Client(base); A.login(c2, "anna", MPW)
        st, b, u, _ = c2.req("/2fa/verify", data={"csrf_token": tok(c2, "/2fa/verify"), "code": good})
        check("replayed code is rejected", not logged_in(c2) and st == 422, str(st))
        # backup code, single use
        c3 = A.Client(base); A.login(c3, "anna", MPW)
        c3.req("/2fa/verify", data={"csrf_token": tok(c3, "/2fa/verify"), "code": backups[0]})
        check("backup code logs in", logged_in(c3))
        c4 = A.Client(base); A.login(c4, "anna", MPW)
        c4.req("/2fa/verify", data={"csrf_token": tok(c4, "/2fa/verify"), "code": backups[0]})
        check("backup code works only once", not logged_in(c4))
        # brute force: 5 wrong tries kill the pending login
        c5 = A.Client(base); A.login(c5, "anna", MPW); t5 = tok(c5, "/2fa/verify")
        for i in range(5): c5.req("/2fa/verify", data={"csrf_token": t5, "code": "22222%d" % i})
        st, b, u, _ = c5.req("/2fa/verify")
        check("after 5 wrong tries /2fa/verify bounces to /login", "/login" in u, u)
        # direct access without password step
        check("/2fa/verify without pending login bounces to /login", "/login" in A.Client(base).req("/2fa/verify")[2])
        # disable needs password + code
        st, b, _, _ = c1.req("/settings/2fa/disable", data={"csrf_token": tok(c1, "/settings/2fa"), "password": "wrong", "code": backups[1]})
        check("disable with wrong password refused", st == 422, str(st))
        c1.req("/settings/2fa/disable", data={"csrf_token": tok(c1, "/settings/2fa"), "password": MPW, "code": backups[1]})
        c6 = A.Client(base); A.login(c6, "anna", MPW)
        check("after disable plain login works again", logged_in(c6))
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
