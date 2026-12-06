# REVIEW (supervisor) - fix these first

1. **PROGRESS.md does not use the spec's milestones.** Use exactly M1-M9 from FORUM_SPEC.md §1 (M1 Foundation,
   M2 Accounts, M3 Profiles, M4 Forum core, M5 Engagement, M6 Notifications+PMs, M7 Discovery, M8 Moderation+admin,
   M9 Privacy/API/polish). Your current list ("M8: Cheatsheet", no Accounts/Profiles/PMs/Search milestones) drops
   whole features of the spec.
2. **Cheat sheet comes first** (spec §0), not at the end: `docs/GBDB_CHEATSHEET.md` with tested examples before any
   worker writes GBDB code - the workers have never seen GBDB.
3. The design CSS belongs to M1 Foundation together with the front controller, router, layout, error pages,
   `e()`, flash, CSRF, `bin/setup.php`, `bin/serve.sh` and `tests/run.sh`. M1 is done only when `tests/run.sh` exits 0
   and is committed.
4. **Spec changed by the owner (read FORUM_SPEC.md again, sections M1, M2, M2b, M9, §4):**
   - NO demo/seed content at all. A fresh install is empty and is set up through a first-run **web installer**
     (`/install`, then disabled) or `bin/setup.php`; the first local administrator is created there.
   - Login methods configurable by the admin: local accounts and **OpenID Connect** providers (new milestone M2b,
     Authorization Code + PKCE, JWKS signature check, claim/role mapping, account linking). Local admins always keep
     a local break-glass login. Registration modes, admin-created accounts, optional TOTP 2FA.
   - Tests use `tests/mock_oidc.py` as the identity provider. Put M2b into PLAN.md and PROGRESS.md.
