#!/usr/bin/env python3
"""Supervisor acceptance test part 2: the core forum works for real people (FORUM_SPEC.md C2-C4 + "URL contract").
DO NOT EDIT - owned by the supervisor, hash-checked. Run:  python3 tests/acceptance/acceptance_forum.py

Copies the repo to a temp dir, installs headless, starts php -S, then uses the site like a person would:
admin creates a category, a member registers, starts a thread, replies, searches, views profiles; permissions,
XSS escaping, header state, and every same-origin link of the main pages (no 404/500, no PHP errors).
"""
import html.parser, http.cookiejar, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.error, urllib.parse, urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
RESULTS = []
PW_ADMIN = "Sup3r-Secret!pw"
PW_MEMBER = "Member-Pass-42!"


def check(name, ok, detail=""):
    RESULTS.append((name, bool(ok)))
    print(("  PASS  " if ok else "  FAIL  ") + name + ("" if ok or not detail else f"\n        -> {str(detail)[:300]}"))
    return ok


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


class Client:
    def __init__(self, base):
        self.base = base
        jar = http.cookiejar.CookieJar()
        self.follow = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
        self.nofollow = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), NoRedirect)

    def req(self, path, data=None, follow=True):
        url = path if path.startswith("http") else self.base + path
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        t0 = time.time()
        try:
            r = (self.follow if follow else self.nofollow).open(urllib.request.Request(url, data=body), timeout=20)
            return r.status, r.read().decode("utf-8", "replace"), r.url, time.time() - t0
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode("utf-8", "replace"), url, time.time() - t0
        except Exception as e:
            return 0, repr(e), url, time.time() - t0


class Parser(html.parser.HTMLParser):
    def __init__(self):
        super().__init__()
        self.forms, self.cur, self.sel, self.links = [], None, None, []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "a" and a.get("href"):
            self.links.append(a["href"])
        if tag == "form":
            self.cur = {"action": a.get("action") or "", "method": (a.get("method") or "get").lower(), "fields": {}, "selects": {}}
            self.forms.append(self.cur)
        elif self.cur is not None and tag in ("input", "textarea") and a.get("name"):
            if a.get("type") in ("checkbox", "radio") and "checked" not in a:
                return
            if a.get("type") in ("submit", "button"):
                return
            self.cur["fields"].setdefault(a["name"], a.get("value", ""))
        elif self.cur is not None and tag == "select" and a.get("name"):
            self.sel = a["name"]
            self.cur["fields"].setdefault(self.sel, "")
            self.cur["selects"][self.sel] = []
        elif self.cur is not None and tag == "option" and self.sel:
            self.cur["selects"][self.sel].append(a.get("value", ""))

    def handle_endtag(self, tag):
        if tag == "form":
            self.cur = None
        if tag == "select":
            self.sel = None


def parse(page):
    p = Parser()
    p.feed(page)
    for f in p.forms:
        for name, opts in f["selects"].items():
            vals = [o for o in opts if o]
            if vals and not f["fields"].get(name):
                f["fields"][name] = vals[0]
    return p


def post_forms(page):
    return [f for f in parse(page).forms if f["method"] == "post"]


def fill(form, values):
    """values: list of (regex on field name, value). Hidden CSRF fields keep their value."""
    data = dict(form["fields"])
    for k in data:
        if re.search(r"csrf|token", k, re.I):
            continue
        for pat, val in values:
            if re.search(pat, k, re.I):
                data[k] = val
                break
    return data


def submit(client, page_url, field_pattern, values):
    st, body, url, _ = client.req(page_url)
    fs = [f for f in post_forms(body) if any(re.search(field_pattern, k, re.I) for k in f["fields"])]
    if not fs:
        return None, f"no POST form with a field matching /{field_pattern}/ on {page_url} (status {st})"
    f = fs[0]
    action = f["action"] or urllib.parse.urlparse(url).path
    return client.req(urllib.parse.urljoin(url, action), data=fill(f, values)), None


def login(client, user, pw):
    res, err = submit(client, "/login", r"pass", [(r"pass", pw), (r"user|login|email|name|ident", user)])
    return (res or (0, "", "/login", 0)), err  # never None: a broken login page is a FAIL, not a crash


def main():
    tmp = tempfile.mkdtemp(prefix="moothold-accept2-")
    app = os.path.join(tmp, "app")
    shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "Forum Acceptance", "--admin-user", "boss",
                        "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
                       cwd=app, input=PW_ADMIN + "\n", capture_output=True, text=True, timeout=120)
    if not check("headless install works", p.returncode == 0 and os.path.exists(os.path.join(app, "storage/installed.lock")), p.stdout + p.stderr):
        sys.exit(1)
    router = "public/serve.php" if os.path.exists(os.path.join(app, "public/serve.php")) else "public/index.php"
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", router], cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    for _ in range(50):
        try:
            socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError:
            time.sleep(0.1)
    try:
        admin, member, guest = Client(base), Client(base), Client(base)
        print("== admin")
        (st, body, url, _), err = login(admin, "boss", PW_ADMIN)
        check("admin login", st == 200 and "/login" not in urllib.parse.urlparse(url).path, err or f"{st} {url}")
        st, body, url, _ = admin.req("/")
        check("header shows the logged-in user and a logout button (not Login/Register)",
              "boss" in body and re.search(r"logout", body, re.I) and not re.search(r">\s*Register\s*<", body), "header still shows Login/Register")
        for path in ("/admin/categories", "/admin/users", "/admin/settings", "/admin/extensions"):
            st, body, url, _ = admin.req(path)
            check(f"GET {path} returns 200 for admin", st == 200, f"status {st}")
        res, err = submit(admin, "/admin/categories", r"name|title", [(r"name|title", "Allgemeines"), (r"desc", "Alles Mögliche"), (r"colou?r", "#3b82f6")])
        check("admin can create a category at /admin/categories", res and res[0] in (200, 201) and "Allgemeines" in res[1], err or (res and f"{res[0]} {res[1][:200]}"))
        st, body, url, _ = admin.req("/")
        check("the new category is listed on the home page", "Allgemeines" in body, body[:200])
        res, err = submit(admin, "/admin/settings", r"regist", [(r"regist", "open")])
        check("admin settings form can be saved (registration mode)", res and res[0] == 200, err or (res and res[0]))

        print("== member")
        res, err = submit(member, "/register", r"pass", [(r"confirm|repeat|again|password2|_confirmation", PW_MEMBER), (r"pass", PW_MEMBER),
                                                         (r"mail", "anna@example.org"), (r"user|name", "anna"), (r"website|url|honey", "")])
        if res and res[0] == 200 and "/register" in urllib.parse.urlparse(res[2]).path and re.search(r"zu schnell|too fast|wait|warte", res[1], re.I):
            time.sleep(3.5)
            res, err = submit(member, "/register", r"pass", [(r"confirm|repeat|again|password2|_confirmation", PW_MEMBER), (r"pass", PW_MEMBER),
                                                             (r"mail", "anna@example.org"), (r"user|name", "anna"), (r"website|url|honey", "")])
        check("a new member can register at /register", res and res[0] == 200 and "/register" not in urllib.parse.urlparse(res[2]).path, err or (res and f"{res[0]} {res[2]} {res[1][:200]}"))
        (st, body, url, _), err = login(member, "anna", PW_MEMBER)
        check("the member can log in", st == 200 and "/login" not in urllib.parse.urlparse(url).path, err or f"{st} {url}")
        st, body, url, _ = member.req("/admin")
        check("a member cannot open /admin (403)", st == 403 or "/login" in url, f"status {st} {url}")
        title = "Mein erster Thread Akzeptanz"
        res, err = submit(member, "/new", r"title", [(r"title", title), (r"body|content|message|text", "Hallo **Welt**\n\n<script>alert('xss')</script>")])
        ok = res and res[0] == 200 and title in res[1]
        check("member creates a thread at /new and is shown the thread", ok, err or (res and f"{res[0]} {res[2]} {res[1][:200]}"))
        thread_url = res[2] if ok else None
        if thread_url:
            check("thread URL is a clean /t/<id>-<slug> URL", re.search(r"/t/\d+", thread_url), thread_url)
            check("markdown renders (**Welt** -> <strong>)", re.search(r"<(strong|b)>Welt</(strong|b)>", res[1]), "")
            check("<script> in a post is escaped, never executed", "<script>alert('xss')</script>" not in res[1] and "&lt;script&gt;" in res[1], "raw <script> found or not escaped")
            r2, err = submit(member, thread_url, r"body|content|message|text", [(r"body|content|message|text", "Eine Antwort von Anna")])
            check("member can reply in the thread", r2 and r2[0] == 200 and "Eine Antwort von Anna" in r2[1], err or (r2 and f"{r2[0]} {r2[1][:200]}"))
            st, body, url, _ = guest.req(thread_url)
            check("a guest can read the thread", st == 200 and title in body, f"status {st}")
            st, body, url, _ = guest.req("/")
            check("home page lists the new thread", title in body, "")
            st, body, url, _ = guest.req("/search?q=Akzeptanz")
            check("search finds the thread (/search?q=)", st == 200 and title in body, f"status {st}")
        st, body, url, _ = guest.req("/u/anna")
        check("public profile /u/anna", st == 200 and "anna" in body, f"status {st}")
        st, body, url, _ = member.req("/settings")
        check("member settings page /settings", st == 200, f"status {st}")
        st, body, url, _ = guest.req("/new", follow=True)
        check("guest cannot create threads (redirect to login or 403)", st == 403 or "/login" in url, f"status {st} {url}")

        print("== every link on the main pages works")
        seen, bad, slow = set(), [], []
        for c, start in ((guest, "/"), (member, "/"), (admin, "/admin")):
            st, body, url, _ = c.req(start)
            for href in parse(body).links:
                u = urllib.parse.urljoin(url, href)
                pu = urllib.parse.urlparse(u)
                if pu.netloc != f"127.0.0.1:{port}" or re.search(r"logout|delete|remove|uninstall", pu.path, re.I) or u in seen:
                    continue
                seen.add(u)
                st2, b2, u2, dt = c.req(u)
                if st2 not in (200,):
                    bad.append(f"{st2} {pu.path}")
                if dt > 1.0:
                    slow.append(f"{dt:.1f}s {pu.path}")
        check(f"all {len(seen)} same-origin links return 200", not bad, ", ".join(bad[:15]))
        check("no page takes longer than 1 s", not slow, ", ".join(slow[:10]))
    finally:
        srv.terminate(); srv.wait(timeout=10); log.close()
        errs = [l for l in open(os.path.join(tmp, "server.log"), errors="replace") if re.search(r"PHP (Fatal|Parse|Warning|Notice|Deprecated)|Uncaught", l)]
        check("no PHP errors/warnings in the server log", not errs, "".join(errs[:5]).strip())
        shutil.rmtree(tmp, ignore_errors=True)
    failed = [n for n, ok in RESULTS if not ok]
    print(f"\nACCEPTANCE-FORUM: {len(RESULTS) - len(failed)}/{len(RESULTS)} passed")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
