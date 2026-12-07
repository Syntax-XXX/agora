"""A3 suspend with duration + reason"""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-susp-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Uedit", "--admin-user", "boss",
                        "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
                       cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
    assert p.returncode == 0, p.stdout + p.stderr
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"],
                           cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    for _ in range(50):
        try:
            socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError:
            time.sleep(0.1)
    try:
        admin, member, guest = A.Client(base), A.Client(base), A.Client(base)
        A.login(admin, "boss", PW)
        res, err = A.submit(member, "/register", r"pass", [
            (r"confirm|repeat|again|password2|_confirmation", PW), (r"pass", PW),
            (r"mail", "bob@example.org"), (r"user|name", "bob"), (r"website|url|honey", "")])
        if res and res[0] == 200 and re.search(r"zu schnell|too fast|wait|warte", res[1], re.I):
            time.sleep(3.5)
            A.submit(member, "/register", r"pass", [
                (r"confirm|repeat|again|password2|_confirmation", PW), (r"pass", PW),
                (r"mail", "bob@example.org"), (r"user|name", "bob"), (r"website|url|honey", "")])
        st, body, _, _ = admin.req("/admin/users")
        m = re.search(r'bob@example.*?href="/admin/users/(\d+)/edit"', body, re.S)
        uid = m.group(1) if m else "2"
        csrf = (re.search(r'name="csrf_token"\s+value="([^"]+)"', body) or [0, ""])[1]
        check("suspend form has reason + days", 'name="reason"' in body and 'name="days"' in body)
        r = admin.req(f"/admin/users/action/{uid}", data={"csrf_token": csrf, "action": "suspend", "reason": "spam", "days": "7"})
        sf = os.path.join(app, "storage", "data", "suspensions.json")
        import json
        d = json.load(open(sf)) if os.path.exists(sf) else {}
        e = d.get(uid) or {}
        check("suspension stored with reason and ~7 days", e.get("reason") == "spam" and abs((e.get("until") or 0) - time.time() - 7 * 86400) < 120, str(d))
        c2 = A.Client(base)
        A.login(c2, "bob", PW)
        st, b2, u2, _ = c2.req("/new")
        check("suspended user cannot use forum", "/login" in u2 or "Sign in" in b2 or "Log in" in b2 or st in (302, 401, 403), f"{st}")
        d[uid]["until"] = int(time.time()) - 10
        json.dump(d, open(sf, "w"))
        c3 = A.Client(base)
        A.login(c3, "bob", PW)
        st, b3, u3, _ = c3.req("/new")
        check("expired suspension -> user can post again", st == 200 and "/login" not in u3, f"{st} {u3}")
        admin.req(f"/admin/users/action/{uid}", data={"csrf_token": csrf, "action": "suspend", "reason": "x", "days": "0"})
        d = json.load(open(sf))
        check("indefinite has until null", d.get(uid, {}).get("until") is None, str(d))
        admin.req(f"/admin/users/action/{uid}", data={"csrf_token": csrf, "action": "unsuspend"})
        d = json.load(open(sf))
        check("unsuspend clears entry", uid not in d, str(d))
        log.flush()
        txt = open(os.path.join(tmp, "server.log")).read()
        check("no PHP errors in server log", not re.search(r"Fatal|Warning|Notice|Error", txt), txt[-300:])
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[:1500])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % fails if fails else "ALL PASSED")
    sys.exit(1 if fails else 0)

main()
