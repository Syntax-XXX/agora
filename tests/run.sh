#!/bin/bash
# tests/run.sh — Agora Forum test runner (spec v2)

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
echo " Agora Forum Test Suite (spec v2)"
echo "========================================="

# ============================================================
# M1: Foundation — Design CSS (section 6)
# ============================================================
echo ""
echo "--- M1: Design System ---"
check_file "public/assets/css/agora_design.css"
check_grep "public/assets/css/agora_design.css" '\-\-primary:' "CSS custom property --primary"
check_grep "public/assets/css/agora_design.css" '\-\-bg:' "CSS custom property --bg"
check_grep "public/assets/css/agora_design.css" '@media.*768px' "Responsive breakpoint at 768px"
check_grep "public/assets/css/agora_design.css" '\.thread-item' "Thread item styling"
check_grep "public/assets/css/agora_design.css" '\.post-card' "Post card styling"
check_grep "public/assets/css/agora_design.css" '\.btn' "Button styling"
check_grep "public/assets/css/agora_design.css" '\[data-theme="dark"\]' "Dark mode support"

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
check_grep "bin/agora" "ext.*list" "CLI ext list command"
check_grep "bin/agora" "ext.*install" "CLI ext install command"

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
check_file "../agora-extensions/tools/build.php" "Registry build tool exists"
check_file "../agora-extensions/tools/sign.php" "Registry sign tool exists"
check_file "../agora-extensions/tools/keygen.php" "Registry keygen tool exists"
check_file "../agora-extensions/.gitignore" "Registry .gitignore exists"

# Extensions exist with correct structure
check_file "../agora-extensions/extensions/agora/reactions/extension.json" "reactions extension.json exists"
check_file "../agora-extensions/extensions/agora/mentions/extension.json" "mentions extension.json exists"
check_file "../agora-extensions/extensions/agora/auth-2fa/extension.json" "auth-2fa extension.json exists"
check_file "../agora-extensions/extensions/agora/anti-spam/extension.json" "anti-spam extension.json exists"
check_file "../agora-extensions/extensions/agora/auth-oidc/extension.json" "auth-oidc extension.json exists"

# Each extension has a bootstrap class
check_file "../agora-extensions/extensions/agora/reactions/src/Extension.php" "reactions bootstrap exists"
check_file "../agora-extensions/extensions/agora/mentions/src/Extension.php" "mentions bootstrap exists"
check_file "../agora-extensions/extensions/agora/auth-2fa/src/Extension.php" "auth-2fa bootstrap exists"
check_file "../agora-extensions/extensions/agora/anti-spam/src/Extension.php" "anti-spam bootstrap exists"
check_file "../agora-extensions/extensions/agora/auth-oidc/src/Extension.php" "auth-oidc bootstrap exists"

# Extension IDs in manifest
check_grep "../agora-extensions/extensions/agora/reactions/extension.json" '"id".*"agora/reactions"' "reactions ID correct"
check_grep "../agora-extensions/extensions/agora/mentions/extension.json" '"id".*"agora/mentions"' "mentions ID correct"
check_grep "../agora-extensions/extensions/agora/auth-2fa/extension.json" '"id".*"agora/auth-2fa"' "auth-2fa ID correct"
check_grep "../agora-extensions/extensions/agora/anti-spam/extension.json" '"id".*"agora/anti-spam"' "anti-spam ID correct"
check_grep "../agora-extensions/extensions/agora/auth-oidc/extension.json" '"id".*"agora/auth-oidc"' "auth-oidc ID correct"

# Type and version fields
check_grep "../agora-extensions/extensions/agora/reactions/extension.json" '"type".*"extension"' "reactions type is extension"
check_grep "../agora-extensions/extensions/agora/reactions/extension.json" '"version"' "reactions has version"

# reactions: has reaction types listed
check_file "../agora-extensions/extensions/agora/reactions/migrations" "reactions migrations directory exists"

# mentions: has migrations
check_file "../agora-extensions/extensions/agora/mentions/migrations" "mentions migrations directory exists"

# auth-2fa: has TOTP references
check_grep "../agora-extensions/extensions/agora/auth-2fa/src/Extension.php" 'totp|TOTP|otpauth' "auth-2fa implements TOTP"

# anti-spam: has registration question / word filter references
check_grep "../agora-extensions/extensions/agora/anti-spam/src/Extension.php" 'anti.?spam|spam|word.?filter|honeypot' "anti-spam has spam prevention"

# auth-oidc: has OIDC references
check_grep "../agora-extensions/extensions/agora/auth-oidc/src/Extension.php" 'oidc|OIDC|openid|JWKS|discovery|issuer|client.?secret' "auth-oidc implements OIDC"

# Each extension registers in Api::register
check_grep "../agora-extensions/extensions/agora/reactions/src/Extension.php" 'function register' "reactions has register method"
check_grep "../agora-extensions/extensions/agora/mentions/src/Extension.php" 'function register' "mentions has register method"
check_grep "../agora-extensions/extensions/agora/auth-2fa/src/Extension.php" 'function register' "auth-2fa has register method"
check_grep "../agora-extensions/extensions/agora/anti-spam/src/Extension.php" 'function register' "anti-spam has register method"
check_grep "../agora-extensions/extensions/agora/auth-oidc/src/Extension.php" 'function register' "auth-oidc has register method"

# auth-oidc: has event listeners (post.created, user.login, etc.)
check_grep "../agora-extensions/extensions/agora/auth-oidc/src/Extension.php" 'addEvent' "auth-oidc registers events"
check_grep "../agora-extensions/extensions/agora/auth-oidc/src/Extension.php" 'addRoute' "auth-oidc registers routes"

# reactions: registers events and routes
check_grep "../agora-extensions/extensions/agora/reactions/src/Extension.php" 'addEvent' "reactions registers events"
check_grep "../agora-extensions/extensions/agora/reactions/src/Extension.php" 'addRoute' "reactions registers routes"

# mentions: registers events and routes
check_grep "../agora-extensions/extensions/agora/mentions/src/Extension.php" 'addEvent' "mentions registers events"
check_grep "../agora-extensions/extensions/agora/mentions/src/Extension.php" 'addRoute' "mentions registers routes"

# auth-2fa: registers routes
check_grep "../agora-extensions/extensions/agora/auth-2fa/src/Extension.php" 'addRoute' "auth-2fa registers routes"

# anti-spam: registers events
check_grep "../agora-extensions/extensions/agora/anti-spam/src/Extension.php" 'addEvent' "anti-spam registers events"
check_grep "../agora-extensions/extensions/agora/anti-spam/src/Extension.php" 'addPermission' "anti-spam registers permissions"

# Extensions implement ExtensionInterface methods
for ext in reactions mentions auth-2fa anti-spam auth-oidc; do
    check_grep "../agora-extensions/extensions/agora/$ext/src/Extension.php" 'implements ExtensionInterface' "$ext implements ExtensionInterface"
    check_grep "../agora-extensions/extensions/agora/$ext/src/Extension.php" 'function onEnable' "$ext has onEnable"
    check_grep "../agora-extensions/extensions/agora/$ext/src/Extension.php" 'function onDisable' "$ext has onDisable"
done

# GitHub Pages workflow
check_file "../agora-extensions/.github/workflows/pages.yml" "GitHub Pages workflow exists"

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
