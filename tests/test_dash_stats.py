"""DashStats (A11): per-day counts, active users, SVG sparkline - run through php."""
import json, os, subprocess, sys
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
fails = []

def php(code):
    r = subprocess.run(["php", "-r", f"require '{ROOT}/app/Core/DashStats.php'; use Moothold\\Core\\DashStats; {code}"], capture_output=True, text=True)
    assert r.returncode == 0, r.stdout + r.stderr
    return r.stdout

def check(n, ok):
    print(("  PASS  " if ok else "  FAIL  ") + n)
    if not ok: fails.append(n)

now = 1796000000
d = lambda days: "'" + __import__("datetime").datetime.fromtimestamp(now - days * 86400).strftime("%Y-%m-%d 12:00:00") + "'"
rows = f"[['created_at'=>{d(0)}],['created_at'=>{d(0)}],['created_at'=>{d(2)}],['created_at'=>'bad'],['x'=>1],['created_at'=>{d(40)}]]"
v = json.loads(php(f"echo json_encode(DashStats::perDay({rows}, 'created_at', 7, {now}));"))
check("perDay length 7, today=2, 2 days ago=1, old/invalid ignored", len(v) == 7 and v[6] == 2 and v[4] == 1 and sum(v) == 3)
u = f"[['last_login_at'=>{now-3600}],['last_login_at'=>'{__import__('datetime').datetime.fromtimestamp(now-2*86400).strftime('%Y-%m-%d %H:%M:%S')}'],['last_login_at'=>null],['last_login_at'=>{now-40*86400}]]"
check("activeUsers 7d = 2", php(f"echo DashStats::activeUsers({u}, 7, {now});") == "2")
check("activeUsers 1d = 1", php(f"echo DashStats::activeUsers({u}, 1, {now});") == "1")
svg = php("echo DashStats::sparkline([0,1,2,5]);")
check("sparkline svg", all(x in svg for x in ("<svg", "<polyline", 'role="img"', "total 8")))
check("sparkline of zeros / single value does not crash", "<polyline" in php("echo DashStats::sparkline([0,0,0]);") and "<polyline" in php("echo DashStats::sparkline([4]);"))
print("ALL PASSED" if not fails else f"FAILED: {fails}"); sys.exit(1 if fails else 0)
