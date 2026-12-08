# Project "Moothold" - a modern, modular community forum on the GBDB / GreenQL framework (spec v2)

Moothold is a self-hosted forum in the spirit of XWiki's distribution model:

- **Core** (this repository): a small, complete, bare-bones forum, a basic shell installer, a web setup wizard,
  an extension manager and an updater. A fresh install is empty and works without any extension.
- **Official extensions, themes, language packs and flavors** live in a second repository,
  `../moothold-extensions` (later on GitHub), and are published as a static, signed extension registry on GitHub Pages.
  The core downloads, installs and updates them from that registry, chosen by the admin in the web UI.
- The official extensions are maintained together with the core and released in lock-step, so the
  "all-in-one package" works without third-party plugins that break on upgrades (the most common complaint
  about Flarum, Discourse, XenForo and phpBB).

PHP 8.1+ (tested on 8.4) and the GBDB framework already in this directory (`gbdb_framework/`, docs in `docs-gbdb/`,
German). No other database, no Composer packages, no CDN, no Node build step: everything is plain PHP, CSS and small
vanilla JS. UI language German, English as the second language; every text lives in language files.
GBDB is zlib-licensed: keep `LICENSE.txt` of the framework and credit it in the README.

---

## 0. Ground rules for the build

- **Read the framework docs first** (`docs-gbdb/04`, `05`, `06`, `10`, `11`, `12`, `13`, `18`) and write
  `docs/GBDB_CHEATSHEET.md` before any worker writes GBDB code: the exact PHP calls this project uses
  (createInstance/withInstance, createDatabase, createTable, insertData, getData with filter, editData, deleteData,
  page, fulltext, Auth::*, Route, Validate, Cache) with one example each, every example verified by running it with
  `php`. Every worker spec must point to this cheat sheet: the workers have never seen GBDB.
- GBDB status (docs 18): simple reads are stable; complex WHERE, joins, transactions and unique indexes are
  beta/experimental. Keep queries simple, filter/join in PHP, enforce uniqueness in PHP, and keep one data access
  layer (`app/Repo/*.php`) so storage details stay in one place. Extensions get their own tables through the
  migration API (section 3), never by touching core tables directly.
- Security is a feature: CSRF token on every write request (`app/Security/Csrf.php`, the framework has none),
  every output escaped (`e()`), passwords only via the framework's hashing, uploads validated by type + size +
  image re-encoding (GD), rate limits on login/register/post, extension packages verified (section 3.4).
- Mail: a `Mailer` interface with transports `file` (writes `storage/mail/*.eml`, default and used by the tests),
  `sendmail` and `smtp` (own minimal SMTP client with STARTTLS + AUTH LOGIN/PLAIN), chosen in the wizard/admin.
- Fresh secrets per install: the copied `gbdb_framework/.config/.runtime/` holds the upstream author's key material.
  Find out from the docs (02, 12, 15) how keys and the setup token are created; the installer creates new ones.
- **No demo content, ever.** Nothing is pre-filled: no categories, users, threads or sample texts.
- Repository layout of the core:
  ```
  install.sh              basic shell installer (section 2.1)
  public/index.php        front controller (the only web root); public/assets/ (core CSS/JS/icons)
  app/                    Core (Kernel, Router, Http, Security, Repo, Services, Controllers, Views, Lang),
                          Extension/ (manager, registry client, hooks, migrations), Install/ (wizard)
  extensions/             installed extensions (written by the extension manager, not committed)
  storage/                config, data, uploads, mail, logs, cache, backups, packages (not web-accessible)
  bin/moothold               CLI: install, ext:list/install/enable/disable/update/remove, update, cron, safe-mode, backup
  tests/                  automated tests (section 7)
  docs/                   cheat sheet, admin guide, extension developer guide
  ```
- Extensions repository layout (`../moothold-extensions`, its own git repo, already initialised):
  ```
  extensions/<vendor>/<name>/extension.json + code      one folder per extension, theme, language pack, flavor
  tools/build.php        packs every folder into dist/packages/<id>/<id>-<version>.zip, writes dist/index.json
  tools/sign.php         signs dist/index.json with Ed25519 (sodium) -> dist/index.json.sig
  tools/keygen.php       creates the signing key pair (private key stays out of git: keys/ is .gitignored)
  dist/                  build output = the static registry that GitHub Pages serves
  .github/workflows/pages.yml   builds dist/ on every push to main and deploys it to GitHub Pages
  tests/                 every extension's tests run against a checked-out core
  ```
- Run locally: `bin/serve.sh` -> `php -S 127.0.0.1:8088 -t public public/index.php`; the test registry is served
  with `php -S 127.0.0.1:8098 -t ../moothold-extensions/dist`.
- Every milestone ends green: all tests pass, then commit in the repository you changed.

---

## 1. Core (bare bones, always installed)

The core alone is a complete, secure, modern-looking forum. Everything else is an extension.

### C1 Foundation
- Front controller, router, layout template with **view slots** (named places extensions can render into:
  `head`, `nav.main`, `nav.user`, `sidebar`, `thread.header`, `post.footer`, `post.actions`, `composer.toolbar`,
  `profile.tabs`, `settings.tabs`, `admin.menu`, `admin.dashboard.widgets`, `footer`), error pages 404/403/500,
  config, language files (de, en), `e()`, flash messages, CSRF middleware, maintenance mode page.
- **Default theme "Moothold"** (light + dark, section 6) is part of the core so a bare install looks finished.

### C2 Accounts and access
- Local accounts: register (username, email, password twice, honeypot, min. form time 3 s), login with username or
  email, logout (POST + CSRF), remember me, password change, password reset via token mail, email verification.
- Registration modes: open, admin approval, invite-only (admin invite links), closed.
- Admins can create accounts ("must change password on first login"), edit, suspend (until date + reason), ban,
  delete (anonymise as "deleted user").
- **Local administrators always keep a local login** (`/login?local=1`) even when an SSO extension is configured as
  the only login method: a broken SSO setup must never lock the owner out.
- **Auth provider interface** (`app/Core/Auth/AuthProvider.php`): login buttons, callback route, identity linking
  table (provider, subject, user id). OIDC, LDAP etc. plug in here as extensions.
- Groups and permissions: roles admin/moderator/member/guest plus custom groups; permissions per category
  (view, read, start thread, reply, upload, moderate). Extensions register their own permissions.
- Login rate limit: 5 failed attempts / 15 min per IP+account, then lock with a clear message.

### C3 Forum
- Categories with sub-categories (order, description, colour, icon, per-category permissions).
- Threads (title, body, views, reply count, last post info, pinned, locked), posts with a safe markdown renderer
  (headings, bold/italic, lists, links with `rel="nofollow ugc"`, code blocks with language label, quotes, tables,
  images from own uploads; NO raw HTML), quote-reply, edit with edit history (visible to mods), soft delete +
  restore, image uploads (re-encoded, max size setting), pagination (20 posts/page), "jump to first unread",
  "search inside this thread", live preview in the composer.
- Lists: latest, unread, my threads, per category. Basic search (GBDB `fulltext` over titles and posts).
- Profiles: avatar (upload re-encoded to 256 px or generated identicon), display name, bio, join date, post count,
  last activity. Member list. Settings page: profile, password, email, notification preferences, theme
  (light/dark/system), language.
- In-app notifications (core types: reply in my thread, quote, moderation action): bell with unread count
  (JSON endpoint polled every 30 s), mark read / all read. Extensions add notification types.

### C4 Moderation and administration
- Report post/user -> moderation queue (resolve / dismiss / act). Mod tools: pin, lock, move, soft delete/restore,
  edit, suspend, ban. Audit log of every moderation and admin action.
- Admin area: dashboard (users, threads, posts per day as simple SVG charts; update notices; onboarding checklist
  after install: create first category, registration mode, login methods, logo/colours, legal pages), forum
  settings (name, logo, favicon, base URL, language, timezone, mail transport + "send test mail"), categories,
  users/groups/permissions, legal pages (imprint / privacy policy / rules - required in Germany, editable markdown,
  linked in the footer), maintenance mode.
- **Backup / restore**: one-click backup of data + uploads + config into `storage/backups/*.zip` (also before every
  update), download, restore from the admin area and `bin/moothold backup`.
- Privacy (GDPR, core because it is a legal requirement): download my data (JSON), delete my account.

### C5 Extension manager, updater and setup wizard (sections 2-4)

### C6 URL contract (the supervisor's acceptance tests rely on these paths)
`/` home (categories + latest threads), `/c/<id>-<slug>` category, `/t/<id>-<slug>` thread (reply form at the
bottom for members), `/new` new-thread form (category select; guests -> login), `/search?q=`, `/latest`, `/unread`,
`/register`, `/login`, `POST /logout`, `/u/<username>` profile, `/settings`, `/notifications`, `/legal/imprint`,
`/legal/privacy`, `/legal/rules`, `/admin`, `/admin/categories` (list + create form), `/admin/users`,
`/admin/settings` (incl. registration mode), `/admin/extensions`, `/admin/logs`, `/admin/backups`, `/install/`.
Registration mode after a fresh install: `open`. Every link the UI shows must lead to a working page.

### C7 CLI / tooling contract (the supervisor's acceptance test part 3 relies on it)
Extensions repository (`../moothold-extensions`), keys are Ed25519 via PHP `sodium`, files base64:
- `php tools/keygen.php --output-dir DIR` -> `DIR/registry.pub`, `DIR/registry.key`
- `php tools/build.php --all --base-url URL --output DIR` -> `DIR/index.json` + one zip per package; every package
  entry has `id`, `type`, `version` (or `versions[]`), `sha256`, `size`, `download_url` (absolute, under URL)
- `php tools/sign.php DIR/index.json --key-file KEYFILE` -> `DIR/index.json.sig` (detached signature of the bytes)
Core (`bin/moothold`, exit code 0 only on real success, non-zero on any error or unknown command):
- `install ... --flavor bare|community|support|intranet [--extensions a,b] --registry URL --registry-key FILE`
  resolves the flavor's dependencies from the registry, downloads, verifies (signature + sha256), unpacks to
  `extensions/<vendor>/<name>/`, runs migrations and enables them
- `ext list` (one line per extension: id, version, enabled|disabled), `ext install <id> [--registry URL
  --registry-key FILE]` (a registry id, or a zip path), `ext enable|disable|uninstall <id>`
- `oidc add --slug S --issuer URL --client-id ID --client-secret SECRET [--auto-create] [--sso-only]`
- OIDC routes: `GET /auth/oidc/<slug>` (redirect to the provider) and `GET /auth/oidc/<slug>/callback`; the login
  page shows one button per configured provider linking to `/auth/oidc/<slug>`.

### C8 Web setup wizard contract (the supervisor's acceptance test part 4, `acceptance_wizard.py`, relies on it)
- Not installed (no `storage/installed.lock`): every page (`/`, `/login`, ...) redirects to the wizard under `/install`.
- Setup token: `storage/setup-token.txt` (>= 24 random chars). `install.sh` creates it; if it is missing, the first
  wizard visit creates it. The first wizard page names the file (`setup-token.txt`) so the owner can find it and has
  a field `setup_token`. A wrong token shows that step again with an error. Every later step and every wizard POST
  needs the accepted token (bound to the session). The file is deleted after the install.
- Every wizard form is a POST form with a non-empty CSRF field (`csrf_field()`); wrong CSRF -> 419 or the same step
  again with an error, never a raw JSON answer to a browser form.
- Field names: `site_name`, `base_url`, `language`, `timezone`, `mail_transport` (offers `none`), `username`,
  `email`, `password`, `password_confirm`, `flavor` (offers `bare`; `bare` works offline). Other fields are allowed
  and must have usable defaults. The test always submits the main form of the page with defaults + these values.
- The finished wizard leaves the same state as `bin/moothold install`: `storage/installed.lock`, the forum name on
  `/`, the admin can log in and open `/admin`; `/install/`, `/install/admin` and every other wizard URL answer 404.
- Links the core stylesheet `moothold_design.css`; no "Agora" anywhere.

---

### C9 Setup wizard contract (acceptance_wizard.py, owner decision 2026-12-08, section 2.2)
- `/install` no longer has a flavor step (a `flavor` field there is ignored by the test). After the install page,
  the admin's `/login` lands on `/admin/setup` until the wizard is finished or skipped.
- `GET /admin/setup` (admin, signed in) answers 200 with a POST form (CSRF field) that has a field `flavor`
  offering `bare` (works offline). Non-admins and guests get 403 / the login page.

## 2. Installation (like XWiki: a basic installer, then the web wizard)

### 2.1 `install.sh` (basic, non-destructive)
- `curl -fsSL <raw github url>/install.sh | bash` or run from a checkout. Options: `--dir /var/www/moothold`,
  `--web nginx|apache|caddy|builtin`, `--domain forum.example.org`, `--version x.y.z`, `--yes` (non-interactive),
  `--dry-run`. Interactive mode asks only these few questions (with sensible defaults).
- Detects the distro (Debian/Ubuntu apt, Fedora/RHEL dnf, Arch pacman, Alpine apk), checks PHP >= 8.1 and the needed
  extensions (curl, mbstring, openssl, sodium, gd, json, zip, fileinfo), offers to install missing packages (shows
  the exact command and asks before using sudo), downloads the core release (or uses the checkout), sets owner and
  permissions of `storage/` and `extensions/`, writes a web server config snippet for the chosen server (shown,
  only installed with confirmation) or starts the PHP built-in server for a quick test.
- Never overwrites an existing install (detects `storage/installed.lock` and offers `bin/moothold update` instead).
- Ends by printing the URL of the web setup wizard and a one-time setup token (also stored in `storage/`).
- `shellcheck`-clean if shellcheck is available; tested with `--dry-run` and with `--web builtin` into a temp dir.

### 2.2 Owner decision 2026-12-08: three stages - installer script, install page, setup wizard
**Stage 1 - `install.sh`** (section 2.1): gets the server ready. It NEVER asks for the admin account, the forum
name or anything else that belongs to the forum (remove the admin prompts). It ends with:
"Open http://<host>/install and enter this setup token: <token>".

**Stage 2 - install page `/install`** (short, technical, 4 steps, progress bar, Back/Continue): while the forum is not
installed every URL redirects here; the setup token is required (a stranger cannot take over a fresh install).
1. **Setup token + environment check** (PHP version, extensions, writable dirs, registry reachable yes/no).
2. **Basics**: forum name, base URL, language, timezone, mail transport (+ test mail).
3. **Administrator**: first local admin (username, email, password twice). Fresh secrets, the GBDB instance and
   all core tables are created here.
4. **Done**: the forum is installed (bare core, `storage/installed.lock`), `/install` is disabled (404), the admin is
   signed in automatically and goes straight to the setup wizard.

**Stage 3 - setup wizard `/admin/setup`** (admin only; opens automatically after stage 2 and on every admin login
until it is finished or skipped; can be re-run any time from `/admin` -> "Setup wizard"; never deletes data).
Friendly, visual, one topic per step, every step skippable, progress saved after each step:
1. **What kind of community?** - flavor cards read from the registry (field `flavor`):
   - *Bare bones* - core only (always available, also offline)
   - *Community* - reactions, mentions, private messages, polls, badges, trust levels, tags, bookmarks/watch,
     advanced search, link previews, RSS/SEO, anti-spam, drafts
   - *Support / Q&A* - solved answers, post voting, tags, advanced search, wiki posts, anti-spam
   - *Company / Intranet* - OpenID Connect SSO, 2FA, private categories, groups, announcements, API/webhooks
2. **Extensions**: every usable extension as a card (name, description, size, stability badge) grouped by area,
   checkboxes pre-set by the flavor; dependencies added automatically and shown. Placeholders hidden.
3. **Look**: theme, logo + favicon upload, accent colour (live preview), default light/dark/auto.
4. **Structure**: the admin types the first categories (name + description + colour); nothing is pre-filled
   (no demo content, owner decision 2026-12-06).
5. **Members and security**: registration mode (open / approval / invite only / closed), email verification,
   2FA required for admins/moderators (if auth-2fa chosen), OIDC provider (if auth-oidc chosen).
6. **Legal pages**: imprint / privacy / terms from the templates, editable.
7. **Install plan + apply**: list of what gets installed (versions, sizes), "Apply" with live progress (job
   endpoint; continues if the browser is closed), then a report with next steps and a button "Open my forum".
- Offline / registry unreachable: the setup wizard explains it, the forum stays on the bare core, and the admin can
  install extensions later or upload extension zips manually.
- `bin/moothold install --name ... --admin-user ... --admin-email ... --admin-password-stdin --flavor bare|community|...
  --extensions a,b,c --registry URL` does the same headless (used by the tests).

---

## 3. Extension system

### 3.1 Package format
An extension is a folder (zipped for distribution) with `extension.json`:
```json
{
  "id": "moothold/reactions", "name": {"de": "Reaktionen", "en": "Reactions"},
  "description": {"de": "...", "en": "..."}, "version": "1.0.0", "type": "extension",
  "requires": {"moothold": "^1.0", "php": ">=8.1", "php-ext": ["gd"]},
  "dependencies": {"moothold/notifications-plus": "^1.0"}, "conflicts": {},
  "category": "engagement", "icon": "smile", "screenshots": ["shot1.png"], "license": "MIT",
  "bootstrap": "src/Extension.php", "migrations": "migrations/", "assets": {"css": [], "js": []},
  "lang": "lang/", "settings": [{"key": "max_per_post", "type": "int", "default": 6, "label": {"de": "...", "en": "..."}}]
}
```
`type` is one of `extension`, `theme`, `language`, `flavor` (a flavor only lists dependencies). Versions are semver;
constraints support `^`, `~`, `>=`, `<`, exact and `*`.

### 3.2 Extension API (stable, documented in `docs/developers/extensions.md` with a tutorial "build your first extension")
The bootstrap class implements `Moothold\Extension\ExtensionInterface` (`register(Api $api)`, optional `boot`,
`onEnable`, `onDisable`, `onUninstall`). `Api` lets an extension: add routes (with permission + CSRF handling from
the core), listen to and dispatch events (`post.created`, `post.rendering`, `user.registered`, `user.login`,
`thread.viewed`, `cron.hourly`, ...), render into view slots, add assets, permissions, notification types,
markdown rules (through a safe extension point, never raw HTML), admin pages and settings forms (generated from the
`settings` schema), user settings tabs, profile tabs, auth providers, search filters, API endpoints, CLI commands,
scheduled tasks, and use its own tables through migrations (`up` / `down`, versioned, recorded per extension).
Themes provide CSS token overrides, optional template overrides and a preview image.
(GBDB has its own plugin concept, docs 11: reuse what fits, but the forum's extension API above is the contract.)

### 3.3 Lifecycle (Admin -> Extensions and `bin/moothold ext:*`)
- Browse/search the registry (cards with filters: category, installed, updates), details page with description,
  screenshots, versions, changelog, dependencies (green = ok, yellow = other version, red = incompatible).
- **Install plan**: resolve transitive dependencies against the running core version; refuse with a clear reason
  when incompatible. Install = download -> verify -> unpack to `extensions/<vendor>/<name>/` -> migrations -> enable.
- Enable / disable without data loss; uninstall with optional "delete data" (runs `down` migrations); orphaned
  dependencies are offered for removal.
- **Update**: per extension or "update all"; automatic backup first; migrations; files swapped atomically
  (unpack to a temp dir, then rename); automatic rollback when a migration or the boot check fails.
- **Safety**: an exception in an extension is caught, logged, the extension is disabled and the admin is notified;
  **safe mode** (`bin/moothold safe-mode on`, or `?safe_mode=<token>` for admins) boots without any extension.
- Manual zip upload (admins only; unsigned packages need an explicit "I trust this package" confirmation).

### 3.4 Registry (GitHub Pages) and trust
- Registry = static files: `index.json` (all packages: id, versions, `requires`, dependencies, sha256, size,
  download URL, changelog, release date; flavors; latest core release with download URL + sha256) and
  `index.json.sig` (Ed25519 signature, PHP `sodium`). The core ships the registry's public key and verifies
  the signature of the index and the sha256 of every downloaded zip; any mismatch aborts the install.
- Several registries can be configured (default: the official GitHub Pages URL; custom/company registries with
  their own public key). The index is cached (24 h), refreshed by the daily cron and on demand.
- **Core updates**: the dashboard shows "Moothold x.y.z is available" from the registry; one-click update = backup ->
  maintenance mode -> download + verify -> swap core files (never touching `storage/` and `extensions/`) ->
  migrations -> compatibility check of installed extensions (incompatible ones are disabled and listed) -> done,
  with rollback on failure. Optional automatic install of patch releases.
- Cron: `bin/moothold cron` (documented crontab line) plus a "pseudo-cron" fallback on page requests at most once per
  hour, for hosts without cron.

---

## 4. Official extensions (in `../moothold-extensions`)

What people ask for most in forum software (Flarum/Discourse/NodeBB/XenForo communities, admin forums,
r/selfhosted, 2024-2026): good search (incl. inside a thread and with filters), trust levels and badges,
SSO (OIDC/LDAP), anti-spam that works (a registration question beats captchas), link/media previews,
email digests, wiki posts, polls, solved answers, up-votes with "sort by votes", webhooks/API, statistics,
easy install and upgrades without broken plugins, light on resources (shared hosting / 1 GB VPS).

Build them in this order (each with its own tests, all registered in the registry):

| Priority | Extension id | What |
|---|---|---|
| 1 | `moothold/auth-oidc` | OpenID Connect SSO (section 4.1) |
| 1 | `moothold/auth-2fa` | TOTP two-factor (RFC 6238, otpauth URI + QR as inline SVG, 10 recovery codes, enforce for staff) |
| 1 | `moothold/anti-spam` | registration question (Q&A), honeypot+timing, optional StopForumSpam lookup, link limits for new users, first-post approval queue, word filter (block/replace) |
| 1 | `moothold/reactions` | reactions on posts (like, love, haha, wow, sad, thanks), one per user, toggle, counts, "who reacted" |
| 1 | `moothold/mentions` | @mentions with autocomplete, link + notification |
| 2 | `moothold/private-messages` | 1:1 and group conversations (max 10), unread state, leave, block user |
| 2 | `moothold/polls` | single/multiple choice, end date, results after vote or after end |
| 2 | `moothold/solved` | mark solution (author or mod), "solved" filter, solution shown under the first post |
| 2 | `moothold/post-voting` | up/down votes on replies, "sort by votes" |
| 2 | `moothold/tags` | tags (max 5 per thread), tag pages, tag filter |
| 2 | `moothold/bookmarks` | bookmarks, watch/unwatch thread, follow category, notifications |
| 2 | `moothold/trust-levels` | reputation from received reactions/solutions, trust levels 0-3 with configurable thresholds and limits |
| 2 | `moothold/badges` | automatic badges (first post, 10/100 posts, first solution, 1 year member, popular post) + manual badges, leaderboard (week/month/all) |
| 3 | `moothold/search-advanced` | filters (category, author, tag, date, solved, has-poll), sort, highlight, search-as-you-type |
| 3 | `moothold/link-previews` | rich previews for pasted links (OpenGraph/oEmbed fetched server-side with SSRF protection: no private IPs, timeouts, size limit, cache) + privacy-friendly click-to-load video embeds |
| 3 | `moothold/drafts` | draft autosave (localStorage + server) |
| 3 | `moothold/wiki-posts` | posts that trusted users can edit together, with history |
| 3 | `moothold/notifications-plus` | email notifications and daily/weekly digest, per-type preferences, unsubscribe link |
| 3 | `moothold/seo-feeds` | RSS (latest, per category, per tag), sitemap.xml, clean URLs `/t/123-slug`, OpenGraph tags |
| 3 | `moothold/api-webhooks` | read-only JSON API (`/api/v1/...`, public data) with API keys, outgoing webhooks (HMAC-signed) on events |
| 3 | `moothold/statistics` | privacy-friendly analytics for admins (no cookies, no IPs stored), CSV export |
| 3 | `moothold/announcements` | announcement banner (dismissable, per group, start/end date) |
| 4 | `moothold/pwa` | web app manifest, icons, offline page, optional web push notifications (VAPID) |
| 4 | `moothold/auth-ldap` | LDAP/Active Directory login (only if `php-ldap` exists) |
| themes | `moothold/theme-midnight`, `moothold/theme-paper`, `moothold/theme-high-contrast` | additional themes (default theme stays in core) |
| languages | `moothold/lang-fr`, ... | optional language packs (de + en are in core) |
| flavors | `moothold/flavor-community`, `moothold/flavor-support`, `moothold/flavor-intranet` | dependency sets for the wizard |

### 4.1 `moothold/auth-oidc` (single sign-on)
- Generic OIDC client: Authorization Code flow + PKCE S256, `state`, `nonce`; works with Keycloak, Authentik,
  Authelia, Zitadel, Microsoft Entra ID, Google, GitLab and any standard provider; own code with PHP `openssl` + `curl`.
- Admin UI per provider: display name, button label/colour, issuer URL (discovery via
  `/.well-known/openid-configuration`), client ID, client secret (stored encrypted with the install's secret key),
  scopes (default `openid profile email`), claim mapping (username, display name, email, groups), "test connection"
  (fetches discovery + JWKS and shows the result). Multiple providers; option "SSO only" (local admins keep their
  break-glass login, section C2).
- ID token validation: signature against the JWKS (RS256 and ES256, key rotation via `kid`, JWKS cache refreshed
  on unknown `kid`), `iss`, `aud`, `exp`/`iat` with small clock skew, `nonce`; reject `alg=none` and HS*.
  Optional userinfo call.
- Accounts: first login auto-creates the account (setting) with a unique username from the mapped claim, or links
  to an existing local account only after the user proves the local password (never auto-link by email unless the
  provider says `email_verified` AND the admin enabled "trust verified email"). Users link/unlink providers in
  their settings. Group/role mapping (provider groups -> forum roles/groups) applied on every login; "allowed
  groups" can deny login. Local logout always; RP-initiated logout when `end_session_endpoint` exists.
- Tests with `tests/mock_oidc.py` (Python stdlib mini provider: discovery, JWKS with an RSA key generated by
  `openssl`, authorize/token endpoints, configurable claims and error cases): login creates the account, second
  login reuses it, role mapping, wrong `aud` / expired / bad nonce / bad signature / tampered state rejected,
  local admin login still works in SSO-only mode.

---

## 5. Non-functional requirements
- Page render < 300 ms with test data of 60 threads / 400 posts (created by the tests, never shipped).
- Runs on shared hosting and a 1 GB VPS: no daemons required, file-based GBDB, pseudo-cron fallback.
- No PHP warnings/notices (E_ALL in dev, logged in prod). All forms: server-side validation with field-level
  errors and old input preserved. Accessible (labels, aria, keyboard navigation, visible focus).
- The core works with zero extensions installed and with every official extension installed together.

## 6. Design: it must look modern (2025/2026 standard, comparable to Discourse / Flarum / Linear)
- Design system in `public/assets/css/` (core theme "Moothold"): CSS custom properties (colour tokens, spacing scale
  4/8/12/16/24/32, radius 8-12 px, shadows), system font stack (`system-ui, -apple-system, "Segoe UI", Roboto,
  sans-serif`), 16 px base, line-height 1.6, max content width ~1100 px. Themes only override tokens (+ optional
  templates), so every extension automatically matches every theme.
- Light and dark from the same tokens (`prefers-color-scheme` + per-user toggle), WCAG AA contrast in both.
- Sticky top bar (logo, search, new-thread button, notification bell with badge, avatar menu); thread lists as
  clean cards/rows with avatar stack, category colour chip, reply/view counts, relative time ("vor 5 Min.");
  thread view with avatars, role chips, action buttons; extension UI uses the same components (documented in
  `docs/developers/extensions.md`: buttons, cards, chips, forms, modals, toasts, empty states).
- Inline SVG icon set (`app/Views/icons.php`, Lucide-style paths), no emoji as icons.
- Micro-interactions: hover/focus states, 150-200 ms transitions, skeleton/loading states, toasts, friendly empty
  states, `prefers-reduced-motion` respected. Mobile first: works at 360 px without horizontal scrolling.
- The setup wizard and the extension manager get the same care (they are the first thing a new owner sees).
- Every page is checked in the browser on desktop AND mobile and rated with `devteam-browser look`; target >= 8/10.

## 7. Tests (definition of done)
- `tests/run.sh` (core repo): builds the extension registry from `../moothold-extensions` into a temp dir with a test
  signing key, serves it on 127.0.0.1:8098, runs `bin/moothold install` headless on a fresh temp instance, starts
  `php -S 127.0.0.1:8099`, runs all tests, stops the servers, exits non-zero on any failure.
- Python 3 stdlib HTTP end-to-end tests (`unittest`, `urllib`, `http.cookiejar`) + `php tests/unit/*.php` for pure
  units (markdown renderer, CSRF, validation, semver constraints, dependency resolver, signature check, slug).
- Must be covered: install.sh `--dry-run`; the web wizard end to end (bare and community flavor); setup token
  required; wizard disabled after install; extension install/enable/disable/update/rollback/uninstall; tampered
  zip (bad sha256) and tampered index (bad signature) rejected; incompatible extension refused; failing extension
  auto-disabled; safe mode; core update from a test release; permissions (guest/member/mod/admin); CSRF rejection;
  XSS (`<script>` in posts renders escaped); rate limits; OIDC (section 4.1); backup + restore.
- Browser tests with `devteam-browser` (headless Chromium, see `devteam-browser --help`): `tests/browser/*.json`
  click-through flows (wizard -> first category -> register -> login -> thread -> reply -> react -> logout; extension
  install from the admin UI; moderation flow; PM flow) via `devteam-browser run --base http://127.0.0.1:8099 FILE`,
  plus `devteam-browser crawl http://127.0.0.1:8099/ --max 80` with zero problems.
- Each extension has tests in `../moothold-extensions/tests/` that `tests/run.sh` also runs.

## 8. Build order and milestones
1. **M1 Foundation**: cheat sheet, layout + design system + view slots, router, CSRF, `e()`, lang, test harness.
2. **M2 Install**: `bin/moothold install` (headless), web setup wizard steps 1-3 + 7, `install.sh`.
3. **M3 Accounts** (C2) and **M4 Forum** (C3) -> a usable bare-bones forum.
4. **M5 Extension system**: package format, API, manager UI, CLI, migrations, safe mode; registry tooling in
   `../moothold-extensions` (build, sign, Pages workflow); wizard steps 4-6; first extensions `moothold/reactions` and
   `moothold/mentions` to prove the API.
5. **M6 Moderation + admin + backup + privacy** (C4).
6. **M7 Updates**: extension updates with rollback, core updater, cron.
7. **M8** official extensions priority 1 (auth-oidc, auth-2fa, anti-spam), **M9** priority 2, **M10** priority 3,
   **M11** priority 4 + themes + flavors.
8. **M12 Polish**: design review of every page (desktop + mobile), docs (README with install guide, admin guide,
   extension developer guide), final crawl.
After each milestone: run tests, commit, update `PROGRESS.md` (done / open / known issues).
If time runs out: a smaller, fully working and tested core + extension system beats many broken features.

## 9. Publishing (done by the supervisor, not by the team)
The two repositories are published to GitHub only after they pass review: `moothold` (core, releases with zips) and
`moothold-extensions` (GitHub Pages registry). The team prepares everything (Pages workflow, README, LICENSE, release
script `bin/release.sh`) but never pushes anywhere. Until then the registry URL is configurable and the tests use
the local test registry.

---

## 10. Product goals v3 (added 2026-12-06 by the supervisor, after the core forum passed)

The owner wants Moothold to become a forum people actually choose: very user-friendly, everything important
manageable in the browser, deeply customisable, extensible by others, and visually distinctive (DESIGN.md).
Research basis (2025/26): admins of Discourse/Flarum/XenForo praise trust levels, search, uploads, tags, SSO,
digests and easy theming; they complain about hard upgrades, theme components that need developers, outdated
docs, and "lackluster" default design that underserves non-technical admins. Flarum's most downloaded extensions
are tags and file uploads. Digest emails and a clear first action for new members are the best-evidenced
engagement drivers; gamification helps some communities but is optional.

### 10.1 Rule: no config files after install
Everything an owner needs is in the admin UI (desktop and mobile). CLI stays for automation, never required.
- **A1 Appearance / Theme customizer** with live preview (iframe, changes applied instantly, "Publish" to save,
  "Reset"): forum name, tagline, logo (light + dark), favicon, social preview image, header banner image,
  page background image (optional), accent and highlight colour (with AA contrast warning), font pairing (bundled
  choices), corner radius, density (comfortable/compact), default light/dark/auto, homepage layout (latest list,
  categories, both), sidebar on/off, navigation menu editor (add/reorder links), footer text and links, custom CSS
  (advanced, with validation). Theme switcher with previews; import/export theme zip.
- **A2 Categories**: create, edit, delete (with move-threads), drag-and-drop order, subcategories, colour, icon,
  banner image, description, per-group permissions (see / start threads / reply), private categories.
- **A3 Users and groups**: search/filter/sort, profile edit, suspend (duration + reason, user is told), ban,
  delete (keep or anonymise posts), groups with name/colour/badge, permission matrix (group x permission),
  invite links (single/multi use, expiry), CSV export.
- **A4 Registration and safety**: mode (open / approval / invite / closed), email verification, registration
  question, honeypot, word filter, link limits for new users, first-post approval queue, rate limits.
- **A5 Email**: SMTP/sendmail settings with "send test mail", editable templates (subject/body with variables),
  digest schedule.
- **A6 Moderation**: reports (flag post with reason) queue, approval queue, actions (approve, hide, delete, warn,
  suspend), lock/pin/move/merge/split threads, audit log of every staff action.
- **A7 Extensions**: browse the registry with cards and screenshots, install/update/enable/disable/uninstall,
  generated settings forms; "Setup assistant" re-run. **A8 Updates**: core update banner + one click.
  **A9 Backups**: create, download, restore (with confirmation), schedule. **A10 Legal pages** editor.
- **A11 Dashboard**: onboarding checklist for new owners (set logo, create categories, write rules, configure
  mail, invite first members), stats (new members, posts, active members 7/30 days, charts as inline SVG),
  health checks (PHP, disk, cron last run, mail, updates).

### 10.2 Member features (core unless marked [ext])
- Image uploads and attachments: drag-and-drop/paste, progress, server-side resize + EXIF strip, WebP variants,
  size/type limits and per-group quotas set in A4, lightbox. Avatar upload with crop, profile cover image.
- Composer as in DESIGN.md 4 (toolbar, preview, autosave drafts, @mentions [ext mentions], emoji picker with
  unicode emoji, quote-selected-text reply).
- Edit own posts with edit history ("bearbeitet" + diff for staff), delete own post, report post.
- Notifications centre (replies, mentions, quotes, reactions, moderation), per-type settings (web/email/off),
  watch/track/mute thread and category, daily/weekly digest [ext notifications-plus], unsubscribe links.
- New-member onboarding: welcome screen after registration ("Stell dich vor" thread CTA, pick interesting
  categories), "new member" marker on first posts, tips.
- "N new replies - show" banner in open threads and live notification count via Server-Sent Events (fallback:
  polling every 60 s).
- Keyboard shortcuts (j/k, r reply, / search, ? help), dark mode toggle, PWA [ext pwa], RSS [ext seo-feeds].
- Optional later [ext]: real-time chat channels with "promote to thread", events/calendar, Q&A voting.

### 10.3 Theme SDK
- A theme is a package of type `theme` with `theme.json`: id, name, version, author, license, screenshots,
  `extends` (parent theme, inheritance like XenForo style properties), `tokens` (light + dark colour sets, fonts,
  radius, density, shadows), `images` (named slots: logo, logo_dark, favicon, banner, background, empty-state
  illustrations, category images, with defaults), `settings` schema (types: color, image, font, select, toggle,
  text, range) that the customizer renders automatically, `templates` (overrides of named view slots only),
  `assets` (css/js), `fonts` (bundled woff2).
- `bin/moothold make:theme vendor/name [--extends moothold/default]` scaffolds a working theme with a screenshot
  placeholder and README; `bin/moothold theme:validate` (schema, contrast, missing assets); `bin/moothold theme:pack`.
- Customizer changes are stored as a "child customisation" of the active theme, exportable as a theme zip, so an
  admin can turn their tweaks into a shareable theme without code.
- `docs/developers/themes.md`: tutorial "your first theme in 15 minutes" with screenshots, token reference, slot reference.
- Official themes in the extensions repo must use the SDK (no hacks) and each ships real screenshots.

### 10.4 Extension SDK
- `bin/moothold make:extension vendor/name` scaffolds extension.json, bootstrap class, a route + view, a migration,
  lang files, a settings field and a real test. `bin/moothold ext:pack` builds the zip, `bin/moothold ext:validate`.
- Dev mode (`MOOTHOLD_DEV=1`): no caches, readable error page with stack trace for admins, hook/event inspector.
- `docs/developers/extensions.md`: tutorial "build your first extension in 10 minutes", full API reference (events, slots,
  permissions, settings, migrations, CLI, API endpoints) generated from code (`bin/moothold docs:hooks`), UI component
  reference (DESIGN.md components), publishing guide (PR to moothold-extensions, CI builds and signs).
- `examples/hello-world` extension that uses every major API point and is covered by tests.

### 10.5 Milestones v3 (after the platform acceptance test part 3 passes)
- **M13 Design overhaul**: implement DESIGN.md everywhere (core pages, wizard, admin, error pages), light + dark,
  desktop + mobile; screenshots of every page checked by the team, then by the supervisor.
- **M14 Admin in the browser**: A1-A11 (A1 customizer can start with tokens + images + layout).
- **M15 Uploads, composer, notifications, onboarding** (10.2).
- **M16 Theme SDK** (10.3) incl. the three official themes rebuilt on it. **M17 Extension SDK** (10.4).
- **M18** Real implementations (no stubs) of the official extensions, priority 1 first, each with tests.
The supervisor adds acceptance test part 4 (everything in 10.1 done through the web UI only, no CLI) and a
visual review per milestone.

### 10.6 BETA 1 scope (owner decision 2026-12-07 - this is the next release; everything else waits)
Beta 1 = a forum an owner can install from a fresh clone and run for real people, fully managed in the browser:
1. **M14 complete** - every part of A1-A11 usable in the web UI (no config files, no CLI needed after install).
2. **M15 core parts** of 10.2: image uploads + attachments (limits, EXIF strip, resize), avatar upload, composer
   (toolbar, preview, server draft autosave, quote reply), edit own post with history, notifications centre
   (replies, quotes, moderation) with per-type web/email setting, watch/mute thread, new-member onboarding screen,
   "N new replies" banner (polling is fine). Keyboard shortcuts and SSE are optional.
3. **Priority-1 extensions REAL** (no stubs, each with tests, stability "beta" in tools/stability.json):
   auth-oidc, auth-2fa, anti-spam, reactions, mentions. All other extensions stay "placeholder" (hidden).
4. **Beta hardening**: fresh-clone install (install.sh + wizard) walked through on staging, OWASP basics re-checked
   (CSRF, XSS escaping, authz on every admin route, upload validation, rate limits on login/register/reset),
   docs/handbook updated for every admin page, CHANGELOG.md, version string `0.9.0-beta.1`.
OUT of Beta 1 (after the release): M16 Theme SDK, M17 Extension SDK, priority 2-4 extensions, PWA, chat, SSE.
Order: M14 rest -> M15 core -> priority-1 extensions -> hardening. The supervisor tags the release (owner's OK).
