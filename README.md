# Moothold

> ⚠️ **Early beta / test version. Do not use in production.**
> Moothold is under active development. Large parts of the forum are not finished yet (see "Status" below), and most
> extensions in the [registry](https://syntax-xxx.github.io/moothold-extensions/) are still placeholders.

**Documentation and handbook:** https://syntax-xxx.github.io/moothold/ ·
**Extension catalog:** https://syntax-xxx.github.io/moothold-extensions/

Moothold is a modern, self-hosted community forum written in plain PHP on the
[GBDB / GreenQL framework](https://github.com/Troyer05/gbdb_greenql_framework). No Composer, no Node build step,
no external database server: everything runs on a normal PHP host.

The idea follows XWiki's distribution model:

- **Core (this repository):** a small, complete forum with a basic shell installer (`install.sh`), a web setup wizard,
  an extension manager and an updater. A fresh install is empty: no demo content.
- **Official extensions, themes and language packs** live in
  [moothold-extensions](https://github.com/Syntax-XXX/moothold-extensions) and are published as a signed extension
  registry on [GitHub Pages](https://syntax-xxx.github.io/moothold-extensions/). In the setup wizard and the admin area you choose what you want: a bare-bones forum, or a
  "flavor" such as Community, Support/Q&A or Company/Intranet.

## Status (beta, December 2026)

| Area | State |
|---|---|
| Design system (light/dark, responsive) | ✅ working |
| Headless install (`php bin/moothold install ...`), installer locks itself afterwards | ✅ working |
| Login, logout, protected admin area, CSRF protection, 404 pages | ✅ working |
| Web setup wizard, `install.sh` | 🟡 present, not fully tested |
| Extension manager (admin page, CLI) | 🟡 skeleton |
| Registration, categories, new threads, replies | ❌ not yet |
| Profiles, settings, search, latest/unread, notifications | ❌ not yet |
| Admin: users, settings, categories, logs, backups | ❌ not yet |
| Official extensions (OIDC SSO, 2FA, reactions, polls, ...) | ❌ placeholders only |

The full specification is in [FORUM_SPEC.md](FORUM_SPEC.md); progress is tracked in [PROGRESS.md](PROGRESS.md) and
open review findings in [REVIEW.md](REVIEW.md).

## Try it locally

Requirements: PHP 8.1+ with `curl`, `mbstring`, `openssl`, `sodium`, `gd`, `zip`, `fileinfo`.

```bash
git clone https://github.com/Syntax-XXX/moothold.git
cd moothold
mkdir -p storage
echo 'choose-a-password' | php bin/moothold install --name "My Forum" --admin-user admin \
     --admin-email admin@example.org --admin-password-stdin --flavor bare
php -S 127.0.0.1:8088 -t public public/serve.php
```

Then open http://127.0.0.1:8088 and log in with the admin account.

## Tests

```bash
python3 tests/acceptance/acceptance.py         # installer, login, admin, CSRF, 404 (end-to-end over HTTP)
python3 tests/acceptance/acceptance_forum.py   # real forum usage: categories, register, threads, replies, search
bash tests/run.sh                              # full suite
```

## How it is built

Moothold is an experiment in building software with **local AI models**: a team of local LLM agents (Qwen3.6-35B-A3B
running on llama.cpp, orchestrated with Hermes Agent) writes the code; a supervisor reviews it, runs the acceptance
tests and reports problems back to the team.

## Credits and licenses

- GBDB / GreenQL framework by Markus A. Müller (Troyer05), zlib license, see
  [gbdb_framework/LICENSE.txt](gbdb_framework/LICENSE.txt). The bundled framework copy is unmodified except where noted.
  Note: the framework's sample key material in `gbdb_framework/.config/.runtime/` comes from upstream; a real
  install must generate its own keys.
- A license for Moothold itself has not been chosen yet. Until then, all rights reserved.
