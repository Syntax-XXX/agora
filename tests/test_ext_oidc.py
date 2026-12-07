import base64, hashlib, hmac, struct, json, os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
EXT = os.path.abspath(os.path.join(A.ROOT, "..", "moothold-extensions", "extensions", "moothold", "auth-oidc"))
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    assert os.path.isdir(EXT), EXT
    tmp = tempfile.mkdtemp(prefix="moothold-oidc-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "MN", "--admin-user", "boss", "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"], cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
    assert p.returncode == 0, p.stdout + p.stderr
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    
    # Setup mock IdP
    idp_dir = os.path.join(tmp, "idp"); os.makedirs(idp_dir, exist_ok=True)
    s2 = socket.socket(); s2.bind(("127.0.0.1", 0)); idp_port = s2.getsockname()[1]; s2.close()
    idp_log = open(os.path.join(tmp, "idp.log"), "w")
    idp = subprocess.Popen(["php", "-S", f"127.0.0.1:{idp_port}", os.path.join(A.ROOT, "tests", "fixtures", "oidc_idp.php")],
                           env=dict(os.environ, IDP_DIR=idp_dir), stdout=idp_log, stderr=idp_log)
    for _ in range(50):
        try: socket.create_connection(("127.0.0.1", idp_port), timeout=0.2).close(); break
        except OSError: time.sleep(0.1)
    os.makedirs(os.path.join(app, "storage", "config"), exist_ok=True)
    json.dump({"mock": {"issuer": f"http://127.0.0.1:{idp_port}", "client_id": "cid", "client_secret": "secret", "name": "Mock"}},
              open(os.path.join(app, "storage", "config", "oidc_providers.json"), "w"))
    for sub in (["ext", "install", EXT], ["ext", "enable", "moothold/auth-oidc"]):
        r = subprocess.run(["php", "bin/moothold"] + sub, cwd=app, capture_output=True, text=True, timeout=120)
        check("ext " + sub[1] + " ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])

    import urllib.error
    def hop(c, url):
        """One request without following redirects; returns (status, Location or '')."""
        if not url.startswith("http"): url = base + url
        try:
            r = c.nofollow.open(urllib.request.Request(url), timeout=20); return r.status, r.headers.get("Location", "")
        except urllib.error.HTTPError as e:
            return e.code, e.headers.get("Location", "")
    def logged_in(c): return c.req("/settings/notifications")[2].rstrip("/").endswith("/settings/notifications")
    def flow(c, mode="valid", tamper_state=None, code_override=None):
        open(os.path.join(idp_dir, "mode.txt"), "w").write(mode)
        st, loc = hop(c, "/auth/oidc/mock")
        st2, back = hop(c, loc)
        cb = back
        if tamper_state: cb = re.sub(r"state=[^&]+", "state=" + tamper_state, cb)
        if code_override: cb = re.sub(r"code=[^&]+", "code=" + code_override, cb)
        hop(c, cb)
        return loc, back

    try:
        c = A.Client(base)
        st, loc = hop(c, "/auth/oidc/mock")
        check("login redirects (302) to the IdP authorize URL", st == 302 and loc.startswith(f"http://127.0.0.1:{idp_port}/authorize"), f"{st} {loc}")
        check("authorize URL has PKCE S256, state, nonce", all(k in loc for k in ("code_challenge_method=S256", "state=", "nonce=", "code_challenge=")), loc)
        st2, back = hop(c, loc)
        check("IdP redirects back to the callback with code+state", st2 == 302 and "/auth/oidc/mock/callback" in back and "code=" in back and "state=" in back, f"{st2} {back}")
        hop(c, back)
        check("callback logs the new user in", logged_in(c))

        c2 = A.Client(base); flow(c2)
        check("second login with the same sub works", logged_in(c2))
        adm = A.Client(base); A.login(adm, "boss", PW)
        users = adm.req("/admin/users")[1]
        check("exactly one account for the OIDC identity", len(set(re.findall(r"/admin/users/(\d+)/edit", users))) == 2, str(set(re.findall(r"/admin/users/(\d+)/edit", users))))

        c3 = A.Client(base); flow(c3, tamper_state="deadbeef")
        check("wrong state -> not logged in", not logged_in(c3))
        c4 = A.Client(base)
        st, loc = hop(c4, "/auth/oidc/mock"); st, back = hop(c4, loc); hop(c4, back)
        c5 = A.Client(base); hop(c5, "/auth/oidc/mock")
        hop(c5, back)
        check("replayed code/state from another session -> not logged in", not logged_in(c5))
        for mode in ("badsig", "badnonce", "expired", "badaud"):
            cm = A.Client(base); flow(cm, mode=mode)
            check(f"id_token with {mode} is rejected", not logged_in(cm))
        open(os.path.join(idp_dir, "mode.txt"), "w").write("valid")
        cv = A.Client(base); flow(cv)
        check("valid token still works afterwards", logged_in(cv))
        slog = open(os.path.join(tmp, "server.log")).read()
        check("no PHP fatal/uncaught in server log", "Fatal" not in slog and "Uncaught" not in slog, slog[-800:])
    finally:
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        for pr in (srv, idp):
            pr.terminate(); pr.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
