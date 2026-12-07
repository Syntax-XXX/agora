"""M15 notification centre: reply -> author notified, watch/mute, prefs, mark read, access control, CSRF, escaping."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
fails = []

def check(n, ok, d=""):
    A.check(n, ok, d)
    if not ok: fails.append(n)

def reg(c, user):
    f = [(r"confirm|repeat|again|password2|_confirmation", MPW), (r"pass", MPW), (r"mail", user + "@example.org"), (r"user|name", user), (r"website|url|honey", "")]
    res, err = A.submit(c, "/register", r"pass", f)
    if res and re.search(r"too fast|wait|warte|zu schnell", res[1], re.I):
        time.sleep(3.5); A.submit(c, "/register", r"pass", f)
    A.login(c, user, MPW)

def csrf_of(c, path):
    return re.search(r'name="csrf_token"\s+value="([^"]+)"', c.req(path)[1]).group(1)

def count(c):
    return json.loads(c.req("/api/notifications/count")[1])["count"]

def main():
    tmp = tempfile.mkdtemp(prefix="moothold-notif-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "N", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        anna, bob, cara, guest = A.Client(base), A.Client(base), A.Client(base), A.Client(base)
        reg(anna, "anna"); reg(bob, "bob"); reg(cara, "cara")
        check("guest count = 0", count(guest) == 0)
        check("guest /notifications -> login", (lambda r: r[0] in (401, 403) or "/login" in r[2])(guest.req("/notifications")))
        res, err = A.submit(anna, "/new", r"title", [(r"title", "Notify me <b>x</b>"), (r"body|content|message|text", "Anna's thread")])
        turl = res[2]; tid = re.search(r"/t/(\d+)", turl).group(1)
        # bob replies -> anna notified
        r, err = A.submit(bob, turl, r"body|content|message|text", [(r"body|content|message|text", "Bob replies")])
        check("anna has 1 unread after bob's reply", count(anna) == 1, str(count(anna)))
        check("bob (actor) has none", count(bob) == 0)
        st, page, _, _ = anna.req("/notifications")
        check("notification page lists it, title escaped", st == 200 and "bob replied" in page and "<b>x</b>" not in page, str(st))
        # cara watches; bob replies again
        c = csrf_of(cara, turl)
        check("watch POST without csrf -> 403", cara.req(f"/thread/{tid}/watch", data={"state": "watch"}, follow=False)[0] == 403)
        check("invalid state -> 400", cara.req(f"/thread/{tid}/watch", data={"csrf_token": c, "state": "evil"}, follow=False)[0] == 400)
        cara.req(f"/thread/{tid}/watch", data={"csrf_token": c, "state": "watch"})
        check("thread page shows watch selector with watch selected", re.search(r'<option value="watch" selected', cara.req(turl)[1]) is not None)
        A.submit(bob, turl, r"body|content|message|text", [(r"body|content|message|text", "Bob again")])
        check("watcher cara notified, anna now 2", count(cara) == 1 and count(anna) == 2, f"{count(cara)} {count(anna)}")
        # anna mutes -> no more
        a = csrf_of(anna, turl)
        anna.req(f"/thread/{tid}/watch", data={"csrf_token": a, "state": "mute"})
        A.submit(bob, turl, r"body|content|message|text", [(r"body|content|message|text", "Bob third")])
        check("muted anna not notified (still 2)", count(anna) == 2, str(count(anna)))
        check("cara notified again (2)", count(cara) == 2)
        # mark read: other user cannot, own can
        nid = re.search(r'name="id" value="(\d+)"', anna.req("/notifications")[1]).group(1)
        bob.req("/notifications/read", data={"csrf_token": csrf_of(bob, "/notifications"), "id": nid})
        check("bob cannot mark anna's notification", count(anna) == 2)
        check("read POST without csrf -> 403", anna.req("/notifications/read", data={"id": nid}, follow=False)[0] == 403)
        anna.req("/notifications/read", data={"csrf_token": a, "id": nid})
        check("own mark read -> 1", count(anna) == 1, str(count(anna)))
        anna.req("/notifications/read", data={"csrf_token": a})
        check("mark all read -> 0", count(anna) == 0)
        # prefs: cara turns web off for replies -> no new
        st, sp, _, _ = cara.req("/settings/notifications")
        check("settings page shows reply checkbox checked", st == 200 and re.search(r'name="web\[reply\]"[^>]*checked', sp) is not None, str(st))
        cara.req("/settings/notifications", data={"csrf_token": csrf_of(cara, "/settings/notifications"), "email[reply]": "1"})
        A.submit(bob, turl, r"body|content|message|text", [(r"body|content|message|text", "Bob fourth")])
        check("web pref off -> cara still 2", count(cara) == 2, str(count(cara)))
        jobs = subprocess.run("grep -rl 'cara@example.org' storage --include=*.json", shell=True, cwd=app, capture_output=True, text=True).stdout
        check("email pref on -> mail job queued for cara", bool(jobs.strip()), jobs)
        check("settings POST without csrf -> 403", cara.req("/settings/notifications", data={"web[reply]": "1"}, follow=False)[0] == 403)
        st, sp, _, _ = cara.req("/settings/notifications")
        check("prefs persisted (email on, web off)", re.search(r'name="email\[reply\]"[^>]*checked', sp) is not None and re.search(r'name="web\[reply\]"[^>]*checked', sp) is None)
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
