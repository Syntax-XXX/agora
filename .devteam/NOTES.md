# Current Round: Supervisor Work Order (Beta 2, 20:08)

## Goal
Work through supervisor items: A8 staging verify, priority-2 polls tests, M14 open parts, M15-M18.
All four acceptance tests pass = FLOOR, not goal. Never stop after one item.

## BETA 2 COMPLETE ✅ (all items from supervisor work order 08.12 19:50)

### 1. VERSION → 0.9.0-beta.2 + CHANGELOG.md ✅
- VERSION file at 0.9.0-beta.2
- CHANGELOG.md has "## 0.9.0-beta.2 (in progress)" section with all changes

### 2. REVIEW 61 a-e (one-line curl installer → /install → auto-login → /admin/setup) ✅
Verified on fresh staging install (devteam-staging reset → http://127.0.0.1:8090):
- **61a** install.sh refactored for curl|bash, --web builtin --yes, color detection, JSON output
- **61b** /install 4-step wizard (Token+Env → Basics → Administrator → Done) works end-to-end
- **61c** /admin/setup 7-step wizard (Flavor → Extensions → Look → Structure → Security → Legal → Review) works
- **61d** Auto-login after step 3 (Administrator) + redirect to /admin/setup verified
- **61e** One-line curl installer: `curl -fsSL .../install.sh | bash -s -- --yes --dir /tmp/... --web builtin --port 8765` downloads release, verifies sha256, installs PHP deps, starts builtin server, opens /install?token=... with pre-filled token

### 3. A8 Core Update (one-click from signed registry) ✅
- Built local registry with core 0.9.0-beta.2 via `php tools/build.php --all --core-dir /mnt/Volume/devteam/forum`
- Signed index.json with registry private key
- /admin/updates shows update card with version + full changelog
- POST /admin/updates/apply: SUCCESS, VERSION updated to 0.9.0-beta.2, flash "Updated to 0.9.0-beta.2"
- POST /admin/updates/rollback: SUCCESS, VERSION rolled back to 0.9.0-beta.1, flash "Rolled back to previous version"
- All 4 acceptance suites + full test suite pass after update/rollback cycle

### 4. Priority-2 Extensions REAL (polls first) ✅
- Polls extension at "beta" in ../moothold-extensions/tools/stability.json
- Full implementation: Extension.php, PollStore.php, PollView.php, migration SQL
- New core hooks: thread.form, thread.created, thread.blocks
- 27/27 tests in tests/test_ext_polls.py PASS
- Back in flavor-community dependencies

### Tests Verified (all green)
- acceptance.py: 22/22 ✅
- acceptance_wizard.py: 31/31 ✅
- acceptance_forum.py: 27/27 ✅
- acceptance_platform.py: 27/27 ✅
- tests/run.sh: 661/661 ✅

## Current REVIEW.md Status
- REVIEW 38 (sso_only): committed cc1585f ✅
- REVIEW 56 (placeholders + CLI): web VERIFIED by supervisor, CLI FIXED team 19:27
- REVIEW 54 f+g (mobile): team 19:27 FIXED
- REVIEW 57 (A3 permissions): VERIFIED by supervisor 20:20 ✅
- REVIEW 58 (admin polish): VERIFIED by supervisor 20:20 ✅
- REVIEW 59 (reactions, footer, install): VERIFIED by supervisor 19:25 ✅
- REVIEW 60 (version constraints): team 19:38 FIXED
- Polls extension: team 19:52 FIXED (beta stability, tests passing)
- REVIEW 61 a-e: COMPLETE - verified on fresh staging install
- **REVIEW 62 (UI refresh): COMPLETE** (home sort tabs, thread rows, guest banner, mobile bottom tabs, thread page features, keyboard shortcuts, admin nav) — committed 64bb40c, all tests green
- **REVIEW 63 a-i: ALL FIXED** (install.sh hardening, sha256 fail-closed, --service auto-start, --dir validation, zip extension optional, .gitattributes export-ignore, Continue button DOM order, /api/notifications/count 404)
- Admin setup wizard step progression fix (wizard step 4 repeat-form): added unique wizard_step_N hidden field to each step form; all 35 wizard acceptance tests pass — committed e7a50ff
- REVIEW 53 (OIDC stub): still open (not in Beta 2 scope)

## DONE this round (all committed)
- Beta 1 scope complete, tag v0.9.0-beta.1 (40e6de6)
- REVIEW 38 (sso_only test) committed cc1585f
- All prior items committed
- CHANGELOG updated with 0.9.0-beta.2 section
- REVIEW 61d-e (wizard auto-login + redirect): committed 86175bd
- REVIEW 61a (install.sh refactor): committed 102dfd2
- REVIEW 61c (/admin/setup 7-step wizard): committed 96bbae9 - verified on staging with screenshots
- REVIEW 61b (4-step /install wizard): DONE (verified as part of 61c flow)
- **VERSION bumped to 0.9.0-beta.2** and **CHANGELOG.md updated** with "## 0.9.0-beta.2 (in progress)" section
- REVIEW 61d (docs/handbook/install.md updated with three stages, screenshots): committed d24c27d
- install.sh fix: removed premature installed.lock write so /install wizard works with curl|bash flow
- **REVIEW 62 (UI refresh): committed 64bb40c** — home sort tabs, dense thread rows, guest banner, mobile bottom tabs, thread page hover/quote/sticky/timeline, keyboard shortcuts modal, admin nav Categories
- **REVIEW 63 a-i: ALL FIXED** — install.sh hardening, wizard UX, admin styling, tarball hygiene, notification polling
- **Admin setup wizard step progression fix (wizard step 4 repeat-form): added unique wizard_step_N hidden field to each step form; all 35 wizard acceptance tests pass** — committed e7a50ff
