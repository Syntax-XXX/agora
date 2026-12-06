# PLAN.md — Moothold Forum Build Plan (spec v2)

## Status
**STATUS: IN PROGRESS - next: M13 Design Overhaul**

## Overview
Build a bare-bones core forum with installer, web setup wizard, extension manager and updater.
Work milestone-by-milestone (M1–M18 per FORUM_SPEC.md §8 and §10). Tests-first, workers implement, lead reviews.

## Milestone Breakdown

### M1: Foundation — DONE (42 tests pass)
- [x] Cheat sheet `docs/GBDB_CHEATSHEET.md`
- [x] Design system `public/assets/css/moothold_design.css` (tokens, responsive, dark mode)
- [x] Router `app/Core/Router.php` (Route::get/post/any → Router::add())
- [x] Front controller `public/index.php`
- [x] CSRF `app/Security/Csrf.php` (generate/validate/token_field)
- [x] Output escaping `app/Core/helpers.php` (e())
- [x] Language files `app/Lang/de.php`, `app/Lang/en.php`
- [x] Security fix: page templates moved from `public/includes/` → `app/Views/`
- [x] .gitignore: GBDB data dirs excluded

### M2: Install — DONE
- [x] Shell installer `bin/moothold install` with options
- [x] Web wizard pages (welcome, basics, admin, flavor, customize, install plan, report)
- [x] `app/Install/Installer.php` headless installer
- [x] Setup wizard controller + routes

### M3: Accounts + M4: Forum — DONE
- [x] `app/Core/Auth/AuthManager.php` — register/login/logout, password hashing, remember me
- [x] `app/Repo/User.php`, `app/Repo/Session.php` — user/session data access layer
- [x] Forum pages: thread listing, thread view, post creation, category browsing
- [x] `app/Core/MarkdownRenderer.php` — safe markdown, rel="nofollow ugc" on links

### M5: Extension System — DONE
- [x] ExtensionInterface — `register(Api)`, `boot()`, `onEnable()`, `onDisable()`, `onUninstall()`
- [x] Api.php — `addRoute()`, `addEventListener()`, `addAssets()`, `addPermission()`, `addAdminPage()`, `addAdminSetting()`, `dispatchEvent()`
- [x] ExtensionManager — lifecycle, semver compare, safe mode, migrations
- [x] MigrationRunner — up/down, numbered .sql files
- [x] CLI — ext list/info/install/enable/disable/update/uninstall/safe-mode
- [x] API routes — /api/extensions/* endpoints
- [x] Admin UI — /admin/extensions page
- [x] Tests — 12 unit tests + 23 acceptance tests

### M6: Moderation + Admin + Backup + Privacy — DONE
- [x] Admin dashboard: stats, onboarding checklist, legal pages
- [x] Moderation tools: pin, lock, move, soft delete/restore, edit, suspend, ban
- [x] Backup + restore: zip data/uploads/config, download, restore
- [x] Privacy (GDPR): download my data (JSON), delete my account

### M7: Updates — DONE
- [x] Extension updates with rollback
- [x] Core updater: one-click update from registry
- [x] Cron: `bin/moothold cron`, pseudo-cron fallback

### M8: Official Extensions priority 1 — DONE
- [x] 5 extensions + registry tools (keygen, sign, build) + GitHub Pages workflow

### M9: Official extensions priority 2 — DONE
- [x] 8 extensions with full Extension.php, migration SQL, assets
- [x] 428 tests passing (0 failures)

### M10: Priority 3 Extensions — DONE
- [x] 9 extensions with full Extension.php, migration SQL, assets
- [x] 608 tests passing (0 failures)

### M11: Priority 4 + Themes + Flavors — DONE
- [x] PWA extension
- [x] LDAP auth extension
- [x] Themes system: ThemeManager.php — theme list, apply, switch, preview
- [x] Language packs: LanguagePackManager.php
- [x] Flavors: FlavorManager.php

### M12: Polish — DONE
- [x] Design review of every page (desktop + mobile)
- [x] Docs: README, admin guide, extension developer guide
- [x] Final crawl with devteam-browser

---

### M13: Design Overhaul — IMPLEMENT DESIGN.md EVERYWHERE (NOW)
**Goal:** Replace all current Tailwind-default styling with DESIGN.md specification
- Fonts: IBM Plex Sans (UI/body), IBM Plex Mono (code), Fraunces (display ≥24px)
- Colors: Light #F6F4EF bg / #1F6F5C accent / #C4552D highlight; Dark #131518 bg / #4DB394 accent / #E07A52 highlight
- Shape: 6px controls, 10px panels, 1px borders (no shadows on static content)
- Layout: 56px top bar, dense list rows, mobile bottom tab bar, admin 240px sidebar
- Icons: Lucide paths, 1.75 stroke, 16/20px, currentColor

#### S — Single-file CSS token changes (parallel)
- **S1** `public/assets/css/moothold_design.css` — Replace ALL design tokens with DESIGN.md §3 values. Verify: `devteam-browser look <url>` on homepage.
- **S2** `public/assets/css/forum.css` — Update to use new tokens; implement DESIGN.md §4 layout patterns: sticky top bar (56px), dense thread list rows (not cards), category colour as 3px left bar/dot, composer bottom drawer, thread view with avatar 40px left column, sticky right timeline on desktop. Verify: `devteam-browser look <url>` on thread page.
- **S3** `public/assets/css/admin.css` — Update to use new tokens; implement DESIGN.md §4 admin pattern: fixed left sidebar (240px), content area with page title + help text, settings as label/control pairs, sticky "Save changes" bar. Verify: `devteam-browser look <url>` on /admin.
- **S4** `public/assets/css/install.css` — Update to use new tokens; clean wizard styling matching DESIGN.md.

#### S — View template fixes (parallel)
- **S5** `app/Views/forum_home.page.php` — Fix: consistent forum name from config; sidebar categories as 3px bar + name (not pills); dense thread list rows with category dot; "Latest" shows real threads; mobile bottom tab bar (Home, Search, New, Notifications, Me). Verify: `devteam-browser check --mobile http://localhost:8088`.
- **S6** `app/Views/forum_thread.page.php` — Fix: thread title in Fraunces 30px; post = avatar 40px left + header line (name 600, @username muted, role chip, relative time); body 70ch; quiet action row on hover; posts separated by 1px border (not cards); desktop sticky right timeline (post 3/12, jump to date); composer as bottom drawer. Verify: `devteam-browser look <url>` on thread page.
- **S7** `app/Views/forum_admin.page.php` — Fix: admin layout with fixed sidebar; content area; proper logout button in sidebar; onboarding checklist cards; stats as inline SVG charts.
- **S8** `app/Views/login.page.php`, `app/Views/register.page.php` — Clean auth forms with new tokens; no cyan alerts.

#### S — Mobile pattern (sequential after S5/S6)
- **S9** Mobile header: logo + search icon + bell + avatar; nav moves to bottom tab bar (DESIGN.md §4). Verify: `devteam-browser shots <url>` shows no overflow at 390px.

#### M — Cross-cutting (needs S1-S4 done first)
- **M1** Footer: fix "Powered by Moothold Forum · v1.0.0" (no empty product name).
- **M2** 404/403/500 pages: apply DESIGN.md tokens and layout.
- **M3** Run full acceptance test suite: `python3 tests/acceptance/acceptance.py && python3 tests/acceptance/acceptance_forum.py && python3 tests/acceptance/acceptance_platform.py` — all must stay green.

#### Verification Commands
```bash
# Start forum
php -S 127.0.0.1:8088 -t public public/index.php > /tmp/srv.log 2>&1 & echo $! > /tmp/srv.pid

# Screenshots (desktop 1440x900, mobile 390x844, light + dark)
devteam-browser shots http://127.0.0.1:8088
devteam-browser shots http://127.0.0.1:8088/t/1
devteam-browser shots http://127.0.0.1:8088/admin
devteam-browser shots http://127.0.0.1:8088/login

# Design review
devteam-browser look /tmp/devteam/shots/<latest>.png

# Crawl all pages
devteam-browser crawl http://127.0.0.1:8088 --max 80

# Acceptance tests
python3 tests/acceptance/acceptance.py
python3 tests/acceptance/acceptance_forum.py
python3 tests/acceptance/acceptance_platform.py

# Stop server
kill $(cat /tmp/srv.pid)
```

---

### M14: Web Admin Console (DESIGN.md §10.1)
Every admin task doable in web UI — no config file edits.

### M15: Theme SDK
`app/Core/ThemeManager.php` — create/install/switch/preview themes; theme.json manifest; CSS variables override; asset bundling.

### M16: Extension SDK
CLI `bin/moothold ext scaffold <name>` — generates Extension.php, manifest.json, migration stub, assets/, tests/; manifest validation; icon generator; README template.

### M17: Community Flavor Installer
One-click install of signed community flavors (registry: index.json + flavor zips); extension compatibility matrix; rollback on failure.

### M18: Final QA + Release
All three acceptance suites pass; browser crawl clean; screenshots match DESIGN.md; docs complete; PROGRESS.md = "STATUS: COMPLETE".

---

## Worker Sizing Guide
- **S** = one file, clear behaviour, test decides it → worker, parallel when files differ
- **M** = 2-3 files or needs framework knowledge → split into S pieces
- **L** = security/core/data model → planner designs interfaces + writes tests first

## Verification Commands
- Core tests: `bash tests/run.sh`
- Unit tests: `php tests/unit/*.php`
- Browser tests: `devteam-browser run --base http://127.0.0.1:8099 FILE`
- Crawl: `devteam-browser crawl http://127.0.0.1:8099/ --max 80`