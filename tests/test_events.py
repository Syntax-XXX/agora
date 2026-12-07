#!/usr/bin/env python3
"""
tests/test_events.py  –  unit test for Moothold event hooks and login‑redirect validation.

Std‑lib only: urllib, http.cookiejar, subprocess, tempfile, shutil, re
"""
import unittest
import subprocess
import tempfile
import shutil
import re
import urllib.request
import urllib.parse
import os
import time
import json
import sys
from http.client import HTTPConnection
from http.cookiejar import CookieJar
from urllib.error import HTTPError

PROJECT_ROOT = os.path.realpath(os.path.join(os.path.dirname(__file__), '..'))


class TestEvents(unittest.TestCase):
    """Copy the repo, install Moothold, enable a test extension, exercise events + redirect."""

    @classmethod
    def setUpClass(cls):
        cls.tmpdir = tempfile.mkdtemp(prefix='moothold_test_')
        cls.copydir = os.path.join(cls.tmpdir, 'forum')
        shutil.copytree(
            PROJECT_ROOT,
            cls.copydir,
            ignore=lambda d, names: [n for n in names
                                     if n in ('.git', 'storage', '.devteam')],
        )
        # Install
        env = os.environ.copy()
        inst = subprocess.run(
            ['php', os.path.join(cls.copydir, 'bin', 'moothold'),
             'install', '--name', 'T', '--admin-user', 'admin',
             '--admin-email', 'a@b.c', '--admin-password-stdin', '--flavor', 'bare'],
            input='testpass12345\n', capture_output=True, text=True,
            cwd=cls.copydir, env=env)
        assert inst.returncode == 0, f"install failed: {inst.stderr}"

        # Create extension
        extdir = os.path.join(cls.copydir, 'extensions', 'test', 'events')
        os.makedirs(extdir)
        ext_json = json.dumps({
            "id": "test/events",
            "name": {"en": "Events"},
            "version": "1.0.0",
            "type": "extension",
            "bootstrap": "src/Extension.php",
        }, indent=2)
        with open(os.path.join(extdir, 'extension.json'), 'w') as f:
            f.write(ext_json)

        # Extension bootstrap – class name follows the pattern:
        #   Moothold\<vendor_name_with_underscores>\Extension\Extension
        # For vendor="test" name="events" → Moothold\test_events\Extension\Extension
        ext_php = '''<?php
namespace Moothold\\events\\Extension;

use Moothold\\Extension\\Api;
use Moothold\\Extension\\ExtensionInterface;

class Extension implements ExtensionInterface {
    public function register(Api $api): void {
        $log = __DIR__ . '/../../../../storage/events.log';
        $api->addEvent('post.created', function () use ($log) {
            file_put_contents($log, 'post.created' . PHP_EOL, FILE_APPEND);
        });
        $api->addEvent('thread.viewed', function () use ($log) {
            file_put_contents($log, 'thread.viewed' . PHP_EOL, FILE_APPEND);
        });
        $api->addEvent('user.login', function () use ($log) {
            file_put_contents($log, 'user.login' . PHP_EOL, FILE_APPEND);
        });
    }
    public function boot(): void {}
    public function onEnable(): void {}
    public function onDisable(): void {}
    public function onUninstall(): void {}
}
'''
        ext_php_path = os.path.join(extdir, 'src', 'Extension.php')
        os.makedirs(os.path.join(extdir, 'src'))
        with open(os.path.join(extdir, 'src', 'Extension.php'), 'w') as f:
            f.write(ext_php)

        # Enable
        en = subprocess.run(
            ['php', os.path.join(cls.copydir, 'bin', 'moothold'), 'ext', 'enable', 'test/events'],
            capture_output=True, text=True, cwd=cls.copydir)
        assert en.returncode == 0, f"ext enable failed: {en.stderr}"

        # Clear events log
        elog = os.path.join(cls.copydir, 'storage', 'events.log')
        try:
            open(elog, 'w').close()
        except OSError:
            pass

        # Start PHP dev server
        cls.server = subprocess.Popen(
            ['php', '-S', '127.0.0.1:8161', '-t',
             os.path.join(cls.copydir, 'public'),
             os.path.join(cls.copydir, 'public', 'serve.php')],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
            cwd=cls.copydir)
        # Wait for server to be ready
        for _ in range(30):
            try:
                c = HTTPConnection('127.0.0.1', 8161)
                c.request('GET', '/')
                r = c.getresponse()
                r.read()
                r.close()
                if r.status == 200:
                    break
            except Exception:
                pass
            time.sleep(0.2)

    @classmethod
    def tearDownClass(cls):
        cls.server.terminate()
        try:
            cls.server.wait(timeout=5)
        except Exception:
            cls.server.kill()
        shutil.rmtree(cls.tmpdir, ignore_errors=bool(not os.environ.get("KEEP")))

    _cj = CookieJar()

    def _urlopen_no_redirect(self, url):
        """urlopen that returns the response *without* following redirects."""
        cj = self.__class__._cj
        opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(cj),
            _NoRedirectHandler(),
        )
        return opener.open(url, timeout=10), cj

    def _urlopen_follow(self, url, data=None):
        """Standard urlopen that follows redirects."""
        cj = self.__class__._cj
        opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
        return opener.open(urllib.request.Request(url, data=data, method='POST' if data else 'GET'), timeout=10), cj

    def test_events_and_redirects(self):
        base = 'http://127.0.0.1:8161'
        elog = os.path.join(self.copydir, 'storage', 'events.log')

        # ── Login ──────────────────────────────────────────────────
        resp, cj = self._urlopen_no_redirect(f'{base}/login')
        body_login = resp.read().decode()
        resp.close()
        csrf_match = re.search(
            r'<input\s+type="hidden"\s+name="csrf_token"\s+value="([^"]+)"',
            body_login)
        self.assertIsNotNone(csrf_match, "no csrf_token in login page")
        csrf_token = csrf_match.group(1)

        # POST login
        login_data = urllib.parse.urlencode({
            'username': 'admin',
            'password': 'testpass12345',
            'csrf_token': csrf_token,
            'next': '/',
        }).encode()
        resp, _ = self._urlopen_follow(f'{base}/login', login_data)
        resp.read().decode()
        resp.close()

        # ── Create a thread ────────────────────────────────────────
        # GET /new for the form
        resp, _ = self._urlopen_follow(f'{base}/new')
        body_new = resp.read().decode()
        resp.close()
        csrf_new = re.search(
            r'<input\s+type="hidden"\s+name="csrf_token"\s+value="([^"]+)"',
            body_new)
        self.assertIsNotNone(csrf_new, "no csrf_token in new thread page")

        # category_id from first <option> in the select
        cat_match = re.search(
            r'<option\s+value="([^"]+)"[^>]*>\s*[^<]*</option>', body_new)
        cat_id = cat_match.group(1) if cat_match else '1'

        # POST /new
        new_data = urllib.parse.urlencode({
            'csrf_token': csrf_new.group(1),
            'title': 'Test Thread',
            'content': 'Test content.',
            'category_id': cat_id,
        }).encode()
        resp, _ = self._urlopen_follow(f'{base}/new', new_data)
        final_url = resp.geturl()
        resp.read().decode()
        resp.close()
        m = re.search(r'/t/(\d+)', final_url)
        self.assertIsNotNone(m, 'thread not created, ended at ' + final_url)
        thread_id = m.group(1)

        # ── View thread ────────────────────────────────────────────
        resp, _ = self._urlopen_follow(f'{base}/t/{thread_id}')
        resp.read().decode()
        resp.close()

        # ── Check events log ───────────────────────────────────────
        self.assertTrue(os.path.exists(elog), "events.log does not exist")
        log_content = open(elog).read()
        self.assertIn('post.created\n', log_content, f"post.created not found in: {log_content}")
        self.assertIn('thread.viewed\n', log_content, f"thread.viewed not found in: {log_content}")
        self.assertIn('user.login\n', log_content, f"user.login not found in: {log_content}")

        # ── Login redirect tests (fresh session per case, no auto-redirect) ─
        def login_location(nxt):
            jar = CookieJar()
            op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), _NoRedirectHandler())
            page = op.open(f'{base}/login', timeout=10).read().decode()
            tok = re.search(r'name="csrf_token"\s+value="([^"]+)"', page).group(1)
            data = urllib.parse.urlencode({'username': 'admin', 'password': 'testpass12345',
                                           'csrf_token': tok, 'next': nxt}).encode()
            try:
                r = op.open(urllib.request.Request(f'{base}/login', data=data, method='POST'), timeout=10)
                return r.headers.get('Location', '') or ('STATUS %s' % r.status)
            except urllib.error.HTTPError as e:
                return e.headers.get('Location', '')

        loc = login_location('/new'); self.assertTrue(loc.endswith('/new'), 'next=/new must redirect to /new, got %r' % loc)
        self.assertEqual(login_location('//evil.example'), '/')
        self.assertEqual(login_location('https://evil.example'), '/')
        self.assertEqual(login_location('/\\evil.example'), '/')



class _NoRedirectHandler(urllib.request.HTTPRedirectHandler):
    """Redirect handler that returns None so the request is NOT redirected."""
    def redirect_request(self, http_req, http_code, http_msg, headers, newurl):
        return None

    def http_error_302(self, http_req, http_code, http_msg, headers, fp):
        return None

    http_error_301 = http_error_302
    http_error_303 = http_error_302
    http_error_307 = http_error_302


if __name__ == '__main__':
    unittest.main()
