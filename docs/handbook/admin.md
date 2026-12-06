# Administration

The admin area is at `/admin` and is only visible to administrators. The goal is that every setting can be changed
there, without editing files. The admin area is still being built: this page describes what exists today and marks
what is planned.

| Page | Path | What you can do | Status |
|---|---|---|---|
| Dashboard | `/admin` | Overview of the forum | <span class="chip part">partial</span> |
| Settings | `/admin/settings` | Forum name, registration mode, threads per page, maintenance mode | <span class="chip ok">works</span> |
| Categories | `/admin/categories` | Create and edit categories (name, description, colour) | <span class="chip ok">works</span> |
| Threads | `/admin/threads` | List threads for moderation | <span class="chip ok">works</span> |
| Users | `/admin/users` | List members | <span class="chip part">read-only</span> |
| Extensions | `/admin/extensions` | See installed extensions | <span class="chip part">partial</span> |
| Logs | `/admin/logs` | Read the application log | <span class="chip ok">works</span> |
| Backups | `/admin/backups` | Create and download backups | <span class="chip todo">planned</span> |

## Maintenance mode

When maintenance mode is on, only administrators can use the forum. Everyone else sees a short notice. Use it while
you update Moothold or restructure categories.

## Extensions from the command line

Until the extensions page in the admin area can install and configure packages, use the CLI on the server. See
[Extensions and flavors](extensions.md).

## Planned

The next milestones bring the rest of the admin area into the browser:

- **Appearance**: logo (light and dark), favicon, colours with a contrast check, fonts, custom CSS, live preview
- **Members and groups**: suspend, ban, delete, groups with a permission matrix, invitations, CSV import and export
- **Registration and safety**: email confirmation, admin approval, anti-spam
- **Email**: SMTP settings with a test button, editable templates, digests
- **Moderation**: report queue, approval queue for new members, audit log
- **Updates and backups** from the browser

See the [roadmap](../roadmap.md) for the order.
