# Project: "Agora" - a modern all-in-one community forum on the GBDB / GreenQL framework

Goal: a complete, modern forum website where everything people usually have to assemble from many plugins
(Discourse/XenForo/Flarum/NodeBB add-ons) is built in. PHP 8.4 + the GBDB framework that is already in this
directory (`gbdb_framework/`, docs in `docs-gbdb/`, German). No other database, no Composer packages, no CDN:
everything local and self-contained. UI language German (all texts in a language file, English as second language).

## 0. Ground rules for the build

- **Read the framework docs first** (`docs-gbdb/04`, `05`, `06`, `10`, `12`, `13`, `18`) and write
  `docs/GBDB_CHEATSHEET.md`: the exact PHP calls this project uses (createInstance/withInstance, createDatabase,
  createTable, insertData, getData with filter, editData, deleteData, page, fulltext, Auth::*, Route, Validate,
  Cache) with one tested example each. Every worker spec must point to this cheat sheet - the workers have never
  seen GBDB. Verify each example by running it with `php` before relying on it.
- GBDB status (docs 18): simple reads are stable; complex WHERE, joins, transactions, unique indexes are
  beta/experimental. So: keep queries simple, do filtering/joining in PHP, enforce uniqueness in PHP, keep one
  data access layer (`app/Repo/*.php`) so storage details stay in one place.
- Security is a feature, not an add-on: every write request has a CSRF token (the framework has none - build
  `app/Security/Csrf.php`), every output is escaped (`e()` helper), passwords only via the framework's hashing,
  uploads validated by content type + size + re-encoding of images (GD), rate limits on login/register/post.
- No mail server exists here: mail is written to `storage/mail/*.eml` (a `Mailer` interface, file transport).
  Use `verifyMail: false` for Auth registration unless the mail flow is implemented via the file transport.
- Regenerate secrets: the copied `gbdb_framework/.config/.runtime/` contains the upstream author's key material.
  Find out from the docs (02, 12, 15) how keys/setup token are created and create fresh ones for this install.
- Structure:
  ```
  public/index.php        front controller (only web root), assets in public/assets (own CSS + small vanilla JS)
  app/                    Controllers, Repo (data access), Services, Views (PHP templates), Security, Lang
  storage/                uploads, mail, logs, cache (not web-accessible)
  tests/                  automated tests (see 3.)
  bin/                    setup.php (CLI alternative to the web installer), serve.sh
  ```
- Run locally: `bin/serve.sh` -> `php -S 127.0.0.1:8088 -t public public/index.php`.
- Every milestone ends green: all tests pass, then commit (`git add -A && git commit -m "M<n>: ..."`).

## 1. Features (the "whole package")

### M1 Foundation
- Front controller + router (framework `Route` or a small own router), layout template, error pages 404/403/500.
- Config file, language files (de, en), `e()` escaping, flash messages, CSRF middleware.
- **No demo content, ever.** A fresh install is empty: no categories, users, threads or sample texts. Everything is
  configured by the owner after installation.
- **First-run installer** (`/install`, the only page reachable while the forum is not installed; every other URL
  redirects there): step 1 environment check (PHP version, extensions, writable `storage/`), step 2 forum name,
  base URL, language, timezone, step 3 first local administrator (username, email, password twice), step 4 done.
  It creates the GBDB instance `agora`, base `forum`, all tables, fresh secrets, writes `storage/installed.lock`
  and is then permanently disabled (returns 404). `php bin/setup.php --name ... --admin-user ... --admin-email ...
  --admin-password-stdin` does the same from the CLI (used by the tests).
- After installation the admin is sent to the admin area with an onboarding checklist: create first category,
  set registration mode, configure login methods (local / OIDC), set logo/colours, write rules/terms page.

### M2 Accounts
- **Login methods are configurable in the admin area:** local accounts (username/email + password) and/or one or
  more **OpenID Connect providers** (see M2b). Local login can be restricted to admins only ("SSO only" mode), but
  **local administrators always keep a local login** (break-glass access, `/login?local=1`) so a broken OIDC
  configuration can never lock the owner out.
- Registration mode (admin setting): open, invite-only (admin creates invite links), admin-approval, closed.
  Admins can create accounts manually (with "must change password on first login").
- Register (username, email, password + confirmation, honeypot field, min. form time 3 s), login with username
  or email, logout (POST + CSRF), "remember me", password change, password reset via token (mail to file).
- Roles: admin, moderator, member; banned/suspended state with end date and reason.
- Login rate limit: 5 failed attempts / 15 min per IP+account, then lock with clear message.
- Optional TOTP two-factor authentication for local accounts (RFC 6238, own implementation, QR as inline SVG or
  otpauth URI text, 10 one-time recovery codes); admins can require 2FA for staff roles.

### M2b OpenID Connect (single sign-on)
- Generic OIDC client (Authorization Code flow + PKCE S256, `state` and `nonce`), works with Keycloak, Authentik,
  Authelia, Zitadel, Microsoft Entra ID, Google, GitLab and any standard provider. No Composer packages: own code
  using PHP `openssl` + `curl`.
- Admin UI per provider: display name, button label/icon colour, issuer URL (discovery via
  `/.well-known/openid-configuration`), client ID, client secret (stored encrypted with the install's secret key),
  scopes (default `openid profile email`), claim mapping (username, display name, email, groups claim),
  "test connection" button that fetches the discovery document and JWKS and shows the result.
- ID token validation: signature against the provider's JWKS (RS256 and ES256, key rotation via `kid`, JWKS cached
  with refresh on unknown `kid`), `iss`, `aud`, `exp`/`iat` with small clock skew, `nonce`. Reject `alg=none` and
  HS* with a public key. Optional userinfo endpoint call.
- Account handling: user identities table (provider, `sub`, linked user id). First login: auto-create account
  (setting on/off) with username from the mapped claim (made unique), or link to an existing local account only
  after the user proves the local password (never auto-link by email unless the provider marks `email_verified`
  AND the admin enabled "trust verified email"). Users can link/unlink providers in their settings.
- Role mapping: admin maps provider groups/roles claim values to forum roles (admin/moderator/member) and
  optionally to forum groups; mapping is applied on every login. "Allowed groups" setting can deny login.
- Logout: local logout always; optional RP-initiated logout (`end_session_endpoint`) if the provider offers it.
- Tests: `tests/mock_oidc.py` (Python stdlib) is a tiny OIDC provider for the test suite (discovery, JWKS with an
  RSA key generated by `openssl`, authorize/token endpoints, configurable claims and errors). E2E tests: login via
  OIDC creates the account, second login reuses it, role mapping, wrong `aud`/expired token/bad nonce/bad
  signature/tampered state are all rejected, local admin login still works with SSO-only mode.

### M3 Profiles
- Public profile: avatar (upload, re-encoded and resized to 256 px, default identicon), display name, bio
  (markdown), location, website, signature, join date, post count, reputation, badges, last activity.
- Settings page: profile, password, notification preferences, theme (light/dark/system), language.
- Member list with search and sort (newest, most posts, reputation). Online-now list (activity in last 5 min).

### M4 Forum core
- Categories with sub-forums (order, description, icon/color, per-category permissions: who may read/post).
- Threads: title, body, tags (max 5), views, reply count, last post info, pinned, locked, solved state.
- Posts: markdown (own safe renderer: headings, bold/italic, lists, links with rel=nofollow, code blocks,
  quotes, images from own uploads only; NO raw HTML), quote-reply, @mentions (link + notification),
  edit with edit history (who/when, previous versions visible to mods), soft delete (mods can restore).
- Pagination (20 posts/page), "jump to first unread", draft autosave (localStorage + server draft).

### M5 Engagement
- Reactions on posts (like, love, haha, wow, sad, thanks - one per user per post, toggle), counts.
- Reputation: received reactions; trust levels 0-3 (new users: max 2 links/post, no images, rate limit).
- Mark a reply as solution (thread author or mod) -> thread shows "solved", solution pinned below first post.
- Polls in threads (single/multiple choice, optional end date, results after vote or after end).
- Bookmarks, watch/unwatch thread, follow category.
- Badges (automatic: first post, 10/100 posts, first solution, 1 year member, popular post with 10 reactions).
- Leaderboard (week / month / all time).

### M6 Notifications and messages
- In-app notifications: reply in watched thread, @mention, quote, reaction, solution, PM, moderation action.
  Bell with unread count (polling every 30 s via small JSON endpoint), mark read / mark all read.
- Private conversations (1:1 and group up to 10), unread state, leave conversation, block user.
- Email digest option (written to storage/mail).

### M7 Discovery
- Full-text search over thread titles and posts (GBDB `fulltext`), filters: category, author, tag, date, solved.
- Lists: latest, top (day/week/month/all), unread, unanswered, my threads, by tag.
- RSS feeds (latest, per category), sitemap.xml, clean URLs (`/t/123-thread-title-slug`), OpenGraph meta tags.

### M8 Moderation and admin
- Report post/user with reason -> moderation queue (resolve / dismiss / act).
- Mod tools: pin, lock, move, merge threads, split posts, soft delete/restore, edit, warn, suspend, ban.
- Approval queue for trust level 0 users' first post (setting), word filter (block / replace list).
- Audit log of every moderation and admin action.
- Admin dashboard: stats (users, threads, posts per day - simple SVG charts), settings (forum name, logo,
  registration open/closed, rate limits, trust level thresholds), category management, user management,
  badge management, announcements banner.

### M9 Privacy, API, polish
- GDPR: download my data (JSON), delete my account (anonymise posts as "deleted user").
- Read-only JSON API: `/api/v1/categories`, `/threads?category=`, `/threads/{id}`, `/users/{name}` (public data only).
- Responsive design (mobile first), dark mode, keyboard navigation, accessible forms (labels, aria),
  web app manifest + icons, print-friendly thread view.
- No seed/demo script. Tests create their own data through the installer/CLI setup and the normal HTTP endpoints
  (or a test-only fixture helper under `tests/`, never shipped in `public/` or `app/`).

## 1b. Design: it must look modern (2025/2026 standard, comparable to Discourse / Flarum / Linear)
- Own design system in `public/assets/css/`: CSS custom properties (colour tokens, spacing scale 4/8/12/16/24/32,
  radius 8-12 px, shadows), one modern system font stack (`system-ui, -apple-system, "Segoe UI", Roboto, sans-serif`)
  or a locally hosted variable font, 16 px base, line-height 1.6, max content width ~1100 px.
- Light and dark theme from the same tokens (`prefers-color-scheme` + manual toggle stored per user), WCAG AA
  contrast in both.
- Layout: sticky top bar (logo, search, new-thread button, notification bell with badge, avatar menu), thread
  lists as clean cards/rows with avatar stack, category colour chip, tags, reply/view counts, relative time
  ("vor 5 Min."); thread view with avatars, author badges/role chips, reaction bar, quote/reply buttons.
- Inline SVG icons (own small icon set, e.g. Lucide-style paths copied into `app/Views/icons.php`), no emoji as icons.
- Micro-interactions: hover/focus states, 150-200 ms transitions, skeleton/loading states for AJAX, toasts for
  success/error, empty states with friendly text, `prefers-reduced-motion` respected.
- Mobile first: works at 360 px width without horizontal scrolling, bottom-sheet style menus on phones.
- Every page is checked in the browser (see 3.) on desktop AND mobile and rated with `devteam-browser look`;
  target score >= 8/10, fix what the review lists.

## 2. Non-functional requirements
- Page render < 300 ms with test data of 60 threads / 400 posts (created by the tests) on this PC (measure in tests with the PHP built-in server).
- No PHP warnings/notices (error_reporting E_ALL, display in dev, log in prod).
- All forms: server-side validation with field-level error messages, old input preserved.

## 3. Tests (the definition of done)
- `tests/run.sh`: starts `php -S 127.0.0.1:8099` on a fresh temporary GBDB instance, runs all tests, stops the
  server. Tests in Python 3 standard library only (`unittest`, `urllib`, `http.cookiejar`) as HTTP end-to-end
  tests, plus `php tests/unit/*.php` for pure PHP units (markdown renderer, CSRF, validation, slug, trust levels).
- Each milestone adds tests for every feature it adds, including permission tests (guest/member/mod/admin),
  CSRF rejection, XSS escaping (post containing `<script>` must render escaped), rate limits.
- Browser tests with the installed tool `devteam-browser` (headless Chromium, see `devteam-browser --help`):
  `tests/browser/*.json` click-through flows (register -> login -> create thread -> reply -> react -> logout,
  moderation flow, PM flow) run by `tests/run.sh` via `devteam-browser run --base http://127.0.0.1:8099 FILE`,
  plus `devteam-browser crawl http://127.0.0.1:8099/ --max 80` with zero problems (no JS errors, no 404/500,
  no PHP warnings, no overflow, no POST form without CSRF token).
- `tests/run.sh` must exit 0 at the end of every milestone.

## 4. Build order
M1 (incl. installer) -> M2 -> M2b (OIDC) -> M4 (basic) -> M3 -> M4 (complete) -> M5 -> M6 -> M7 -> M8 -> M9.
After each milestone: run tests, commit, update `PROGRESS.md` (done / open / known issues).
If time runs out: a smaller, fully working and tested forum beats a big broken one.
