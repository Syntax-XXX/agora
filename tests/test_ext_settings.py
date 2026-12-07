"""A7 generated extension settings form: render, save, CSRF, authz."""
import os, re, shutil, socket, subprocess, sys, tempfile, time, urllib.parse
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A
PW = "Adm1n-Pass-12345"
fails = []
def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-exts-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    ext_src = os.path.join(A.ROOT, "..", "moothold-extensions", "extensions", "moothold", "reactions")
    ext_dst = os.path.join(app, "extensions", "moothold", "reactions")
    os.makedirs(os.path.dirname(ext_dst), exist_ok=True)
    shutil.copytree(ext_src, ext_dst)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "S", "--admin-user", "boss", "--admin-email", "b@example.org",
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
        url = "/admin/extensions/settings?id=moothold/reactions"
        st, body, _, _ = admin.req(url)
        check("settings page 200", st == 200, str(st))
        check("form has a field", 's[reaction_type_' in body, body[:200])
        m = re.search(r'name="csrf_token" value="([^"]+)"', body)
        tok = m.group(1) if m else ""
        field = re.search(r'name="s\[(reaction_type_\w+)\]"', body).group(1)
        st, b, _, _ = guest.req(url)
        check("guest denied", st in (302, 303, 401, 403) or "login" in b.lower(), str(st))
        st, b, _, _ = admin.req("/admin/extensions/settings?id=../../etc", )
        check("bad id 404", st == 404, str(st))
        st, b, _, _ = admin.req("/admin/extensions/settings", data={"id": "moothold/reactions", "s[%s]" % field: "ZZTOP"})
        check("post without csrf 403", st == 403, str(st))
        st, b, _, _ = admin.req("/admin/extensions/settings", data={"id": "moothold/reactions", "csrf_token": tok, "s[%s]" % field: "ZZTOP"})
        st, body, _, _ = admin.req(url)
        check("saved value shown", "ZZTOP" in body, "")
        check("no php errors", "Fatal" not in open(os.path.join(tmp, "server.log")).read())
    finally:
        srv.terminate()
    print("FAILS:", fails)
    sys.exit(1 if fails else 0)
main()
