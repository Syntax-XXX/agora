"""Live test: admin user actions (suspend/ban/delete/CSV) against a running php -S."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse, urllib.request, http.cookiejar
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
PW = "Sup3r-Secret!pw"

class C:
    def __init__(s, base):
        s.base = base; s.cj = http.cookiejar.CookieJar()
        s.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(s.cj))
    def req(s, path, data=None):
        d = urllib.parse.urlencode(data).encode() if data is not None else None
        try:
            r = s.o.open(s.base + path, d, timeout=15); return r.status, r.read().decode("utf8", "replace"), r.geturl()
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode("utf8", "replace"), path
    def tok(s, path):
        st, b, _ = s.req(path); m = re.search(r'name="csrf_token" value="([^"]+)"', b); return m.group(1) if m else ""

fails = []
def check(n, ok, info=""):
    print(("PASS " if ok else "FAIL ") + n + ("" if ok else " :: " + str(info)[:200]))
    if not ok: fails.append(n)

tmp = tempfile.mkdtemp(); app = os.path.join(tmp, "app")
shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
os.makedirs(app + "/storage", exist_ok=True)
subprocess.run(["php", "bin/moothold", "install", "--name", "T", "--admin-user", "boss", "--admin-email", "b@example.org",
                "--admin-password-stdin", "--flavor", "bare"], cwd=app, input=PW + "\n", text=True, capture_output=True)
s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
log = open(tmp + "/s.log", "w")
srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
time.sleep(1.2)
base = f"http://127.0.0.1:{port}"
try:
    m = C(base)
    t = m.tok("/register")
    m.req("/register", {"csrf_token": t, "username": "anna", "email": "anna@example.org", "password": PW, "password_confirm": PW, "confirm_password": PW})
    a = C(base)
    a.req("/login", {"csrf_token": a.tok("/login"), "username": "boss", "identifier": "boss", "password": PW})
    st, body, _ = a.req("/admin/users")
    check("users page lists anna", st == 200 and "anna" in body, st)
    mm = re.search(r'/admin/users/action/(\d+)', body)
    check("action form present", bool(mm))
    uid = mm.group(1) if mm else "0"
    tk = a.tok("/admin/users")
    st, _, _ = a.req(f"/admin/users/action/{uid}", {"csrf_token": "bad", "action": "ban"})
    check("bad CSRF rejected", st == 403, st)
    m.req("/login", {"csrf_token": m.tok("/login"), "username": "anna", "identifier": "anna", "password": PW})
    st, b, u = m.req("/new")
    check("anna logged in before ban", "/login" not in u, u)
    st, b, _ = a.req(f"/admin/users/action/{uid}", {"csrf_token": tk, "action": "ban"})
    check("ban works", "Banned" in b, b[:100])
    st, b, u = m.req("/new")
    check("ban ends existing session", "/login" in u, u)
    m2 = C(base)
    m2.req("/login", {"csrf_token": m2.tok("/login"), "username": "anna", "identifier": "anna", "password": PW})
    st, b, u = m2.req("/new")
    check("banned user cannot log in", "/login" in u)
    st, b, _ = a.req(f"/admin/users/action/{uid}", {"csrf_token": tk, "action": "unsuspend"})
    check("reactivate works", "Banned" not in b and "Suspend" in b)
    st, b, _ = a.req("/admin/users.csv")
    check("csv export", st == 200 and "anna@example.org" in b, b[:100])
    st, b, _ = m.req("/admin/users.csv")
    check("csv forbidden for member", "anna@example.org" not in b)
    st, b, _ = a.req(f"/admin/users/action/{uid}", {"csrf_token": tk, "action": "delete"})
    check("delete works", "anna@example.org" not in b)
    err = open(tmp + "/s.log").read()
    check("no PHP errors in log", not re.search(r"Fatal|Warning|Notice|Deprecated", err), err[-300:])
finally:
    srv.terminate(); shutil.rmtree(tmp, ignore_errors=True)
sys.exit(1 if fails else 0)
