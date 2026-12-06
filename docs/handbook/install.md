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

## Install from the command line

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

## Web installer

A setup wizard in the browser (`/install`) is being built. It will check the requirements, let you pick a flavor and
extensions, and create the admin account. Until it is finished, use the command line above.

## Uninstall

Moothold keeps everything inside its directory. Stop the web server and delete the directory. Back up `storage/` and
`gbdb_framework/GBDB_GQL/.DB/` first if you want to keep the data.
