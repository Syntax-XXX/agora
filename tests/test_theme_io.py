"""A1 theme export/import: round trip, CSRF, validation (bad colour, evil CSS, wrong file, oversized), access control."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.request, uuid

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def alert(b):
    m = re.search(r'class="alert[^>]*>(.*?)</div>', b, re.S)
    return m.group(1).strip() if m else "NO ALERT"

def upload(client, url, csrf, content, name="theme.json"):
    bd = uuid.uuid4().hex
    body = (f'--{bd}\r\nContent-Disposition: form-data; name="csrf_token"\r\n\r\n{csrf}\r\n'
            f'--{bd}\r\nContent-Disposition: form-data; name="theme"; filename="{name}"\r\nContent-Type: application/json\r\n\r\n').encode() + content + f"\r\n--{bd}--\r\n".encode()
    req = urllib.request.Request(url, data=body, headers={"Content-Type": f"multipart/form-data; boundary={bd}"})
    try:
        r = client.follow.open(req, timeout=20); return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode("utf-8", "replace")

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-tio-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "TIO", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        admin, guest = A.Client(base), A.Client(base)
        A.login(admin, "boss", PW)
        check("guest export -> 403/login", (lambda r: r[0] == 403 or "/login" in r[2])(guest.req("/admin/appearance/export")))
        st, body, _, _ = admin.req("/admin/appearance")
        csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', body).group(1)
        check("appearance page has import form", 'action="/admin/appearance/import"' in body)
        st, exp, _, _ = admin.req("/admin/appearance/export")
        d = json.loads(exp)
        check("export is JSON with moothold_theme=1 and accent", d.get("moothold_theme") == 1 and "accent" in d.get("appearance", {}))
        # import a changed theme
        d["appearance"]["accent"] = "#AA3300"; d["appearance"]["footer_text"] = "Hello <b>x</b>"; d["appearance"]["evil_key"] = "zzz"
        st, b = upload(admin, base + "/admin/appearance/import", csrf, json.dumps(d).encode())
        check("import OK message", "imported" in alert(b).lower(), alert(b))
        cfg = json.load(open(os.path.join(app, "storage", "app.config.json")))["appearance"]
        check("accent saved, tags stripped, unknown key dropped", cfg["accent"] == "#AA3300" and "<" not in cfg["footer_text"] and "evil_key" not in cfg, str(cfg))
        before = json.dumps(cfg, sort_keys=True)
        def refused(label, content, name="theme.json"):
            st, b = upload(admin, base + "/admin/appearance/import", csrf, content, name)
            now = json.dumps(json.load(open(os.path.join(app, "storage", "app.config.json")))["appearance"], sort_keys=True)
            check(label, now == before and "imported" not in alert(b).lower(), alert(b))
        bad = json.loads(exp); bad["appearance"]["accent"] = "red"
        refused("bad colour refused", json.dumps(bad).encode())
        bad = json.loads(exp); bad["appearance"]["custom_css"] = "body{background:url(https://evil.example/x.png)}"
        refused("external url() in CSS refused", json.dumps(bad).encode())
        bad = json.loads(exp); bad["appearance"]["custom_css"] = "@import 'x';"
        refused("@import refused", json.dumps(bad).encode())
        refused("not a theme file refused", b'{"hello": 1}')
        refused("garbage refused", b"not json at all")
        refused("oversized (>50000 bytes) refused", json.dumps({"moothold_theme": 1, "appearance": {"footer_text": "x" * 60000}}).encode())
        st, b = upload(admin, base + "/admin/appearance/import", "wrongtoken", exp.encode())
        check("import without valid csrf -> 403", st == 403, str(st))
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
