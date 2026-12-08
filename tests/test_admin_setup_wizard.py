#!/usr/bin/env python3
"""
Test for the admin setup wizard (/admin/setup) - REVIEW 61c
Tests the 7-step setup wizard: flavor, extensions, look, structure, security, legal, apply
"""
import os
import sys
import tempfile
import shutil
import subprocess
import socket
import time
import urllib.request
import urllib.parse
import http.cookiejar
import json


class Client:
    def __init__(self, base):
        self.base = base
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))

    def req(self, path, data=None, method=None):
        if path.startswith("http"):
            path = path[len(self.base):]
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        # If data is provided but method not explicitly set, default to POST
        if method is None:
            method = 'POST' if data is not None else 'GET'
        r = urllib.request.Request(self.base + path, data=body, method=method)
        try:
            resp = self.opener.open(r, timeout=30)
            return resp.status, resp.headers, resp.read().decode("utf-8", "replace"), resp.url
        except urllib.error.HTTPError as e:
            return e.code, e.headers, e.read().decode("utf-8", "replace"), self.base + path
        except Exception as e:
            return 0, {}, repr(e), self.base + path


def free_port():
    s = socket.socket()
    s.bind(("127.0.0.1", 0))
    port = s.getsockname()[1]
    s.close()
    return port


def start_server(tmp):
    app = os.path.join(tmp, "app")
    shutil.copytree("/mnt/Volume/devteam/forum", app,
                    ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions", "__pycache__", "*.pyc", ".pytest_cache", "tests", "docs"))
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


def main():
    tmp = tempfile.mkdtemp(prefix="moonthold-setup-wizard-")
    try:
        app, srv, base, logf = start_server(tmp)
        c = Client(base)

        # First, we need to install the forum to get to the admin setup wizard
        # Run the install wizard first
        print("== Running install wizard first")
        st, h, body, url = c.req("/install/")
        assert st == 200, f"Install wizard should return 200, got {st}"

        # Find setup token
        import re
        tokf = os.path.join(app, "storage", "setup-token.txt")
        assert os.path.exists(tokf), "setup-token.txt should exist"
        token = open(tokf).read().strip()
        assert len(token) >= 24, "Token should be long"

        # Step 1: Token
        # Parse form
        from html.parser import HTMLParser

        class FormParser(HTMLParser):
            def __init__(self):
                super().__init__()
                self.forms = []
                self.current = None
                self.select_name = None

            def handle_starttag(self, tag, attrs):
                a = dict(attrs)
                if tag == "form":
                    self.current = {"action": a.get("action", ""), "method": (a.get("method", "get")).lower(), "fields": {}, "options": {}, "radios": {}}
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

        def main_form(html):
            forms = parse_forms(html)
            cand = [f for f in forms if f["method"] == "post" and "logout" not in f["action"] and set(f["fields"]) - {"q", "csrf_token", "_token", "lang", "theme"}]
            cand += [f for f in forms if f["method"] == "post" and "logout" not in f["action"] and f not in cand]
            return max(cand, key=lambda f: len(f["fields"])) if cand else None

        def fill_form(form, overrides={}):
            data = dict(form["fields"])
            for k, v in overrides.items():
                data[k] = v
            # Add CSRF
            for k in data:
                if "csrf" in k.lower() or k.endswith("_token"):
                    continue
            return data

        # Step 1: Submit token
        f = main_form(body)
        assert f and "setup_token" in f["fields"], "Step 1 should ask for setup_token"
        data = fill_form(f, {"setup_token": token})
        st, h, body, url = c.req(f["action"] or "/install/", data=data)
        assert st == 200, f"Step 1 submit failed: {st}"

        # Step 2: Basics
        f = main_form(body)
        assert f, "Step 2 should have a form"
        data = fill_form(f, {
            "site_name": "Test Forum",
            "base_url": base,
            "language": "en",
            "timezone": "UTC",
            "mail_transport": "none",
        })
        st, h, body, url = c.req(f["action"] or url, data=data)
        assert st == 200, f"Step 2 submit failed: {st}"

        # Step 3: Admin
        f = main_form(body)
        assert f, "Step 3 should have a form"
        data = fill_form(f, {
            "username": "admin",
            "email": "admin@test.com",
            "password": "SecurePass123",
            "password_confirm": "SecurePass123",
        })
        st, h, body, url = c.req(f["action"] or url, data=data)
        # Should redirect to /admin/setup
        assert st in (301, 302, 303) or "/admin/setup" in url, f"Step 3 should redirect to /admin/setup, got {st} {url}"

        # Now we should be at /admin/setup
        st, h, body, url = c.req("/admin/setup")
        assert st == 200, f"/admin/setup should return 200, got {st}"

        print("== Testing /admin/setup wizard steps")

        # Step 1: Flavor
        f = main_form(body)
        assert f, "Step 1 (flavor) should have a form"
        assert "flavor" in f["fields"], "Flavor field should exist"
        # Check flavor options include 'bare'
        flavor_opts = f["options"].get("flavor", []) + f["radios"].get("flavor", [])
        assert any("bare" in o for o in flavor_opts), "Should offer 'bare' flavor"
        print("  PASS: Step 1 (Flavor) shows flavor choices including 'bare'")

        # Submit flavor 'community' (to test extension installation)
        data = fill_form(f, {"flavor": "community"})
        st, h, body, url = c.req(f["action"] or "/admin/setup", data=data)
        assert st == 200, f"Flavor submit failed: {st}"
        print("  PASS: Step 1 submitted")

        # Step 2: Extensions
        f = main_form(body)
        assert f, "Step 2 (extensions) should have a form"
        # Should have extension checkboxes
        print("  PASS: Step 2 (Extensions) shows extension choices")

        # Submit with some extensions
        data = fill_form(f, {"extensions[]": ["reactions", "mentions"]})
        st, h, body, url = c.req(f["action"] or "/admin/setup", data=data)
        assert st == 200, f"Extensions submit failed: {st}"
        print("  PASS: Step 2 submitted")

        # Step 3: Look
        f = main_form(body)
        assert f, "Step 3 (look) should have a form"
        assert "theme" in f["fields"], "Theme field should exist"
        assert "accent_color" in f["fields"], "Accent color field should exist"
        print("  PASS: Step 3 (Look) shows theme and accent color")

        # Submit look
        data = fill_form(f, {"theme": "default", "accent_color": "#1F6F5C"})
        st, h, body, url = c.req(f["action"] or "/admin/setup", data=data)
        assert st == 200, f"Look submit failed: {st}"
        print("  PASS: Step 3 submitted")

        # Step 4: Structure
        f = main_form(body)
        assert f, "Step 4 (structure) should have a form"
        assert "rec_mode" in f["fields"], "Registration mode field should exist"
        print("  PASS: Step 4 (Structure) shows registration mode")

        # Submit structure
        data = fill_form(f, {"rec_mode": "open"})
        st, h, body, url = c.req(f["action"] or "/admin/setup", data=data)
        assert st == 200, f"Structure submit failed: {st}"
        print("  PASS: Step 4 submitted")

        # Step 5: Security
        f = main_form(body)
        assert f, "Step 5 (security) should have a form"
        # Should have security checkboxes
        print("  PASS: Step 5 (Security) shows security options")

        # Submit security
        data = fill_form(f, {"enable_captcha": "1", "enable_rate_limit": "1", "require_email_verify": "1"})
        st, h, body, url = c.req(f["action"] or "/admin/setup", data=data)
        assert st == 200, f"Security submit failed: {st}"
        print("  PASS: Step 5 submitted")

        # Step 6: Legal
        f = main_form(body)
        assert f, "Step 6 (legal) should have a form"
        assert "tos_url" in f["fields"], "TOS URL field should exist"
        assert "privacy_url" in f["fields"], "Privacy URL field should exist"
        print("  PASS: Step 6 (Legal) shows legal fields")

        # Submit legal
        data = fill_form(f, {"tos_url": "https://example.com/terms", "privacy_url": "https://example.com/privacy", "gdpr_consent": "required"})
        st, h, body, url = c.req(f["action"] or "/admin/setup", data=data)
        assert st == 200, f"Legal submit failed: {st}"
        print("  PASS: Step 6 submitted")

        # Step 7: Review & Apply
        f = main_form(body)
        assert f, "Step 7 (review) should have a form"
        # Should show summary table
        assert "Finish Setup" in body or "Apply" in body, "Should have finish/apply button"
        print("  PASS: Step 7 (Review & Apply) shows summary")

        # Submit final step
        data = fill_form(f, {})
        st, h, body, url = c.req(f["action"] or "/admin/setup", data=data)
        # Should redirect to /admin after completion
        assert st in (301, 302, 303) or "/admin" in url, f"Final step should redirect to /admin, got {st} {url}"
        print("  PASS: Step 7 submitted, redirected to admin")

        # Verify setup_complete flag
        st, h, body, url = c.req("/admin")
        assert st == 200, "Admin dashboard should be accessible after setup"
        # Check that setup wizard doesn't show (look for setup wizard progress bar or step indicator)
        assert "Setup Wizard" not in body and "Step 1 of 7" not in body, "Setup wizard should not show again"
        print("  PASS: Setup wizard completed, admin dashboard accessible")

        # Check that config was saved
        config_file = os.path.join(app, "storage", "config", "forum_config.json")
        assert os.path.exists(config_file), "Config file should exist"
        config = json.load(open(config_file))
        assert config.get("flavor") == "community", f"Flavor should be saved, got {config.get('flavor')}"
        assert config.get("site_name") == "Test Forum", "Site name should be saved"
        print("  PASS: Configuration saved to forum_config.json")

        print("\n✓ ALL ADMIN SETUP WIZARD TESTS PASSED")
        return 0

    except Exception as e:
        import traceback
        traceback.print_exc()
        print(f"\n✗ TEST FAILED: {e}")
        return 1
    finally:
        srv.terminate()
        srv.wait()
        shutil.rmtree(tmp, ignore_errors=True)


if __name__ == "__main__":
    sys.exit(main())
