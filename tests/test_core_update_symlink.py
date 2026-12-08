"""CoreUpdater must refuse tar entries of type symlink/hardlink (rawNamesSafe)."""
import io, os, shutil, subprocess, sys, tarfile, tempfile, json
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

fails = []
def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def php(app, code):
    p = subprocess.run(["php", "-r", 'require "app/Services/CoreUpdater.php"; $u=new Moothold\\Services\\CoreUpdater(); ' + code],
                       cwd=app, capture_output=True, text=True, timeout=120)
    return p.stdout.strip() or p.stderr[-300:]

def build(path, kind):
    with tarfile.open(path, "w:gz") as tf:
        for name, data in (("VERSION", b"9.9.9\n"), ("app/marker.txt", b"new")):
            ti = tarfile.TarInfo(name); ti.size = len(data); tf.addfile(ti, io.BytesIO(data))
        if kind:
            ti = tarfile.TarInfo("app/evil-link"); ti.type = kind; ti.linkname = "/etc/passwd" if kind == tarfile.SYMTYPE else "VERSION"
            tf.addfile(ti)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-lnk-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    cur = open(os.path.join(app, "VERSION")).read().strip()
    for label, kind in (("symlink", tarfile.SYMTYPE), ("hardlink", tarfile.LNKTYPE)):
        p = os.path.join(tmp, label + ".tar.gz"); build(p, kind)
        sha = subprocess.run(["sha256sum", p], capture_output=True, text=True).stdout.split()[0]
        out = php(app, 'echo json_encode($u->applyArchive(%s, %s));' % (json.dumps(p), json.dumps(sha)))
        check(label + " entry refused", '"ok":false' in out, out)
        check(label + ": app untouched", open(os.path.join(app, "VERSION")).read().strip() == cur and not os.path.exists(os.path.join(app, "app", "marker.txt")))
    p = os.path.join(tmp, "ok.tar.gz"); build(p, None)
    sha = subprocess.run(["sha256sum", p], capture_output=True, text=True).stdout.split()[0]
    out = php(app, 'echo json_encode($u->applyArchive(%s, %s));' % (json.dumps(p), json.dumps(sha)))
    check("control archive without links applies", '"ok":true' in out, out[:300])
    shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else "FAILED: " + ", ".join(fails))
    sys.exit(1 if fails else 0)

main()
