# Privacy and self-hosting

Moothold is built so that running a forum does not mean sending your members' data to third parties.

## Nothing is loaded from other servers

A page of an Moothold forum loads its fonts, icons, styles and scripts from your own server. There are no Google Fonts,
no CDNs, no Gravatar, no analytics and no social media embeds that load before a click. Official extensions and
themes follow the same rule, and it is checked before a release by recording every network request of the forum's
pages in a browser.

This documentation site and the extension catalog follow the same rule.

## Cookies

Moothold sets only the cookies it needs to work: the session cookie (login) and a CSRF protection token. These are
strictly necessary, so a cookie consent banner is not required for them. If you add an extension that sets other
cookies, check its documentation.

## What Moothold stores

- **Account**: username, email address, password hash (never the password), registration date, settings
- **Content**: threads, posts and categories
- **Technical**: an application log (errors and admin actions) and short-lived rate-limit counters

Everything is stored on your server, in `storage/` and `gbdb_framework/GBDB_GQL/.DB/`.

## Your duties as an operator

Depending on where you and your members are, you may need an imprint and a privacy policy, and members may have the
right to receive or delete their data. Moothold ships templates for the legal pages (see [First steps](first-steps.md)).
They are not legal advice. Data export and account deletion for members are on the [roadmap](../roadmap.md).
