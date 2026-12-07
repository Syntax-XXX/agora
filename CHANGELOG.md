# Changelog

## 0.9.0-beta.1 (in progress)

### Admin (M14)
- Navigation menu editor (`/admin/navigation`): custom links in header and mobile drawer.
- Theme export/import (`/admin/appearance`): JSON file, validated like the customizer (colours, CSS rules).
- User groups, permission matrix (`/admin/permissions`) and profile edit; permissions are now enforced
  (`user_can()` / `require_perm()`: view_forum, post_thread, reply, report, moderate_posts).
- First-post approval queue, reports queue, audit log.
- Backups (`/admin/backups`): create, download, restore (typed confirmation + automatic safety backup),
  delete, daily/weekly schedule. Format: `.tar.gz`; restore validates raw archive headers (no path traversal).
- Dashboard: 30-day trends (members, threads, posts), active members 7/30 days, health checks, version.

- Extension settings form generated from each extension's manifest (`/admin/extensions/settings`).
- Core updates (`/admin/updates`): signed release index, sha256 check, backup before apply, rollback.

### Forum (M15)
- Edit your own post, with kept history (`/post/{id}/history`).
- Notification centre: replies to your threads and threads you watch, watch/mute per thread, per-type
  settings, unread badge on the bell. Notifications are also delivered by e-mail through the mail queue (per-type setting).
- Image uploads: avatar (`/settings`) and images in posts (composer image button). Files are re-encoded
  (EXIF and appended payloads removed), size/pixel limited, 20 uploads per hour and user.

### Security
- Markdown: `javascript:`, `data:`, `vbscript:` and protocol-relative links are no longer rendered; external
  images are shown as text (only our own `/media/` uploads become images).
- Login lockout after 8 failed attempts per account/IP (15 min); limits on registration (10/h per IP) and
  password-reset requests (5/h per IP).
- Changing the password in `/settings` requires the current password (min. 10 characters).
- `Database::deleteWhere()` now deletes only rows matching ALL conditions (it used OR before).
- Registry index and core downloads fail closed when the signature key is missing.

### Known gaps
- Core update (A8): `/admin/updates` applies the signed core package from the registry (backup first, rollback kept).
- Notification e-mails, draft autosave, "new replies" banner, onboarding screen: planned for the next beta.
