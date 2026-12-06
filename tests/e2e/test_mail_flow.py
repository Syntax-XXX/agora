#!/usr/bin/env python3
"""
End-to-end test for email flow:
- Register a user with email, check storage/mail has a verify mail
- Follow verification link, check email_verified_at is set
- Forgot password -> mail -> reset -> login with new password works
- Reused token fails
- Unknown email gives same response text (no user enumeration)
"""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse, urllib.request, http.cookiejar, json

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
PW = "Sup3r-Secret!pw"

class Client:
    def __init__(self, base):
        self.base = base
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def req(self, path, data=None):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            resp = self.opener.open(self.base + path, body, timeout=15)
            return resp.status, resp.read().decode(), resp.geturl()
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode(), e.geturl()

    def tok(self, path):
        status, body, url = self.req(path)
        m = re.search(r'name="csrf_token" value="([^"]+)"', body)
        if not m:
            print(f"NO TOKEN at {path} status={status} url={url} body={body[:300]}")
            return ""
        return m.group(1)

def register(c, name, email=None, **extra):
    if email is None:
        email = f"{name}@example.org"
    d = {
        "csrf_token": c.tok("/register"),
        "username": name,
        "email": email,
        "password": PW,
        "password_confirm": PW,
        "terms": "1"
    }
    d.update(extra)
    return c.req("/register", d)

def login(c, username, pw=PW):
    c.req("/login", {"csrf_token": c.tok("/login"), "username": username, "password": pw})
    status, body, url = c.req("/new")
    return "/login" not in url

def check(name, ok, info=""):
    print(("PASS " if ok else "FAIL ") + name + (f" - {info}" if info else ""))
    if not ok:
        global fails
        fails.append(name)

tmp = tempfile.mkdtemp()
app = tmp + "/app"
os.environ['MOOTHOLD_MAIL_LOG_ONLY'] = '1'
try:
    shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions", "__pycache__", "*.pyc"))
    os.makedirs(app + "/storage", exist_ok=True)
    os.makedirs(app + "/storage/data", exist_ok=True)
    os.makedirs(app + "/storage/mail", exist_ok=True)
    os.makedirs(app + "/storage/config", exist_ok=True)
    os.makedirs(app + "/storage/logs", exist_ok=True)
    os.makedirs(app + "/storage/cache", exist_ok=True)
    os.makedirs(app + "/storage/uploads", exist_ok=True)
    os.makedirs(app + "/storage/packages", exist_ok=True)
    os.makedirs(app + "/storage/tmp", exist_ok=True)
    os.makedirs(app + "/storage/backups", exist_ok=True)
    os.makedirs(app + "/storage/sessions", exist_ok=True)
    os.makedirs(app + "/storage/queue", exist_ok=True)

    # Install
    subprocess.run(
        ["php", "bin/moothold", "install", "--name", "T", "--admin-user", "boss", "--admin-email", "b@example.org", "--admin-password-stdin", "--flavor", "bare"],
        cwd=app, input=PW + "\n", text=True, capture_output=True, env=os.environ.copy()
    )

    # Start server
    s = socket.socket()
    s.bind(("127.0.0.1", 0))
    port = s.getsockname()[1]
    s.close()
    log = open(tmp + "/s.log", "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log, env=os.environ.copy())
    time.sleep(1.2)

    base = f"http://127.0.0.1:{port}"
    fails = []

    a = Client(base)
    login(a, "boss")

    # 1. Register a user with email
    c = Client(base)
    status, body, url = register(c, "alice", "alice@example.org")
    check("register returns redirect", status in (200, 302, 303))

    # Check storage/mail has a verify mail
    mail_files = os.listdir(app + "/storage/mail")
    verify_mail = None
    for f in mail_files:
        if f.endswith(".json"):
            with open(app + "/storage/mail/" + f) as fp:
                mail = json.load(fp)
                if mail.get("to") == "alice@example.org" and "verify" in mail.get("subject", "").lower():
                    verify_mail = mail
                    break
    check("verify email queued and logged", verify_mail is not None)

    # Extract verification link
    verify_token = None
    if verify_mail:
        body_text = verify_mail.get("body", "")
        m = re.search(r"/verify/([a-f0-9]{64})", body_text)
        if m:
            verify_token = m.group(1)
    check("verify token extracted from email", verify_token is not None)

    # 2. Follow verification link
    if verify_token:
        c2 = Client(base)
        status, body, url = c2.req(f"/verify/{verify_token}")
        check("verify link redirects to login", "/login" in url or status in (200, 302, 303))

    # 3. Verify user can now log in (email verified)
    check("verified user can log in", login(c, "alice"))

    # Check email_verified_at is set in users.json
    with open(app + "/storage/data/users.json") as f:
        users = json.load(f)
    alice = next((u for u in users if u["username"] == "alice"), None)
    check("email_verified_at set", alice and alice.get("email_verified_at") is not None)
    check("status is active after verify", alice and alice.get("status") == "active")

    # 4. Forgot password flow
    c3 = Client(base)
    status, body, url = c3.req("/forgot")
    check("forgot page loads", status == 200)

    status, body, url = c3.req("/forgot", {"csrf_token": c3.tok("/forgot"), "email": "alice@example.org"})
    check("forgot POST returns success", status in (200, 302, 303))
    check("forgot shows neutral message", "If that email address exists" in body or "sent a password reset" in body)

    import time
    # Check storage/mail has a reset mail
    for _ in range(20):
        if len(os.listdir(app + "/storage/mail")) >= 2: break
        time.sleep(0.25)
    mail_files = os.listdir(app + "/storage/mail")
    reset_mail = None
    for f in mail_files:
        if f.endswith(".json"):
            with open(app + "/storage/mail/" + f) as fp:
                mail = json.load(fp)
                if mail.get("to") == "alice@example.org" and "reset" in mail.get("subject", "").lower():
                    reset_mail = mail
                    break
    check("reset email queued and logged", reset_mail is not None, str([open(app+"/storage/queue/"+q).read()[:500] for q in os.listdir(app+"/storage/queue")]))

    # Extract reset token
    reset_token = None
    if reset_mail:
        body_text = reset_mail.get("body", "")
        m = re.search(r"/reset/([a-f0-9]{64})", body_text)
        if m:
            reset_token = m.group(1)
    check("reset token extracted from email", reset_token is not None)

    # 5. Follow reset link and set new password
    if reset_token:
        c4 = Client(base)
        status, body, url = c4.req(f"/reset/{reset_token}")
        check("reset page loads", status == 200)

        new_pw = "NewP@ssw0rd!"
        status, body, url = c4.req(f"/reset/{reset_token}", {"csrf_token": c4.tok(f"/reset/{reset_token}"), "password": new_pw, "password_confirm": new_pw})
        check("reset POST succeeds", status in (200, 302, 303) or "password has been reset" in body)

    # 6. Login with new password works
    check("login with new password works", login(c, "alice", "NewP@ssw0rd!"))

    # 7. Reused token fails
    if reset_token:
        c5 = Client(base)
        status, body, url = c5.req(f"/reset/{reset_token}", {"csrf_token": c5.tok(f"/reset/{reset_token}"), "password": "Another1!", "password_confirm": "Another1!"})
        check("reused reset token fails", "invalid" in body.lower() or "expired" in body.lower() or "already been used" in body.lower())

    # 8. Unknown email gives same response text (no user enumeration)
    c6 = Client(base)
    status, body, url = c6.req("/forgot", {"csrf_token": c6.tok("/forgot"), "email": "nobody@example.org"})
    check("unknown email returns same neutral message", "If that email address exists" in body or "sent a password reset" in body)
    check("no reset email sent for unknown user", len([f for f in os.listdir(app + "/storage/mail") if f.endswith(".json")]) == len(mail_files))

    # 9. Reused verify token fails
    if verify_token:
        c7 = Client(base)
        status, body, url = c7.req(f"/verify/{verify_token}")
        check("reused verify token fails", "invalid" in body.lower() or "expired" in body.lower())

    # Check no PHP errors
    err = open(tmp + "/s.log").read()
    check("no PHP errors in server log", not re.search(r"Fatal|Warning|Notice|Deprecated", err), err[-300:] if re.search(r"Fatal|Warning|Notice|Deprecated", err) else "")

finally:
    try:
        srv.terminate()
    except:
        pass
    time.sleep(0.2)
    shutil.rmtree(tmp, ignore_errors=True)

sys.exit(1 if fails else 0)
