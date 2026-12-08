"""Priority-2 extension moothold/polls: create with a thread, vote, results, limits, close, XSS (running forum)."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse, urllib.request

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
EXT = os.path.abspath(os.path.join(A.ROOT, "..", "moothold-extensions", "extensions", "moothold", "polls"))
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

def json_decode_safe(body):
    try:
        return json.loads(body)
    except Exception:
        return {}


def post(c, base, path, data, ajax=True):
    req = urllib.request.Request(base + path, data=urllib.parse.urlencode(data, doseq=True).encode(),
                                 headers={"Content-Type": "application/x-www-form-urlencoded", **({"Accept": "application/json"} if ajax else {})})
    try:
        r = c.nofollow.open(req, timeout=10); return r.status, r.read().decode("utf-8"), dict(r.headers)
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8"), dict(e.headers)

def pjson(b):
    try: return json.loads(b)
    except Exception: return {}

def make_thread(c, title, q, opts, multiple=False, extra=None):
    st, body, url, _ = c.req("/new")
    f = [fm for fm in A.post_forms(body) if any("title" in k for k in fm["fields"])][0]
    data = A.fill(f, [(r"title", title), (r"body|content|message|text", "poll body"), (r"poll_question", q), (r"poll_options", opts)])
    if multiple: data["poll_multiple"] = "1"   # unchecked checkboxes are simply not sent
    else: data.pop("poll_multiple", None)
    res = c.req(urllib.parse.urljoin(url, f["action"] or "/new"), data=data)
    return res[2] if res and "/t/" in res[2] else None

def main():
    assert os.path.isdir(EXT), EXT
    tmp = tempfile.mkdtemp(prefix="moothold-poll-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "MN", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        bob = A.Client(base); cara = A.Client(base); guest = A.Client(base)
        reg(bob, "bob"); reg(cara, "cara")
        r = subprocess.run(["php", "bin/moothold", "ext", "install", EXT], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext install ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        r = subprocess.run(["php", "bin/moothold", "ext", "enable", "moothold/polls"], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext enable ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])

        check("new-thread form has poll fields", all(k in bob.req("/new")[1] for k in ("poll_question", "poll_options", "poll_multiple")))
        turl = make_thread(bob, "Poll one", "Best colour?", "Red\nGreen\n<script>alert(1)</script>")
        check("thread with poll created", turl is not None)
        page = bob.req(turl)[1]
        m = re.search(r'data-poll-id="(\d+)"', page)
        check("poll block rendered", m is not None and "Best colour?" in page, page[:300])
        pid = m.group(1) if m else "0"
        check("option text escaped (XSS)", "<script>alert(1)</script>" not in page and "&lt;script&gt;" in page, str(("<script>alert(1)</script>" in page, "&lt;script&gt;" in page)) + "" if "&lt;script&gt;" in page else page[page.find("<section class=\"poll")-0:page.find("<section class=\"poll")+1800])
        oids = re.findall(r'name="option\[\]"\s+value="(\d+)"', page) or re.findall(r'value="(\d+)"[^>]*name="option\[\]"', page)
        check("3 options as inputs", len(oids) == 3, str(oids))
        check("no vote counts shown before voting", 'data-results="1"' not in cara.req(turl)[1])

        cpage = cara.req(turl)[1]; ccsrf = get_csrf(cpage)
        st, b, _ = post(guest, base, f"/polls/{pid}/vote", {"option[]": [oids[0]], "csrf_token": "x"})
        check("guest vote -> 401", st == 401, f"{st} {b[:100]}")
        st, b, _ = post(cara, base, f"/polls/{pid}/vote", {"option[]": [oids[0]], "csrf_token": "bad"})
        check("bad csrf -> 403", st == 403, f"{st} {b[:100]}")
        st, b, _ = post(cara, base, f"/polls/{pid}/vote", {"option[]": ["999999"], "csrf_token": ccsrf})
        check("foreign option -> 400", st == 400, f"{st} {b[:100]}")
        st, b, _ = post(cara, base, f"/polls/{pid}/vote", {"option[]": [oids[0], oids[1]], "csrf_token": ccsrf})
        check("single choice: 2 options -> 400", st == 400, f"{st} {b[:100]}")
        st, b = cara.req(f"/polls/{pid}/results")[:2]
        check("results hidden before voting (403)", st == 403, f"{st} {b[:100]}")
        st, b, _ = post(cara, base, f"/polls/{pid}/vote", {"option[]": [oids[0]], "csrf_token": ccsrf})
        d = pjson(b)
        check("vote ok -> counts", st == 200 and d.get("total") == 1 and d.get("counts", {}).get(oids[0]) == 1, f"{st} {b[:150]} oids={oids}")
        st, b, _ = post(cara, base, f"/polls/{pid}/vote", {"option[]": [oids[1]], "csrf_token": ccsrf})
        check("second vote -> 409", st == 409, f"{st} {b[:100]}")
        st, b = cara.req(f"/polls/{pid}/results")[:2]
        check("results visible after voting", st == 200 and pjson(b).get("total") == 1, f"{st} {b[:100]}")
        check("thread page shows results to voter", 'data-results="1"' in cara.req(turl)[1])
        st, b, _ = post(cara, base, f"/polls/{pid}/close", {"csrf_token": ccsrf})
        check("non-owner cannot close (403)", st == 403, f"{st} {b[:100]}")
        # no-JS form post redirects back
        bpage = bob.req(turl)[1]; bcsrf = get_csrf(bpage)
        st, b, h = post(bob, base, f"/polls/{pid}/vote", {"option[]": [oids[2]], "csrf_token": bcsrf}, ajax=False)
        check("form vote redirects to thread", st in (302, 303) and "/t/" in h.get("Location", ""), f"{st} {h}")
        st, b, _ = post(bob, base, f"/polls/{pid}/close", {"csrf_token": bcsrf})
        check("owner closes -> 200", st == 200, f"{st} {b[:100]}")
        # closed poll: new member cannot vote, results public
        dave = A.Client(base); reg(dave, "dave"); dcsrf = get_csrf(dave.req(turl)[1])
        st, b, _ = post(dave, base, f"/polls/{pid}/vote", {"option[]": [oids[0]], "csrf_token": dcsrf})
        check("vote on closed poll -> 409", st == 409, f"{st} {b[:100]}")
        st, b = dave.req(f"/polls/{pid}/results")[:2]
        check("results public once closed", st == 200 and pjson(b).get("total") == 2, f"{st} {b[:100]}")

        # multiple choice + max selections + expiry in the past
        turl2 = make_thread(bob, "Poll two", "Pick two", "A\nB\nC", multiple=True)
        p2 = bob.req(turl2)[1]; pid2 = re.search(r'data-poll-id="(\d+)"', p2).group(1)
        o2 = re.findall(r'name="option\[\]"\s+value="(\d+)"', p2) or re.findall(r'value="(\d+)"[^>]*name="option\[\]"', p2)
        c2 = get_csrf(cara.req(turl2)[1])
        st, b, _ = post(cara, base, f"/polls/{pid2}/vote", {"option[]": o2[:2], "csrf_token": c2})
        check("multiple choice: 2 options ok", st == 200 and pjson(b).get("total") == 1 and len(pjson(b).get("mine", [])) == 2, f"{st} {b[:150]} oids={oids}")
        # thread without poll fields has no poll block
        t3 = make_thread(bob, "No poll", "", "")
        check("thread without poll has no poll block", t3 is not None and "data-poll-id" not in bob.req(t3)[1])
        # too few options -> no poll created, thread still created
        t4 = make_thread(bob, "One option", "Only?", "Just one")
        check("<2 options: thread ok, no poll", t4 is not None and "data-poll-id" not in bob.req(t4)[1])

        subprocess.run(["php", "bin/moothold", "ext", "disable", "moothold/polls"], cwd=app, capture_output=True, text=True, timeout=120)
        time.sleep(0.5)
        check("routes gone after disable", cara.req(f"/polls/{pid}/results")[0] == 404)
        check("thread page fine without extension (no poll block)", "data-poll-id" not in bob.req(turl)[1] and bob.req(turl)[0] == 200)
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
