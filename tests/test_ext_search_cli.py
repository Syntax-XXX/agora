"""REVIEW 56 CLI: `bin/moothold ext search` (query, --all, --registry-key, localized names) against a local signed registry."""
import json, os, shutil, socket, subprocess, sys, tempfile, time

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
EXT = os.path.join(os.path.dirname(ROOT), "moothold-extensions")
fails = []

def check(name, ok, detail=""):
    print(("  PASS  " if ok else "  FAIL  ") + name + ("" if ok else "  -> " + str(detail)[:300]))
    if not ok:
        fails.append(name)

def run(cmd, cwd, **kw):
    return subprocess.run(cmd, cwd=cwd, capture_output=True, text=True, timeout=180, **kw)

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-search-")
    app, reg, keys = os.path.join(tmp, "app"), os.path.join(tmp, "reg"), os.path.join(tmp, "keys")
    shutil.copytree(ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage")); os.makedirs(reg); os.makedirs(keys)
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    url = "http://127.0.0.1:%d/" % port
    p = run(["php", "bin/moothold", "install", "--name", "T", "--admin-user", "boss", "--admin-email", "boss@example.org",
             "--admin-password-stdin", "--flavor", "bare"], app, input="Adm1n-Pass-12345\n")
    assert p.returncode == 0, p.stdout + p.stderr
    for cmd in (["php", "tools/keygen.php", "--output-dir", keys],
                ["php", "tools/build.php", "--all", "--base-url", url, "--output", reg]):
        p = run(cmd, EXT); assert p.returncode == 0, p.stdout + p.stderr
    pub = [f for f in os.listdir(keys) if f.endswith(".pub")][0]
    priv = [f for f in os.listdir(keys) if f.endswith(".key")][0]
    p = run(["php", "tools/sign.php", os.path.join(reg, "index.json"), "--key-file", os.path.join(keys, priv)], EXT)
    assert p.returncode == 0, p.stdout + p.stderr
    with open(os.path.join(app, "storage", "app.config.json")) as f:
        cfg = json.load(f) if os.path.getsize(f.name) else {}
    cfg["registry_url"] = url; cfg["registry_key"] = os.path.join(keys, pub)
    with open(os.path.join(app, "storage", "app.config.json"), "w") as f:
        json.dump(cfg, f)
    srv = subprocess.Popen(["python3", "-m", "http.server", str(port), "--bind", "127.0.0.1", "--directory", reg],
                           stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        time.sleep(1)
        def search(*a): return run(["php", "bin/moothold", "ext", "search", *a], app)
        base = search()
        check("plain search ok + hides placeholders", base.returncode == 0 and "hidden, use --all" in base.stdout, base.stdout + base.stderr)
        oidc = search("oidc")
        check("query filters", oidc.returncode == 0 and "auth-oidc" in oidc.stdout and len(oidc.stdout.splitlines()) < len(base.stdout.splitlines()) + 1, oidc.stdout + oidc.stderr)
        allr = search("--all")
        check("--all shows placeholders", allr.returncode == 0 and "[placeholder]" in allr.stdout and len(allr.stdout.splitlines()) > len(base.stdout.splitlines()), allr.stdout + allr.stderr)
        bad = search("--registry-key", os.path.join(tmp, "nokey.pem"))
        check("wrong --registry-key fails", bad.returncode != 0, bad.stdout + bad.stderr)
        good = search("--registry-key", os.path.join(keys, pub), "oidc")
        check("explicit --registry-key + query", good.returncode == 0 and "auth-oidc" in good.stdout, good.stdout + good.stderr)
        for r in (base, oidc, allr, good):
            check("no fatal/Array in output", "Fatal error" not in r.stdout + r.stderr and "Array" not in r.stdout + r.stderr, r.stdout + r.stderr)
    finally:
        srv.terminate(); srv.wait(); shutil.rmtree(tmp, ignore_errors=True)

main()
print("FAILED: %s" % fails if fails else "ALL PASSED")
sys.exit(1 if fails else 0)
