#!/usr/bin/env python3
"""Supervisor acceptance test for Moothold (M1 + M2 + M3 basics). DO NOT EDIT - the supervisor owns this file and
checks its hash. Fix the application until this passes:  python3 tests/acceptance/acceptance.py

It copies the repository to a temp dir (your working tree is untouched), starts the PHP built-in server with the
router script, and checks the real application over HTTP: installer reachable, headless install, login, admin,
logout, 404s, CSRF, no PHP errors in the server log.
"""
import html.parser, http.cookiejar, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.error, urllib.parse, urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
RESULTS = []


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
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        r = urllib.request.Request(self.base + path, data=body)
        try:
            resp = (self.follow if follow else self.nofollow).open(r, timeout=20)
            return resp.status, resp.headers, resp.read().decode("utf-8", "replace"), resp.url
        except urllib.error.HTTPError as e:
            return e.code, e.headers, e.read().decode("utf-8", "replace"), self.base + path
        except Exception as e:  # too many redirects, connection errors
            return 0, {}, repr(e), self.base + path


class Forms(html.parser.HTMLParser):
    def __init__(self):
        super().__init__()
        self.forms, self.cur = [], None

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "form":
            self.cur = {"action": a.get("action", ""), "method": (a.get("method") or "get").lower(), "fields": {}}
            self.forms.append(self.cur)
        elif tag in ("input", "textarea", "select", "button") and self.cur is not None and a.get("name"):
            if a.get("type") in ("checkbox", "radio") and "checked" not in a:
                return
            self.cur["fields"].setdefault(a["name"], a.get("value", ""))

    def handle_endtag(self, tag):
        if tag == "form":
            self.cur = None


def forms(page):
    p = Forms()
    p.feed(page)
    return p.forms


def free_port():
    s = socket.socket()
    s.bind(("127.0.0.1", 0))
    port = s.getsockname()[1]
    s.close()
    return port


def main():
    tmp = tempfile.mkdtemp(prefix="moothold-accept-")
    app = os.path.join(tmp, "app")
    shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    router = "public/serve.php" if os.path.exists(os.path.join(app, "public/serve.php")) else "public/index.php"
    port = free_port()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", router], cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    try:
        for _ in range(50):
            try:
                socket.create_connection(("127.0.0.1", port), timeout=0.2).close()
                break
            except OSError:
                time.sleep(0.1)
        c = Client(base)
        print("== before install")
        st, h, body, url = c.req("/")
        check("GET / ends on the installer with 200 (no redirect loop)", st == 200 and "/install" in url, f"status {st}, url {url}, {body[:150]}")
        st, h, body, url = c.req("/install/")
        check("GET /install/ returns 200", st == 200, f"status {st} {body[:200]}")
        check("installer page contains a form", "<form" in body.lower(), body[:200])
        st, h, body, url = c.req("/assets/css/moothold_design.css")
        check("core CSS served with 200 + text/css", st == 200 and "text/css" in (h.get("Content-Type") or ""), f"status {st} type {h.get('Content-Type') if h else None}")
        st, h, body, url = c.req("/install/", data={"x": "1"}, follow=False)
        check("POST to installer without CSRF token is rejected (400/403/419, not 200/500)", st in (400, 403, 419), f"status {st}")

        print("== headless install: bin/moothold install")
        p = subprocess.run(["php", "bin/moothold", "install", "--name", "Acceptance Forum", "--admin-user", "boss",
                            "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
                           cwd=app, input="Sup3r-Secret!pw\n", capture_output=True, text=True, timeout=120)
        check("bin/moothold install exits 0", p.returncode == 0, (p.stdout + p.stderr)[-400:])
        check("install created storage/installed.lock", os.path.exists(os.path.join(app, "storage", "installed.lock")), (p.stdout + p.stderr)[-300:])

        print("== after install")
        c = Client(base)
        st, h, body, url = c.req("/")
        check("GET / returns 200 after install", st == 200 and "/install" not in url, f"status {st} url {url}")
        check("home shows the forum name", "Acceptance Forum" in body, body[:200])
        st, h, body, url = c.req("/install/", follow=False)
        check("installer is disabled after install (404)", st == 404, f"status {st}")
        st, h, body, url = c.req("/this-page-does-not-exist-42", follow=False)
        check("unknown URL returns 404", st == 404, f"status {st}")
        st, h, body, url = c.req("/includes/", follow=False)
        check("no PHP templates reachable under /includes/", st == 404, f"status {st}")

        st, h, body, url = c.req("/login")
        check("GET /login returns 200", st == 200, f"status {st}")
        lf = [f for f in forms(body) if f["method"] == "post" and any("pass" in k.lower() for k in f["fields"])]
        if check("login page has a POST form with a password field", lf, body[:300]):
            f = lf[0]
            data = dict(f["fields"])
            tok = [k for k in data if re.search(r"csrf|token", k, re.I)]
            check("login form carries a CSRF token field", tok and data[tok[0]], str(list(data)))
            for k in data:
                lk = k.lower()
                if "pass" in lk:
                    data[k] = "wrong-password"
                elif any(x in lk for x in ("user", "login", "email", "name", "identity")) and not re.search(r"csrf|token", lk):
                    data[k] = "boss"
            action = f["action"] or "/login"
            st, h, body2, url = c.req(action, data=data)
            check("wrong password is refused", "/admin" not in url and st != 500, f"status {st} url {url}")
            st, h, body, url = c.req("/login")
            f = [f for f in forms(body) if f["method"] == "post" and any("pass" in k.lower() for k in f["fields"])][0]
            data = dict(f["fields"])
            for k in data:
                lk = k.lower()
                if "pass" in lk:
                    data[k] = "Sup3r-Secret!pw"
                elif any(x in lk for x in ("user", "login", "email", "name", "identity")) and not re.search(r"csrf|token", lk):
                    data[k] = "boss"
            st, h, body, url = c.req(f["action"] or "/login", data=data)
            check("correct login succeeds", st == 200 and "/login" not in urllib.parse.urlparse(url).path, f"status {st} url {url} {body[:200]}")
            st, h, body, url = c.req("/admin")
            check("admin area reachable for the admin (200)", st == 200 and "/login" not in url, f"status {st} url {url}")
            lo = [f for f in forms(body) if "logout" in (f["action"] or "").lower()]
            if check("a logout form (POST) exists", lo, "no form with action containing 'logout'"):
                st, h, body, url = c.req(lo[0]["action"], data=lo[0]["fields"])
                st2, h2, b2, url2 = c.req("/admin")
                check("after logout /admin is no longer accessible", st2 in (401, 403) or "/login" in url2, f"status {st2} url {url2}")
        guest = Client(base)
        st, h, body, url = guest.req("/admin")
        check("guest cannot open /admin", st in (401, 403) or "/login" in url, f"status {st} url {url}")
    finally:
        srv.terminate()
        srv.wait(timeout=10)
        log.close()
        errors = [l for l in open(os.path.join(tmp, "server.log"), errors="replace") if re.search(r"PHP (Fatal|Parse|Warning|Notice|Deprecated)|Uncaught", l)]
        check("no PHP errors/warnings in the server log", not errors, "".join(errors[:5]).strip())
        shutil.rmtree(tmp, ignore_errors=True)
    failed = [n for n, ok in RESULTS if not ok]
    print(f"\nACCEPTANCE: {len(RESULTS) - len(failed)}/{len(RESULTS)} passed")
    sys.exit(1 if failed else 0)


if __name__ == "__main__":
    main()
