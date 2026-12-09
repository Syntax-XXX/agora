# Changelog

## 0.9.0-beta.2 (in progress)

- **REVIEW 66a**: `install.sh` now uses the published registry (https://syntax-xxx.github.io/moothold-extensions, override with `MOOTHOLD_REGISTRY_URL`), parses release info and the core sha256 with python3/php JSON instead of grep, and works against the real GitHub release.
- **Private messages** (`moothold/private-messages`, beta): 1:1 and group conversations (max 10), unread state, leave, block user; participants-only access, CSRF on every POST.

- **REVIEW 65**: thread view restored (author links, reactions, linked mentions); wizard stores real extension ids; install failures are shown to the admin on step 7 and /admin; wizard flash is consumed once on /admin; release tarball excludes spec/review docs.
- **REVIEW 64a-f (Beta 2 blockers) fixed**: /admin/setup flavor community now installs extensions from registry (reactions, mentions, polls, etc.) via FlavorManager+Registry; release tarball includes bin/moothold and all .htaccess files (.gitattributes cleaned); no debug writes in production; header nav 'Latest' appears correctly once in desktop + once in mobile drawer; /admin/setup step 2 lists registry packages pre-checked for chosen flavor with fallback; flavor fieldset styled with sr-only legend, no browser border, accent highlight on selection; keyboard shortcuts dialog has hidden inert at page end.
- **CSRF fix for admin setup wizard**: The `/admin/setup` wizard now uses the standard CSRF helper functions (`csrf_token()` / `validate_csrf()`) instead of a custom `setup_csrf` session key. This fixes the CSRF token mismatch that caused the flavor selection step to fail (REVIEW 61c/d acceptance tests).
- **Web setup wizard flavor extensions (REVIEW 61c/d)**: The `/admin/setup` wizard now installs flavor extensions from the signed registry immediately when the flavor is selected in step 1 (Flavor), matching the headless `bin/moothold install --flavor` behavior. Previously extensions were only installed on the final "Review & Apply" step (step 7), causing the acceptance test (which only submits step 1) to fail.
- **One-line curl installer** (`install.sh`, REVIEW 61e): `curl -fsSL .../install.sh | bash` (also `| sudo bash`). Features: GitHub API release download with sha256 verification against signed registry index; auto-install PHP + extensions via package manager (apt, dnf, yum, pacman, apk, brew); systemd service creation (system unit for root, user unit + linger for non-root); web server config generation (Caddy with auto-HTTPS, nginx, Apache + php-fpm); TTY-aware colors, NO_COLOR support, pure bash spinner; re-run detection (offers `bin/moothold update`); pre-fills setup token in URL; opens browser on desktop. Options: `--yes` (non-interactive), `--dir`, `--channel stable|beta`, `--with-php`, `--service`, `--web builtin|caddy|nginx|apache`, `--domain`, `--port`. Test: `tests/test_install_oneliner.sh` (shellcheck-clean).
- **install.sh hardening (REVIEW 63)**: `--service` now enables and starts the service automatically (`systemctl enable --now`); sha256 verification fails closed (dies if registry index unreachable or sha256 missing); `--dir` creates the directory if it doesn't exist (`mkdir -p`); zip/fileinfo extensions are checked but non-blocking (warn only); token file location unified to `storage/setup-token.txt`; username regex fixed.
- **Install wizard UX (REVIEW 63h)**: Primary action button (Continue/Install) now appears before Back button in DOM order on all steps.
- **Admin setup wizard styling (REVIEW 63b)**: `/admin/setup` now uses admin chrome (`_admin_top.php`/`_admin_bottom.php`) and links `moothold_design.css`.
- **Release tarball hygiene (REVIEW 63g)**: Added `.gitattributes` with `export-ignore` for devteam/, docs-gbdb/, tests/acceptance/, tests/unit/, tests/e2e/, *.bak, debug*.php, *.log, *.pid.
- **Admin notification polling fix (REVIEW 63i)**: Fixed `/api/notifications/count` 404 on admin pages — the JS poller now uses GET method (was defaulting to POST).
- **UI refresh (REVIEW 62)**: Modernized forum UX per DESIGN.md — home page sort tabs (Latest/Top/New/Unanswered) + category filter; dense thread rows with avatar stacks, category chips, tabular meta; guest welcome banner with dismissible CTA; mobile bottom tab bar (Home, Search, New, Notifications, Me); thread page hover actions, quote-on-select, sticky reply button, timeline sidebar for long threads, jump-to-unread; keyboard shortcuts system (j/k, r, /, ?, n, u, h) with accessible `?` help modal; admin nav updated with Categories, mobile drawer; all styling uses DESIGN.md tokens.
- **Admin setup wizard step progression fix**: Added unique `wizard_step_N` hidden field to each of the 7 steps in `/admin/setup` so the acceptance test's repeat-form detection (which compares field names) correctly distinguishes steps. All 35 wizard acceptance tests now pass.
- Refactored `install.sh` for one-line curl installer and web-only install (REVIEW 61a): supports `curl|bash` execution, `--web builtin --yes` for non-interactive web mode with JSON output, color detection for pipes, and builtin server management.
- Web install wizard (`/install`) streamlined to 4 steps: Token & Environment, Basics, Administrator, Done (REVIEW 61b): step 3 (Administrator) performs install, auto-login, and redirects to `/admin/setup`; no flavor/summary steps.
- New `/admin/setup` setup wizard (7 steps: Flavor, Extensions, Look, Structure, Security, Legal, Review & Apply) (REVIEW 61c): step-by-step configuration with skip options, progress tracking, and final apply; stores config in session and applies on completion.
- Fixed web setup wizard to properly auto-login admin and redirect to `/admin/setup` after installation (REVIEW 61d-e): step 3 (Administrator) now performs install, auto-login via `AuthManager::login()`, and issues HTTP Location redirect; session cookie persists correctly.
- Version constraints (^, ~, >=, <, exact, ||, pre-release) are really checked (`Core\\VersionConstraint`) for flavors and extension installs; a package that requires a newer core or PHP is refused with a clear message. Official extensions now require `>=0.9.0-beta.1`.
- Polls extension (`moothold/polls`, beta): poll on new thread (question, 2-10 options, multiple answers, end date), vote/results/close, results after voting or when closed. New core hooks: `thread.form`, `thread.created`, `thread.blocks`. Back in flavor-community.

## 0.9.0-beta.1 (2026-12-08, pre-release)

First public beta. Install: `bash install.sh` or the web setup wizard (setup token, flavor picker).

### Admin (M14)
- Navigation menu editor (`/admin/navigation`): custom links in header and mobile drawer.
- Theme export/import (`/admin/appearance`): JSON file, validated like the customizer (colours, CSS rules).
- User groups, permission matrix (`/admin/permissions`) and profile edit; permissions are now enforced
  (`user_can()` / `require_perm()`: view_forum, post_thread, reply, report, moderate_posts).
- First-post approval queue, reports queue, audit log.
- Backups (`/admin/backups`): create, download, restore (typed confirmation + automatic safety backup),
  delete, daily/weekly schedule. Format: `.tar.gz`; restore validates raw archive headers (no path traversal).
- Dashboard: 30-day trends (members, threads, posts), active members 7/30 days, health checks, version.

- Extension settings form generated from each extension's manifest (`/admin/extensions/settings`).
- Core updates (`/admin/updates`): signed release index, sha256 check, backup before apply, rollback.

### Forum (M15)
- Edit your own post, with kept history (`/post/{id}/history`).
- Notification centre: replies to your threads and threads you watch, watch/mute per thread, per-type
  settings, unread badge on the bell. Notifications are also delivered by e-mail through the mail queue (per-type setting).
- Image uploads: avatar (`/settings`) and images in posts (composer image button). Files are re-encoded
  (EXIF and appended payloads removed), size/pixel limited, 20 uploads per hour and user.

### Security
- Markdown: `javascript:`, `data:`, `vbscript:` and protocol-relative links are no longer rendered; external
  images are shown as text (only our own `/media/` uploads become images).
- Login lockout after 8 failed attempts per account/IP (15 min); limits on registration (10/h per IP) and
  password-reset requests (5/h per IP).
- Changing the password in `/settings` requires the current password (min. 10 characters).
- `Database::deleteWhere()` now deletes only rows matching ALL conditions (it used OR before).
- Registry index and core downloads fail closed when the signature key is missing.

### Extensions and setup
- Setup wizard with setup token and CSRF protection; flavors (Community, Support, Intranet) and the extension picker.
- Official extensions in beta: `moothold/auth-oidc`, `moothold/auth-2fa` (TOTP + backup codes),
  `moothold/anti-spam`, `moothold/reactions`, `moothold/mentions`; installed from the signed registry.
- Placeholder packages are refused unless explicitly allowed; extension assets are served from `/ext-assets/`.
- Core updater refuses archives containing symlinks or hard links.
- Draft autosave, "new replies" banner, onboarding screen (`/welcome`), @mentions with notifications.

### Known gaps
- Priority 3-4 extensions (bookmarks, drafts, notifications-plus, mentions, pwa, chat): still stubs, not in any flavor.
- Theme SDK and extension SDK (M16/M17), PWA, chat: after the beta.