"""A9 backups: create/list/download/restore/delete/schedule via the web UI, CSRF, access control, zip-slip safety."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.request, urllib.parse, tarfile, io

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def alert(b):
    m = re.search(r'class="alert[^>]*>(.*?)</div>', b, re.S)
    return m.group(1).strip() if m else 'NO ALERT'

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-bk-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "BK", "--admin-user", "boss",
                        "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
                       cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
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
        st, _, url, _ = guest.req("/admin/backups")
        check("guest GET /admin/backups -> 403/login", st == 403 or "/login" in url, str(st))
        st, body, _, _ = admin.req("/admin/backups")
        check("admin GET /admin/backups -> 200", st == 200, str(st))
        csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', body).group(1)
        check("POST create without csrf -> 403", admin.req("/admin/backups/create", data={"label": "x"}, follow=False)[0] == 403)
        st, body, _, _ = admin.req("/admin/backups/create", data={"csrf_token": csrf, "label": "t1"})
        m = re.search(r"(backup_\d{8}_\d{6}-t1\.tar\.gz)", body)
        check("create -> listed", st == 200 and m is not None, str(st) + re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", re.sub(r"(?s)<script.*?</script>", "", body)))[:700])
        name = m.group(1)
        # download
        req = urllib.request.Request(base + "/admin/backups/download", data=urllib.parse.urlencode({"csrf_token": csrf, "name": name}).encode())
        r = admin.follow.open(req, timeout=20); data = r.read()
        check("download -> gzip bytes", r.status == 200 and data[:2] == b"\x1f\x8b", str(r.status))
        names = tarfile.open(fileobj=io.BytesIO(data), mode="r:gz").getnames()
        check("zip holds data/ and app.config.json, no backups/", any(n.startswith("data/") for n in names) and "app.config.json" in names and not any("backups" in n for n in names), str(names[:6]))
        for bad in ("../../app.config.json", "x.tar.gz", "backup_../../x.tar.gz"):
            st, b, _, _ = admin.req("/admin/backups/download", data={"csrf_token": csrf, "name": bad})
            check(f"download of bad name {bad!r} refused", not b.startswith("\x1f") and st != 500)
        # restore needs the typed confirmation
        st, b, _, _ = admin.req("/admin/backups/restore", data={"csrf_token": csrf, "name": name, "confirm": "nope"})
        check("restore without matching confirm -> error", "confirm" in b.lower() and "restored" not in b.lower())
        st, b, _, _ = admin.req("/admin/backups/restore", data={"csrf_token": csrf, "name": name, "confirm": name})
        check("restore with confirm -> success + safety backup", "Restored" in b and "prerestore" in b, alert(b))
        # traversal archive
        evil = os.path.join(app, "storage", "backups", "backup_evil.tar.gz")
        with tarfile.open(evil, "w:gz") as z:
            for n in ("data/ok.txt", "../evil.txt", "data/../../evil2.txt"):
                ti = tarfile.TarInfo(n); ti.size = 3; z.addfile(ti, io.BytesIO(b"pwn"))
        st, b, _, _ = admin.req("/admin/backups/restore", data={"csrf_token": csrf, "name": "backup_evil.tar.gz", "confirm": "backup_evil.tar.gz"})
        check("traversal archive refused", "Unsafe" in b, alert(b))
        check("nothing written outside / nothing extracted", not os.path.exists(os.path.join(app, "evil.txt")) and not os.path.exists(os.path.join(app, "storage", "evil.txt")) and not os.path.exists(os.path.join(app, "storage", "data", "ok.txt")))
        # schedule
        st, b, _, _ = admin.req("/admin/backups/schedule", data={"csrf_token": csrf, "schedule": "daily"})
        check("schedule daily saved", re.search(r'<option value="daily"[^>]*selected', b) is not None)
        st, b, _, _ = admin.req("/admin/backups/schedule", data={"csrf_token": csrf, "schedule": "evil"})
        check("schedule evil rejected, stays daily", re.search(r'<option value="daily"[^>]*selected', b) is not None)
        check("daily schedule created an -auto backup", "-auto.tar.gz" in admin.req("/admin/backups")[1])
        # delete
        st, b, _, _ = admin.req("/admin/backups/delete", data={"csrf_token": csrf, "name": name})
        check("delete removes it", f'value="{name}"' not in b)
        check("delete without csrf -> 403", admin.req("/admin/backups/delete", data={"name": "backup_evil.tar.gz"}, follow=False)[0] == 403)
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
