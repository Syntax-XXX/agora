"""Moothold\\Core\\VersionConstraint: satisfies() and check() against the running code (php -r)."""
import os, subprocess, sys, json
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A
APP = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
fails = []
def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)
def php(code):
    p = subprocess.run(["php", "-r", 'require "app/Core/VersionConstraint.php"; use Moothold\\Core\\VersionConstraint as V; ' + code],
                       cwd=APP, capture_output=True, text=True, timeout=60)
    return (p.stdout + p.stderr).strip()
def sat(v, c): return php(f'echo V::satisfies({json.dumps(v)}, {json.dumps(c)}) ? "1":"0";') == "1"

CASES = [
 ("1.2.3", "^1.0", True), ("2.0.0", "^1.0", False), ("1.0.0", "^1.0", True), ("0.9.0", "^1.0", False),
 ("0.9.0-beta.1", "^1.0", False), ("0.9.0-beta.2", ">=0.9.0-beta.1", True), ("0.9.0-beta.1", ">=0.9.0-beta.1", True),
 ("0.9.0-beta.1", ">=0.9.0", False), ("0.9.0", ">=0.9.0-beta.1", True), ("0.9.5", "^0.9.0", True), ("0.10.0", "^0.9.0", False),
 ("1.2.9", "~1.2.3", True), ("1.3.0", "~1.2.3", False), ("1.2.2", "~1.2.3", False),
 ("1.0.0", "1.0.0", True), ("1.0.1", "1.0.0", False), ("1.0.0", "=1.0.0", True),
 ("1.0.0", "*", True), ("1.0.0", "", True), ("2.0.0", ">1.0", True), ("1.0.0", ">1.0", False),
 ("1.0.0", "<=1.0.0", True), ("1.0.1", "<1.0.1", False), ("0.9.0-beta.1", "<0.9.0", True),
 ("1.5.0", ">=1.0 <2.0", True), ("2.1.0", ">=1.0 <2.0", False), ("1.0.0", "^1.0 || ^2.0", True), ("2.3.0", "^1.0 || ^2.0", True), ("3.0.0", "^1.0 || ^2.0", False),
 ("0.9.0-beta.1", "^0.9.0-beta.1", True), ("0.9.0-beta.3", "^0.9.0-beta.1", True), ("0.9.1", "^0.9.0-beta.1", True), ("0.8.9", "^0.9.0-beta.1", False),
]
for v, c, exp in CASES:
    check(f"satisfies({v!r},{c!r})=={exp}", sat(v, c))  if exp else check(f"satisfies({v!r},{c!r})==False", not sat(v, c))

# check(): requires array -> null when ok, message naming the constraint when not; only "moothold" (core) key + php key are compared
out = php('var_dump(V::check(["moothold"=>"^1.0","php"=>">=8.1"], "1.4.0", "8.2.0"));')
check("check ok -> NULL", out == "NULL", out)
out = php('echo V::check(["moothold"=>"^1.0"], "0.9.0-beta.1", "8.2.0");')
check("check core too old -> message with constraint and version", "^1.0" in out and "0.9.0-beta.1" in out and "Moothold" in out, out)
out = php('echo V::check(["moothold"=>">=0.9.0-beta.1","php"=>">=99.0"], "0.9.0-beta.1", "8.2.0");')
check("check php too old -> message", ">=99.0" in out and "PHP" in out, out)
out = php('var_dump(V::check(["moothold/reactions"=>"^1.0"], "0.9.0", "8.2.0"));')
check("other extension keys ignored by check()", out == "NULL", out)
out = php('var_dump(V::check([], "0.9.0", "8.2.0"));')
check("empty requires -> NULL", out == "NULL", out)

# ExtensionManager::installExtension refuses a package that requires a newer core
import tempfile, shutil
tmp = tempfile.mkdtemp(prefix="moothold-vc-")
try:
    shutil.copytree(os.path.join(APP, "app"), tmp + "/app")
    open(tmp + "/VERSION", "w").write("0.9.0-beta.2\n")
    os.makedirs(tmp + "/pkg/ext", exist_ok=True)
    json.dump({"id": "test/needs-new", "name": "N", "version": "1.0.0", "type": "extension", "requires": {"moothold": "^2.0"}}, open(tmp + "/pkg/ext/extension.json", "w"))
    p = subprocess.run(["php", "-r", 'require "app/Extension/ExtensionManager.php"; $m=new Moothold\\Extension\\ExtensionManager(getcwd()); echo json_encode($m->installExtension(getcwd()."/pkg/ext"));'],
                       cwd=tmp, capture_output=True, text=True, timeout=60)
    r = json.loads(p.stdout.strip() or "{}") if p.stdout.strip().startswith("{") else {}
    check("install refused (ok=false)", r.get("ok") is False, p.stdout + p.stderr[-300:])
    check("message names constraint", "^2.0" in r.get("message", ""), str(r))
    check("nothing installed", not os.path.exists(tmp + "/extensions/test/needs-new"))
    json.dump({"id": "test/fits", "name": "F", "version": "1.0.0", "type": "extension", "requires": {"moothold": ">=0.9.0-beta.1"}}, open(tmp + "/pkg/ext/extension.json", "w"))
    p = subprocess.run(["php", "-r", 'require "app/Extension/ExtensionManager.php"; $m=new Moothold\\Extension\\ExtensionManager(getcwd()); echo json_encode($m->installExtension(getcwd()."/pkg/ext"));'],
                       cwd=tmp, capture_output=True, text=True, timeout=60)
    check("compatible package installs", '"ok":true' in p.stdout, p.stdout + p.stderr[-300:])
finally:
    shutil.rmtree(tmp, ignore_errors=True)
print("FAILS:", fails); sys.exit(1 if fails else 0)
