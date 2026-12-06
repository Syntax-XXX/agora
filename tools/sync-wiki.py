#!/usr/bin/env python3
"""Mirror the MkDocs documentation (docs/ + mkdocs.yml nav) into the GitHub wiki of this repository.

    python3 tools/sync-wiki.py [--push]

Clones https://github.com/Syntax-XXX/moothold.wiki.git into .wiki-build/, regenerates every page from docs/,
writes _Sidebar.md and _Footer.md, and (with --push) commits and pushes. docs/ stays the single source: wiki edits
are overwritten on the next sync. MkDocs-only syntax is converted: admonitions -> GitHub alerts, content tabs ->
headed sections, status chips -> plain text, links to .md files -> wiki page links.
"""
import os
import re
import shutil
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
WIKI_URL = "https://github.com/Syntax-XXX/moothold.wiki.git"
SITE = "https://syntax-xxx.github.io/moothold/"
OUT = os.path.join(ROOT, ".wiki-build")


def nav_pages():
    """(section, title, path) in nav order, read from mkdocs.yml without a YAML dependency."""
    pages, section = [], None
    for line in open(os.path.join(ROOT, "mkdocs.yml"), encoding="utf-8").read().split("\nnav:\n", 1)[1].splitlines():
        if not line.strip() or not line.startswith("  "):
            break
        m = re.match(r"^(\s*)- ([^:]+):\s*(\S+\.md)?\s*$", line)
        if not m:
            continue
        indent, title, path = len(m.group(1)), m.group(2).strip(), m.group(3)
        if path is None:
            section = title
        else:
            pages.append((section if indent > 2 else None, title, path))
    return pages


def wiki_name(title, path):
    if path == "index.md":
        return "Home"
    return re.sub(r"[^A-Za-z0-9]+", "-", title).strip("-")


def convert(text, src_path, names):
    base = os.path.dirname(src_path)

    def link(m):
        label, target = m.group(1), m.group(2)
        if re.match(r"^[a-z]+://", target) or target.startswith("#") or target.startswith("mailto:"):
            return m.group(0)
        path, _, anchor = target.partition("#")
        if not path.endswith(".md"):
            return m.group(0)
        resolved = os.path.normpath(os.path.join(base, path)).replace(os.sep, "/")
        name = names.get(resolved)
        if not name:
            return f"[{label}]({SITE}{resolved[:-3]}/)"
        return f"[{label}]({name}{'#' + anchor if anchor else ''})"

    text = re.sub(r"\[([^\]]+)\]\(([^)\s]+)\)", link, text)
    text = re.sub(r'<span class="chip [a-z]+">([^<]+)</span>', r"**\1**", text)

    out, lines, i = [], text.split("\n"), 0
    kinds = {"note": "NOTE", "tip": "TIP", "warning": "WARNING", "danger": "CAUTION", "info": "NOTE"}
    while i < len(lines):
        line = lines[i]
        m = re.match(r'^!!! (\w+)(?: "([^"]*)")?\s*$', line)
        t = re.match(r'^=== "([^"]+)"\s*$', line)
        if m or t:
            body, i = [], i + 1
            while i < len(lines) and (lines[i].startswith("    ") or not lines[i].strip()):
                if not lines[i].strip() and i + 1 < len(lines) and not lines[i + 1].startswith("    "):
                    break
                body.append(lines[i][4:])
                i += 1
            if m:
                out.append(f"> [!{kinds.get(m.group(1), 'NOTE')}]")
                if m.group(2):
                    out.append(f"> **{m.group(2)}**")
                    out.append(">")
                out.extend(("> " + b) if b else ">" for b in body)
            else:
                out.append(f"**{t.group(1)}**")
                out.append("")
                out.extend(body)
            continue
        out.append(line)
        i += 1
    return "\n".join(out).rstrip() + "\n"


def main():
    push = "--push" in sys.argv
    if os.path.isdir(OUT):
        shutil.rmtree(OUT)
    r = subprocess.run(["git", "clone", "-q", WIKI_URL, OUT], capture_output=True, text=True)
    if r.returncode:
        sys.exit("wiki repository not found. Open https://github.com/Syntax-XXX/moothold/wiki once and save the first "
                 "page, then run this again.\n" + r.stderr)
    for f in os.listdir(OUT):
        if f.endswith(".md"):
            os.remove(os.path.join(OUT, f))

    pages = nav_pages()
    names = {p: wiki_name(t, p) for _, t, p in pages}
    for _, title, path in pages:
        text = open(os.path.join(ROOT, "docs", path), encoding="utf-8").read()
        body = convert(text, path, names)
        if path != "index.md":
            body = re.sub(r"^# .*\n+", "", body, count=1)  # the wiki shows the page name as title
        open(os.path.join(OUT, names[path] + ".md"), "w", encoding="utf-8").write(body)

    side, last = [f"**[Moothold documentation]({SITE})**", ""], object()
    for section, title, path in pages:
        if section != last and section:
            side += ["", f"**{section}**", ""]
        last = section
        side.append(f"- [{title}]({names[path]})")
    open(os.path.join(OUT, "_Sidebar.md"), "w", encoding="utf-8").write("\n".join(side) + "\n")
    open(os.path.join(OUT, "_Footer.md"), "w", encoding="utf-8").write(
        f"This wiki is generated from [`docs/`](https://github.com/Syntax-XXX/moothold/tree/master/docs) and also "
        f"published at {SITE}. Edit the files in `docs/`; changes made here are overwritten.\n")

    print(f"{len(pages)} pages written to {OUT}")
    if push:
        subprocess.run(["git", "-C", OUT, "add", "-A"], check=True)
        if subprocess.run(["git", "-C", OUT, "diff", "--cached", "--quiet"]).returncode == 0:
            print("wiki already up to date")
            return
        rev = subprocess.run(["git", "-C", ROOT, "rev-parse", "--short", "HEAD"], capture_output=True, text=True).stdout.strip()
        subprocess.run(["git", "-C", OUT, "commit", "-q", "-m", f"Sync from docs/ at {rev}"], check=True)
        subprocess.run(["git", "-C", OUT, "push", "-q"], check=True)
        print("wiki pushed")


if __name__ == "__main__":
    main()
