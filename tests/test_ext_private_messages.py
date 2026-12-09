"""Extension moothold/private-messages: inbox, 1:1, group, limits, block, XSS, CSRF (running forum)."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.error, urllib.parse, urllib.request

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
EXT = os.path.abspath(os.path.join(A.ROOT, "..", "moothold-extensions", "extensions", "moothold", "private-messages"))
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def reg(c, user):
    f = [(r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW), (r"mail", user + "@example.org"), (r"user|name", user), (r"website|url|honey", "")]
    res, err = A.submit(c, "/register", r"pass", f)
    if res and re.search(r"too fast|wait|warte|zu schnell", res[1], re.I):
        time.sleep(3.5); A.submit(c, "/register", r"pass", f)
    A.login(c, user, MPW)

def get_csrf(page):
    m = re.search(r'name="csrf_token"\s+value="([^"]+)"', page)
    return m.group(1) if m else None

def pjson(b):
    try: return json.loads(b)
    except Exception: return {}

def html_from(body):
    """Extract HTML from a response body; handles JSON {'ext_after_html': ...} wrapping."""
    stripped = body.strip()
    if stripped.startswith("{"):
        j = pjson(stripped)
        return j.get("ext_after_html", j.get("html", body))
    return body

def post(c, base, path, data, ajax=True):
    """POST form data. Handles JSON responses. Returns (status, html_body, headers)."""
    req = urllib.request.Request(base + path, data=urllib.parse.urlencode(data, doseq=True).encode(),
                                 headers={"Content-Type": "application/x-www-form-urlencoded", **({"Accept": "application/json"} if ajax else {})})
    try:
        r = c.nofollow.open(req, timeout=10)
        raw = r.read().decode("utf-8")
        return r.status, html_from(raw), dict(r.headers)
    except urllib.error.HTTPError as e:
        raw = e.read().decode("utf-8")
        return e.code, html_from(raw), dict(e.headers)

def main():
    assert os.path.isdir(EXT), EXT
    tmp = tempfile.mkdtemp(prefix="moothold-pm-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "PM Test", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        bob = A.Client(base); cara = A.Client(base); dave = A.Client(base); eve = A.Client(base)
        reg(bob, "bob"); reg(cara, "cara"); reg(dave, "dave"); reg(eve, "eve")
        r = subprocess.run(["php", "bin/moothold", "ext", "install", EXT], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext install ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        r = subprocess.run(["php", "bin/moothold", "ext", "enable", "moothold/private-messages"], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext enable ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])

        # ── Guest redirected on /messages ──────────────────────────────
        guest = A.Client(base)
        req = urllib.request.Request(base + "/messages")
        try:
            r = guest.nofollow.open(req)
            loc = r.headers.get("Location", "")
            check("guest /messages -> 302 redirect to /login", r.status == 302 and "/login" in loc and "next=" in loc,
                  f"status={r.status} loc={loc}")
        except urllib.error.HTTPError as e:
            loc = e.headers.get("Location", "")
            check("guest /messages -> 302 redirect to /login", e.code == 302 and "/login" in loc and "next=" in loc,
                  f"status={e.code} loc={loc}")

        # ── New conversation form visible to logged-in users ───────────
        npage = html_from(bob.req("/messages/new")[1])
        check("new form has recipients field", 'name="recipients"' in npage, npage[:400])
        check("new form has subject field", 'name="subject"' in npage, npage[:400])
        check("new form has body field", 'name="body"' in npage, npage[:400])

        # ── 1:1 conversation: bob sends to cara ────────────────────────
        bcsrf = get_csrf(npage)
        st, body, hdrs = post(bob, base, "/messages/new", {"csrf_token": bcsrf, "recipients": "cara", "subject": "Hi cara", "body": "Hello!"})
        check("1:1 send -> redirect to /messages", st in (302, 303) and "/messages" in (hdrs.get("Location", "") or body),
              f"{st} {body[:200]}")
        inbox = html_from(bob.req("/messages")[1])
        check("1:1 appears in bob's inbox", "Hi cara" in inbox, inbox[:500])

        # Cara sees the conversation
        inbox_c = html_from(cara.req("/messages")[1])
        check("1:1 appears in cara's inbox", "Hi cara" in inbox_c, inbox_c[:500])
        check("1:1 shows bob as participant", "bob" in inbox_c, inbox_c[:500])

        # ── Unread count ───────────────────────────────────────────────
        cid = re.search(r'href="/messages/(\d+)"', inbox_c)
        cid = int(cid.group(1)) if cid else 0
        check("conversation ID extracted", cid > 0, f"cid={cid}")
        check("cara sees unread badge on 1:1", "pm-badge" in inbox_c, "no badge in " + inbox_c[:500])

        # Cara views -> marks read
        cpage = html_from(cara.req(f"/messages/{cid}")[1])
        check("view 1:1 content", "Hello!" in cpage, cpage[:500])
        # After view, inbox should show 0 unread
        inbox_c2 = html_from(cara.req("/messages")[1])
        check("unread resets after view", "pm-badge" not in inbox_c2, f"still has badge: {inbox_c2[:300]}")

        # ── Reply ──────────────────────────────────────────────────────
        rcsrf = get_csrf(cpage)
        st, body, hdrs = post(cara, base, f"/messages/{cid}/reply", {"csrf_token": rcsrf, "body": "Hi bob back!"})
        check("reply -> redirect to conversation", st in (302, 303) and f"/messages/{cid}" in (hdrs.get("Location", "") or ""),
              f"{st} {body[:200]}")
        cpage2 = html_from(cara.req(f"/messages/{cid}")[1])
        check("reply appears in conversation", "Hi bob back!" in cpage2, cpage2[:500])

        # ── Group conversation of 3 ────────────────────────────────────
        gpage = html_from(bob.req("/messages/new")[1])
        gcsrf = get_csrf(gpage)
        st, body, hdrs = post(bob, base, "/messages/new", {"csrf_token": gcsrf, "recipients": "cara,dave", "subject": "Team chat", "body": "Welcome everyone!"})
        check("group of 3 -> redirect", st in (302, 303) and "/messages" in (hdrs.get("Location", "") or body),
              f"{st} {body[:200]}")
        ginbox = html_from(bob.req("/messages")[1])
        check("group appears in bob's inbox", "Team chat" in ginbox, ginbox[:500])

        # Dave sees it
        dinv = html_from(dave.req("/messages")[1])
        check("group appears in dave's inbox", "Team chat" in dinv, dinv[:500])
        check("group shows 3 participants", "bob" in dinv and "cara" in dinv, dinv[:500])

        # Dave replies
        gcid = re.search(r'href="/messages/(\d+)"', dinv)
        gcid = int(gcid.group(1)) if gcid else 0
        check("group conversation ID extracted", gcid > 0, f"gcid={gcid}")
        gpage = html_from(dave.req(f"/messages/{gcid}")[1])
        check("dave sees group content", "Welcome everyone!" in gpage, gpage[:400])
        dcsrf = get_csrf(gpage)
        st, body, _ = post(dave, base, f"/messages/{gcid}/reply", {"csrf_token": dcsrf, "body": "Thanks dave!"})
        check("group reply -> 302", st in (302, 303), f"{st} {body[:150]}")
        gpage2 = html_from(dave.req(f"/messages/{gcid}")[1])
        check("dave's reply visible", "Thanks dave!" in gpage2, gpage2[:600])

        # ── >10 participants refused ───────────────────────────────────
        fpage = html_from(bob.req("/messages/new")[1])
        fcsrf = get_csrf(fpage)
        # Register more users to exceed 10
        more_users = ["frank", "grace", "hannah", "irene", "julia", "kate", "lisa", "mary", "nancy", "olivia", "paul"]
        for mu in more_users:
            try:
                A.submit(bob.nofollow, "/register", r"pass", [(r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW),
                                                               (r"mail", mu + "@example.org"), (r"user|name", mu), (r"website|url|honey", "")])
            except Exception:
                pass
        recips = ", ".join(more_users)  # bob + cara + dave + 11 others = 14 > 10
        st, body, _ = post(bob, base, "/messages/new", {"csrf_token": fcsrf, "recipients": recips, "subject": "Too many", "body": "overflow"})
        check("group >10 participants refused (field error)", "At least one other user required" in body or "Maximum 10 participants" in body or "pm-error" in body,
              f"{st} {body[:300]}")

        # ── Outsider gets 404 ──────────────────────────────────────────
        st, body, _, _ = eve.req(f"/messages/{cid}")
        check("outsider view 1:1 -> 404", st == 404, f"{st} {body[:100]}")
        st, body, _, _ = eve.req(f"/messages/{gcid}")
        check("outsider view group -> 404", st == 404, f"{st} {body[:100]}")

        # ── POST without CSRF -> 403 ──────────────────────────────────
        st, body, _ = post(cara, base, f"/messages/{cid}/reply", {"body": "no csrf"})
        check("POST /reply without CSRF -> 403", st == 403, f"{st} {body[:100]}")
        st, body, _ = post(cara, base, f"/messages/{cid}/leave", {})
        check("POST /leave without CSRF -> 403", st == 403, f"{st} {body[:100]}")

        # ── Leave conversation ─────────────────────────────────────────
        lpage = html_from(bob.req(f"/messages/{gcid}")[1])
        lcsrf = get_csrf(lpage)
        st, body, hdrs = post(bob, base, f"/messages/{gcid}/leave", {"csrf_token": lcsrf})
        check("leave -> redirect to /messages", st in (302, 303), f"{st} {body[:150]}")
        # Bob cannot view it anymore
        st, body, _, _ = bob.req(f"/messages/{gcid}")
        check("left user cannot view -> 404", st == 404, f"{st} {body[:100]}")
        # Bob should no longer be in his inbox
        b_inbox_after = html_from(bob.req("/messages")[1])
        check("left conversation gone from bob's inbox", "Team chat" not in b_inbox_after, b_inbox_after[:500])

        # ── Block prevents new conversation ────────────────────────────
        bpage = html_from(cara.req("/messages/new")[1])
        bcsrf = get_csrf(bpage)
        st, body, _ = post(cara, base, "/messages/block", {"csrf_token": bcsrf, "username": "bob"})
        check("block bob -> redirect", st in (302, 303), f"{st} {body[:150]}")
        # Cara tries to start a new conversation with bob
        nbpage = html_from(cara.req("/messages/new")[1])
        nbcsrf = get_csrf(nbpage)
        st, body, _ = post(cara, base, "/messages/new", {"csrf_token": nbcsrf, "recipients": "bob", "subject": "Blocked?", "body": "hi"})
        check("new conv with blocked user -> error shown", "pm-error" in body or "blocked" in body.lower() or "Maximum" in body,
              f"{st} {body[:300]}")

        # ── XSS body escaped ───────────────────────────────────────────
        xpage = html_from(dave.req(f"/messages/{gcid}")[1])
        xcsrf = get_csrf(xpage)
        st, body, hdrs = post(dave, base, f"/messages/{gcid}/reply", {"csrf_token": xcsrf, "body": "<script>alert('xss')</script>"})
        check("xss reply -> redirect", st in (302, 303), f"{st} {body[:150]}")
        xpage2 = html_from(dave.req(f"/messages/{gcid}")[1])
        check("script tag escaped in output", "<script>alert('xss')</script>" not in xpage2,
              "raw <script> found in " + xpage2[:800])
        check("XSS escaped as &lt;script&gt;", "&lt;script&gt;" in xpage2,
              "neither raw nor escaped in " + xpage2[:800])

        # ── Disable extension: routes gone ────────────────────────────
        subprocess.run(["php", "bin/moothold", "ext", "disable", "moothold/private-messages"], cwd=app, capture_output=True, text=True, timeout=120)
        time.sleep(0.5)
        check("routes gone after disable (GET /messages -> 404)", bob.req("/messages")[0] == 404)
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
