"""Priority-1 extension moothold/mentions: install + enable through the CLI, then @name notifies the member (thread and reply)."""
import json, os, re, shutil, socket, subprocess, sys, tempfile, time

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "acceptance"))
import acceptance_forum as A

PW = "Adm1n-Pass-12345"; MPW = "Mem-Pass-12345-xyz"
EXT = os.path.abspath(os.path.join(A.ROOT, "..", "moothold-extensions", "extensions", "moothold", "mentions"))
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

def count(c): return json.loads(c.req("/api/notifications/count")[1])["count"]

def main():
    assert os.path.isdir(EXT), EXT
    tmp = tempfile.mkdtemp(prefix="moothold-mn-")
    app = os.path.join(tmp, "app")
    shutil.copytree(A.ROOT, app, ignore=shutil.ignore_patterns(".git", ".devteam", "storage", "extensions"))
    os.makedirs(os.path.join(app, "storage"), exist_ok=True)
    p = subprocess.run(["php", "bin/moothold", "install", "--name", "MN", "--admin-user", "boss", "--admin-email", "boss@example.org",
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
        anna, bob, cara = A.Client(base), A.Client(base), A.Client(base)
        reg(anna, "anna"); reg(bob, "bob"); reg(cara, "cara")
        # before the extension is installed nothing happens
        res, err = A.submit(bob, "/new", r"title", [(r"title", "Before ext"), (r"body|content|message|text", "hi @anna")])
        check("without the extension a mention does nothing", count(anna) == 0, str(count(anna)))
        r = subprocess.run(["php", "bin/moothold", "ext", "install", EXT], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext install via CLI ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        r = subprocess.run(["php", "bin/moothold", "ext", "enable", "moothold/mentions"], cwd=app, capture_output=True, text=True, timeout=120)
        check("ext enable via CLI ok", r.returncode == 0, r.stdout[-300:] + r.stderr[-300:])
        res, err = A.submit(bob, "/new", r"title", [(r"title", "Mention thread"), (r"body|content|message|text", "Hello @anna and @nobody_here and @bob (self) and `@cara` in code")])
        turl = res[2]
        check("thread mention: anna notified once, self/unknown/code ignored", count(anna) == 1 and count(bob) == 0 and count(cara) == 0, f"anna={count(anna)} bob={count(bob)} cara={count(cara)}")
        time.sleep(1.2)
        A.submit(bob, turl, r"body|content|message|text", [(r"body|content|message|text", "Also @Cara and @cara again, plus mail@example.org")])
        check("reply mention: cara notified once (case-insensitive, deduplicated), e-mail not a mention", count(cara) == 1, f"cara={count(cara)} anna={count(anna)}")
        page = anna.req("/notifications")[1]
        check("notification text lists the mention", "mentioned you" in page and "Mention thread" in page, "")
        # muted thread: no notification
        csrf = re.search(r'name="csrf_token"\s+value="([^"]+)"', anna.req(turl)[1]).group(1)
        tid = re.search(r"/t/(\d+)", turl).group(1)
        anna.req(f"/thread/{tid}/watch", data={"csrf_token": csrf, "state": "mute"})
        before = count(anna)
        time.sleep(1.2)
        A.submit(bob, turl, r"body|content|message|text", [(r"body|content|message|text", "again @anna")])
        check("muted thread: no mention notification", count(anna) == before, f"{before} -> {count(anna)}")
        # disabling stops it
        subprocess.run(["php", "bin/moothold", "ext", "disable", "moothold/mentions"], cwd=app, capture_output=True, text=True, timeout=120)
        bcount = count(cara); time.sleep(1.2)
        A.submit(bob, turl, r"body|content|message|text", [(r"body|content|message|text", "bye @cara")])
        check("disabled extension: no notification", count(cara) == bcount, f"{bcount} -> {count(cara)}")
    finally:
        log.flush()
        if fails: print(open(os.path.join(tmp, "server.log")).read()[-1500:])
        srv.terminate(); srv.wait(timeout=10)
        shutil.rmtree(tmp, ignore_errors=True)
    print("ALL PASSED" if not fails else f"FAILED: {fails}")
    sys.exit(1 if fails else 0)

main()
