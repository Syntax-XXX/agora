"""Hardening: brute-force login lockout, register + forgot-password limits, password change needs current password."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def flash_text(b):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", b))

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-rl-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "RL", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        c = A.Client(base)
        def try_login(pw):
            page = c.req("/login")[1]
            csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', page).group(1)
            return c.req("/login", data={"csrf_token": csrf, "username": "boss", "password": pw})
        for i in range(8):
            st, b, url, _ = try_login("wrong-password-" + str(i))
        st, b, url, _ = try_login(PW)
        check("after 8 failures even the right password is refused (lockout)", "Too many failed" in flash_text(b) and "/login" in url, flash_text(b)[:200])
        other = A.Client(base)
        page = other.req("/login")[1]; csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', page).group(1)
        st, b, url, _ = other.req("/login", data={"csrf_token": csrf, "username": "someoneelse", "password": "x"})
        check("a different account name is not locked by boss's failures", "Too many failed" not in flash_text(b))
        # unlock by clearing the limiter file (simulates the window passing) and check success path
        for f in os.listdir(os.path.join(app, "storage", "ratelimit")):
            if f.startswith("login-"): os.remove(os.path.join(app, "storage", "ratelimit", f))
        st, b, url, _ = try_login(PW)
        check("login works again after the window", "/login" not in url, url)
        # forgot-password limit does not reveal anything and never 500s
        for i in range(7):
            page = c.req("/forgot")[1]; csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', page).group(1)
            st, b, _, _ = c.req("/forgot", data={"csrf_token": csrf, "email": "nobody@example.org"})
            if st >= 500: break
        check("forgot-password x7 never 500, same neutral message", st == 200 and "If that email" in flash_text(b), f"{st}")
        # register limit
        g = A.Client(base)
        last = ""
        for i in range(12):
            page = g.req("/register")[1]; csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', page).group(1)
            st, b, url, _ = g.req("/register", data={"csrf_token": csrf, "username": f"spam{i}", "email": f"s{i}@example.org", "password": "Mem-Pass-12345-xyz", "password_confirm": "Mem-Pass-12345-xyz", "terms": "1", "website": ""})
            last = flash_text(b)
        check("register is limited per IP (10/hour)", "Too many registrations" in last, last[:200])
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1200:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
