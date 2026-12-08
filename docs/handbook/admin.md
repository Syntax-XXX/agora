# Administration

The admin area is at `/admin` and is only visible to administrators. The goal is that every setting can be changed
there, without editing files. The admin area is still being built: this page describes what exists today and marks
what is planned.

## Pages

| Page | Path | What you can do | Status |
|---|---|---|---|
| Dashboard | `/admin` | Stats, 30-day trends, health (warning if no cron worker ran in 24 h) | <span class="chip ok">works</span> |
| Users | `/admin/users` | List members, edit profile at `/admin/users/ID/edit` | <span class="chip ok">works</span> |
| Groups | `/admin/groups` | Create, delete, manage members | <span class="chip ok">works</span> |
| Permissions | `/admin/permissions` | Matrix of group x permission; members without a group get all defaults except moderate_posts | <span class="chip ok">works</span> |
| Invites | `/admin/invites` | Manage invites | <span class="chip ok">works</span> |
| Threads | `/admin/threads` | List threads for moderation | <span class="chip ok">works</span> |
| Categories | `/admin/categories` | Create and edit categories (name, description, colour) | <span class="chip ok">works</span> |
| Reports | `/admin/reports` | Resolve, hide, delete, dismiss (also for moderators) | <span class="chip ok">works</span> |
| Approvals | `/admin/approvals` | First-post approval queue | <span class="chip ok">works</span> |
| Appearance | `/admin/appearance` | Theme, colours, logo, export/import theme as JSON | <span class="chip ok">works</span> |
| Navigation | `/admin/navigation` | Add, remove, reorder custom header links | <span class="chip ok">works</span> |
| Legal pages | `/admin/legal` | Edit legal pages (privacy, terms) | <span class="chip ok">works</span> |
| Settings | `/admin/settings` | Forum name, registration mode, threads per page, maintenance mode | <span class="chip ok">works</span> |
| Email templates | `/admin/email` | Edit email templates | <span class="chip ok">works</span> |
| Jobs and email | `/admin/jobs` | View and manage scheduled jobs | <span class="chip ok">works</span> |
| Extensions | `/admin/extensions` | Install from registry, enable/disable/uninstall; badges stable/beta/preview; placeholders hidden unless 'Show placeholders' is on | <span class="chip ok">works</span> |
| Updates | `/admin/updates` | Shows the installed version and, when the signed registry lists a newer core release, a changelog and **Update now** (backup first, sha256 verified, old files kept for **Roll back**); dashboard shows a banner when an update is known | <span class="chip ok">works</span> |
| Backups | `/admin/backups` | Create, download, restore (with typed confirmation), delete; daily/weekly schedule; needs cron line `* * * * * php /path/to/bin/moothold worker once` | <span class="chip ok">works</span> |
| Logs | `/admin/logs` | Read application log | <span class="chip ok">works</span> |

## Scheduled work (cron)

The system requires a cron job to run periodically. The cron line is:

```
* * * * * php /path/to/bin/moothold worker once
```

This runs every minute, checking for pending tasks and ensuring background work (like sending emails or syncing data) completes.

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

See the [roadmap](../roadmap.md) for the order.
## Setup assistant

`/admin/extensions/assistant` applies a ready-made flavor (a bundle of extensions and settings) in one click. Pick a flavor, review the list, confirm. You can change everything afterwards under Extensions.
