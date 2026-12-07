"""REVIEW 38: sso_only enforcement on POST /login (non-admin refused, admin allowed via ?local=1)."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

ROOT, PW = A.ROOT, "Adm1n-Pass-12345"
fails = []
def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def logged_in(c):
    st, body, url, _ = c.req("/admin")
    return st == 200 and "/login" not in urllib.parse.urlparse(url).path

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-sso-")
    app = os.path.join(tmp, "app")
    shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "SSO", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        m = A.Client(base)
        fields = [(r"confirm|repeat|again|password2|_confirmation", "Memb3r-Pass-12345"), (r"pass", "Memb3r-Pass-12345"),
                  (r"mail", "anna@example.org"), (r"user|name", "anna"), (r"website|url|honey", "")]
        res, err = A.submit(m, "/register", r"pass", fields)
        if res and re.search(r"too fast|wait|warte|zu schnell", res[1], re.I):
            time.sleep(3.5); res, err = A.submit(m, "/register", r"pass", fields)
        check("member registered", bool(res) and res[0] == 200, err or "")
        m = A.Client(base)  # fresh, logged out
        a = A.Client(base)
        (st, _, url, _), err = A.login(m, "anna", "Memb3r-Pass-12345")
        check("without sso_only the member can log in", st == 200 and "/login" not in urllib.parse.urlparse(url).path, err or url)

        os.makedirs(os.path.join(app, "storage/config"), exist_ok=True)
        json.dump([{"id": "t", "name": "Test SSO", "sso_only": True, "issuer": "https://idp.invalid", "client_id": "x", "client_secret": "y"}],
                  open(os.path.join(app, "storage/config/oidc_providers.json"), "w"))

        m = A.Client(base)
        res, err = A.submit(m, "/login?local=1", r"pass", [(r"pass", "Memb3r-Pass-12345"), (r"user|login|email|name|ident", "anna")])
        st, body, url, _ = res if res else (0, "", "", 0)
        check("with sso_only the member login is refused (ends on /login)", bool(res) and "/login" in urllib.parse.urlparse(url).path, f"{st} {url} {err}")
        check("the refusal explains why", re.search(r"single sign-on|disabled", body, re.I) is not None, body[:200])
        check("the refused member has no session", not logged_in(m))

        (st, body, url, _), err = A.login(a, "boss", PW)
        print("  info: admin POST /login without ?local=1 ->", url)
        a2 = A.Client(base)
        res, err = A.submit(a2, "/login?local=1", r"pass", [(r"pass", PW), (r"user|login|email|name|ident", "boss")])
        check("admin can sign in via /login?local=1", bool(res) and logged_in(a2), err or "")
        log.flush()
        check("no PHP errors in server log", not re.search(r"Fatal|Warning|Notice", open(os.path.join(tmp, "server.log")).read()))
    finally:
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % fails if fails else "ALL PASSED")
    sys.exit(1 if fails else 0)

main()
