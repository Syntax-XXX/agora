#!/usr/bin/env python3
"""Supervisor acceptance test part 4: the WEB SETUP WIZARD (FORUM_SPEC.md section 2.2 + contract C8).
DO NOT EDIT - the supervisor owns this file. Fix the application until this passes:
    python3 tests/acceptance/acceptance_wizard.py

Why it exists: the owner cloned the repo, started `php -S`, opened the browser and the very first click in the
wizard answered {"error":"CSRF token missing or invalid"}. Parts 1-3 only test the CLI installer.

It copies the repository to temp dirs (your working tree is untouched), starts the PHP built-in server and walks the
wizard like a browser would: it always submits the main form of the current page, fills the fields named in C8 and
keeps every other field's default value, until the wizard is finished. Then it checks the installed forum.
A second, fresh copy checks that a stranger without the setup token cannot install / take over the forum.
"""
import html.parser, http.cookiejar, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.error, urllib.parse, urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
RESULTS = []
SITE = "Wizard Acceptance Forum"
ADMIN, PW, MAIL = "wizboss", "Wiz4rd-Secret!pw", "wizboss@example.org"


def check(name, ok, detail=""):
    RESULTS.append((name, bool(ok)))
    print(("  PASS  " if ok else "  FAIL  ") + name + ("" if ok or not detail else f"\n        -> {detail}"))
    return ok


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


class Client:
    def __init__(self, base):
        self.base = base
        self.jar = http.cookiejar.CookieJar()
        self.follow = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
        self.nofollow = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar), NoRedirect)

    def req(self, path, data=None, follow=True):
        if path.startswith("http"):
            path = path[len(self.base):]
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        r = urllib.request.Request(self.base + path, data=body)
        try:
            resp = (self.follow if follow else self.nofollow).open(r, timeout=60)
            return resp.status, resp.headers, resp.read().decode("utf-8", "replace"), resp.url
        except urllib.error.HTTPError as e:
            return e.code, e.headers, e.read().decode("utf-8", "replace"), self.base + path
        except Exception as e:
            return 0, {}, repr(e), self.base + path


class Forms(html.parser.HTMLParser):
    """Collects forms with their fields; selects remember their options, radios/checkboxes their checked state."""
    def __init__(self):
        super().__init__()
        self.forms, self.cur, self.sel = [], None, None

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "form":
            self.cur = {"action": a.get("action") or "", "method": (a.get("method") or "get").lower(), "fields": {},
                        "options": {}, "radios": {}}
            self.forms.append(self.cur)
            return
        if self.cur is None:
            return
        n = a.get("name")
        if tag == "select" and n:
            self.sel = n
            self.cur["options"][n] = []
            self.cur["fields"].setdefault(n, "")
        elif tag == "option" and self.sel:
            v = a.get("value", "")
            self.cur["options"][self.sel].append(v)
            if "selected" in a or not self.cur["fields"].get(self.sel):
                self.cur["fields"][self.sel] = v
        elif tag in ("input", "textarea") and n:
            t = (a.get("type") or "text").lower()
            if t in ("submit", "button", "image", "reset"):
                return
            if t == "radio":
                self.cur["radios"].setdefault(n, []).append(a.get("value", ""))
                if "checked" in a:
                    self.cur["fields"][n] = a.get("value", "")
                return
            if t == "checkbox" and "checked" not in a:
                return
            self.cur["fields"].setdefault(n, a.get("value", "on" if t == "checkbox" else ""))

    def handle_endtag(self, tag):
        if tag == "form":
            self.cur = None
        elif tag == "select":
            self.sel = None


def forms(page):
    p = Forms()
    p.feed(page)
    return p.forms


def main_form(page):
    """The wizard's form: a POST form that is not the header search / logout / language switch."""
    cand = [f for f in forms(page) if f["method"] == "post" and "logout" not in f["action"]
            and set(f["fields"]) - {"q", "csrf_token", "_token", "lang", "theme"}]
    cand += [f for f in forms(page) if f["method"] == "post" and "logout" not in f["action"] and f not in cand]
    return max(cand, key=lambda f: len(f["fields"])) if cand else None


def fill(f, token):
    d = dict(f["fields"])
    for k in list(d) + list(f["radios"]):
        lk = k.lower()
        if lk == "setup_token":
            d[k] = token
        elif lk in ("site_name", "forum_name", "name") or lk.endswith("site_name"):
            d[k] = SITE
        elif lk in ("username", "admin_user", "admin_username"):
            d[k] = ADMIN
        elif lk in ("email", "admin_email"):
            d[k] = MAIL
        elif lk in ("password", "admin_password", "password_confirm", "admin_password_confirm", "password2"):
            d[k] = PW
        elif lk == "flavor":
            opts = f["options"].get(k, []) + f["radios"].get(k, [])
            d[k] = next((o for o in opts if o.endswith("bare") or "bare" in o), "bare")
        elif lk in ("mail_transport", "mailer", "mail_driver"):
            opts = f["options"].get(k, []) + f["radios"].get(k, [])
            d[k] = next((o for o in opts if o in ("none", "log", "off", "disabled")), d.get(k, ""))
        elif k in f["radios"] and k not in d:
            d[k] = f["radios"][k][0]
    return d


def free_port():
    s = socket.socket()
    s.bind(("127.0.0.1", 0))
    port = s.getsockname()[1]
    s.close()
    return port


def start(tmp):
    app = os.path.join(tmp, "app")
    shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)   # a fresh clone: storage/ exists (or not) but is empty
    os.makedirs(os.path.join(app, "extensions"), exist_ok=True)
    router = "public/serve.php" if os.path.exists(os.path.join(app, "public/serve.php")) else "public/index.php"
    port = free_port()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", router], cwd=app, stdout=log, stderr=log)
    for _ in range(50):
        try:
            socket.create_connection(("127.0.0.1", port), timeout=0.2).close()
            break
        except OSError:
            time.sleep(0.1)
    return app, srv, f"http://127.0.0.1:{port}", os.path.join(tmp, "server.log")


def is_wizard(url):
    return "/install" in url or "/setup" in url


def legit_run(tmp):
    app, srv, base, logf = start(tmp)
    actions = []
    try:
        c = Client(base)
        print("== fresh copy, nothing installed")
        st, h, body, url = c.req("/")
        check("GET / ends on the wizard (/install...) with 200", st == 200 and is_wizard(url), f"status {st} url {url}")
        st, h, body, url = c.req("/login")
        check("GET /login also ends on the wizard while not installed", st == 200 and is_wizard(url), f"status {st} url {url}")
        st, h, body, url = c.req("/install/")
        check("GET /install/ returns 200", st == 200, f"status {st} {body[:200]}")
        check("wizard links the core stylesheet (moothold_design.css)", "moothold_design.css" in body, body[:300])
        check("wizard says Moothold, not Agora (item 51)", "agora" not in body.lower(), re.findall(r".{30}agora.{30}", body, re.I)[:3])
        tokf = os.path.join(app, "storage", "setup-token.txt")
        check("first wizard visit created storage/setup-token.txt (C8)", os.path.exists(tokf), str(os.listdir(os.path.join(app, "storage"))))
        token = open(tokf).read().strip() if os.path.exists(tokf) else ""
        check("setup token is long and random (>= 24 chars)", len(token) >= 24, repr(token[:10]))
        check("wizard tells the owner where the token is (shows 'setup-token.txt')", "setup-token.txt" in body, body[:300])
        f = main_form(body)
        if not check("wizard page has a POST form", f, body[:300]):
            return
        tk = [k for k in f["fields"] if re.search(r"csrf|_token$", k, re.I) and k != "setup_token"]
        check("wizard form carries a NON-EMPTY CSRF token", tk and f["fields"][tk[0]], str(f["fields"]))
        check("first wizard form asks for setup_token", "setup_token" in f["fields"], str(list(f["fields"])))

        bad = fill(f, "wrong-token-" + "x" * 20)
        st, h, b2, u2 = c.req(f["action"] or url, data=bad)
        f2 = main_form(b2) if st == 200 else None
        check("wrong setup token: wizard stays on the token step (setup_token asked again)",
              f2 is not None and "setup_token" in f2["fields"], f"status {st} url {u2} fields {f2 and list(f2['fields'])}")
        if tk:
            badc = fill(f, token)
            badc[tk[0]] = "0" * 64
            st, h, b3, u3 = c.req(f["action"] or url, data=badc)
            f3 = main_form(b3) if st == 200 else None
            check("wrong CSRF token: request rejected (not accepted as a step)",
                  st in (400, 403, 419) or (f3 is not None and "setup_token" in f3["fields"]), f"status {st} url {u3}")

        print("== walking the wizard")
        st, h, body, url = c.req("/install/")
        seen = []
        for step in range(15):
            f = main_form(body)
            if f is None or not is_wizard(url):
                break
            data = fill(f, token)
            seen.append(sorted(data))
            target = urllib.parse.urljoin(url, f["action"]) if f["action"] else url
            actions.append((target[len(base):], data))
            prev = url + "|" + "|".join(sorted(f["fields"]))
            st, h, body, url = c.req(target, data=data)
            if st != 200:
                check(f"wizard step {step + 1} answers 200", False, f"status {st} url {url}: {body[:300]}")
                break
            if '"error"' in body[:200]:
                check(f"wizard step {step + 1} returns a page, not a JSON error", False, body[:200])
                break
            f_next = main_form(body)
            if f_next is not None and is_wizard(url) and prev == url + "|" + "|".join(sorted(f_next["fields"])):
                errs = re.findall(r'class="[^"]*(?:error|alert|danger)[^"]*"[^>]*>\s*([^<]{3,160})', body)
                check(f"wizard step {step + 1} accepted (no repeat of the same form)", False, f"url {url} errors {errs[:3]} fields {list(f_next['fields'])}")
                break
            # a step may show the install progress/report with a 'Continue'/'Finish' link instead of a form
            if f_next is None and is_wizard(url):
                links = re.findall(r'href="(/[^"]*)"', body)
                nxt = [l for l in links if is_wizard(l) and l.rstrip("/") not in url]
                if nxt:
                    st, h, body, url = c.req(nxt[0])
        all_fields = {k for s in seen for k in s}
        check("wizard asked for the forum name (Basics step)", any(k in all_fields for k in ("site_name", "forum_name", "name")), str(sorted(all_fields)))
        check("wizard asked for the first admin (username + password twice)",
              {"password"} <= all_fields and any("confirm" in k or k == "password2" for k in all_fields), str(sorted(all_fields)))
        check("wizard took 3 or more steps (spec 2.2 install page has 4)", len(seen) >= 3, f"{len(seen)} steps: {seen}")

        print("== after the wizard")
        check("wizard created storage/installed.lock", os.path.exists(os.path.join(app, "storage", "installed.lock")),
              str(os.listdir(os.path.join(app, "storage"))))
        check("setup token file removed (or emptied) after install",
              not os.path.exists(tokf) or not open(tokf).read().strip(), "token still there")
        c = Client(base)
        st, h, body, url = c.req("/")
        check("GET / shows the forum (not the wizard)", st == 200 and not is_wizard(url), f"status {st} url {url}")
        check("home shows the forum name entered in the wizard", SITE in body, body[:200])
        for p in ("/install/", "/install/admin", "/setup/database"):
            st, h, body, url = c.req(p, follow=False)
            check(f"{p} is disabled after install (404)", st == 404, f"status {st}")
        st, h, body, url = c.req("/login")
        lf = main_form(body)
        if check("login page has a form", lf, body[:300]):
            d = dict(lf["fields"])
            for k in d:
                if "pass" in k.lower():
                    d[k] = PW
                elif any(x in k.lower() for x in ("user", "login", "ident")):
                    d[k] = ADMIN
            st, h, body, url = c.req(lf["action"] or "/login", data=d)
            st, h, body, url = c.req("/admin")
            check("the wizard's admin can log in and open /admin", st == 200 and "/login" not in url, f"status {st} url {url}")
            # C9 (owner decision 2026-12-08): after the install page the admin continues in the setup wizard
            st, h, body, url = c.req("/admin/setup")
            sf = main_form(body) if st == 200 else None
            sfields = set(sf["fields"]) | set(sf["radios"]) if sf else set()
            check("setup wizard /admin/setup (REVIEW 61, spec C9) answers 200 for the admin with a 'flavor' choice",
                  st == 200 and "flavor" in sfields and "/login" not in url, f"status {st} url {url} fields {sorted(sfields)}")
            opts = (sf["options"].get("flavor", []) + sf["radios"].get("flavor", [])) if sf else []
            check("setup wizard offers the offline flavor 'bare'", any("bare" in o for o in opts), str(opts))
            check("setup wizard /admin/setup is styled like the admin (links moothold_design.css, REVIEW 63 b)",
                  st == 200 and "moothold_design.css" in body, body[:300])
    finally:
        srv.terminate()
        srv.wait()
        errs = [l for l in open(logf, errors="replace") if re.search(r"PHP (Fatal|Parse|Warning|Notice|Deprecated)|Uncaught", l)]
        check("no PHP errors/warnings in the server log during the wizard", not errs, "".join(errs[:5])[:600])
    return actions


def stranger_run(tmp, actions):
    app, srv, base, logf = start(tmp)
    try:
        print("== stranger on a fresh install (does not know the setup token)")
        c = Client(base)
        c.req("/install/")
        extra = [(p, {}) for p in ("/install/admin", "/install/", "/install/basics", "/install/flavor", "/install/finish")]
        for path, data in actions + extra:
            st, h, body, url = c.req(path)              # fresh CSRF from that page, if it renders
            f = main_form(body) if st == 200 else None
            d = dict(data)
            d.pop("setup_token", None)
            if f:
                for k, v in f["fields"].items():
                    if re.search(r"csrf|_token$", k, re.I) and k != "setup_token":
                        d[k] = v
            d.update({"username": "intruder", "admin_user": "intruder", "email": "x@evil.test", "admin_email": "x@evil.test",
                      "password": "Intrud3r-pw!", "password_confirm": "Intrud3r-pw!", "admin_password": "Intrud3r-pw!"})
            c.req(path, data=d)
        check("without the setup token the forum does NOT get installed",
              not os.path.exists(os.path.join(app, "storage", "installed.lock")), str(os.listdir(os.path.join(app, "storage"))))
        st, h, body, url = c.req("/")
        check("without the setup token / still shows the wizard", is_wizard(url), f"url {url}")
        c2 = Client(base)
        st, h, body, url = c2.req("/login")
        lf = main_form(body) if not is_wizard(url) else None
        took_over = False
        if lf:
            d = dict(lf["fields"])
            for k in d:
                if "pass" in k.lower():
                    d[k] = "Intrud3r-pw!"
                elif any(x in k.lower() for x in ("user", "login", "ident")):
                    d[k] = "intruder"
            c2.req(lf["action"] or "/login", data=d)
            st, h, body, url = c2.req("/admin")
            took_over = st == 200 and "/login" not in url
        check("stranger cannot log in as an admin he created ('intruder' -> /admin)", not took_over, f"/admin status {st} url {url}")
    finally:
        srv.terminate()
        srv.wait()


def installer_run(tmp):
    """REVIEW 63 (owner flow): curl ... | bash -s -- --yes --dir NEW_DIR, then open the URL install.sh printed.
    The token in that URL must be accepted by /install (no second token, no 'Invalid setup token')."""
    print("== one-line installer (install.sh from a local release tarball)")
    rel = os.path.join(tmp, "rel"); os.makedirs(rel)
    import tarfile
    with tarfile.open(os.path.join(rel, "moothold-test.tar.gz"), "w:gz") as t:
        t.add(ROOT, arcname="moothold-test", filter=lambda i: None if re.search(
            r"^(\.git|\.devteam|storage|extensions)(/|$)", i.name.split("/", 1)[-1] if "/" in i.name else "") else i)
    hp = free_port()
    http = subprocess.Popen([sys.executable, "-m", "http.server", str(hp), "--bind", "127.0.0.1"], cwd=rel,
                            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    dest = os.path.join(tmp, "new", "moothold")          # does NOT exist yet, like /opt/moothold on a fresh box
    srv = None
    try:
        time.sleep(0.5)
        env = dict(os.environ, MOOTHOLD_RELEASE_URL=f"http://127.0.0.1:{hp}/moothold-test.tar.gz", NO_COLOR="1")
        r = subprocess.run(["bash", "-s", "--", "--yes", "--dir", dest], input=open(os.path.join(ROOT, "install.sh"), "rb").read(),
                           env=env, cwd=tmp, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, timeout=180)
        out = r.stdout.decode("utf-8", "replace")
        check("install.sh --yes --dir <dir that does not exist yet> exits 0 and installs there",
              r.returncode == 0 and os.path.exists(os.path.join(dest, "public")), out[-600:])
        m = re.search(r"/install\?token=([A-Za-z0-9]+)", out)
        if not check("install.sh prints the /install?token=... link", m, out[-600:]):
            return
        token = m.group(1)
        port = free_port()
        log = open(os.path.join(tmp, "inst-server.log"), "w")
        srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=dest, stdout=log, stderr=log)
        for _ in range(50):
            try:
                socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
            except OSError:
                time.sleep(0.1)
        c = Client(f"http://127.0.0.1:{port}")
        st, h, body, url = c.req(f"/install?token={token}")
        f = main_form(body) if st == 200 else None
        ok = False
        if f is not None and "setup_token" not in f["fields"]:
            ok = True                                     # the link already unlocked the token step
        elif f is not None:
            st, h, b2, u2 = c.req(f["action"] or url, data=fill(f, token))
            f2 = main_form(b2) if st == 200 else None
            ok = f2 is not None and "setup_token" not in f2["fields"] and "invalid setup token" not in b2.lower()
        check("the token from install.sh's link is accepted by /install (REVIEW 63 a)", ok, f"status {st} url {url}")
    finally:
        http.terminate(); http.wait()
        if srv:
            srv.terminate(); srv.wait()


def main():
    t1, t2, t3 = (tempfile.mkdtemp(prefix=p) for p in ("moothold-wiz-", "moothold-wiz2-", "moothold-wiz3-"))
    try:
        actions = legit_run(t1)
        if actions:
            stranger_run(t2, actions)
        installer_run(t3)
    finally:
        for t in (t1, t2, t3):
            shutil.rmtree(t, ignore_errors=True)
    ok = sum(1 for _, r in RESULTS if r)
    print(f"\nACCEPTANCE-WIZARD: {ok}/{len(RESULTS)} passed")
    sys.exit(0 if ok == len(RESULTS) else 1)


if __name__ == "__main__":
    main()
