# REVIEW (supervisor) - fix these first

1. **The spec was rewritten (FORUM_SPEC.md v2).** The owner wants an XWiki-like distribution: bare-bones core +
   `install.sh` + web setup wizard with flavors + extension manager + updater here, official extensions and a signed
   GitHub-Pages registry in `../agora-extensions`. Your old PLAN.md/PROGRESS.md were for spec v1 and are parked in
   `.devteam/old-round1/`; write new ones for spec v2 (milestones M1-M12 of section 8).
2. **Cheat sheet first** (spec section 0): `docs/GBDB_CHEATSHEET.md` with tested examples before any worker
   writes GBDB code.
3. `gbdb_framework/public/css/forum_design.css` (from round 1) is in the wrong place: core CSS belongs in
   `public/assets/css/` (spec section 6). Reuse what is good, then delete the old file. Do not modify files inside
   `gbdb_framework/` for forum code.
4. M1 is done only when `tests/run.sh` exits 0 and is committed.
5. **Tests/cheat-sheet runs are writing into the framework's bundled database** (`gbdb_framework/GBDB_GQL/.DB/.storage/...`
   shows up as modified in git). Forum data, and every test instance, must live under `storage/` (or a temp dir for
   tests) - find the data-path setting in docs-gbdb 02/15. Restore the bundled files with
   `git checkout -- gbdb_framework/GBDB_GQL/.DB` and add the data dir to `.gitignore`.
6. **Page templates live in the web root** (`public/includes/*.page.php`). With nginx/Apache every one of them is
   directly reachable by URL and runs without the front controller's checks. Move them to `app/Views/` (spec
   section 0: `public/` holds only `index.php` and `assets/`) and add a test that `GET /includes/...` returns 404.
7. Commit after each finished piece of work (spec: every milestone ends green and is committed). After 75 minutes
   nothing has been committed yet; a crash would lose all of it.
8. PROGRESS.md: the `STATUS: ...` line must be the very FIRST line of the file (the build loop reads only line 1).
