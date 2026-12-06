# Architecture

Moothold is a plain PHP application without a build step. It runs on the bundled
[GBDB / GreenQL framework](https://github.com/Troyer05/gbdb_greenql_framework), which provides file-based storage,
so no database server is needed.

## Directory layout

```
public/              the only web-reachable directory: index.php, serve.php (built-in server router), assets/
app/
  Core/              router, database access, helpers, auth, moderation
  Controllers/       request handlers for larger areas (admin, …)
  Views/             page templates (*.page.php)
  Extension/         extension manager, extension API, migration runner
  Security/          CSRF, rate limiting, input handling
  Services/          updater and other services
  Lang/              interface strings (de, en)
forum_routes.php     the core routes
bin/moothold            command-line tool (install, extensions, OIDC, config)
extensions/          installed extensions (<vendor>/<name>/)
storage/             runtime data: settings, sessions, uploads, logs, extension state
gbdb_framework/      the storage framework; its data lives in GBDB_GQL/.DB/
tests/acceptance/    end-to-end acceptance tests
docs/                this documentation (MkDocs)
```

## Request flow

1. The web server sends every request that is not a file in `public/` to `public/index.php`.
2. `index.php` loads the helpers, starts the session, loads enabled extensions (unless safe mode is on) and lets
   them register routes and assets.
3. `Moothold\Core\Router::dispatch()` matches the path against the core routes from `forum_routes.php` and the routes
   registered by extensions, then calls the handler.
4. Handlers render a view from `app/Views/` or return JSON for API routes.

## Security model

- **CSRF**: every state-changing request (POST) needs a valid token. Extension routes get CSRF protection by default.
- **Output**: views escape user content; Markdown is rendered to a safe subset of HTML.
- **Passwords**: stored as hashes with PHP's `password_hash()`.
- **Sessions**: HTTP-only cookies, `SameSite=Lax`.
- **Extensions** run with the forum's permissions. That is why registry installs are signed and hash-checked (see
  [Registry](registry.md)), and why safe mode exists.

## Tests

The `tests/acceptance/` suite starts a real forum on a free port and drives it over HTTP: installation, accounts,
threads, search, security checks, extension installs from a signed registry and the complete OIDC flow against a
built-in mock identity provider. See [Contributing](contributing.md).
