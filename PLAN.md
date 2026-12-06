# PLAN.md — Agora Forum Build Plan (spec v2)

## Status
STATUS: IN PROGRESS - next: M2 full implementation (installer wizard + headless install)

## Overview
Build a bare-bones core forum with installer, web setup wizard, extension manager and updater.
Work milestone-by-milestone (M1–M12 per FORUM_SPEC.md §8). Tests-first, workers implement, lead reviews.

## Milestone Breakdown

### M1: Foundation — DONE (42 tests pass)
- [x] Cheat sheet `docs/GBDB_CHEATSHEET.md`
- [x] Design system `public/assets/css/agora_design.css` (tokens, responsive, dark mode)
- [x] Router `app/Core/Router.php` (Route::get/post/any → Router::add())
- [x] Front controller `public/index.php`
- [x] CSRF `app/Security/Csrf.php` (generate/validate/token_field)
- [x] Output escaping `app/Core/helpers.php` (e())
- [x] Language files `app/Lang/de.php`, `app/Lang/en.php`
- [x] Security fix: page templates moved from `public/includes/` → `app/Views/`
- [x] .gitignore: GBDB data dirs excluded

### M2: Install — IN PROGRESS
**S: install.sh** — shell installer with --dir, --web, --dry-run, --yes
- Spec: Fix install.sh to handle option parsing correctly with locale
- Verify: `bash tests/run.sh` → installer options test passes
- Already passing

**S: Web wizard pages** — welcome, basics, admin, flavor, customize, install plan, report
- Spec: Ensure `app/Views/install_welcome.page.php`, `install_admin.page.php` exist and render
- Verify: `bash tests/run.sh` → setup wizard checks pass
- Already passing

**M: `bin/agora install` headless installer**
- Spec: Create `bin/agora` CLI and `app/Install/Installer.php` for headless install
- Tests: `bin/agora install --name ... --admin-user ... --admin-password-stdin --flavor bare --extensions a,b,c --registry URL`
- Verify: `php tests/unit/` installer tests pass

**M: Setup wizard controller + routes**
- Spec: `app/Controllers/InstallController.php` with wizard steps 1-7
- Routes: `/install` (GET shows step, POST processes step, /install/api/job for polling)
- Verify: browser flow test: visit /install, go through all steps, complete install

### M3: Accounts + M4: Forum
**L: Accounts core (AuthManager)**
- Spec: `app/Core/Auth/AuthManager.php` — register/login/logout, password hashing, remember me
- Tests: register flow, login with wrong password (rate limit), CSRF on register
- Already: AuthManager.php exists — need full functionality tests

**L: GBDB integration**
- Spec: `app/Repo/User.php`, `app/Repo/Session.php` — user/session data access layer
- Use GBDB cheat sheet: createInstance, withInstance, createTable, insertData
- Tests: unit tests for data layer, integration with AuthManager

**M: Forum pages (C3)**
- Spec: Thread listing, thread view, post creation, category browsing
- Templates: `app/Views/forum_home.page.php`, `forum_thread.page.php`, `forum_post.page.php`
- Already: templates exist — need full rendering and form handling

**S: MarkdownRenderer**
- Spec: `app/Core/MarkdownRenderer.php` — safe markdown (no raw HTML), rel="nofollow ugc" on links
- Tests: `php tests/unit/markdown_test.php`

### M5: Extension System
**L: Extension API + Interface**
- Spec: `Agora\Extension\ExtensionInterface`, `Agora\Extension\Api` class
- Features: routes, events, view slots, assets, permissions, migrations
- Tests: extension registration, route addition, event dispatching

**M: Extension manager UI**
- Spec: `app/Controllers/ExtensionController.php`, browse/install/enable/disable/uninstall
- Spec: `app/Core/ExtensionManager.php` — resolution, install, migration, enable/disable
- Tests: install from registry, enable/disable, orphaned dependency handling

**S: Registry client**
- Spec: `app/Core/RegistryClient.php` — fetch index.json, verify Ed25519 signature, sha256 verification
- Tests: valid signature accepted, tampered signature rejected, tampered zip rejected

**M: CLI extension commands**
- Spec: `bin/agora ext:list`, `ext:install`, `ext:enable`, `ext:disable`, `ext:uninstall`, `ext:update`
- Tests: each command works correctly

**L: Migrations system**
- Spec: `app/Core/MigrationRunner.php` — up/down per extension, versioned, recorded
- Tests: migration up, migration down, version tracking

**S: Safe mode**
- Spec: `?safe_mode=<token>` disables extensions, `bin/agora safe-mode on/off`
- Tests: safe mode skips extension boot

### M6: Moderation + Admin + Backup + Privacy
**M: Admin dashboard**
- Spec: `app/Controllers/AdminController.php` — users, threads, settings, moderation queue
- Dashboard: stats, onboarding checklist, legal pages

**S: Moderation tools**
- Spec: Pin, lock, move, soft delete/restore, edit, suspend, ban
- Tests: mod actions work, audit log records

**M: Backup + restore**
- Spec: `app/Services/BackupService.php` — zip data/uploads/config, download, restore
- Tests: backup creates zip, restore restores data

**S: Privacy (GDPR)**
- Spec: Download my data (JSON), delete my account
- Tests: data download contains all user data, account deletion anonymises

### M7: Updates
**S: Extension updates with rollback**
- Spec: Download → verify → swap atomically → migrations → compatibility check → rollback on failure
- Tests: update succeeds, rollback on migration failure

**S: Core updater**
- Spec: One-click update from registry, backup → maintenance mode → download → verify → swap → migrations → check extensions
- Tests: core update flow, rollback on incompatibility

**S: Cron**
- Spec: `bin/agora cron`, pseudo-cron fallback (once/hour on page requests)
- Tests: cron runs scheduled tasks

### M8-M11: Official Extensions (in ../agora-extensions)
**M11 priority 1**: auth-oidc, auth-2fa, anti-spam, reactions, mentions
**M9 priority 2**: private-messages, polls, solved, post-voting, tags, bookmarks, trust-levels, badges
**M10 priority 3**: search-advanced, link-previews, drafts, wiki-posts, notifications-plus, seo-feeds, api-webhooks, statistics, announcements
**M11 priority 4 + themes + flavors**: pwa, auth-ldap, themes, language packs, flavors

### M12: Polish
- Design review of every page (desktop + mobile)
- Docs: README, admin guide, extension developer guide
- Final crawl with devteam-browser

## Worker Sizing Guide
- **S** = one file, clear behaviour, test decides it → worker, parallel when files differ
- **M** = 2-3 files or needs framework knowledge → split into S pieces
- **L** = security/core/data model → planner designs interfaces + writes tests first

## Verification Commands
- Core tests: `bash tests/run.sh`
- Unit tests: `php tests/unit/*.php`
- Browser tests: `devteam-browser run --base http://127.0.0.1:8099 FILE`
- Crawl: `devteam-browser crawl http://127.0.0.1:8099/ --max 80`
