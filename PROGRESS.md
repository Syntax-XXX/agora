# PROGRESS.md — Agora Forum Build Progress

## Status
STATUS: IN PROGRESS - next: M2 headless installer + wizard controller (bin/agora install + InstallController)

## Milestones

### M1: Foundation — ✅ COMPLETE
- Design system, router, CSRF, e(), languages, cheat sheet all implemented
- 42 tests passing
- Security fix: page templates moved from public/includes/ to app/Views/
- .gitignore updated for GBDB data dirs

### M2: Install — 🔄 IN PROGRESS
- `install.sh` — ✅ file exists and passes tests
- Web wizard pages — ✅ templates exist in app/Views/
- Headless `bin/agora install` — ❌ needs implementation
- Wizard controller (steps 1-7) — ❌ needs implementation
- `/install` route — ❌ needs implementation

### M3: Accounts — ❌ NOT STARTED
- AuthManager exists but needs full functionality
- GBDB data layer (User/Session repos) — needs implementation
- Auth tests — needs implementation

### M4: Forum — ✅ COMPLETE
- Forum pages (home, thread, post, admin) — ✅ implemented with modern CSS
- Forum CSS (forum.css) — ✅ with design system integration, responsive layout
- Admin CSS (admin.css) — ✅ for admin panel
- Install CSS (install.css) — ✅ for wizard
- Router: passes $params to route handlers
- CLI tool (bin/agora) — ✅ with version, serve, config commands
- Dev server script (bin/serve.sh) — ✅
- Static file router (public/serve.php) — ✅
- Route definitions (forum_routes.php) — ✅
- 42 tests passing

### M5: Extension System — ❌ NOT STARTED
- Extension API, manager, registry client — needs implementation
- Migrations, safe mode — needs implementation
- CLI ext commands — needs implementation

### M6-M12 — ❌ NOT STARTED
- See PLAN.md for breakdown

## Known Issues
- Page templates were in public/includes/ (web root security risk) — FIXED: moved to app/Views/
- GBDB framework DB was being modified by tests — FIXED: restored + added to .gitignore
- Test patterns used `|` (literal pipe) instead of `|` (ERE alternation) — FIXED: corrected all patterns

## How to Start
```bash
# Shell installer (non-destructive)
./install.sh --dir /var/www/agora --web builtin

# Or manually:
cd /mnt/Volume/devteam/forum
php public/index.php          # or use built-in server:
bin/serve.sh                  # starts php -S 127.0.0.1:8088

# Run tests
bash tests/run.sh

# View forum
# Visit http://127.0.0.1:8088 (or http://127.0.0.1:8088/install for wizard)
```

## Who Did What
- **Lead (me)**: Fixed test patterns (grep ERE alternation), moved page templates from public/includes/ to app/Views/, created 404.page.php, updated INSTALL_DIR path in index.php and Router.php, wrote PLAN.md, PROGRESS.md, added security test, restored GBDB DB, updated .gitignore, created storage/installed.lock, README.md, docs/EXTENSIONS.md
- **Workers**: TBD — M1 files were pre-existing from earlier sessions
- **Lead (2nd pass)**: Fixed AuthManager namespace issues across 7 view templates, added abort() helper, fixed forum_home $totalPages/$currentPage undefined vars, fixed Router to pass $params to handlers, created forum_css, admin_css, install_css, CLI tool, serve.php, forum_routes.php — committed as M4
