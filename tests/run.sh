#!/bin/bash
# tests/run.sh — Forum test runner
set -e

echo "=== Forum Test Suite ==="

# Check forum_design.css exists and has CSS variables
echo "--- M1: Design CSS ---"
if [ -f "gbdb_framework/public/css/forum_design.css" ]; then
    CSS="gbdb_framework/public/css/forum_design.css"
    grep -q '\-\-primary:' "$CSS" && echo "PASS: CSS variables defined" || (echo "FAIL: CSS variables missing"; exit 1)
    grep -q '\-\-bg:' "$CSS" && echo "PASS: Background variable" || (echo "FAIL: Background variable missing"; exit 1)
    grep -q '@media.*768px' "$CSS" && echo "PASS: Responsive breakpoint" || (echo "FAIL: Missing responsive breakpoint"; exit 1)
    grep -q '\.thread-item' "$CSS" && echo "PASS: Thread item styling" || (echo "FAIL: Thread item styling missing"; exit 1)
    grep -q '\.post-card' "$CSS" && echo "PASS: Post card styling" || (echo "FAIL: Post card styling missing"; exit 1)
    grep -q '\.btn' "$CSS" && echo "PASS: Button styling" || (echo "FAIL: Button styling missing"; exit 1)
    echo "M1: OK"
else
    echo "FAIL: forum_design.css not found"
    exit 1
fi

# Check forum_auth.php exists
echo "--- M2: Auth ---"
if [ -f "gbdb_framework/core/forum_auth.php" ]; then
    PHP="gbdb_framework/core/forum_auth.php"
    grep -q 'function get_current_user' "$PHP" && echo "PASS: get_current_user exists" || (echo "FAIL: get_current_user missing"; exit 1)
    grep -q 'function require_login' "$PHP" && echo "PASS: require_login exists" || (echo "FAIL: require_login missing"; exit 1)
    echo "M2: OK"
else
    echo "FAIL: forum_auth.php not found"
    exit 1
fi

# Check forum_auth.page.php exists
if [ -f "gbdb_framework/public/includes/forum_auth.page.php" ]; then
    echo "PASS: forum_auth.page.php exists"
else
    echo "FAIL: forum_auth.page.php not found"
    exit 1
fi

# Check forum_schema.trait.php exists
echo "--- M3: Schema & Routes ---"
if [ -f "gbdb_framework/GBDB_GQL/forum_schema.trait.php" ]; then
    echo "PASS: forum_schema.trait.php exists"
else
    echo "FAIL: forum_schema.trait.php not found"
    exit 1
fi

if [ -f "gbdb_framework/core/forum_routes.php" ]; then
    PHP="gbdb_framework/core/forum_routes.php"
    grep -q 'Route::get\|Route::post' "$PHP" && echo "PASS: Routes registered" || (echo "FAIL: Routes not registered"; exit 1)
    echo "M3: OK"
else
    echo "FAIL: forum_routes.php not found"
    exit 1
fi

# Check forum_markdown.php exists
echo "--- M4: Markdown ---"
if [ -f "gbdb_framework/core/forum_markdown.php" ]; then
    PHP="gbdb_framework/core/forum_markdown.php"
    grep -q 'function sanitize_post\|function markdown_to_html\|function sanitize_title' "$PHP" && echo "PASS: Sanitization functions" || (echo "FAIL: Sanitization functions missing"; exit 1)
    echo "M4: OK"
else
    echo "FAIL: forum_markdown.php not found"
    exit 1
fi

# Check forum_thread.page.php exists
echo "--- M5: Pages ---"
if [ -f "gbdb_framework/public/includes/forum_thread.page.php" ]; then
    echo "PASS: forum_thread.page.php exists"
else
    echo "FAIL: forum_thread.page.php not found"
    exit 1
fi

if [ -f "gbdb_framework/public/includes/forum_post.page.php" ]; then
    echo "PASS: forum_post.page.php exists"
else
    echo "FAIL: forum_post.page.php not found"
    exit 1
fi

# Check admin files
echo "--- M6: Admin ---"
if [ -f "gbdb_framework/core/forum_admin.php" ]; then
    PHP="gbdb_framework/core/forum_admin.php"
    grep -q 'function generate_csrf_token\|function validate_csrf' "$PHP" && echo "PASS: CSRF functions" || (echo "FAIL: CSRF functions missing"; exit 1)
    echo "M6: OK"
else
    echo "FAIL: forum_admin.php not found"
    exit 1
fi

# Check JS
echo "--- M7: JavaScript ---"
if [ -f "gbdb_framework/public/js/forum_interactions.js" ]; then
    JS="gbdb_framework/public/js/forum_interactions.js"
    grep -q 'fetch\|XMLHttpRequest\|ajax' "$JS" && echo "PASS: AJAX code present" || (echo "FAIL: No AJAX code"; exit 1)
    echo "M7: OK"
else
    echo "FAIL: forum_interactions.js not found"
    exit 1
fi

# Check docs
echo "--- M8: Documentation ---"
if [ -f "docs/GBDB_CHEATSHEET.md" ]; then
    echo "PASS: GBDB_CHEATSHEET.md exists"
else
    echo "FAIL: GBDB_CHEATSHEET.md not found"
    exit 1
fi

echo ""
echo "=== All Tests Passed ==="
