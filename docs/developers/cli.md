# CLI reference

Run all commands from the forum directory: `php bin/moothold <command>`. Commands exit with a non-zero status on errors
and on unknown commands, so they can be used in scripts.

## General

| Command | What it does |
|---|---|
| `version` | Print the Moothold version |
| `serve [port]` | Start PHP's built-in development server |
| `config list` | Show the current configuration |
| `config set <key> <value>` | Change a configuration value, e.g. `config set site_name "My Forum"` |
| `db check` | Test access to the data store |

## `install`

```bash
echo 'password' | php bin/moothold install --name "My Forum" --admin-user admin --admin-email admin@example.org \
    --admin-password-stdin --flavor bare|community|support|intranet \
    [--registry URL --registry-key FILE]
```

| Option | Meaning |
|---|---|
| `--name` | Forum name |
| `--admin-user`, `--admin-email` | The first administrator |
| `--admin-password-stdin` | Read the admin password from standard input |
| `--flavor` | Starting configuration, see [Install](../handbook/install.md#choose-a-flavor) |
| `--registry`, `--registry-key` | Registry index URL and the public key file used to verify it |

## `ext`: extensions

| Command | What it does |
|---|---|
| `ext list` | Installed extensions with version and `enabled`/`disabled` |
| `ext info <id>` | Details of one extension |
| `ext install <id\|zip\|dir> [--registry URL --registry-key FILE]` | Install from a registry, a zip file or a directory |
| `ext enable <id>` / `ext disable <id>` | Turn an extension on or off (data is kept) |
| `ext update <id> <path>` | Update an extension from a zip or directory |
| `ext uninstall <id>` | Remove an extension |
| `ext safe-mode [on\|off]` | Start without extensions; without argument, show the state |

## `oidc`: single sign-on

```bash
php bin/moothold oidc add --slug <slug> --issuer <url> --client-id <id> --client-secret <secret> \
    [--auto-create] [--sso-only]
```

See [Single sign-on](../handbook/sso.md) for the meaning of each option.
