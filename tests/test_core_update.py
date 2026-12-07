"""A8 core updater: applyArchive/rollback on a temp forum copy (real PHP), plus /admin/updates access + CSRF."""
import os, shutil, socket, subprocess, sys, tempfile, time, json
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok:
        fails.append(n)

def php(app, code):
    p = subprocess.run(["php", "-r", 'require "app/Services/CoreUpdater.php"; $u=new Moothold\\Services\\CoreUpdater(); ' + code],
                       cwd=app, capture_output=True, text=True, timeout=120)
    return p.stdout.strip(), p.stderr

def mkarchive(app, path, version, extra=None, root=""):
    code = ('$p=new PharData(%s); $p->addFromString(%s."VERSION",%s); $p->addFromString(%s."app/marker.txt","new");'
            % (json.dumps(path), json.dumps(root), json.dumps(version + "\n"), json.dumps(root)))
    if extra:
        code += ' try { $p->addFromString(%s,"x"); } catch (Throwable $e) {}' % json.dumps(extra)
    code += ' echo "ok";'
    return php(app, code)[0]

def sha_of(p):
    return subprocess.run(["sha256sum", p], capture_output=True, text=True).stdout.split()[0]

def apply(app, path, sha):
    o, e = php(app, 'echo json_encode($u->applyArchive(%s, %s));' % (json.dumps(path), json.dumps(sha)))
    return o or e[-300:]

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-upd-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "UP", "--admin-user", "boss",
                        "--admin-email", "boss@example.org", "--admin-password-stdin", "--flavor", "bare"],
                       cwd=app, input=PW + "\n", capture_output=True, text=True, timeout=120)
    assert p.returncode == 0, p.stdout + p.stderr
    vfile = os.path.join(app, "VERSION")
    cur = open(vfile).read().strip()
    out, _ = php(app, 'echo $u->currentVersion();')
    check("currentVersion reads VERSION", out == cur, out)

    good = os.path.join(tmp, "good.tar.gz")
    rel = os.path.join(tmp, "rel", "moothold-9.9.9")
    os.makedirs(os.path.dirname(rel))
    shutil.copytree(app, rel, ignore=shutil.ignore_patterns("storage", "extensions"))
    open(os.path.join(rel, "VERSION"), "w").write("9.9.9\n")
    open(os.path.join(rel, "app", "marker.txt"), "w").write("new")
    import tarfile
    with tarfile.open(good, "w:gz") as tf:
        tf.add(rel, arcname="moothold-9.9.9")
    sha = sha_of(good)
    mk = os.path.join(app, "app", "marker.txt")
    check("wrong sha256 refused", '"ok":false' in apply(app, good, "0" * 64))
    check("empty sha256 refused", '"ok":false' in apply(app, good, ""))
    check("untouched after refusal", not os.path.exists(mk) and open(vfile).read().strip() == cur)
    low = os.path.join(tmp, "low.tar.gz")
    mkarchive(app, low, "0.1.0")
    check("downgrade refused", '"ok":false' in apply(app, low, sha_of(low)))
    evil = os.path.join(tmp, "evil.tar.gz")
    import io
    with tarfile.open(evil, "w:gz") as tf:
        for nm, data in (("VERSION", b"9.9.9\n"), ("app/marker.txt", b"new"), ("../../evil.txt", b"x")):
            ti = tarfile.TarInfo(nm); ti.size = len(data); tf.addfile(ti, io.BytesIO(data))
    out = apply(app, evil, sha_of(evil))
    check("traversal archive refused, app intact", '"ok":false' in out and os.path.exists(os.path.join(app, "app", "Services", "CoreUpdater.php")) and not os.path.exists(os.path.join(tmp, "evil.txt"))
          and not os.path.exists(os.path.join(app, "evil.txt")), out)
    check("no maintenance lock left after refusals", not os.path.exists(os.path.join(app, "storage", "maintenance.lock")))
    out = apply(app, good, sha)
    check("good archive applied", '"ok":true' in out and "9.9.9" in out, out[:300])
    check("new files live", os.path.exists(mk) and open(mk).read() == "new" and open(vfile).read().strip() == "9.9.9")
    check("storage + registry key preserved", os.path.isdir(os.path.join(app, "storage"))
          and os.path.exists(os.path.join(app, "config", "registry.pub")))
    check("old copy kept for rollback", os.path.isdir(os.path.join(app, "storage", "update-old")))
    check("maintenance lock removed", not os.path.exists(os.path.join(app, "storage", "maintenance.lock")))
    out, _ = php(app, 'echo json_encode($u->rollback());')
    check("rollback ok", '"ok":true' in out, out)
    check("rollback restored version", open(vfile).read().strip() == cur and not os.path.exists(mk))
    out, _ = php(app, 'echo json_encode($u->rollback());')
    check("second rollback: nothing to roll back", '"ok":false' in out, out)

    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    log = open(os.path.join(tmp, "server.log"), "w")
    srv = subprocess.Popen(["php", "-S", f"127.0.0.1:{port}", "-t", "public", "public/serve.php"], cwd=app, stdout=log, stderr=log)
    base = f"http://127.0.0.1:{port}"
    for _ in range(50):
        try:
            socket.create_connection(("127.0.0.1", port), timeout=0.2).close(); break
        except OSError:
            time.sleep(0.1)
    try:
        admin, guest = A.Client(base), A.Client(base)
        st, _, url, _ = guest.req("/admin/updates")
        check("guest /admin/updates blocked", st == 403 or "/login" in url, str(st))
        A.login(admin, "boss", PW)
        st, body, _, _ = admin.req("/admin/updates")
        check("admin /admin/updates 200 with version", st == 200 and cur in body, str(st))
        st, _, _, _ = admin.req("/admin/updates/apply", data={})
        check("apply without CSRF -> 403", st == 403, str(st))
        st, _, _, _ = admin.req("/admin/updates/rollback", data={})
        check("rollback without CSRF -> 403", st == 403, str(st))
    finally:
        srv.terminate()
        log.close()
        err = open(os.path.join(tmp, "server.log")).read()
        check("no PHP errors in server log", "Fatal" not in err and "Warning" not in err, err[-300:])
        (os.environ.get("KEEP") or shutil.rmtree(tmp, ignore_errors=True))
    print("FAILED:", fails if fails else "none") if fails else print("ALL PASSED")
    sys.exit(1 if fails else 0)

main()
