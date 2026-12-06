#!/bin/bash
# tests/run.sh — Moothold Forum test runner (spec v2)

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PASS=0
FAIL=0
TOTAL=0

pass() {
    echo "  PASS: $1"
    PASS=$((PASS + 1))
    TOTAL=$((TOTAL + 1))
}

fail() {
    echo "  FAIL: $1"
    FAIL=$((FAIL + 1))
    TOTAL=$((TOTAL + 1))
}

check_file() {
    if [ -e "$ROOT/$1" ]; then
        pass "File exists: $1"
        return 0
    else
        fail "File missing: $1"
        return 1
    fi
}

check_grep() {
    local file="$1"
    local pattern="$2"
    local desc="$3"
    if [ -f "$ROOT/$file" ]; then
        if grep -qE -- "$pattern" "$ROOT/$file"; then
            pass "$desc"
        else
            fail "$desc (pattern '$pattern' not found in $file)"
        fi
    else
        fail "$desc (file $file missing)"
    fi
}

check_php_function() {
    local file="$1"
    local func="$2"
    if [ -f "$ROOT/$file" ]; then
        if grep -q "function $func\|public function $func\|private function $func\|protected function $func\|static function $func" "$ROOT/$file"; then
            pass "Function $func exists in $file"
        else
            fail "Function $func not found in $file"
        fi
    else
        fail "Function $func (file $file missing)"
    fi
}

echo ""
echo "========================================="
echo " Moothold Forum Test Suite (spec v2)"
echo "========================================="

# ============================================================
# M1: Foundation — Design CSS (section 6)
# ============================================================
echo ""
echo "--- M1: Design System ---"
check_file "public/assets/css/moothold_design.css"
check_grep "public/assets/css/moothold_design.css" '\-\-primary:' "CSS custom property --primary"
check_grep "public/assets/css/moothold_design.css" '\-\-bg:' "CSS custom property --bg"
check_grep "public/assets/css/moothold_design.css" '@media.*768px' "Responsive breakpoint at 768px"
check_grep "public/assets/css/moothold_design.css" '\.thread-item' "Thread item styling"
check_grep "public/assets/css/moothold_design.css" '\.post-card' "Post card styling"
check_grep "public/assets/css/moothold_design.css" '\.btn' "Button styling"
check_grep "public/assets/css/moothold_design.css" '\[data-theme="dark"\]' "Dark mode support"

# ============================================================
# M1: Foundation — Router & Front Controller
# ============================================================
echo ""
echo "--- M1: Router & Front Controller ---"
check_file "app/Core/Router.php"
check_grep "app/Core/Router.php" 'Route::get|Route::post|Route::any' "Route methods defined"
check_file "public/index.php"

# ============================================================
# M1: Foundation — CSRF
# ============================================================
echo ""
echo "--- M1: CSRF Security ---"
check_file "app/Security/Csrf.php"
check_php_function "app/Security/Csrf.php" "generate_token"
check_php_function "app/Security/Csrf.php" "validate_token"
check_php_function "app/Security/Csrf.php" "token_field"

# ============================================================
# M1: Foundation — e() escape function
# ============================================================
echo ""
echo "--- M1: Output Escaping ---"
check_file "app/Core/helpers.php"
check_grep "app/Core/helpers.php" 'function e\(' "Escape function e()"

# ============================================================
# M1: Foundation — Language files
# ============================================================
echo ""
echo "--- M1: Language Files ---"
check_file "app/Lang/de.php"
check_file "app/Lang/en.php"
check_grep "app/Lang/de.php" 'forum_name|forum_welcome' "German language strings"
check_grep "app/Lang/en.php" 'forum_name|forum_welcome' "English language strings"

# ============================================================
# M2: Install — Shell installer
# ============================================================
echo ""
echo "--- M2: Shell Installer ---"
check_file "install.sh"
check_grep "install.sh" '--dir|--dry-run|--web' "Installer options"

# ============================================================
# M2: Install — Front controller redirects when not installed
# ============================================================
echo ""
echo "--- M2: Install State ---"
check_file "storage/installed.lock" || true

# ============================================================
# M2: Install — Wizard pages
# ============================================================
echo ""
echo "--- M2: Setup Wizard ---"
check_file "app/Views/install_welcome.page.php" || true
check_file "app/Views/install_admin.page.php" || true

# ============================================================
# M3: Accounts — Auth core
# ============================================================
echo ""
echo "--- M3: Accounts (Auth) ---"
check_file "app/Core/Auth/AuthManager.php"
check_file "app/Security/RateLimiter.php"

# ============================================================
# M4: Forum — Markdown sanitiser
# ============================================================
echo ""
echo "--- M4: Markdown ---"
check_file "app/Core/MarkdownRenderer.php"
check_grep "app/Core/MarkdownRenderer.php" 'function sanitize_post|sanitizeTitle|markdownToHtml' "Markdown sanitisation functions"
check_grep "app/Core/MarkdownRenderer.php" 'htmlspecialchars|strip_tags|htmlspecialchars_decode' "HTML escaping"

# ============================================================
# M5: Forum — Pages
# ============================================================
echo ""
echo "--- M5: Forum Pages ---"
check_file "app/Views/forum_home.page.php"
check_file "app/Views/forum_thread.page.php"
check_file "app/Views/forum_post.page.php"

# Security: page templates moved out of web root
if [ ! -d "$ROOT/public/includes" ] || [ -z "$(ls -A "$ROOT/public/includes" 2>/dev/null)" ]; then
    pass "Page templates not in web root (public/includes empty/absent)"
else
    fail "Page templates still in web root (public/includes not empty)"
fi

# ============================================================
# M5: Extension System — Core classes
# ============================================================
echo ""
echo "--- M5: Extension System ---"
check_file "app/Extension/ExtensionInterface.php"
check_file "app/Extension/Api.php"
check_file "app/Extension/ExtensionManager.php"
check_file "app/Extension/MigrationRunner.php"
check_php_function "app/Extension/ExtensionInterface.php" "register"
check_php_function "app/Extension/ExtensionInterface.php" "boot"
check_php_function "app/Extension/ExtensionManager.php" "listExtensions"
check_php_function "app/Extension/ExtensionManager.php" "enableExtension"
check_php_function "app/Extension/ExtensionManager.php" "disableExtension"
check_php_function "app/Extension/ExtensionManager.php" "uninstallExtension"
check_php_function "app/Extension/ExtensionManager.php" "installExtension"
check_php_function "app/Extension/ExtensionManager.php" "updateExtension"
check_php_function "app/Extension/ExtensionManager.php" "isSafeMode"
check_php_function "app/Extension/ExtensionManager.php" "enableSafeMode"
check_php_function "app/Extension/MigrationRunner.php" "migrateUp"
check_php_function "app/Extension/MigrationRunner.php" "migrateDown"
check_file "app/Views/admin_extensions.page.php"
check_file "forum_routes.php"
check_grep "forum_routes.php" "/api/extensions" "Extension API routes"
check_grep "forum_routes.php" "/admin/extensions" "Extensions admin page route"

# CLI extension commands
check_grep "bin/moothold" "ext.*list" "CLI ext list command"
check_grep "bin/moothold" "ext.*install" "CLI ext install command"

# Unit tests
check_file "tests/unit/test_extension_manager.php"

# ============================================================
# M6: Admin — Admin module
# ============================================================
echo ""
echo "--- M6: Admin ---"
check_file "app/Controllers/AdminController.php"
check_php_function "app/Controllers/AdminController.php" "requireAdmin"
check_php_function "app/Controllers/AdminController.php" "getSettings"
check_php_function "app/Controllers/AdminController.php" "updateSettings"

# ============================================================
# M6: Moderation Queue
# ============================================================
echo ""
echo "--- M6: Moderation Queue ---"
check_file "app/Core/Moderation/ModerationQueue.php"
check_php_function "app/Core/Moderation/ModerationQueue.php" "reportPost"
check_php_function "app/Core/Moderation/ModerationQueue.php" "reportUser"
check_php_function "app/Core/Moderation/ModerationQueue.php" "listReports"
check_php_function "app/Core/Moderation/ModerationQueue.php" "dismissReport"
check_php_function "app/Core/Moderation/ModerationQueue.php" "resolveReport"

# ============================================================
# M6: Moderation tools (AdminController)
# ============================================================
echo ""
echo "--- M6: Moderation Tools ---"
check_php_function "app/Controllers/AdminController.php" "pinThread"
check_php_function "app/Controllers/AdminController.php" "lockThread"
check_php_function "app/Controllers/AdminController.php" "moveThread"
check_php_function "app/Controllers/AdminController.php" "softDeleteThread"
check_php_function "app/Controllers/AdminController.php" "restoreThread"
check_php_function "app/Controllers/AdminController.php" "suspendUser"
check_php_function "app/Controllers/AdminController.php" "banUser"
check_php_function "app/Controllers/AdminController.php" "editPost"

# ============================================================
# M6: Audit Log
# ============================================================
echo ""
echo "--- M6: Audit Log ---"
check_file "app/Core/Moderation/AuditLog.php"
check_php_function "app/Core/Moderation/AuditLog.php" "log"
check_php_function "app/Core/Moderation/AuditLog.php" "getEntries"

# ============================================================
# M6: Backup + Restore
# ============================================================
echo ""
echo "--- M6: Backup + Restore ---"
check_file "app/Services/BackupService.php"
check_php_function "app/Services/BackupService.php" "create"
check_php_function "app/Services/BackupService.php" "listBackups"
check_php_function "app/Services/BackupService.php" "download"
check_php_function "app/Services/BackupService.php" "restore"

# ============================================================
# M6: GDPR Privacy
# ============================================================
echo ""
echo "--- M6: Privacy (GDPR) ---"
check_file "app/Core/Privacy/GDPR.php"
check_php_function "app/Core/Privacy/GDPR.php" "downloadMyData"
check_php_function "app/Core/Privacy/GDPR.php" "deleteAccount"

# ============================================================
# M6: Admin Controller additional actions
# ============================================================
echo ""
echo "--- M6: Admin Actions ---"
check_php_function "app/Controllers/AdminController.php" "listReports"
check_php_function "app/Controllers/AdminController.php" "getAuditLog"
check_php_function "app/Controllers/AdminController.php" "createBackup"
check_php_function "app/Controllers/AdminController.php" "listBackups"
check_php_function "app/Controllers/AdminController.php" "downloadBackup"
check_php_function "app/Controllers/AdminController.php" "restoreBackup"
check_php_function "app/Controllers/AdminController.php" "downloadUserData"
check_php_function "app/Controllers/AdminController.php" "deleteUserAccount"

# ============================================================
# M7: Updates — Extension updates with rollback, core updater, cron
# ============================================================
echo ""
echo "--- M7: Updates ---"

# --- M7.1: Extension updates with rollback ---
echo "--- M7.1: Extension Updates ---"
check_grep "app/Extension/ExtensionManager.php" 'updateFromRegistry' "ExtensionManager has updateFromRegistry"
check_grep "app/Extension/ExtensionManager.php" 'verifyExtension|hash|sha|verify' "Extension update has verification"
check_grep "app/Extension/ExtensionManager.php" 'rollback|restore|backup' "Update has rollback on failure"

# --- M7.2: Core Updater ---
echo "--- M7.2: Core Updater ---"
check_file "app/Services/CoreUpdater.php"
check_php_function "app/Services/CoreUpdater.php" "checkForUpdates"
check_php_function "app/Services/CoreUpdater.php" "update"
check_php_function "app/Services/CoreUpdater.php" "rollback"

# --- M7.3: Cron ---
echo "--- M7.3: Cron ---"
check_file "app/Services/CronManager.php"
check_php_function "app/Services/CronManager.php" "schedule"
check_php_function "app/Services/CronManager.php" "run"
check_php_function "app/Services/CronManager.php" "pseudoCron"
check_php_function "app/Services/CronManager.php" "listTasks"

# ============================================================
# M7: JS — Forum interactions (legacy numbering)
# ============================================================
echo ""
echo "--- M7: JavaScript ---"
check_file "public/assets/js/forum_interactions.js"
check_grep "public/assets/js/forum_interactions.js" 'fetch|XMLHttpRequest' "AJAX code present"
check_grep "public/assets/js/forum_interactions.js" 'csrf|CSRF' "CSRF token usage"

# ============================================================
# M8: Documentation
# ============================================================
echo ""
echo "--- M8: Documentation ---"
check_file "docs/GBDB_CHEATSHEET.md"
check_file "docs/EXTENSIONS.md" || true
check_file "README.md" || true

# ============================================================
# M8: Official Extensions (priority 1) — auth-oidc, auth-2fa, anti-spam, reactions, mentions
# ============================================================
echo ""
echo "--- M8: Official Extensions ---"

# Registry tooling
check_file "../moothold-extensions/tools/build.php" "Registry build tool exists"
check_file "../moothold-extensions/tools/sign.php" "Registry sign tool exists"
check_file "../moothold-extensions/tools/keygen.php" "Registry keygen tool exists"
check_file "../moothold-extensions/.gitignore" "Registry .gitignore exists"

# Extensions exist with correct structure
check_file "../moothold-extensions/extensions/moothold/reactions/extension.json" "reactions extension.json exists"
check_file "../moothold-extensions/extensions/moothold/mentions/extension.json" "mentions extension.json exists"
check_file "../moothold-extensions/extensions/moothold/auth-2fa/extension.json" "auth-2fa extension.json exists"
check_file "../moothold-extensions/extensions/moothold/anti-spam/extension.json" "anti-spam extension.json exists"
check_file "../moothold-extensions/extensions/moothold/auth-oidc/extension.json" "auth-oidc extension.json exists"

# Each extension has a bootstrap class
check_file "../moothold-extensions/extensions/moothold/reactions/src/Extension.php" "reactions bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/mentions/src/Extension.php" "mentions bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/auth-2fa/src/Extension.php" "auth-2fa bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/anti-spam/src/Extension.php" "anti-spam bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/auth-oidc/src/Extension.php" "auth-oidc bootstrap exists"

# Extension IDs in manifest
check_grep "../moothold-extensions/extensions/moothold/reactions/extension.json" '"id".*"moothold/reactions"' "reactions ID correct"
check_grep "../moothold-extensions/extensions/moothold/mentions/extension.json" '"id".*"moothold/mentions"' "mentions ID correct"
check_grep "../moothold-extensions/extensions/moothold/auth-2fa/extension.json" '"id".*"moothold/auth-2fa"' "auth-2fa ID correct"
check_grep "../moothold-extensions/extensions/moothold/anti-spam/extension.json" '"id".*"moothold/anti-spam"' "anti-spam ID correct"
check_grep "../moothold-extensions/extensions/moothold/auth-oidc/extension.json" '"id".*"moothold/auth-oidc"' "auth-oidc ID correct"

# Type and version fields
check_grep "../moothold-extensions/extensions/moothold/reactions/extension.json" '"type".*"extension"' "reactions type is extension"
check_grep "../moothold-extensions/extensions/moothold/reactions/extension.json" '"version"' "reactions has version"

# reactions: has reaction types listed
check_file "../moothold-extensions/extensions/moothold/reactions/migrations" "reactions migrations directory exists"

# mentions: has migrations
check_file "../moothold-extensions/extensions/moothold/mentions/migrations" "mentions migrations directory exists"

# auth-2fa: has TOTP references
check_grep "../moothold-extensions/extensions/moothold/auth-2fa/src/Extension.php" 'totp|TOTP|otpauth' "auth-2fa implements TOTP"

# anti-spam: has registration question / word filter references
check_grep "../moothold-extensions/extensions/moothold/anti-spam/src/Extension.php" 'anti.?spam|spam|word.?filter|honeypot' "anti-spam has spam prevention"

# auth-oidc: has OIDC references
check_grep "../moothold-extensions/extensions/moothold/auth-oidc/src/Extension.php" 'oidc|OIDC|openid|JWKS|discovery|issuer|client.?secret' "auth-oidc implements OIDC"

# Each extension registers in Api::register
check_grep "../moothold-extensions/extensions/moothold/reactions/src/Extension.php" 'function register' "reactions has register method"
check_grep "../moothold-extensions/extensions/moothold/mentions/src/Extension.php" 'function register' "mentions has register method"
check_grep "../moothold-extensions/extensions/moothold/auth-2fa/src/Extension.php" 'function register' "auth-2fa has register method"
check_grep "../moothold-extensions/extensions/moothold/anti-spam/src/Extension.php" 'function register' "anti-spam has register method"
check_grep "../moothold-extensions/extensions/moothold/auth-oidc/src/Extension.php" 'function register' "auth-oidc has register method"

# auth-oidc: has event listeners (post.created, user.login, etc.)
check_grep "../moothold-extensions/extensions/moothold/auth-oidc/src/Extension.php" 'addEvent' "auth-oidc registers events"
check_grep "../moothold-extensions/extensions/moothold/auth-oidc/src/Extension.php" 'addRoute' "auth-oidc registers routes"

# reactions: registers events and routes
check_grep "../moothold-extensions/extensions/moothold/reactions/src/Extension.php" 'addEvent' "reactions registers events"
check_grep "../moothold-extensions/extensions/moothold/reactions/src/Extension.php" 'addRoute' "reactions registers routes"

# mentions: registers events and routes
check_grep "../moothold-extensions/extensions/moothold/mentions/src/Extension.php" 'addEvent' "mentions registers events"
check_grep "../moothold-extensions/extensions/moothold/mentions/src/Extension.php" 'addRoute' "mentions registers routes"

# auth-2fa: registers routes
check_grep "../moothold-extensions/extensions/moothold/auth-2fa/src/Extension.php" 'addRoute' "auth-2fa registers routes"

# anti-spam: registers events
check_grep "../moothold-extensions/extensions/moothold/anti-spam/src/Extension.php" 'addEvent' "anti-spam registers events"
check_grep "../moothold-extensions/extensions/moothold/anti-spam/src/Extension.php" 'addPermission' "anti-spam registers permissions"

# Extensions implement ExtensionInterface methods
for ext in reactions mentions auth-2fa anti-spam auth-oidc; do
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'implements ExtensionInterface' "$ext implements ExtensionInterface"
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onEnable' "$ext has onEnable"
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onDisable' "$ext has onDisable"
done

# GitHub Pages workflow
check_file "../moothold-extensions/.github/workflows/pages.yml" "GitHub Pages workflow exists"

# ============================================================
# M9: Official Extensions priority 2 — private-messages, polls, solved, post-voting, tags, bookmarks, trust-levels, badges
# ============================================================
echo ""
echo "--- M9: Official Extensions Priority 2 ---"

M9_EXT="private-messages polls solved post-voting tags bookmarks trust-levels badges"

for ext in $M9_EXT; do
    # extension.json exists
    check_file "../moothold-extensions/extensions/moothold/$ext/extension.json" "$ext extension.json exists"

    # Correct ID in manifest
    check_grep "../moothold-extensions/extensions/moothold/$ext/extension.json" "\"id\".*\"moothold/$ext\"" "$ext has correct ID"

    # Type is extension
    check_grep "../moothold-extensions/extensions/moothold/$ext/extension.json" "\"type\".*\"extension\"" "$ext type is extension"

    # Has version
    check_grep "../moothold-extensions/extensions/moothold/$ext/extension.json" "\"version\"" "$ext has version"

    # Bootstrap file referenced
    check_grep "../moothold-extensions/extensions/moothold/$ext/extension.json" "src/Extension.php" "$ext has bootstrap"

    # src/Extension.php exists
    check_file "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" "$ext bootstrap exists"

    # Correct namespace (hyphens -> underscores in namespace)
    NS=$(echo "$ext" | tr '-' '_')
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" "namespace Moothold\\\\${NS}\\\\Extension" "$ext has correct namespace"

    # Implements ExtensionInterface
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'implements ExtensionInterface' "$ext implements ExtensionInterface"

    # Has register method
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function register' "$ext has register method"

    # Has onEnable method
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onEnable' "$ext has onEnable"

    # Has onDisable method
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onDisable' "$ext has onDisable"

    # Has onUninstall method
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onUninstall' "$ext has onUninstall"

    # Registers routes (addRoute)
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addRoute' "$ext registers routes"

    # Registers events (addEvent)
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addEvent' "$ext registers events"

    # Registers permissions (addPermission)
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addPermission' "$ext registers permissions"

    # Registers assets (addAssets)
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addAssets' "$ext registers assets"

    # Has migrations directory
    check_file "../moothold-extensions/extensions/moothold/$ext/migrations" "$ext migrations directory exists"

    # Has migration SQL file
    if grep -rq "CREATE TABLE" "../moothold-extensions/extensions/moothold/$ext/migrations/"; then
        echo "  PASS: $ext has migration SQL"
    else
        echo "  FAIL: $ext has migration SQL"
        FAILS=$((FAILS + 1))
    fi
done

# ============================================================
# Acceptance Tests — Real HTTP flow (spec v2, section 7)
# ============================================================
echo ""
echo "--- Acceptance Tests (HTTP) ---"

# Acceptance tests start the PHP dev server, run the full flow, then stop it.
cd "$ROOT"
ACCT_OUTPUT=$(python3 tests/acceptance/acceptance.py 2>&1)
ACCT_EXIT=$?
# Print acceptance test summary line
echo "$ACCT_OUTPUT" | tail -1
# Count PASS lines (format: '  PASS  ...')
ACCEPTANCE_TESTS=$(echo "$ACCT_OUTPUT" | grep -cE '^\s*PASS\s' || echo "0")
if [ "$ACCT_EXIT" -eq 0 ]; then
    pass "Acceptance tests ($ACCEPTANCE_TESTS tests passed)"
else
    fail "Acceptance tests failed"
fi

# Summary
echo ""
echo "--- M8 Result: $(( PASS + FAIL )) tests ---"

# ============================================================
# M9: Official Extensions (priority 2) — private-messages, polls, solved, post-voting, tags, bookmarks, trust-levels, badges
# ============================================================
echo ""
echo "--- M9: Official Extensions (Priority 2) ---"

# Private Messages
check_file "../moothold-extensions/extensions/moothold/private-messages/extension.json" "private-messages extension.json exists"
check_file "../moothold-extensions/extensions/moothold/private-messages/src/Extension.php" "private-messages bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/private-messages/migrations" "private-messages migrations directory exists"
check_grep "../moothold-extensions/extensions/moothold/private-messages/extension.json" '"id".*"moothold/private-messages"' "private-messages ID correct"
check_grep "../moothold-extensions/extensions/moothold/private-messages/src/Extension.php" 'private_messages|pm|conversations' "private-messages implements conversations"
check_grep "../moothold-extensions/extensions/moothold/private-messages/src/Extension.php" 'block|Block' "private-messages has block user"
check_grep "../moothold-extensions/extensions/moothold/private-messages/src/Extension.php" 'unread|Unread' "private-messages tracks unread"
check_grep "../moothold-extensions/extensions/moothold/private-messages/src/Extension.php" 'function register' "private-messages has register method"
check_grep "../moothold-extensions/extensions/moothold/private-messages/src/Extension.php" 'implements ExtensionInterface' "private-messages implements ExtensionInterface"

# Polls
check_file "../moothold-extensions/extensions/moothold/polls/extension.json" "polls extension.json exists"
check_file "../moothold-extensions/extensions/moothold/polls/src/Extension.php" "polls bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/polls/migrations" "polls migrations directory exists"
check_grep "../moothold-extensions/extensions/moothold/polls/extension.json" '"id".*"moothold/polls"' "polls ID correct"
check_grep "../moothold-extensions/extensions/moothold/polls/src/Extension.php" 'poll|Poll' "polls implements polls"
check_grep "../moothold-extensions/extensions/moothold/polls/src/Extension.php" 'multiple|choice|end.?date' "polls has multiple choice/end date"
check_grep "../moothold-extensions/extensions/moothold/polls/src/Extension.php" 'function register' "polls has register method"
check_grep "../moothold-extensions/extensions/moothold/polls/src/Extension.php" 'implements ExtensionInterface' "polls implements ExtensionInterface"

# Solved
check_file "../moothold-extensions/extensions/moothold/solved/extension.json" "solved extension.json exists"
check_file "../moothold-extensions/extensions/moothold/solved/src/Extension.php" "solved bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/solved/migrations" "solved migrations directory exists"
check_grep "../moothold-extensions/extensions/moothold/solved/extension.json" '"id".*"moothold/solved"' "solved ID correct"
check_grep "../moothold-extensions/extensions/moothold/solved/src/Extension.php" 'solved|solution|Solution' "solved implements solutions"
check_grep "../moothold-extensions/extensions/moothold/solved/src/Extension.php" 'mark|unmark' "solved has mark/unmark"
check_grep "../moothold-extensions/extensions/moothold/solved/src/Extension.php" 'function register' "solved has register method"
check_grep "../moothold-extensions/extensions/moothold/solved/src/Extension.php" 'implements ExtensionInterface' "solved implements ExtensionInterface"

# Post Voting
check_file "../moothold-extensions/extensions/moothold/post-voting/extension.json" "post-voting extension.json exists"
check_file "../moothold-extensions/extensions/moothold/post-voting/src/Extension.php" "post-voting bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/post-voting/migrations" "post-voting migrations directory exists"
check_grep "../moothold-extensions/extensions/moothold/post-voting/extension.json" '"id".*"moothold/post-voting"' "post-voting ID correct"
check_grep "../moothold-extensions/extensions/moothold/post-voting/src/Extension.php" 'vote|Vote|upvote|downvote' "post-voting implements voting"
check_grep "../moothold-extensions/extensions/moothold/post-voting/src/Extension.php" 'upvote|up_vote|UpVote' "post-voting has upvote"
check_grep "../moothold-extensions/extensions/moothold/post-voting/src/Extension.php" 'sort.*vote|vote.*sort' "post-voting supports sort by votes"
check_grep "../moothold-extensions/extensions/moothold/post-voting/src/Extension.php" 'function register' "post-voting has register method"
check_grep "../moothold-extensions/extensions/moothold/post-voting/src/Extension.php" 'implements ExtensionInterface' "post-voting implements ExtensionInterface"

# Tags
check_file "../moothold-extensions/extensions/moothold/tags/extension.json" "tags extension.json exists"
check_file "../moothold-extensions/extensions/moothold/tags/src/Extension.php" "tags bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/tags/migrations" "tags migrations directory exists"
check_grep "../moothold-extensions/extensions/moothold/tags/extension.json" '"id".*"moothold/tags"' "tags ID correct"
check_grep "../moothold-extensions/extensions/moothold/tags/src/Extension.php" 'tag|Tag' "tags implements tags"
check_grep "../moothold-extensions/extensions/moothold/tags/src/Extension.php" 'max.*5|tag.*count' "tags has max 5 per thread"
check_grep "../moothold-extensions/extensions/moothold/tags/src/Extension.php" 'function register' "tags has register method"
check_grep "../moothold-extensions/extensions/moothold/tags/src/Extension.php" 'implements ExtensionInterface' "tags implements ExtensionInterface"

# Bookmarks
check_file "../moothold-extensions/extensions/moothold/bookmarks/extension.json" "bookmarks extension.json exists"
check_file "../moothold-extensions/extensions/moothold/bookmarks/src/Extension.php" "bookmarks bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/bookmarks/migrations" "bookmarks migrations directory exists"
check_grep "../moothold-extensions/extensions/moothold/bookmarks/extension.json" '"id".*"moothold/bookmarks"' "bookmarks ID correct"
check_grep "../moothold-extensions/extensions/moothold/bookmarks/src/Extension.php" 'bookmark|Bookmark|watch|Watch|follow|Follow' "bookmarks implements bookmarks/watch/follow"
check_grep "../moothold-extensions/extensions/moothold/bookmarks/src/Extension.php" 'notification' "bookmarks has notifications"
check_grep "../moothold-extensions/extensions/moothold/bookmarks/src/Extension.php" 'function register' "bookmarks has register method"
check_grep "../moothold-extensions/extensions/moothold/bookmarks/src/Extension.php" 'implements ExtensionInterface' "bookmarks implements ExtensionInterface"

# Trust Levels
check_file "../moothold-extensions/extensions/moothold/trust-levels/extension.json" "trust-levels extension.json exists"
check_file "../moothold-extensions/extensions/moothold/trust-levels/src/Extension.php" "trust-levels bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/trust-levels/migrations" "trust-levels migrations directory exists"
check_grep "../moothold-extensions/extensions/moothold/trust-levels/extension.json" '"id".*"moothold/trust-levels"' "trust-levels ID correct"
check_grep "../moothold-extensions/extensions/moothold/trust-levels/src/Extension.php" 'trust.?level|reputation|Reputation' "trust-levels implements reputation"
check_grep "../moothold-extensions/extensions/moothold/trust-levels/src/Extension.php" 'threshold|Threshold' "trust-levels has thresholds"
check_grep "../moothold-extensions/extensions/moothold/trust-levels/src/Extension.php" 'function register' "trust-levels has register method"
check_grep "../moothold-extensions/extensions/moothold/trust-levels/src/Extension.php" 'implements ExtensionInterface' "trust-levels implements ExtensionInterface"

# Badges
check_file "../moothold-extensions/extensions/moothold/badges/extension.json" "badges extension.json exists"
check_file "../moothold-extensions/extensions/moothold/badges/src/Extension.php" "badges bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/badges/migrations" "badges migrations directory exists"
check_grep "../moothold-extensions/extensions/moothold/badges/extension.json" '"id".*"moothold/badges"' "badges ID correct"
check_grep "../moothold-extensions/extensions/moothold/badges/src/Extension.php" 'badge|Badge|leaderboard|Leaderboard' "badges implements badges/leaderboard"
check_grep "../moothold-extensions/extensions/moothold/badges/src/Extension.php" 'first.?post|popular|veteran|regular' "badges has predefined badges"
check_grep "../moothold-extensions/extensions/moothold/badges/src/Extension.php" 'function register' "badges has register method"
check_grep "../moothold-extensions/extensions/moothold/badges/src/Extension.php" 'implements ExtensionInterface' "badges implements ExtensionInterface"

# All 8 M9 extensions register in Api::register
for ext in private-messages polls solved post-voting tags bookmarks trust-levels badges; do
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addRoute' "$ext registers routes"
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addEvent' "$ext registers events"
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addPermission' "$ext registers permissions"
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onEnable' "$ext has onEnable"
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onDisable' "$ext has onDisable"
done

# Assets directories
for ext in private-messages polls solved post-voting tags bookmarks trust-levels badges; do
    check_file "../moothold-extensions/extensions/moothold/$ext/assets/css" "$ext CSS assets exist"
    check_file "../moothold-extensions/extensions/moothold/$ext/assets/js" "$ext JS assets exist"
done

# Summary
echo ""
echo "--- M9 Result: $(( PASS + FAIL )) tests ---"

# ============================================================
# M10: Official Extensions priority 3 — search-advanced, link-previews, drafts, wiki-posts, notifications-plus, seo-feeds, api-webhooks, statistics, announcements
# ============================================================
echo ""
echo "--- M10: Official Extensions (Priority 3) ---"

M10_EXT="search-advanced link-previews drafts wiki-posts notifications-plus seo-feeds api-webhooks statistics announcements"

for ext in $M10_EXT; do
    # extension.json exists
    check_file "../moothold-extensions/extensions/moothold/$ext/extension.json" "$ext extension.json exists"

    # Correct ID in manifest
    check_grep "../moothold-extensions/extensions/moothold/$ext/extension.json" "\"id\".*\"moothold/$ext\"" "$ext has correct ID"

    # Type is extension
    check_grep "../moothold-extensions/extensions/moothold/$ext/extension.json" "\"type\".*\"extension\"" "$ext type is extension"

    # Has version
    check_grep "../moothold-extensions/extensions/moothold/$ext/extension.json" "\"version\"" "$ext has version"

    # Bootstrap file referenced
    check_grep "../moothold-extensions/extensions/moothold/$ext/extension.json" "src/Extension.php" "$ext has bootstrap"

    # src/Extension.php exists
    check_file "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" "$ext bootstrap exists"

    # Correct namespace (hyphens -> underscores in namespace)
    NS=$(echo "$ext" | tr '-' '_')
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" "namespace Moothold\\\\${NS}\\\\Extension" "$ext has correct namespace"

    # Implements ExtensionInterface
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'implements ExtensionInterface' "$ext implements ExtensionInterface"

    # Has register method
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function register' "$ext has register method"

    # Has onEnable method
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onEnable' "$ext has onEnable"

    # Has onDisable method
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onDisable' "$ext has onDisable"

    # Has onUninstall method
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'function onUninstall' "$ext has onUninstall"

    # Registers routes (addRoute)
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addRoute' "$ext registers routes"

    # Registers events (addEvent)
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addEvent' "$ext registers events"

    # Registers permissions (addPermission)
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addPermission' "$ext registers permissions"

    # Registers assets (addAssets)
    check_grep "../moothold-extensions/extensions/moothold/$ext/src/Extension.php" 'addAssets' "$ext registers assets"

    # Has migrations directory
    check_file "../moothold-extensions/extensions/moothold/$ext/migrations" "$ext migrations directory exists"

    # Has migration SQL file with CREATE TABLE
    if grep -rq "CREATE TABLE" "../moothold-extensions/extensions/moothold/$ext/migrations/"; then
        echo "  PASS: $ext has migration SQL"
    else
        fail "$ext has migration SQL"
    fi

    # Has assets directories
    check_file "../moothold-extensions/extensions/moothold/$ext/assets/css" "$ext CSS assets exist"
    check_file "../moothold-extensions/extensions/moothold/$ext/assets/js" "$ext JS assets exist"
done

# search-advanced specific tests
check_grep "../moothold-extensions/extensions/moothold/search-advanced/src/Extension.php" 'filter|Filter|sort|Sort|highlight|Highlight' "search-advanced has filters/sort/highlight"

# link-previews specific tests
check_grep "../moothold-extensions/extensions/moothold/link-previews/src/Extension.php" 'preview|Preview|opengraph|OpenGraph|og:|ssrf|SSRF' "link-previews has preview/og/ssrf"

# drafts specific tests
check_grep "../moothold-extensions/extensions/moothold/drafts/src/Extension.php" 'draft|Draft|autosave|AutoSave|localStorage' "drafts has draft/autosave"

# wiki-posts specific tests
check_grep "../moothold-extensions/extensions/moothold/wiki-posts/src/Extension.php" 'wiki|Wiki|edit.*history|history|revision|Revision' "wiki-posts has wiki/history"

# notifications-plus specific tests
check_grep "../moothold-extensions/extensions/moothold/notifications-plus/src/Extension.php" 'notify|Notify|digest|Digest|email|Email|unsubscribe|Unsubscribe' "notifications-plus has email/digest"

# seo-feeds specific tests
check_grep "../moothold-extensions/extensions/moothold/seo-feeds/src/Extension.php" 'rss|RSS|feed|Feed|sitemap|Sitemap|clean.?url|slug|Slug' "seo-feeds has RSS/sitemap/URLs"

# api-webhooks specific tests
check_grep "../moothold-extensions/extensions/moothold/api-webhooks/src/Extension.php" 'api|API|webhook|Webhook|HMAC|hmac|api.?key|ApiKey' "api-webhooks has API/webhooks/HMAC"

# statistics specific tests
check_grep "../moothold-extensions/extensions/moothold/statistics/src/Extension.php" 'statistic|Statistic|analytics|Analytics|export|Export|csv|CSV' "statistics has analytics/export"

# announcements specific tests
check_grep "../moothold-extensions/extensions/moothold/announcements/src/Extension.php" 'announcement|Announcement|banner|Banner|group|Group|dismissible' "announcements has banner/group/dismiss"

# Summary
echo ""
echo "--- M10 Result: $(( PASS + FAIL )) tests ---"

# ============================================================
# M11: Priority 4 Extensions + Themes + Language Packs + Flavors + Core Managers
# ============================================================
echo ""
echo "--- M11: Priority 4 Extensions ---"

# PWA extension
check_file "../moothold-extensions/extensions/moothold/pwa/extension.json" "pwa extension.json exists"
check_file "../moothold-extensions/extensions/moothold/pwa/src/Extension.php" "pwa bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/pwa/assets" "pwa assets exist"
check_grep "../moothold-extensions/extensions/moothold/pwa/extension.json" "\"id\".*\"moothold/pwa\"" "pwa has correct ID"
check_grep "../moothold-extensions/extensions/moothold/pwa/extension.json" "\"type\".*\"extension\"" "pwa type is extension"
check_grep "../moothold-extensions/extensions/moothold/pwa/src/Extension.php" 'function register' "pwa has register method"
check_grep "../moothold-extensions/extensions/moothold/pwa/src/Extension.php" 'implements ExtensionInterface' "pwa implements ExtensionInterface"
check_grep "../moothold-extensions/extensions/moothold/pwa/src/Extension.php" 'addRoute|addAssets|addEvent' "pwa registers routes/assets/events"

# LDAP extension
check_file "../moothold-extensions/extensions/moothold/auth-ldap/extension.json" "auth-ldap extension.json exists"
check_file "../moothold-extensions/extensions/moothold/auth-ldap/src/Extension.php" "auth-ldap bootstrap exists"
check_file "../moothold-extensions/extensions/moothold/auth-ldap/assets" "auth-ldap assets exist"
check_grep "../moothold-extensions/extensions/moothold/auth-ldap/extension.json" "\"id\".*\"moothold/auth-ldap\"" "auth-ldap has correct ID"
check_grep "../moothold-extensions/extensions/moothold/auth-ldap/extension.json" "\"type\".*\"extension\"" "auth-ldap type is extension"
check_grep "../moothold-extensions/extensions/moothold/auth-ldap/src/Extension.php" 'function register' "auth-ldap has register method"
check_grep "../moothold-extensions/extensions/moothold/auth-ldap/src/Extension.php" 'implements ExtensionInterface' "auth-ldap implements ExtensionInterface"
check_grep "../moothold-extensions/extensions/moothold/auth-ldap/src/Extension.php" 'ldap|LDAP|bind|search|Sync|sync' "auth-ldap implements LDAP"

echo ""
echo "--- M11: Themes ---"

# Theme midnight
check_file "../moothold-extensions/extensions/moothold/theme-midnight/extension.json" "theme-midnight extension.json exists"
check_file "../moothold-extensions/extensions/moothold/theme-midnight/assets/css" "theme-midnight CSS assets exist"
check_grep "../moothold-extensions/extensions/moothold/theme-midnight/extension.json" "\"id\".*\"moothold/theme-midnight\"" "theme-midnight has correct ID"
check_grep "../moothold-extensions/extensions/moothold/theme-midnight/extension.json" "\"type\".*\"theme\"" "theme-midnight type is theme"

# Theme paper
check_file "../moothold-extensions/extensions/moothold/theme-paper/extension.json" "theme-paper extension.json exists"
check_file "../moothold-extensions/extensions/moothold/theme-paper/assets/css" "theme-paper CSS assets exist"
check_grep "../moothold-extensions/extensions/moothold/theme-paper/extension.json" "\"id\".*\"moothold/theme-paper\"" "theme-paper has correct ID"
check_grep "../moothold-extensions/extensions/moothold/theme-paper/extension.json" "\"type\".*\"theme\"" "theme-paper type is theme"

# Theme high-contrast
check_file "../moothold-extensions/extensions/moothold/theme-high-contrast/extension.json" "theme-high-contrast extension.json exists"
check_file "../moothold-extensions/extensions/moothold/theme-high-contrast/assets/css" "theme-high-contrast CSS assets exist"
check_grep "../moothold-extensions/extensions/moothold/theme-high-contrast/extension.json" "\"id\".*\"moothold/theme-high-contrast\"" "theme-high-contrast has correct ID"
check_grep "../moothold-extensions/extensions/moothold/theme-high-contrast/extension.json" "\"type\".*\"theme\"" "theme-high-contrast type is theme"

echo ""
echo "--- M11: Language Packs ---"

# French language pack
check_file "../moothold-extensions/extensions/moothold/lang-fr/extension.json" "lang-fr extension.json exists"
check_file "../moothold-extensions/extensions/moothold/lang-fr/lang" "lang-fr lang files exist"
check_grep "../moothold-extensions/extensions/moothold/lang-fr/extension.json" "\"id\".*\"moothold/lang-fr\"" "lang-fr has correct ID"
check_grep "../moothold-extensions/extensions/moothold/lang-fr/extension.json" "\"type\".*\"language\"" "lang-fr type is language"

echo ""
echo "--- M11: Flavors ---"

# Flavor community
check_file "../moothold-extensions/extensions/moothold/flavor-community/extension.json" "flavor-community extension.json exists"
check_grep "../moothold-extensions/extensions/moothold/flavor-community/extension.json" "\"id\".*\"moothold/flavor-community\"" "flavor-community has correct ID"
check_grep "../moothold-extensions/extensions/moothold/flavor-community/extension.json" "\"type\".*\"flavor\"" "flavor-community type is flavor"
check_grep "../moothold-extensions/extensions/moothold/flavor-community/extension.json" 'dependencies' "flavor-community has dependencies"

# Flavor support
check_file "../moothold-extensions/extensions/moothold/flavor-support/extension.json" "flavor-support extension.json exists"
check_grep "../moothold-extensions/extensions/moothold/flavor-support/extension.json" "\"id\".*\"moothold/flavor-support\"" "flavor-support has correct ID"
check_grep "../moothold-extensions/extensions/moothold/flavor-support/extension.json" "\"type\".*\"flavor\"" "flavor-support type is flavor"
check_grep "../moothold-extensions/extensions/moothold/flavor-support/extension.json" 'dependencies' "flavor-support has dependencies"

# Flavor intranet
check_file "../moothold-extensions/extensions/moothold/flavor-intranet/extension.json" "flavor-intranet extension.json exists"
check_grep "../moothold-extensions/extensions/moothold/flavor-intranet/extension.json" "\"id\".*\"moothold/flavor-intranet\"" "flavor-intranet has correct ID"
check_grep "../moothold-extensions/extensions/moothold/flavor-intranet/extension.json" "\"type\".*\"flavor\"" "flavor-intranet type is flavor"
check_grep "../moothold-extensions/extensions/moothold/flavor-intranet/extension.json" 'dependencies' "flavor-intranet has dependencies"

echo ""
echo "--- M11: Core Managers ---"

# ThemeManager
check_file "app/Core/ThemeManager.php" "ThemeManager.php exists"
check_php_function "app/Core/ThemeManager.php" "listThemes"
check_php_function "app/Core/ThemeManager.php" "getTheme"
check_php_function "app/Core/ThemeManager.php" "applyTheme"
check_php_function "app/Core/ThemeManager.php" "switchTheme"
check_php_function "app/Core/ThemeManager.php" "previewTheme"

# LanguagePackManager
check_file "app/Core/LanguagePackManager.php" "LanguagePackManager.php exists"
check_php_function "app/Core/LanguagePackManager.php" "listAvailable"
check_php_function "app/Core/LanguagePackManager.php" "enablePack"
check_php_function "app/Core/LanguagePackManager.php" "disablePack"
check_php_function "app/Core/LanguagePackManager.php" "downloadPack"

# FlavorManager
check_file "app/Core/FlavorManager.php" "FlavorManager.php exists"
check_php_function "app/Core/FlavorManager.php" "listFlavors"
check_php_function "app/Core/FlavorManager.php" "getFlavor"
check_php_function "app/Core/FlavorManager.php" "installFlavor"
check_php_function "app/Core/FlavorManager.php" "getFeatureToggles"

# ============================================================
# Summary
# ============================================================
echo ""
echo "========================================="
echo " Results: $PASS passed, $FAIL failed (out of $TOTAL)"
echo "========================================="

echo ""
if [ "$FAIL" -gt 0 ]; then
    echo "SOME TESTS FAILED"
    exit 1
fi

echo "ALL TESTS PASSED"
exit 0
