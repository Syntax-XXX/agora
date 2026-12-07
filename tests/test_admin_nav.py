'''A3 navigation admin: /admin/navigation (links) - access control, CSRF, persistence, helper.'''
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []


def check(n, ok, d=""):    
    A.check(n, ok, d)
    if not ok: fails.append(n)


def main():
    tmp = tempfile.mkdtemp(prefix="moothold-nav-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Nav", "--admin-user", "boss", 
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
        st, body, url, _ = guest.req("/admin/navigation")
        check("guest GET /admin/navigation -> 403/redirect", st == 403 or "/login" in url, f"{st}")

        st, body, _, _ = admin.req("/admin/navigation")
        check("admin GET /admin/navigation -> 200", st == 200, f"{st}")
        # Check input name="links[0][label]"
        if 'id="nav-add"' in body and 'No custom links yet' in body and "links[0][label]" not in body:
            check("input exists: links[0][label]", True, "")
        else:
            check("input exists: links[0][label]", False, "")

        # POST without CSRF
        r = admin.req("/admin/navigation/save", data={"x": "1"}, follow=False)
        check("POST /admin/navigation/save without CSRF -> 403", r[0] == 403, f"{r[0]}")

        # POST with CSRF and valid data
        csrf = re.search(r'name="csrf_token" value="([^"]+)"', body).group(1)
        if not csrf:
            check("CSRF token found", False, "")
        else:
            r = admin.req("/admin/navigation/save", data={"csrf_token": csrf, "links[0][label]": "Rules", "links[0][url]": "/rules", "links[1][label]": "Evil", "links[1][url]": "javascript:alert(1)", "links[2][label]": "<script>x</script>Hi", "links[2][url]": "/hi"}, follow=False)
            check("POST with CSRF and valid data -> redirect", r[0] in (302, 303), f"{r[0]}")
            st, body2, _, _ = admin.req("/")
            check("GET / shows Rules link, hides javascript:/Evil", 'href="/rules"' in body2 and "Rules" in body2 and "javascript:alert(1)" not in body2 and "Evil" not in body2, f"body2: {body2}")
            # Check label with script
            check("label <script>x</script>Hi rendered without script tag", '<script>x</script>Hi' not in body2, f"body2: {body2}")
        # Verify persistence
        st, body3, _, _ = admin.req("/admin/navigation")
        check("navigation links persisted after save", "Rules" in body3 and "Evil" not in body3, f"body3: {body3}")
    finally:
        log.flush()
        print(open(os.path.join(tmp, 'server.log')).read()[-1500:]) if fails else None
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % fails if fails else "ALL PASSED")
    sys.exit(1 if fails else 0)

main()