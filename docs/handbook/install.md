# Install

!!! warning "Beta software"
    Install Moothold to try it out, not to run a community you depend on. Updates may still require a fresh install.

## Requirements

- PHP **8.1 or newer** with the extensions `curl`, `mbstring`, `openssl`, `sodium`, `gd`, `zip` and `fileinfo`
- A web server that can run PHP (Apache, nginx with PHP-FPM, Caddy, or PHP's built-in server for testing)
- No database server: Moothold stores its data in files through the bundled GBDB framework
- Write access to the `storage/` directory

Check your PHP with:

```bash
php -v
php -m | grep -E 'curl|mbstring|openssl|sodium|gd|zip|fileinfo'
```

## Three-stage install

Moothold uses a three-stage setup process:

1. **`install.sh`** — Prepares the server (PHP check, extensions, web server snippet, setup token)
2. **`/install`** — 4-step web wizard (token + environment, basics, administrator, done) → auto-login
3. **`/admin/setup`** — 7-step admin setup wizard (flavor, extensions, look, structure, security, legal, review & apply)

---

### Stage 1: `install.sh` — Server preparation

Run the installer script on your server. It checks requirements, offers to install missing PHP extensions, sets up a web server snippet (or built-in server), and creates a setup token.

```bash
# Interactive (asks questions)
bash install.sh

# Non-interactive, built-in server for testing
bash install.sh --web builtin --yes
```

The script ends with:

```
Open http://<host>/install and enter this setup token: <token>
```

**One-line curl installer** (downloads latest release, verifies signature, installs PHP, sets up systemd):

```bash
curl -fsSL https://raw.githubusercontent.com/Syntax-XXX/moothold/master/install.sh | bash
```

Options: `--yes` (no questions), `--dir /opt/moothold`, `--web caddy --domain forum.example.org`, `--channel beta`

---

### Stage 2: `/install` — 4-step web wizard

Open the URL shown by `install.sh` in your browser. The wizard has four steps:

1. **Token & Environment** — Paste the setup token from the server; server requirements are checked
2. **Basics** — Site name, base URL, language, timezone, mail transport
3. **Administrator** — Create the first admin account (username, email, password)
4. **Done** — Installs the forum, logs the admin in automatically, and redirects to **Stage 3**

---

### Stage 3: `/admin/setup` — 7-step admin setup wizard

After installation, you are automatically logged in and taken to `/admin/setup`. Configure your forum:

1. **Flavor** — Choose `bare` (offline), `community`, `support`, or `intranet`
2. **Extensions** — Pick extensions to install (reactions, mentions, polls, etc.)
3. **Look** — Theme and accent color
4. **Structure** — Registration mode (open/invite/closed)
5. **Security** — CAPTCHA, rate limiting, email verification
6. **Legal** — Terms of Service URL, Privacy Policy URL, GDPR consent
7. **Review & Apply** — Review all settings and finish

All steps are skippable; progress is saved and shown on every admin login until completed.

---

## Start the forum

For a quick test, PHP's built-in server is enough:

```bash
php -S 127.0.0.1:8088 -t public public/serve.php
```

Open <http://127.0.0.1:8088> and log in with the admin account.

For a real server, point your web server's document root at `public/` and send every request that is not a file
to `public/index.php`. Never make the project root itself the document root: your data lives in `storage/` and
`gbdb_framework/GBDB_GQL/.DB/`, and nothing outside `public/` may be reachable from the web.

=== "nginx"

    ```nginx
    server {
        server_name forum.example.org;
        root /var/www/moothold/public;
        index index.php;

        location / {
            try_files $uri /index.php$is_args$args;
        }
        location ~ \.php$ {
            include fastcgi_params;
            fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
            fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        }
    }
    ```

=== "Apache"

    ```apache
    <VirtualHost *:80>
        ServerName forum.example.org
        DocumentRoot /var/www/moothold/public
        <Directory /var/www/moothold/public>
            AllowOverride None
            Require all granted
            FallbackResource /index.php
        </Directory>
    </VirtualHost>
    ```

=== "Caddy"

    ```caddy
    forum.example.org {
        root * /var/www/moothold/public
        php_fastcgi unix//run/php/php8.3-fpm.sock
        file_server
    }
    ```

Use HTTPS in production. Session cookies are only safe over an encrypted connection.

---

## Command-line install (alternative)

If you prefer not to use the web wizard, you can install entirely from the command line:

```bash
git clone https://github.com/Syntax-XXX/moothold.git
cd moothold
mkdir -p storage
echo 'choose-a-strong-password' | php bin/moothold install \
    --name "My Forum" \
    --admin-user admin \
    --admin-email admin@example.org \
    --admin-password-stdin \
    --flavor bare
```

The password is read from standard input so that it does not end up in your shell history.

### Choose a flavor

A flavor is a starting configuration: it installs a set of extensions for a typical kind of forum. You can add and
remove extensions later.

| Flavor | For | Installs |
|---|---|---|
| `bare` | Starting from scratch | Nothing extra |
| `community` | Open communities and hobby forums | Reactions, mentions, polls |
| `support` | Product support and Q&A | Announcements, wiki posts, drafts |
| `intranet` | Teams and companies | Two-factor login, API and webhooks, feeds, advanced search |

Flavors other than `bare` download their extensions from a registry. Pass the official one explicitly:

```bash
curl -sO https://syntax-xxx.github.io/moothold-extensions/registry.pub
echo 'choose-a-strong-password' | php bin/moothold install --name "My Forum" --admin-user admin \
    --admin-email admin@example.org --admin-password-stdin --flavor community \
    --registry https://syntax-xxx.github.io/moothold-extensions/index.json --registry-key registry.pub
```

!!! note
    Most extensions in the registry are still placeholders. A flavor installs them, but they do not add features
    yet. The [catalog](https://syntax-xxx.github.io/moothold-extensions/) shows what works.

---

## Uninstall

Moothold keeps everything inside its directory. Stop the web server and delete the directory. Back up `storage/` and
`gbdb_framework/GBDB_GQL/.DB/` first if you want to keep the data.