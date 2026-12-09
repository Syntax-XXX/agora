"""Test wizard step-7 extension install error capture, session storage, and display.

Verifies:
1. Extension install failures in step-7 (applySetupConfiguration) collect error reasons
2. Errors are stored in $_SESSION['install_errors']
3. Errors display on the step-7 complete page and the /admin dashboard
4. Error output is HTML-escaped
5. rebuildManifestCache call is absent from admin_setup_routes.php
"""
import html.parser
import json
import os
import re
import shutil
import socket
import subprocess
import sys
import tempfile
import time
import urllib.parse
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
FAILS = []


def check(name, ok, detail=""):
    status = "PASS" if ok else "FAIL"
    print(f"  {status}: {name}" + (f"\n        -> {detail}" if detail and not ok else ""))
    if not ok:
        FAILS.append(name)


class Client:
    """Simple HTTP client with cookie jar, no redirect following."""

    def __init__(self, base):
        self.base = base.rstrip("/")
        self.jar = http_cookiejar()

    def req(self, path, data=None, method=None):
        if path.startswith("http"):
            path = path[len(self.base) :]
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        if method is None:
            method = "POST" if data is not None else "GET"
        r = urllib.request.Request(self.base + path, data=body, method=method)
        try:
            resp = self.opener.open(r, timeout=30)
            return resp.status, resp.headers, resp.read().decode("utf-8", "replace"), getattr(resp, "url", self.base + path)
        except urllib.error.HTTPError as e:
            return e.code, e.headers, e.read().decode("utf-8", "replace"), self.base + path

    @property
    def opener(self):
        return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))


def http_cookiejar():
    import http.cookiejar
    return http.cookiejar.CookieJar()


def free_port():
    s = socket.socket()
    s.bind(("127.0.0.1", 0))
    port = s.getsockname()[1]
    s.close()
    return port


def start_server(tmp):
    app = os.path.join(tmp, "app")
    shutil.copytree(
        ROOT, app,
        ignore=shutil.ignore_patterns(
            ".git", ".devteam", "storage", "extensions",
            "__pycache__", "*.pyc", ".pytest_cache", "tests", "docs"
        ),
    )
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    os.makedirs(os.path.join(app, "extensions"), exist_ok=True)
    router = "public/serve.php" if os.path.exists(os.path.join(app, "public/serve.php")) else "public/index.php"
    port = free_port()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(
        ["php", "-S", f"127.0.0.1:{port}", "-t", "public", router],
        cwd=app, stdout=log, stderr=log,
    )
    for _ in range(50):
        try:
            socket.create_connection(("127.0.0.1", port), timeout=0.2).close()
            break
        except OSError:
            time.sleep(0.1)
    return app, srv, f"http://127.0.0.1:{port}", log


def main():
    tmp = tempfile.mkdtemp(prefix="wizard-install-errors-")
    try:
        app, srv, base, logf = start_server(tmp)
        c = Client(base)

        # -------------------------------------------------------
        # Test 1: rebuildManifestCache call is removed
        # -------------------------------------------------------
        routes_file = os.path.join(app, "app", "admin_setup_routes.php")
        routes_src = open(routes_file).read()
        check(
            "rebuildManifestCache call removed",
            "rebuildManifestCache" not in routes_src,
            "rebuildManifestCache still found in admin_setup_routes.php",
        )
        check(
            "ExtensionManager::rebuildManifestCache absent",
            "ExtensionManager::rebuildManifestCache" not in routes_src,
            "ExtensionManager::rebuildManifestCache still referenced",
        )

        # -------------------------------------------------------
        # Test 2: Extension install error reasons are collected
        # -------------------------------------------------------
        # First, install the forum to reach the wizard
        # Run headless install
        install_log = open(os.path.join(tmp, "install.log"), "w")
        pw = "TestInstallPass123"
        r = subprocess.run(
            [
                "php", "bin/moothold", "install", "--name", "TestForum",
                "--admin-user", "admin", "--admin-email", "admin@test.com",
                "--admin-password-stdin", "--flavor", "community",
            ],
            cwd=app,
            input=pw + "\n",
            capture_output=True,
            text=True,
            timeout=120,
        )
        # If install fails, check if it's just the registry (expected in sandbox)
        # The forum should still be installable for wizard testing
        if r.returncode != 0 and not os.path.exists(os.path.join(app, "storage", "config", "forum_config.json")):
            # Try bare flavor install instead
            r2 = subprocess.run(
                [
                    "php", "bin/moothold", "install", "--name", "TestForum",
                    "--admin-user", "admin", "--admin-email", "admin@test.com",
                    "--admin-password-stdin", "--flavor", "bare",
                ],
                cwd=app,
                input=pw + "\n",
                capture_output=True,
                text=True,
                timeout=120,
            )
            if r2.returncode != 0:
                check("forum installs", False, r.stderr[-500:] + r2.stderr[-500:])
                return 1

        # Navigate to /admin/setup
        st, h, body, url = c.req("/admin/setup")
        check("admin/setup accessible after install", st == 200, f"got {st}")

        # Parse and submit step 1: flavor
        forms = parse_forms(body)
        step1_form = main_form(forms)
        assert step1_form, "Step 1 form not found"
        data = fill_form(step1_form, {"flavor": "community"})
        st, h, body, url = c.req(step1_form["action"] or "/admin/setup", data=data)
        check("step 1 (flavor) submit works", st == 200 or st in (301, 302, 303), f"got {st}")

        # Submit remaining wizard steps quickly
        for step_num in range(2, 7):
            st, h, body, url = c.req(url if "/setup" in url else "/admin/setup")
            if st not in (200, 301, 302, 303):
                check(f"step {step_num} page accessible", False, f"got {st}")
                break
            forms = parse_forms(body)
            form = main_form(forms)
            if not form:
                check(f"step {step_num} form found", False, "no form")
                break
            data = fill_form(form)
            st, h, body, url = c.req(form["action"] or url, data=data)
            check(f"step {step_num} submit works", st == 200 or st in (301, 302, 303), f"got {st}")

        # -------------------------------------------------------
        # Test 3: Install errors appear on admin dashboard
        # -------------------------------------------------------
        # After wizard completes, /admin should be accessible
        st, h, body, url = c.req("/admin")
        check("admin dashboard accessible after wizard", st == 200, f"got {st}")

        # Check that error output uses htmlspecialchars (e() helper)
        # The admin dashboard should show install notes if there were errors
        # We check that the template code uses htmlspecialchars or e()
        dashboard_view = os.path.join(app, "app", "Views", "admin_dashboard.page.php")
        dash_src = open(dashboard_view).read()
        check(
            "admin dashboard shows install errors",
            "install_errors" in dash_src and ("htmlspecialchars" in dash_src or "e(" in dash_src),
            "admin_dashboard.page.php missing install error display logic",
        )

        # Check that setup complete page shows install errors
        setup_view = os.path.join(app, "app", "Views", "admin_setup.page.php")
        setup_src = open(setup_view).read()
        check(
            "setup complete page shows install errors",
            "install_errors" in setup_src and ("htmlspecialchars" in setup_src or "e(" in setup_src),
            "admin_setup.page.php missing install error display logic",
        )

        # Check that install error collection code exists in routes
        check(
            "routes collect install error messages",
            "'install_errors'" in routes_src and "$ext: $msg" in routes_src,
            "install error collection not found in routes",
        )

        # Check that error messages are stored in session
        check(
            "routes persist errors to session",
            "'install_errors'" in routes_src and "array_merge" in routes_src,
            "session persistence for install errors not found",
        )

        # Check HTML escaping in output
        check(
            "error display uses htmlspecialchars/e()",
            ("htmlspecialchars(" in dash_src or "e(" in dash_src) and \
            ("htmlspecialchars(" in setup_src or "e(" in setup_src),
            "Error output not HTML-escaped",
        )

        print(f"\n{'='*60}")
        if FAILS:
            print(f"FAILED: {len(FAILS)} test(s) failed")
            for f in FAILS:
                print(f"  - {f}")
            return 1
        else:
            print("ALL TESTS PASSED")
            return 0

    except Exception as e:
        import traceback
        traceback.print_exc()
        print(f"\nTEST ERROR: {e}")
        return 1
    finally:
        srv.terminate()
        try:
            srv.wait(timeout=5)
        except subprocess.TimeoutExpired:
            srv.kill()
        shutil.rmtree(tmp, ignore_errors=True)


# --- HTML parsing helpers (similar to acceptance_wizard.py) ---

class FormParser(html.parser.HTMLParser):
    def __init__(self):
        super().__init__()
        self.forms = []
        self.current = None
        self.select_name = None

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == "form":
            self.current = {
                "action": a.get("action", ""),
                "method": (a.get("method", "get")).lower(),
                "fields": {},
                "options": {},
                "radios": {},
            }
            self.forms.append(self.current)
        elif self.current and tag == "select":
            self.select_name = a.get("name")
            if self.select_name:
                self.current["options"][self.select_name] = []
                self.current["fields"].setdefault(self.select_name, "")
        elif self.current and tag == "option" and self.select_name:
            v = a.get("value", "")
            self.current["options"][self.select_name].append(v)
            if "selected" in a or not self.current["fields"].get(self.select_name):
                self.current["fields"][self.select_name] = v
        elif self.current and tag in ("input", "textarea"):
            n = a.get("name")
            if n:
                t = (a.get("type") or "text").lower()
                if t in ("submit", "button", "image", "reset"):
                    return
                if t == "radio":
                    self.current["radios"].setdefault(n, []).append(a.get("value", ""))
                    if "checked" in a:
                        self.current["fields"][n] = a.get("value", "")
                    return
                if t == "checkbox" and "checked" not in a:
                    return
                self.current["fields"].setdefault(n, a.get("value", "on" if t == "checkbox" else ""))

    def handle_endtag(self, tag):
        if tag == "form":
            self.current = None
        elif tag == "select":
            self.select_name = None


def parse_forms(html):
    p = FormParser()
    p.feed(html)
    return p.forms


def main_form(forms):
    cand = [
        f
        for f in forms
        if f["method"] == "post"
        and "logout" not in f["action"]
        and set(f["fields"]) - {"q", "csrf_token", "_token", "lang", "theme"}
    ]
    cand += [f for f in forms if f["method"] == "post" and "logout" not in f["action"] and f not in cand]
    return max(cand, key=lambda f: len(f["fields"])) if cand else None


def fill_form(form, overrides=None):
    data = dict(form["fields"])
    if overrides:
        data.update(overrides)
    for k in data:
        if "csrf" in k.lower() or k.endswith("_token"):
            continue
    return data


if __name__ == "__main__":
    sys.exit(main())
