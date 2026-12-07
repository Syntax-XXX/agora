"""A3 permission matrix: /admin/permissions (group x permission), access control, CSRF, persistence, helper."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-perm-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Perm", "--admin-user", "boss",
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
        admin, guest = A.Client(base), A.Client(base)
        A.login(admin, "boss", PW)
        st, body, url, _ = guest.req("/admin/permissions")
        check("guest GET /admin/permissions -> 403/redirect", st == 403 or "/login" in url, f"{st}")

        A.submit(admin, "/admin/groups", r"^badge$", [(r"name", "Helpers"), (r"colour", "#3b82f6"), (r"badge", "HLP")])
        st, body, _, _ = admin.req("/admin/permissions")
        check("admin GET /admin/permissions -> 200 and lists Helpers", st == 200 and "Helpers" in body, f"{st}")
        boxes = re.findall(r'<input[^>]*type="checkbox"[^>]*name="(perm\[\d+\]\[[a-z_]+\])"', body)
        check("matrix has checkboxes perm[gid][permission]", len(boxes) >= 4, str(boxes[:5]))
        check("matrix has moderate_posts permission", any("moderate_posts" in b for b in boxes))
        csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', body)
        csrf = csrf.group(1) if csrf else ""

        r = admin.req(urllib.parse.urljoin(base, "/admin/permissions/save"), data={"perm[1][moderate_posts]": "1"}, follow=False)
        check("POST save without CSRF -> 403", r[0] == 403, f"{r[0]}")

        target = next((b for b in boxes if b.endswith("[moderate_posts]")), None)
        if target:
            r = admin.req("/admin/permissions/save", data={"csrf_token": csrf, target: "1"})
            check("save OK", r[0] == 200 and "saved" in r[1].lower(), f"{r[0]} {r[1][:200]}")
            st, body2, _, _ = admin.req("/admin/permissions")
            checked = re.findall(r'<input[^>]*name="' + re.escape(target) + r'"[^>]*>', body2)
            check("checkbox persisted as checked", bool(checked) and "checked" in checked[0], str(checked))
            # unknown permission key must be ignored
            bad = target.replace("moderate_posts", "evil_perm")
            r = admin.req("/admin/permissions/save", data={"csrf_token": csrf, bad: "1"})
            st, body3, _, _ = admin.req("/admin/permissions")
            check("unknown permission ignored and unchecked moderate cleared",
                  "evil_perm" not in body3 and "checked" not in (re.findall(r'<input[^>]*name="' + re.escape(target) + r'"[^>]*>', body3) or [""])[0])
        # helper
        php = ("require 'app/Core/Database.php'; require 'app/Core/helpers.php'; "
               "echo function_exists('group_has_permission') ? 'yes' : 'no';")
        out = subprocess.run(["php", "-r", php], cwd=app, capture_output=True, text=True).stdout
        check("helper group_has_permission() exists", out.strip().endswith("yes"), out[:200])
        log.flush()
        txt = open(os.path.join(tmp, "server.log")).read()
        check("no PHP errors in server log", not re.search(r"Fatal|Warning|Notice|Error", txt), txt[-300:])
    finally:
        log.flush()
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % fails if fails else "ALL PASSED")
    sys.exit(1 if fails else 0)

main()
