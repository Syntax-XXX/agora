"""A3 user groups: create/list/delete groups, add/remove members, access control + CSRF."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW, MPW = "Adm1n-Pass-12345", "Memb3r-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)


def main():
    tmp = tempfile.mkdtemp(prefix="moothold-grp-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Grp", "--admin-user", "boss",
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

        # ---- Register a second user to test member operations ----
        res, err = A.submit(member, "/register", r"pass", [
            (r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW),
            (r"mail", "bob@example.org"), (r"user|name", "bob"), (r"website|url|honey", "")])
        if res and res[0] == 200 and re.search(r"zu schnell|too fast|wait|warte", res[1], re.I):
            time.sleep(3.5)
            res, err = A.submit(member, "/register", r"pass", [
                (r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW),
                (r"mail", "bob@example.org"), (r"user|name", "bob"), (r"website|url|honey", "")])
        A.login(member, "bob", MPW)  # actually logged in as bob (second user)

        # ---- ACCESS CONTROL ----
        st, body, url, _ = guest.req("/admin/groups")
        check("anonymous GET /admin/groups -> 403/redirect",
              st == 403 or "/login" in url, f"status {st}")

        st, body, url, _ = member.req("/admin/groups")
        check("member GET /admin/groups -> 403/redirect",
              st == 403 or "/login" in url, f"status {st}")

        st, body, _, _ = admin.req("/admin/groups")
        check("admin GET /admin/groups -> 200",
              st == 200, f"status {st}")

        # ---- CREATE GROUP ----
        res, err = A.submit(admin, "/admin/groups", r"^badge$", [
            (r"name", "Moderators"), (r"colour", "#3b82f6"), (r"badge", "MOD")])
        check("admin can create a group",
              res and res[0] == 200 and "Moderators" in res[1] and "created" in res[1].lower(),
              err or (res and f"{res[0]} {res[1][:300]}"))

        # ---- DUPLICATE REJECTED ----
        res, err = A.submit(admin, "/admin/groups", r"^badge$", [
            (r"name", "Moderators"), (r"colour", "#ff0000"), (r"badge", "MOD2")])
        check("duplicate group name rejected",
              res and "already exists" in res[1].lower(),
              err or (res and res[1][:300]))

        # ---- BAD COLOUR REJECTED ----
        res, err = A.submit(admin, "/admin/groups", r"^badge$", [
            (r"name", "BadColorGroup"), (r"colour", "not-a-colour"), (r"badge", "X")])
        check("invalid colour rejected",
              res and "colour" in res[1].lower(),
              err or (res and res[1][:300]))

        # ---- NO-CSRF POST REJECTED ----
        st, body, _, _ = admin.req("/admin/groups")
        # Build a POST with no csrf_token
        data = {"name": "NoCsrfGroup", "colour": "#00ff00", "badge": "TEST"}
        url2 = urllib.parse.urljoin(base, "/admin/groups/create")
        res = admin.req(url2, data=data, follow=False)
        check("POST create without CSRF -> 403",
              res[0] == 403, f"status {res[0]}")

        # ---- ADD MEMBER ----
        res, err = A.submit(admin, "/admin/groups", r"^username$", [(r"username", "bob")])
        check("admin can add a member to a group",
              res and res[0] == 200 and ("bob" in res[1].lower() or "added" in res[1].lower()),
              err or (res and f"{res[0]} {res[1][:300]}"))

        # ---- REMOVE MEMBER ----
        # Find bob's user id from the page
        st, body, _, _ = admin.req("/admin/groups")
        # Look for bob in the page to confirm he's a member
        check("bob appears as member on groups page",
              "bob" in body, body[:500])

        # Find the remove form for bob
        m = re.search(r'action="(/admin/groups/\d+)/members/remove"', body)
        if m:
            gid = m.group(1)
            # Find bob's user_id from a hidden input
            uid_m = re.search(rf'<input[^>]*name="user_id" value="(\d+)"[^>]*\b{re.escape("bob")}', body)
            # Alternative: look for bob's row and the hidden input in the same form
            forms = list(re.finditer(r'<form[^>]*action="(/admin/groups/\d+/members/remove)"[^>]*>(.*?)</form>', body, re.DOTALL))
            if forms:
                form_match = forms[0]
                form_action = form_match.group(1)
                form_body = form_match.group(2)
                uid_match = re.search(r'<input[^>]*name="user_id"\s+value="(\d+)"', form_body)
                if uid_match:
                    user_id = uid_match.group(1)
                    st, body2, _, _ = admin.req(form_action, data={"user_id": user_id, "csrf_token": ""})
                    # Will get 403 (no CSRF), but we can get the token from the page
                    st3, body3, _, _ = admin.req("/admin/groups")
                    csrf_match = re.search(r'name="csrf_token"\s+value="([^"]+)"', body3)
                    csrf_token = csrf_match.group(1) if csrf_match else ""
                    st4, body4, _, _ = admin.req(form_action, data={"user_id": user_id, "csrf_token": csrf_token})
                    check("admin can remove a member from a group",
                          st4 == 200 and ("removed" in body4.lower() or "bob" in body4.lower()),
                          f"{st4} {body4[:200]}")
                else:
                    check("could not find bob's user_id in remove form", False, "no user_id hidden input found")
            else:
                check("could not find remove form", False, "no /members/remove form found")
        else:
            check("could not find remove form action", False, body[:500])

        # ---- DELETE GROUP ----
        # First create a group to delete
        res, err = A.submit(admin, "/admin/groups", r"^badge$", [
            (r"name", "DeleteMeGroup"), (r"colour", "#ff0000"), (r"badge", "DM")])
        check("create group for deletion test",
              res and res[0] == 200 and "DeleteMeGroup" in res[1],
              err or (res and f"{res[0]} {res[1][:200]}"))

        # Find delete form
        st, body, _, _ = admin.req("/admin/groups")
        m = re.search(r'/admin/groups/(\d+)/delete', body)
        check("delete form exists for groups", m is not None, body[:300])
        if m:
            gid = m.group(1)
            st, body, _, _ = admin.req("/admin/groups")
            csrf_match = re.search(r'name="csrf_token"\s+value="([^"]+)"', body)
            csrf_token = csrf_match.group(1) if csrf_match else ""
            res, err = A.submit(admin, "/admin/groups", r"Delete", [
                (r"Delete", "")])
            # submit finds the first matching form; let's target the specific delete form
            # by constructing the URL directly
            del_url = f"/admin/groups/{gid}/delete"
            st, body, _, _ = admin.req(del_url, data={"csrf_token": csrf_token}, follow=False)
            if st != 200:
                # Try with confirm (it won't work for POST but let's try)
                pass
            check("admin can delete a group",
                  st in (200, 303),
                  f"{st} {body[:200]}")

        # ---- XSS ESCAPING ----
        res, err = A.submit(admin, "/admin/groups", r"^badge$", [
            (r"name", '<script>alert("xss")</script>'),
            (r"colour", "#abcdef"),
            (r"badge", "XSSTEST")])
        check("admin can create a group with XSS in name",
              res and res[0] == 200 and "created" in res[1].lower(),
              err or (res and f"{res[0]} {res[1][:200]}"))

        st, body, _, _ = admin.req("/admin/groups")
        # The raw <script> should be escaped
        check("XSS in group name is escaped in HTML",
              "<script>alert" not in body and "&lt;script&gt;" in body,
              body[:500])

        # ---- AUDIT LOG CHECK ----
        import glob
        hits = [f for f in glob.glob(os.path.join(app, "storage", "**", "*"), recursive=True)
                if os.path.isfile(f) and "create_group" in open(f, errors="ignore").read()]
        check("audit log contains group activity", bool(hits), "no storage file mentions create_group")

        # ---- SERVER LOG ----
        log.flush()
        check("no PHP errors in server log",
              not re.search(r"Fatal|Warning|Notice|Error", open(os.path.join(tmp, "server.log")).read()),
              re.findall(r".*(?:Fatal|Warning|Notice|Error).*", open(os.path.join(tmp, "server.log")).read())[:3].__str__())
    finally:
        log.flush()
        if fails:
            print(open(os.path.join(tmp, 'server.log')).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("FAILED: %s" % fails if fails else "ALL PASSED")
    sys.exit(1 if fails else 0)

main()
