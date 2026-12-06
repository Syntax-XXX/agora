# FAQ

**Is Moothold ready for my community?**
Not yet. It is an early beta. Try it, report bugs, but do not move an existing community to it yet.

**Does Moothold need MySQL or PostgreSQL?**
No. Moothold stores its data in files through the bundled GBDB framework. That makes it easy to run on simple hosting
and to back up: copy the directory.

**Which PHP version do I need?**
PHP 8.1 or newer. See [Install](install.md) for the required extensions.

**Can I run it on shared hosting?**
That is a goal. You need PHP 8.1+, the listed extensions and the ability to point the document root at `public/`.

**How do I update?**
During the beta: back up `storage/` and `gbdb_framework/GBDB_GQL/.DB/`, pull the new version with `git pull`, and
check the release notes. An updater in the admin area is planned.

**I locked myself out with an extension. What now?**
Run `php bin/moothold ext safe-mode on` on the server. Moothold then starts without extensions.

**Can I write my own extension or theme?**
Yes. Start with the [Extension SDK](../developers/extensions.md). The extension API is still a preview and can
change before version 1.0.

**Does Moothold send data anywhere?**
No. A forum only contacts other servers when you ask it to: when you install or update from a registry, and when
members log in through single sign-on. See [Privacy and self-hosting](privacy.md).

**Why the name?**
An *moothold* was the public square of an ancient Greek city: the place where people met and talked.
