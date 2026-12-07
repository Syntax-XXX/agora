"""Hardening: every /admin GET route denies guests and plain members; every /admin POST route rejects admin requests without CSRF."""
import os, re, glob, shutil, socket, subprocess, sys, tempfile, time
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
fails = []
def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def routes():
    gets, posts = set(), set()
    files = glob.glob(os.path.join(A.ROOT, "app", "*.php")) + [os.path.join(A.ROOT, "forum_routes.php")]
    for f in files:
        for m in re.finditer(r"Router::(get|post|any)\(\s*'(/admin[^']*)'", open(f).read()):
            if m.group(1) in ("get", "any"): gets.add(m.group(2))
            if m.group(1) in ("post", "any"): posts.add(m.group(2))
    return sorted(gets), sorted(posts)

def main():
    gets, posts = routes()
    gets = [g for g in gets if "{" not in g]
    posts = [p for p in posts if "{" not in p]
    check("found admin routes", len(gets) > 15 and len(posts) > 15, f"{len(gets)} get {len(posts)} post")
    tmp = tempfile.mkdtemp(prefix="moothold-authz-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "AZ", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        guest, member, admin = A.Client(base), A.Client(base), A.Client(base)
        f = [(r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW), (r"mail", "m1@example.org"), (r"user|name", "m1"), (r"website|url|honey", "")]
        res, err = A.submit(member, "/register", r"pass", f)
        if res and re.search(r"too fast|wait|zu schnell", res[1], re.I):
            time.sleep(3.5); A.submit(member, "/register", r"pass", f)
        A.login(member, "m1", MPW); A.login(admin, "boss", PW)
        # routes that moderators may reach by permission are excluded for members only if user_can('moderate_posts') is default off
        open_ok = {"/admin/reports", "/admin/approvals"}
        for g in gets:
            st, body, url, _ = guest.req(g)
            check(f"guest denied GET {g}", st in (401, 403) or "/login" in url, str(st))
            st, body, url, _ = member.req(g)
            check(f"member denied GET {g}", st in (401, 403) or "/login" in url or g in open_ok and st == 403, f"{st} {url}")
            st, body, url, _ = admin.req(g)
            check(f"admin GET {g} not 5xx", st < 500, str(st))
        for pth in posts:
            st, _, url, _ = guest.req(pth, data={})
            check(f"guest denied POST {pth}", st in (401, 403) or "/login" in url, str(st))
            st, _, url, _ = member.req(pth, data={})
            check(f"member denied POST {pth}", st in (401, 403) or "/login" in url, f"{st} {url}")
            st, body, _, _ = admin.req(pth, data={})
            check(f"admin POST without CSRF refused {pth}", st in (400, 403, 419) or re.search(r"csrf|invalid (token|request)|try again", body, re.I) is not None, str(st))
    finally:
        srv.terminate(); log.close()
        err = open(os.path.join(tmp, "server.log")).read()
        check("no PHP fatal in log", "Fatal" not in err, err[-300:])
        (os.environ.get("KEEP") or shutil.rmtree(tmp, ignore_errors=True))
    print("FAILED:", fails) if fails else print("ALL PASSED")
    sys.exit(1 if fails else 0)
main()
