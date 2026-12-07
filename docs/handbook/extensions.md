# Extensions and flavors

Moothold's core is deliberately small. Features such as reactions, polls, private messages, two-factor login or single
sign-on are **extensions**. **Themes** change how the forum looks, **language packs** add interface languages, and a
**flavor** is a ready-made set of extensions for a typical kind of forum.

All official packages are listed in the
[extension catalog](https://syntax-xxx.github.io/moothold-extensions/) together with their status.

## Install an extension

On the server, in the forum directory:

```bash
# once: download the registry's public key
curl -sO https://syntax-xxx.github.io/moothold-extensions/registry.pub

php bin/moothold ext install moothold/auth-oidc \
    --registry https://syntax-xxx.github.io/moothold-extensions/index.json --registry-key registry.pub
```

An extension is enabled right after installation. You can also install from a local zip file or directory:

```bash
php bin/moothold ext install ./my-extension.zip
```

## Manage installed extensions

```bash
php bin/moothold ext list                 # id, version and enabled/disabled
php bin/moothold ext info moothold/polls     # details of one extension
php bin/moothold ext disable moothold/polls  # turn off, keep its data
php bin/moothold ext enable moothold/polls
php bin/moothold ext uninstall moothold/polls
```

Disabling keeps the extension's data; uninstalling may remove it.

## Safe mode

If an extension breaks the forum, turn on safe mode. Moothold then starts without any extension, so you can still log
in and fix things:

```bash
php bin/moothold ext safe-mode on
php bin/moothold ext safe-mode off
php bin/moothold ext safe-mode        # show the current state
```

## How Moothold keeps packages safe

Every install from a registry goes through the same checks:

1. Moothold downloads the registry index (`index.json`) and its signature (`index.json.sig`).
2. It verifies the signature with the registry's public key. If the index was changed by anyone who does not hold
   the private key, the install stops.
3. It downloads the package and compares its SHA-256 hash with the one in the signed index. A changed zip is
   refused.

Only install packages from registries you trust: an extension runs PHP code on your server with the forum's
permissions.

## Flavors

A flavor is chosen during installation (`--flavor`, see [Install](install.md)). It installs its extensions and
enables them; after that they are ordinary extensions that you can disable or remove.

## Beta extensions

- **moothold/mentions**: Type @username in a post; the member gets a notification. Muted threads are skipped.
- **moothold/anti-spam**: Runs on the post.validate event: flood control per member, duplicate posts, link limits for new members, blocked domains. Admins are exempt. A refused post shows the reason.
- **moothold/reactions**: Reaction buttons under every post, one per type per member. Count API `/reactions/count/{post_id}`.
- **moothold/auth-2fa**: Members turn it on at `/settings/2fa`: scan or type the secret into an authenticator app, confirm with a code, get 8 backup codes shown once. At login a second step `/2fa/verify` asks for a code or a backup code. Every code works once. 5 wrong tries end the login. Turning it off needs the password and a code.
- **moothold/auth-oidc**: Sign in with an OpenID Connect provider using PKCE. Providers are defined in `storage/config/oidc_providers.json` as `{"slug": {"issuer": "https://idp.example", "client_id": "..", "client_secret": "..", "name": "Label"}}`. The callback URL to register at the provider is `https://YOUR-FORUM/auth/oidc/SLUG/callback`. Accounts are never merged by email. The ID token signature, nonce, audience and expiry are checked.