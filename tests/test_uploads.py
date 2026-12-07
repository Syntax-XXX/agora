"""M15 uploads: avatar + composer images are re-encoded (EXIF/payload stripped), resized, validated; CSRF, auth, bombs, traversal."""
import io, json, os, re, shutil, socket, struct, subprocess, sys, tempfile, time, urllib.request, uuid, zlib

from PIL import Image

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def post_file(client, url, field, content, fname, fields):
    bd = uuid.uuid4().hex
    body = b""
    for k, v in fields.items():
        body += f'--{bd}\r\nContent-Disposition: form-data; name="{k}"\r\n\r\n{v}\r\n'.encode()
    body += f'--{bd}\r\nContent-Disposition: form-data; name="{field}"; filename="{fname}"\r\nContent-Type: application/octet-stream\r\n\r\n'.encode() + content + f"\r\n--{bd}--\r\n".encode()
    req = urllib.request.Request(url, data=body, headers={"Content-Type": f"multipart/form-data; boundary={bd}"})
    try:
        r = client.follow.open(req, timeout=30); return r.status, r.read(), r.url
    except urllib.error.HTTPError as e:
        return e.code, e.read(), url

def png(w, h, color=(200, 30, 30)):
    b = io.BytesIO(); Image.new("RGB", (w, h), color).save(b, "PNG"); return b.getvalue()

def bomb_png(w, h):
    def chunk(t, d): return struct.pack(">I", len(d)) + t + d + struct.pack(">I", zlib.crc32(t + d) & 0xffffffff)
    return b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", w, h, 8, 2, 0, 0, 0)) + chunk(b"IDAT", zlib.compress(b"\x00" * 100)) + chunk(b"IEND", b"")

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-up-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "UP", "--admin-user", "boss", "--admin-email", "boss@example.org",
                        "--admin-password-stdin", "--flavor", "bare"], cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
    assert p.returncode == 0, p.stdout + p.stderr
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-d", "upload_max_filesize=20M", "-d", "post_max_size=24M", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    for _ in range(50):
        try: socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError: time.sleep(0.1)
    try:
        admin, guest = A.Client(base), A.Client(base)
        A.login(admin, "boss", PW)
        sp = admin.req("/settings"); print("SETTINGS", sp[0], sp[1][:80].replace(chr(10)," ")); csrf = re.search(r"csrf_token\W+value=\W([0-9a-f]+)", sp[1]).group(1)
        st, _, _ = post_file(guest, base + "/settings/avatar", "avatar", png(10, 10), "a.png", {})
        check("guest avatar upload refused (401/403/redirect)", st in (401, 403), str(st))
        st, _, _ = post_file(admin, base + "/settings/avatar", "avatar", png(10, 10), "a.png", {})
        check("avatar without csrf -> 403", st == 403, str(st))
        # valid: big png with appended php payload
        payload = png(600, 400) + b"<?php system($_GET['c']); ?>"
        st, body, url = post_file(admin, base + "/settings/avatar", "avatar", payload, "x.php.png", {"csrf_token": csrf})
        check("valid avatar upload ok", "avatar=ok" in url, url)
        page = admin.req("/settings")[1]
        m = re.search(r'src="(/media/avatar-[0-9a-f]+\.[a-z]+)"', page)
        check("settings shows /media/avatar-... preview", m is not None)
        if m:
            r = urllib.request.urlopen(base + m.group(1)); data = r.read()
            im = Image.open(io.BytesIO(data))
            check("served as image, 256x256, payload gone", r.headers["Content-Type"].startswith("image/") and im.size == (256, 256) and b"<?php" not in data and b"system(" not in data, str(im.size))
        # EXIF stripped
        ex = Image.new("RGB", (300, 300), (10, 20, 30)); exif = Image.Exif(); exif[0x010E] = "SECRETGPSDATA"; b = io.BytesIO(); ex.save(b, "JPEG", exif=exif)
        check("test jpeg really has exif", b"SECRETGPSDATA" in b.getvalue())
        st, body, url = post_file(admin, base + "/settings/avatar", "avatar", b.getvalue(), "p.jpg", {"csrf_token": csrf})
        m = re.search(r'src="(/media/avatar-[0-9a-f]+\.[a-z]+)"', admin.req("/settings")[1])
        data = urllib.request.urlopen(base + m.group(1)).read() if m else b"SECRETGPSDATA"
        check("EXIF stripped from stored avatar", "avatar=ok" in url and b"SECRETGPSDATA" not in data, url)
        # invalid inputs
        for label, content, name in (("text file named .png", b"hello not an image", "evil.png"), ("php file", b"<?php echo 1;", "evil.php"), ("pixel bomb 30000x30000", bomb_png(30000, 30000), "bomb.png"), ("empty file", b"", "e.png")):
            st, body, url = post_file(admin, base + "/settings/avatar", "avatar", content, name, {"csrf_token": csrf})
            check(f"{label} refused", "avatar=error" in url or "avatar=missing" in url, f"{st} {url}")
        # composer upload
        st, body, _ = post_file(admin, base + "/upload", "file", png(3000, 1000), "big.png", {"csrf_token": csrf})
        j = json.loads(body) if st == 200 else {}
        check("/upload ok -> JSON url + markdown", st == 200 and j.get("url", "").startswith("/media/img-") and j.get("markdown", "").startswith("![image]("), f"{st} {body[:200]}")
        if j.get("url"):
            im = Image.open(io.BytesIO(urllib.request.urlopen(base + j["url"]).read()))
            check("uploaded image resized to <=1600 wide", im.size[0] == 1600 and im.size[1] == 533, str(im.size))
        st, body, _ = post_file(admin, base + "/upload", "file", b"GIF89a not really", "x.gif", {"csrf_token": csrf})
        check("/upload non-image -> 422", st == 422, f"{st} {body[:100]}")
        st, body, _ = post_file(admin, base + "/upload", "file", png(10, 10), "x.png", {})
        check("/upload without csrf -> 403", st == 403, str(st))
        st, body, _ = post_file(guest, base + "/upload", "file", png(10, 10), "x.png", {"csrf_token": csrf})
        check("/upload as guest -> 401", st == 401, str(st))
        for bad in ("/media/../app.config.json", "/media/..%2Fapp.config.json", "/media/avatar-zz.png", "/media/x.php"):
            try:
                st = urllib.request.urlopen(base + bad).status
            except urllib.error.HTTPError as e:
                st = e.code
            check(f"{bad} -> 404", st == 404, str(st))
        check("no non-image files in storage/uploads", all(re.search(r"\.(png|jpg|webp)$", f) for f in os.listdir(os.path.join(app, "storage", "uploads"))), str(os.listdir(os.path.join(app, "storage", "uploads"))))
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1200:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
