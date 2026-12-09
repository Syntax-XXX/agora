#!/usr/bin/env python3
"""Supervisor acceptance test part 3: the platform (FORUM_SPEC.md 2.2, 3.3, 3.4, 4.1 and contract C7).
DO NOT EDIT - owned by the supervisor, hash-checked. Run:  python3 tests/acceptance/acceptance_platform.py

1. Registry: in a temp copy of ../moothold-extensions generate a test key pair, build all packages + index.json,
   sign the index, serve it over HTTP.
2. Headless install of the core with --flavor community from that registry: the flavor's extensions are
   downloaded, verified, unpacked and enabled; the forum still works.
3. Trust: a tampered zip and a tampered index are refused.
4. OIDC: moothold/auth-oidc against a mock OpenID provider (RS256, PKCE): a real login works and creates the
   account; wrong audience, expired token, wrong nonce, bad signature, alg=none, tampered state and a forged
   callback are all rejected; the local admin can still log in.
"""
import base64, hashlib, http.server, json, os, re, shutil, socket, subprocess, sys, tempfile, threading, time
import urllib.error, urllib.parse

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from acceptance_forum import Client, check, login, submit, RESULTS  # noqa: E402  (shared helpers, also supervisor-owned)

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
EXT_REPO = os.environ.get("MOOTHOLD_EXTENSIONS", os.path.join(os.path.dirname(ROOT), "moothold-extensions"))
PW_ADMIN = "Sup3r-Secret!pw"
FLAVOR_MIN = ["moothold/reactions", "moothold/mentions"]  # Community flavor (spec 2.2); polls = priority 2, re-add when real (after Beta 1)


def free_port():
    s = socket.socket(); s.bind(("127.0.0.1", 0)); p = s.getsockname()[1]; s.close(); return p


def run(cmd, cwd, inp=None, timeout=300):
    p = subprocess.run(cmd, cwd=cwd, input=inp, capture_output=True, text=True, timeout=timeout)
    return p.returncode, (p.stdout + p.stderr)


def serve_dir(path):
    port = free_port()
    handler = lambda *a, **k: http.server.SimpleHTTPRequestHandler(*a, directory=path, **k)
    http.server.SimpleHTTPRequestHandler.log_message = lambda *a: None
    srv = http.server.ThreadingHTTPServer(("127.0.0.1", port), handler)
    threading.Thread(target=srv.serve_forever, daemon=True).start()
    return srv, f"http://127.0.0.1:{port}"


def b64u(b):
    return base64.urlsafe_b64encode(b).rstrip(b"=").decode()


# ---------------------------------------------------------------- mock OpenID provider (RS256 via openssl CLI)
class MockOP:
    def __init__(self, tmp):
        self.key = os.path.join(tmp, "op.pem"); self.badkey = os.path.join(tmp, "bad.pem")
        for k in (self.key, self.badkey):
            subprocess.run(["openssl", "genrsa", "-out", k, "2048"], capture_output=True, check=True)
        mod = subprocess.run(["openssl", "rsa", "-in", self.key, "-noout", "-modulus"], capture_output=True, text=True).stdout
        n = bytes.fromhex(mod.strip().split("=", 1)[1])
        self.jwk = {"kty": "RSA", "kid": "k1", "use": "sig", "alg": "RS256", "n": b64u(n), "e": b64u((65537).to_bytes(3, "big"))}
        self.mode = "ok"; self.codes = {}; self.client_id = "moothold-test"; self.client_secret = "s3cret-for-tests"
        self.port = free_port(); self.issuer = f"http://127.0.0.1:{self.port}"
        op = self

        class H(http.server.BaseHTTPRequestHandler):
            def log_message(self, *a):
                pass

            def send(self, code, obj=None, headers=None):
                body = json.dumps(obj).encode() if obj is not None else b""
                self.send_response(code)
                for k, v in (headers or {}).items():
                    self.send_header(k, v)
                self.send_header("Content-Type", "application/json"); self.send_header("Content-Length", str(len(body)))
                self.end_headers(); self.wfile.write(body)

            def do_GET(self):
                u = urllib.parse.urlparse(self.path); q = dict(urllib.parse.parse_qsl(u.query))
                if u.path == "/.well-known/openid-configuration":
                    return self.send(200, {"issuer": op.issuer, "authorization_endpoint": op.issuer + "/authorize",
                                           "token_endpoint": op.issuer + "/token", "jwks_uri": op.issuer + "/jwks",
                                           "userinfo_endpoint": op.issuer + "/userinfo",
                                           "response_types_supported": ["code"], "subject_types_supported": ["public"],
                                           "id_token_signing_alg_values_supported": ["RS256"],
                                           "code_challenge_methods_supported": ["S256"]})
                if u.path == "/jwks":
                    return self.send(200, {"keys": [op.jwk]})
                if u.path == "/userinfo":
                    return self.send(200, op.claims_base())
                if u.path == "/authorize":
                    op.last_authorize = q
                    code = b64u(os.urandom(18)); op.codes[code] = q
                    loc = q.get("redirect_uri", "") + ("&" if "?" in q.get("redirect_uri", "") else "?") + \
                        urllib.parse.urlencode({"code": code, "state": q.get("state", "")})
                    return self.send(302, None, {"Location": loc})
                self.send(404, {"error": "not_found"})

            def do_POST(self):
                ln = int(self.headers.get("Content-Length") or 0)
                f = dict(urllib.parse.parse_qsl(self.rfile.read(ln).decode()))
                if urllib.parse.urlparse(self.path).path != "/token":
                    return self.send(404, {"error": "not_found"})
                auth = self.headers.get("Authorization", "")
                cid, csec = f.get("client_id"), f.get("client_secret")
                if auth.startswith("Basic "):
                    cid, _, csec = base64.b64decode(auth[6:]).decode().partition(":")
                    cid, csec = urllib.parse.unquote(cid), urllib.parse.unquote(csec)
                if cid != op.client_id or csec != op.client_secret:
                    return self.send(401, {"error": "invalid_client"})
                q = op.codes.pop(f.get("code", ""), None)
                if not q or f.get("grant_type") != "authorization_code" or f.get("redirect_uri") != q.get("redirect_uri"):
                    return self.send(400, {"error": "invalid_grant"})
                ver = f.get("code_verifier", "")
                if q.get("code_challenge_method") != "S256" or b64u(hashlib.sha256(ver.encode()).digest()) != q.get("code_challenge"):
                    return self.send(400, {"error": "invalid_grant", "error_description": "PKCE failed"})
                return self.send(200, {"access_token": "at-" + b64u(os.urandom(12)), "token_type": "Bearer",
                                       "expires_in": 300, "id_token": op.id_token(q.get("nonce", ""))})

        self.srv = http.server.ThreadingHTTPServer(("127.0.0.1", self.port), H)
        threading.Thread(target=self.srv.serve_forever, daemon=True).start()

    def claims_base(self):
        if self.mode in ("takeover", "takeover_verified"):
            # another IdP identity that claims the local admin's email address (REVIEW 34)
            return {"sub": "attacker-sub-999", "preferred_username": "mallory", "name": "Mallory",
                    "email": "boss@example.org", "email_verified": self.mode == "takeover_verified"}
        return {"sub": "oidc-sub-123", "preferred_username": "olivia", "name": "Olivia Oidc",
                "email": "olivia@example.org", "email_verified": True}

    def id_token(self, nonce):
        now = int(time.time()); m = self.mode
        claims = dict(self.claims_base(), iss=self.issuer, aud="someone-else" if m == "aud" else self.client_id,
                      iat=now - (7200 if m == "expired" else 0), exp=now - 3600 if m == "expired" else now + 300,
                      nonce="wrong-nonce" if m == "nonce" else nonce)
        header = {"alg": "none" if m == "none" else "RS256", "typ": "JWT", "kid": "k1"}
        si = b64u(json.dumps(header).encode()) + "." + b64u(json.dumps(claims).encode())
        if m == "none":
            return si + "."
        key = self.badkey if m == "sig" else self.key
        sig = subprocess.run(["openssl", "dgst", "-sha256", "-sign", key], input=si.encode(), capture_output=True).stdout
        return si + "." + b64u(sig)


def location(client, url):
    """GET without following redirects; returns (status, Location header or None)."""
    try:
        r = client.nofollow.open(url, timeout=20)
        return r.status, None
    except urllib.error.HTTPError as e:
        return e.code, e.headers.get("Location")
    except Exception as e:
        return 0, None


def logged_in_as(client, name):
    st, body, _, _ = client.req("/")
    return st == 200 and name in body and re.search(r"logout", body, re.I) is not None


def is_admin(client):
    """True when this session can open the admin dashboard (not redirected to a login form)."""
    st, body, url, _ = client.req("/admin")
    return st == 200 and "/login" not in url and not re.search(r'name=["\']password["\']', body)


def oidc_attempt(base, op, mode, tamper_state=False):
    """Plays the browser: start at the forum, follow to the OP, back to the callback. Returns (client, detail)."""
    op.mode = mode; c = Client(base)
    st, loc = location(c, base + "/auth/oidc/test")
    if not loc:
        return c, f"GET /auth/oidc/test gave {st}, expected a redirect to the provider"
    q = dict(urllib.parse.parse_qsl(urllib.parse.urlparse(loc).query))
    st2, _, _, _ = c.req(loc, follow=False)
    if not op.codes and st2 != 302:
        return c, f"provider authorize failed ({st2})"
    code = list(op.codes.keys())[-1] if op.codes else ""
    state = q.get("state", "")
    if tamper_state:
        state = state[:-2] + ("aa" if not state.endswith("aa") else "bb")
    cb = q.get("redirect_uri", base + "/auth/oidc/test/callback")
    st3, body3, url3, _ = c.req(cb + ("&" if "?" in cb else "?") + urllib.parse.urlencode({"code": code, "state": state}))
    text = re.sub(r"<[^>]+>|\s+", " ", body3)[:160]
    return c, f"callback -> {st3} {url3}: {text}"


def web_flavor(tmp, regurl, pub):
    """REVIEW 64 (owner flow): web /install, then the setup wizard /admin/setup with flavor 'community' must really
    install the flavor's extensions from the (signed) registry, like the headless install --flavor does."""
    print("== web setup wizard /admin/setup applies the community flavor from the registry")
    sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
    import acceptance_wizard as W
    os.environ["MOOTHOLD_REGISTRY_URL"] = regurl
    wt = os.path.join(tmp, "web"); os.makedirs(wt)
    app, srv, base, logf = W.start(wt)
    try:
        shutil.copy(pub, os.path.join(app, "config", "registry.pub"))
        c = W.Client(base)
        st, h, body, url = c.req("/install/")
        tokf = os.path.join(app, "storage", "setup-token.txt")
        token = open(tokf).read().strip() if os.path.exists(tokf) else ""
        for _ in range(10):
            f = W.main_form(body)
            if f is None or "/install" not in url:
                break
            st, h, body, url = c.req(f["action"] or url, data=W.fill(f, token))
        st, h, body, url = c.req("/admin/setup")
        reached = check("after /install the admin reaches /admin/setup", st == 200 and "/admin/setup" in url, f"status {st} url {url}")
        chose = False
        for _ in range(12):
            if not reached:
                break
            f = W.main_form(body)
            if f is None or "/admin/setup" not in url:
                break
            d = W.fill(f, token)
            if "flavor" in d or "flavor" in f["radios"]:
                d["flavor"] = next((o for o in f["options"].get("flavor", []) + f["radios"].get("flavor", []) if "community" in o), "community")
                chose = True
            m = re.search(r'<input[^>]*type="checkbox"[^>]*name="(extensions\[[^"]*\])"[^>]*value="(moothold/reactions)"', body) \
                or re.search(r'<input[^>]*name="(extensions\[[^"]*\])"[^>]*type="checkbox"[^>]*value="(moothold/reactions)"', body)
            if m:  # REVIEW 65: submit the pre-checked extension checkbox like a browser does
                d[m.group(1)] = m.group(2)
            st, h, body, url = c.req(f["action"] or url, data=d)
        check("setup wizard offered and took flavor 'community'", chose, f"url {url}")
        cfg = {}
        for cf in ("storage/config/forum_config.json", "storage/app.config.json"):
            try:
                cfg.update(json.load(open(os.path.join(app, cf))))
            except Exception:
                pass
        en = cfg.get("enabled_extensions", [])
        check("/admin/setup stores real extension ids (vendor/name), not list indexes like 0,1,2 (REVIEW 65)",
              isinstance(en, list) and all(isinstance(x, str) and "/" in x for x in en), str(en)[:200])
        try:
            srvlog = open(logf, errors="replace").read() if isinstance(logf, str) else ""
        except Exception:
            srvlog = ""
        check("setup wizard logs no install failures or undefined methods (REVIEW 65)",
              not re.search(r"failed to install extension|undefined method|Fatal", srvlog), "\n".join(l for l in srvlog.splitlines() if re.search(r"failed|undefined|Fatal", l))[:300])
        for i in FLAVOR_MIN:
            check(f"/admin/setup with flavor community installed {i} (extension.json on disk)",
                  os.path.exists(os.path.join(app, "extensions", i, "extension.json")),
                  str(sorted(os.listdir(os.path.join(app, "extensions"))))[:300])
    finally:
        srv.terminate(); srv.wait()
        os.environ.pop("MOOTHOLD_REGISTRY_URL", None)


def main():
    if not os.path.isdir(EXT_REPO):
        check("extensions repository exists next to the core", False, EXT_REPO); sys.exit(1)
    tmp = tempfile.mkdtemp(prefix="moothold-accept3-")
    print("== install.sh points at the official registry (REVIEW 66)")
    inst = open(os.path.join(ROOT, "install.sh"), errors="replace").read() if os.path.exists(os.path.join(ROOT, "install.sh")) else ""
    m = re.search(r'^REGISTRY_URL="([^"]*)"', inst, re.M)
    official = "https://syntax-xxx.github.io/moothold-extensions"
    check("install.sh default REGISTRY_URL is the published GitHub Pages registry (REVIEW 66)",
          m and official.lower() in m.group(1).lower() and "raw.githubusercontent" not in m.group(1), m.group(0) if m else "no REGISTRY_URL= line")
    print("== registry")
    ext = os.path.join(tmp, "ext"); shutil.copytree(EXT_REPO, ext, ignore=shutil.ignore_patterns(".git", "dist", "keys"))
    keys = os.path.join(tmp, "keys"); dist = os.path.join(tmp, "dist")
    rc, out = run(["php", "tools/keygen.php", "--output-dir", keys], ext)
    pub, sec = os.path.join(keys, "registry.pub"), os.path.join(keys, "registry.key")
    check("tools/keygen.php writes registry.pub + registry.key", rc == 0 and os.path.exists(pub) and os.path.exists(sec), out)
    os.makedirs(dist, exist_ok=True)
    regsrv, regurl = serve_dir(dist)
    rc, out = run(["php", "tools/build.php", "--all", "--base-url", regurl, "--output", dist], ext)
    idx_path = os.path.join(dist, "index.json"); index = {}
    try:
        index = json.load(open(idx_path))
    except Exception as e:
        out += f" / index.json: {e}"
    pk = {p.get("id"): p for p in index.get("packages", [])} if isinstance(index.get("packages"), list) else index.get("packages", {})
    check("tools/build.php --all writes index.json with every package incl. flavors",
          rc == 0 and all(i in pk for i in FLAVOR_MIN + ["moothold/auth-oidc", "moothold/flavor-community"]), out[-400:])
    zips_ok, bad = True, []
    for pid, p in (pk or {}).items():
        v = p.get("versions", [p])[-1] if isinstance(p.get("versions"), list) else p
        url, sha = v.get("download_url") or v.get("url"), v.get("sha256")
        local = os.path.join(dist, urllib.parse.urlparse(url or "").path.lstrip("/")) if url else ""
        if not (sha and local and os.path.exists(local) and hashlib.sha256(open(local, "rb").read()).hexdigest() == sha):
            zips_ok = False; bad.append(pid)
    check("every package in index.json has a zip whose sha256 matches", zips_ok and pk, f"bad: {bad[:6]}")
    rc, out = run(["php", "tools/sign.php", idx_path, "--key-file", sec], ext)
    check("tools/sign.php signs index.json -> index.json.sig", rc == 0 and os.path.exists(idx_path + ".sig"), out)

    print("== install community flavor from the signed registry")
    app = os.path.join(tmp, "app")
    shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True); os.makedirs(os.path.join(app, "extensions"), exist_ok=True)
    rc, out = run(["php", "bin/moothold", "install", "--name", "Platform Test", "--admin-user", "boss", "--admin-email",
                   "boss@example.org", "--admin-password-stdin", "--flavor", "community", "--registry",
                   regurl + "/index.json", "--registry-key", pub], app, PW_ADMIN + "\n")
    check("headless install --flavor community --registry URL --registry-key FILE succeeds", rc == 0, out[-400:])
    rc, lst = run(["php", "bin/moothold", "ext", "list"], app)
    for i in FLAVOR_MIN:
        check(f"{i} is installed (extension.json on disk) and enabled",
              os.path.exists(os.path.join(app, "extensions", i, "extension.json")) and re.search(re.escape(i) + r".*enabled", lst, re.I), lst[-300:])

    print("== trust")
    rc, out = run(["php", "bin/moothold", "ext", "install", "moothold/auth-oidc", "--registry", regurl + "/index.json", "--registry-key", pub], app)
    good = rc == 0 and os.path.exists(os.path.join(app, "extensions/moothold/auth-oidc/extension.json"))
    check("ext install moothold/auth-oidc from the good registry works", good, out[-300:])
    bad_dist = os.path.join(tmp, "dist-bad"); shutil.copytree(dist, bad_dist)
    badsrv, badurl = serve_dir(bad_dist)
    p = pk.get("moothold/tags", {}); v = p.get("versions", [p])[-1] if isinstance(p.get("versions"), list) else p
    zpath = os.path.join(bad_dist, urllib.parse.urlparse(v.get("download_url") or v.get("url") or "x").path.lstrip("/"))
    if os.path.isfile(zpath):
        open(zpath, "ab").write(b"tampered")
    rc, out = run(["php", "bin/moothold", "ext", "install", "moothold/tags", "--registry", badurl + "/index.json", "--registry-key", pub], app)
    check("a zip whose sha256 does not match is refused (and the good path works)",
          good and os.path.isfile(zpath) and rc != 0 and not os.path.exists(os.path.join(app, "extensions/moothold/tags")), out[-300:])
    bip = os.path.join(bad_dist, "index.json")
    if os.path.isfile(bip):
        bi = json.load(open(bip)); bi["tampered"] = True; json.dump(bi, open(bip, "w"))
    rc, out = run(["php", "bin/moothold", "ext", "install", "moothold/solved", "--registry", badurl + "/index.json", "--registry-key", pub], app)
    check("an index.json that does not match its signature is refused (and the good path works)",
          good and os.path.isfile(bip) and rc != 0 and not os.path.exists(os.path.join(app, "extensions/moothold/solved")), out[-300:])

    print("== OIDC against a mock provider")
    op = MockOP(tmp)
    port = free_port(); base = f"http://127.0.0.1:{port}"
    rc, out = run(["php", "bin/moothold", "oidc", "add", "--slug", "test", "--issuer", op.issuer, "--client-id", op.client_id,
                   "--client-secret", op.client_secret, "--auto-create"], app)
    check("bin/moothold oidc add configures a provider",
          rc == 0 and not re.search(r"usage|unknown|not found|invalid command", out, re.I), out[-300:])
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
    for _ in range(50):
        try:
            socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError:
            time.sleep(0.1)
    try:
        st, body, _, _ = Client(base).req("/")
        check("forum home works with the community flavor enabled", st == 200, f"status {st}")
        st, body, _, _ = Client(base).req("/login")
        check("login page offers the SSO button (/auth/oidc/test)", "/auth/oidc/test" in body)
        c, d = oidc_attempt(base, op, "ok")
        q = getattr(op, "last_authorize", {})
        check("authorize request uses code flow + PKCE S256 + state + nonce",
              q.get("response_type") == "code" and q.get("code_challenge_method") == "S256" and q.get("state") and q.get("nonce")
              and "openid" in q.get("scope", ""), json.dumps(q)[:300])
        ok_login = check("valid OIDC login signs the user in (account auto-created)", logged_in_as(c, "olivia"), d)
        c, d = oidc_attempt(base, op, "ok")
        check("second OIDC login reuses the same account", logged_in_as(c, "olivia") and "olivia2" not in c.req("/")[1], d)
        for mode, label in (("aud", "wrong audience"), ("expired", "expired token"), ("nonce", "wrong nonce"),
                            ("sig", "bad signature"), ("none", "alg=none")):
            c, d = oidc_attempt(base, op, mode)
            check(f"OIDC rejects {label} (while a valid login works)", ok_login and not logged_in_as(c, "olivia"), d)
        c, d = oidc_attempt(base, op, "ok", tamper_state=True)
        check("OIDC rejects a tampered state (while a valid login works)", ok_login and not logged_in_as(c, "olivia"), d)
        c = Client(base); c.req("/auth/oidc/test/callback?code=forged&state=forged")
        check("a forged callback (no flow started) does not log anyone in (while a valid login works)",
              ok_login and not logged_in_as(c, "olivia"))
        a = Client(base); (st, body, url, _), err = login(a, "boss", PW_ADMIN)
        admin_ok = check("local admin login still works", logged_in_as(a, "boss") and is_admin(a), err)
        for mode, label in (("takeover", "an unverified"), ("takeover_verified", "a verified")):
            c, d = oidc_attempt(base, op, mode)
            check(f"an OIDC login with {label} email equal to the admin's does not sign in as the admin "
                  "(account takeover, REVIEW 34)", admin_ok and not logged_in_as(c, "boss") and not is_admin(c), d)
        # REVIEW 65: with the community flavor a real thread must show its author, a reaction bar and linked @mentions
        a = Client(base); login(a, "boss", PW_ADMIN)
        res, err = submit(a, "/new", r"title", [(r"title", "Flavor thread check"), (r"body|content|message|text", "Hallo @boss, Test.")])
        tb = res[1] if res else ""
        post = re.search(r'(?s)<article[^>]*class="[^"]*post.*?</article>', tb)
        pb = post.group(0) if post else tb
        check("thread page shows the post author's name (not 'Anonymous') (REVIEW 65)",
              res and "boss" in re.sub(r"Hallo @boss", "", pb) and "Anonymous" not in tb, err or pb[:300])
        check("thread page renders the reactions bar when moothold/reactions is enabled (REVIEW 65)",
              re.search(r'class="[^"]*reaction', tb) and "reactions.js" in tb, err or "no reaction bar / reactions.js")
        check("an @mention in a post links to the user's profile when moothold/mentions is enabled (REVIEW 65)",
              re.search(r'<a [^>]*href="[^"]*/u/boss[^"]*"[^>]*>\s*@boss\s*</a>', tb), err or "no <a href=/u/boss>@boss</a>")
        check("thread page has no malformed attributes (mixed quotes like alt=\"...') (REVIEW 65)",
              not re.search(r'alt="[^"<>]*\'\s', tb), "alt=\"...' found")
    finally:
        srv.terminate(); log.close()
    errs = [l for l in open(os.path.join(tmp, "server.log"), errors="replace") if re.search(r"PHP (Fatal|Warning|Parse|Notice)|Uncaught", l)]
    check("no PHP errors/warnings in the server log", not errs, "".join(errs[:3]))
    web_flavor(tmp, regurl, pub)
    passed = sum(1 for _, ok in RESULTS if ok)
    print(f"ACCEPTANCE-PLATFORM: {passed}/{len(RESULTS)} passed")
    shutil.rmtree(tmp, ignore_errors=True)
    sys.exit(0 if passed == len(RESULTS) else 1)


if __name__ == "__main__":
    main()
