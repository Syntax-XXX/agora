# Roadmap

Moothold is built in milestones. Each milestone is finished only when its automated acceptance tests pass and the
pages have been reviewed in the browser on desktop and mobile, in light and dark mode.

## Done

- **Core forum**: accounts, categories, threads, replies, Markdown, latest and unread lists, search, profiles,
  legal pages, basic admin area, security basics (CSRF, escaping, password hashing, login rate limits)
- **Command-line installer** with flavors
- **Extension system**: install, enable, disable, update and uninstall; safe mode
- **Signed registry**: build, sign and publish tools; tamper checks on install
- **Single sign-on** with OpenID Connect (beta)

## In progress

- **M13 Design**: the new default theme on every page, light and dark, desktop and mobile

## Next, for the first public beta

- **M14 Admin in the browser**: appearance (logo, colours, fonts), categories with drag and drop and permissions,
  members and groups, registration and anti-spam, email, moderation queues, backups, dashboard
- **M15 For members**: image uploads, a composer with preview and drafts, notifications and digests, onboarding
- **Real official extensions**: two-factor login, anti-spam, reactions, mentions
- **Hardening**: security review, installation on a fresh server, the web installer, release notes

## After that

- **M16 Theme SDK**: `theme.json`, customizer with live preview, theme commands
- **M17 Extension SDK**: core events, scaffolding and validation commands, generated API reference, example extension
- **M18** The remaining official extensions from the [catalog](https://syntax-xxx.github.io/moothold-extensions/)

Dates are not promised. Follow the [repository](https://github.com/Syntax-XXX/moothold) for progress.
