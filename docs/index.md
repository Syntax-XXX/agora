# Moothold

Moothold is a self-hosted forum written in PHP. It aims to be easy to run on ordinary web hosting and to be managed
entirely from the browser. A small core does the forum itself, and everything else comes as signed extensions,
themes and flavors from a registry.

!!! warning "Early beta"
    Moothold is under active development and **not ready for production use**. The core forum works and is covered
    by automated acceptance tests. Most of the admin area, the design and nearly all extensions are still being
    built. See the [roadmap](roadmap.md) for what is done and what comes next.

## What works today

| Area | Status | Notes |
|---|---|---|
| Accounts | <span class="chip ok">works</span> | Register, log in, log out, profile pages, settings |
| Categories and threads | <span class="chip ok">works</span> | Create threads, reply, Markdown, latest and unread lists |
| Search | <span class="chip ok">works</span> | Full-text search over threads and posts |
| Security basics | <span class="chip ok">works</span> | CSRF protection, HTML escaping, password hashing, rate limits on login |
| Installation | <span class="chip ok">works</span> | `php bin/moothold install` with flavors; web wizard in progress |
| Signed extension registry | <span class="chip ok">works</span> | Install from the official registry, tampered packages are refused |
| Single sign-on (OpenID Connect) | <span class="chip part">beta</span> | Keycloak, Authentik, Azure AD, Google Workspace, … |
| Admin area | <span class="chip part">partial</span> | Settings, categories, threads, logs; more coming |
| Design | <span class="chip part">in progress</span> | New default theme being built (light and dark) |
| Uploads, notifications, composer | <span class="chip todo">planned</span> | Next milestones |

## Where to go next

- **Running a forum?** Start with [Install](handbook/install.md) and [First steps](handbook/first-steps.md).
- **Want a feature?** Browse the [extension catalog](https://syntax-xxx.github.io/moothold-extensions/).
- **Writing an extension or theme?** Read the [Extension SDK](developers/extensions.md) and
  [Themes](developers/themes.md).
- **Found a bug?** Open an issue on [GitHub](https://github.com/Syntax-XXX/moothold/issues).

## Principles

**Everything in the browser.** After installation you should never need to edit a config file.

**Self-hosted, really.** An Moothold forum loads nothing from other servers: no web fonts from Google, no CDNs, no
tracking. See [Privacy and self-hosting](handbook/privacy.md).

**Small core, signed extensions.** Features you do not need are not installed. Every package from the registry is
signed and hash-checked before it touches your server.
