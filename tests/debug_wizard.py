#!/usr/bin/env python3
"""Debug script to trace wizard step 6 failure."""
import html.parser
import http.cookiejar
import os
import re
import shutil
import socket
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = "/mnt/Volume/devteam/forum"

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
            d[k] = "Wizard Acceptance Forum"
        elif lk in ("username", "admin_user", "admin_username"):
            d[k] = "wizboss"
        elif lk in ("email", "admin_email"):
            d[k] = "wizboss@example.org"
        elif lk in ("password", "admin_password", "password_confirm", "admin_password_confirm", "password2"):
            d[k] = "Wiz4rd-Secret!pw"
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
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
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

def main():
    t1 = tempfile.mkdtemp(prefix="moothold-wiz-debug-")
    try:
        app, srv, base, logf = start(t1)
        print(f"App: {app}")
        print(f"Base: {base}")
        print(f"Log: {logf}")
        
        c = Client(base)
        print("== fresh copy, nothing installed")
        st, h, body, url = c.req("/")
        print(f"GET / -> {st} {url}")
        
        st, h, body, url = c.req("/install/")
        print(f"GET /install/ -> {st}")
        
        tokf = os.path.join(app, "storage", "setup-token.txt")
        print(f"Token file: {tokf} exists: {os.path.exists(tokf)}")
        token = open(tokf).read().strip() if os.path.exists(tokf) else ""
        print(f"Token: {token}")
        
        f = main_form(body)
        print(f"Step 1 form fields: {list(f['fields'].keys()) if f else 'None'}")
        
        # Step 1: Token
        data = fill(f, token)
        print(f"Step 1 POST data: {data}")
        target = urllib.parse.urljoin(url, f["action"]) if f["action"] else url
        st, h, body, url = c.req(target, data=data)
        print(f"Step 1 POST -> {st} {url}")
        print(f"  Body preview: {body[:200]}")
        
        # Step 2: Environment
        f = main_form(body)
        print(f"Step 2 form fields: {list(f['fields'].keys()) if f else 'None'}")
        data = fill(f, token)
        target = urllib.parse.urljoin(url, f["action"]) if f["action"] else url
        st, h, body, url = c.req(target, data=data)
        print(f"Step 2 POST -> {st} {url}")
        
        # Step 3: Basics
        f = main_form(body)
        print(f"Step 3 form fields: {list(f['fields'].keys()) if f else 'None'}")
        data = fill(f, token)
        target = urllib.parse.urljoin(url, f["action"]) if f["action"] else url
        st, h, body, url = c.req(target, data=data)
        print(f"Step 3 POST -> {st} {url}")
        
        # Step 4: Admin
        f = main_form(body)
        print(f"Step 4 form fields: {list(f['fields'].keys()) if f else 'None'}")
        data = fill(f, token)
        target = urllib.parse.urljoin(url, f["action"]) if f["action"] else url
        st, h, body, url = c.req(target, data=data)
        print(f"Step 4 POST -> {st} {url}")
        
        # Step 5: Flavor
        f = main_form(body)
        print(f"Step 5 form fields: {list(f['fields'].keys()) if f else 'None'}")
        data = fill(f, token)
        target = urllib.parse.urljoin(url, f["action"]) if f["action"] else url
        st, h, body, url = c.req(target, data=data)
        print(f"Step 5 POST -> {st} {url}")
        print(f"  Body preview: {body[:500]}")
        
        # Step 6: Summary
        f = main_form(body)
        print(f"Step 6 form fields: {list(f['fields'].keys()) if f else 'None'}")
        if f:
            data = fill(f, token)
            print(f"Step 6 POST data: {data}")
            target = urllib.parse.urljoin(url, f["action"]) if f["action"] else url
            st, h, body, url = c.req(target, data=data)
            print(f"Step 6 POST -> {st} {url}")
            print(f"  Response headers: {dict(h)}")
            print(f"  Body preview: {body[:500]}")

            # Print redirect debug log if exists
            redirect_log = os.path.join(t1, 'app', 'storage', 'redirect_debug.log')
            if os.path.exists(redirect_log):
                with open(redirect_log) as f:
                    print("\n=== Redirect debug log ===")
                    print(f.read())

            # Check if redirect happened
            if st in (301, 302, 303, 307):
                print(f"  Redirect to: {h.get('Location', 'unknown')}")
                # Follow redirect manually
                st2, h2, body2, url2 = c.req(h.get('Location', '/admin/setup'))
                print(f"  Followed redirect -> {st2} {url2}")
                print(f"  Body preview: {body2[:500]}")
        
        # Check installed.lock
        lockf = os.path.join(app, "storage", "installed.lock")
        print(f"Installed lock exists: {os.path.exists(lockf)}")
        if os.path.exists(lockf):
            print(f"  Content: {open(lockf).read()}")
        
        # Check wizard debug log
        debug_log = os.path.join(app, "storage", "wizard_debug.log")
        if os.path.exists(debug_log):
            print("\n=== Wizard debug log ===")
            with open(debug_log, errors="replace") as f:
                print(f.read())
        else:
            print("\n=== Wizard debug log: NOT FOUND ===")
        
        # Check server log for errors
        print("\n=== Server log ===")
        with open(logf, errors="replace") as f:
            for line in f:
                if "PHP" in line or "error" in line.lower():
                    print(f"  {line.rstrip()}")
        
    finally:
        srv.terminate()
        srv.wait()
        # Keep temp dir for inspection
        print(f"\nTemp dir preserved at: {t1}")

if __name__ == "__main__":
    main()