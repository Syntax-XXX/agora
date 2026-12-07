"""Markdown sanitiser: no script-capable URLs, no external images, no raw HTML; legitimate markdown still works."""
import os, subprocess, sys
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
fails = []

def render(md):
    code = "require '%s/app/Core/MarkdownRenderer.php'; echo \\Moothold\\Core\\MarkdownRenderer::sanitize_post($argv[1]);" % ROOT
    r = subprocess.run(["php", "-r", code, "--", md], capture_output=True, text=True)
    assert r.returncode == 0, r.stderr
    return r.stdout

def check(n, ok, d=""):
    print(("  PASS  " if ok else "  FAIL  ") + n + ("" if ok else f"  -> {d}"))
    if not ok: fails.append(n)

for md in ["[x](javascript:alert(1))", "[x](JaVaScRiPt:alert(1))", "[x](  javascript:alert(1))", "[x](java\tscript:alert(1))",
           "[x](data:text/html;base64,PHNjcmlwdD4=)", "[x](vbscript:msgbox(1))", "[x](//evil.example/x)", "[x](file:///etc/passwd)"]:
    out = render(md)
    check(f"no <a> for {md!r}", "<a " not in out and "href=" not in out, out)
for md in ["![x](https://evil.example/t.png)", "![x](//evil.example/t.png)", "![x](/uploads/../../etc/passwd)", "![x](javascript:alert(1))", "![x](/media/../app.config.json)"]:
    out = render(md)
    check(f"no <img> for {md!r}", "<img" not in out and "<a " not in out, out)
for md in ["<script>alert(1)</script>", "<img src=x onerror=alert(1)>", '<a href="javascript:alert(1)">y</a>', "<svg onload=alert(1)>", "<iframe src=//evil></iframe>"]:
    out = render(md)
    check(f"raw HTML escaped: {md[:30]!r}", "<script" not in out and "<img" not in out and "<svg" not in out and "<iframe" not in out and "<a " not in out, out)
check("attribute breakout in url is escaped", '" onmouseover=' not in render('[x](https://a.example/"onmouseover="alert(1))') and "onmouseover" not in render('[x](/ok" onmouseover="alert(1))').split("<a ")[-1].split(">")[0].replace("&quot;", ""), render('[x](/ok" onmouseover="alert(1))'))
check("own image allowed", '<img src="/media/img-abc123def456.png"' in render("![pic](/media/img-abc123def456.png)"))
check("own avatar-style name allowed only with hex", "<img" not in render("![pic](/media/img-zzzz.png)"))
for md, frag in (("[a](https://ok.example/p?x=1&y=2)", 'href="https://ok.example/p?x=1&amp;y=2"'), ("[a](/rel)", 'href="/rel"'), ("[a](mailto:a@b.co)", 'href="mailto:a@b.co"'), ("**b** and *i*", "<strong>b</strong>"), ("`code`", "<code>code</code>")):
    check(f"legit markdown {md!r}", frag in render(md), render(md))
check("links get nofollow + noopener", "nofollow" in render("[a](https://ok.example)") and "noopener" in render("[a](https://ok.example)"))
print("ALL PASSED" if not fails else f"FAILED: {fails}"); sys.exit(1 if fails else 0)
