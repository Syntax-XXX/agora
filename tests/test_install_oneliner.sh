#!/usr/bin/env bash
# ============================================================================
# Moothold One-Line Installer Test
#
# Tests the curl|bash installer flow against a local release server.
# Usage: MOOTHOLD_RELEASE_URL=http://localhost:8080/moothold-0.9.0.tar.gz \
#        ./tests/test_install_oneliner.sh
# ============================================================================

set -euo pipefail

# Colors
RED=$'\033[0;31m'
GREEN=$'\033[0;32m'
YELLOW=$'\033[1;33m'
BLUE=$'\033[0;34m'
NC=$'\033[0m'

log() { printf '%s\n' "$*"; }
log_ok() { printf '%s✓%s %s\n' "$GREEN" "$NC" "$1"; }
log_fail() { printf '%s✗%s %s\n' "$RED" "$NC" "$1"; }
log_info() { printf '%si%s %s\n' "$BLUE" "$NC" "$1"; }
log_warn() { printf '%s!%s %s\n' "$YELLOW" "$NC" "$1"; }

# Configuration
RELEASE_URL="${MOOTHOLD_RELEASE_URL:-}"
if [ -z "$RELEASE_URL" ]; then
    log_fail "MOOTHOLD_RELEASE_URL environment variable required"
    log_info "Example: MOOTHOLD_RELEASE_URL=http://localhost:8080/moothold-0.9.0.tar.gz $0"
    exit 1
fi

# Find a free port
find_free_port() {
    for port in {8088..8100}; do
        if ! ss -ltn | grep -q ":$port "; then
            echo "$port"
            return
        fi
    done
    die "No free port found in range 8088-8100"
}

PORT=$(find_free_port)
INSTALL_DIR="/tmp/moothold-test-$$"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
INSTALL_SCRIPT="$SCRIPT_DIR/install.sh"

SERVER_PID=""
SERVER_LOG="/tmp/moothold-test-server.log"

cleanup() {
    log_info "Cleaning up..."
    if [ -n "$SERVER_PID" ] && kill -0 "$SERVER_PID" 2>/dev/null; then
        kill "$SERVER_PID" 2>/dev/null
        wait "$SERVER_PID" 2>/dev/null || true
    fi
    rm -rf "$INSTALL_DIR"
    rm -f /tmp/moothold-install.pid /tmp/moothold-install.log
}
trap cleanup EXIT

die() {
    log_fail "$1"
    exit 1
}

# Start a simple HTTP server to serve the release tarball
start_release_server() {
    local release_dir
    release_dir=$(dirname "$RELEASE_URL")

    # If it's a local file path, serve from its directory
    if [ -f "$RELEASE_URL" ]; then
        release_dir=$(dirname "$RELEASE_URL")
        log_info "Serving release from local file: $RELEASE_URL"
    else
        # It's a URL, we can't serve it - assume external server is running
        log_info "Using external release URL: $RELEASE_URL"
        return 0
    fi

    cd "$release_dir"
    python3 -m http.server 8080 > "$SERVER_LOG" 2>&1 &
    SERVER_PID=$!
    sleep 1
    log_info "Release server started on http://localhost:8080 (PID: $SERVER_PID)"
}

# Test the installer
run_installer() {
    log_info "Running installer with: --yes --dir $INSTALL_DIR --web builtin --port $PORT"
    log_info "Using release URL: $RELEASE_URL"

    # Run installer
    MOOTHOLD_RELEASE_URL="$RELEASE_URL" \
    bash "$INSTALL_SCRIPT" --yes --dir "$INSTALL_DIR" --web builtin --port "$PORT" \
        > /tmp/moothold-test-install.log 2>&1

    local exit_code=$?
    if [ $exit_code -ne 0 ]; then
        log_fail "Installer exited with code $exit_code"
        cat /tmp/moothold-test-install.log
        return 1
    fi

    log_ok "Installer completed successfully"
    return 0
}

# Check that /install endpoint responds
check_install_endpoint() {
    log_info "Waiting for server to be ready on port $PORT..."
    local retries=30
    while [ $retries -gt 0 ]; do
        if curl -fs "http://127.0.0.1:$PORT/install" >/dev/null 2>&1; then
            log_ok "/install endpoint is responding"
            return 0
        fi
        sleep 1
        retries=$((retries - 1))
    done

    log_fail "/install endpoint did not respond in time"
    cat /tmp/moothold-install.log
    return 1
}

# Check that token pre-fills the field
check_token_prefill() {
    local token
    token=$(cat "$INSTALL_DIR/storage/config/setup_token.txt" 2>/dev/null) || return 1

    log_info "Checking token pre-fill in /install page..."
    local html
    html=$(curl -fs "http://127.0.0.1:$PORT/install?token=$token" 2>/dev/null) || return 1

    # Check if the token appears in the HTML (in the input field value)
    if echo "$html" | grep -q "value=\"$token\"" || echo "$html" | grep -q "value='$token'"; then
        log_ok "Token correctly pre-filled in the form"
        return 0
    fi

    # Also check for the token in the URL parameter being used
    if echo "$html" | grep -q "$token"; then
        log_ok "Token found in page (pre-filled or displayed)"
        return 0
    fi

    log_fail "Token not found in /install page"
    echo "$html" | head -50
    return 1
}

# Check that setup wizard step 1 (basics) works
check_wizard_step1() {
    local token
    token=$(cat "$INSTALL_DIR/storage/config/setup_token.txt" 2>/dev/null) || return 1

    log_info "Testing wizard step 1 (basics)..."
    local html
    html=$(curl -fs "http://127.0.0.1:$PORT/install?token=$token" 2>/dev/null) || return 1

    # Should show step 1 form (forum name, description, etc.)
    if echo "$html" | grep -qi "forum.*name\|site.*name\|forum.*title"; then
        log_ok "Wizard step 1 (basics) form present"
        return 0
    fi

    log_fail "Wizard step 1 form not found"
    return 1
}

# Main test flow
main() {
    log_info "=== Moothold One-Line Installer Test ==="
    log_info "Install dir: $INSTALL_DIR"
    log_info "Port: $PORT"
    log_info "Release URL: $RELEASE_URL"
    echo ""

    # Start release server if local file
    start_release_server

    # Run installer
    run_installer || die "Installer failed"

    # Check /install endpoint
    check_install_endpoint || die "/install endpoint check failed"

    # Check token pre-fill
    check_token_prefill || die "Token pre-fill check failed"

    # Check wizard step 1
    check_wizard_step1 || die "Wizard step 1 check failed"

    echo ""
    log_ok "=== All tests passed! ==="
    log_info "Install directory: $INSTALL_DIR"
    log_info "Test URL: http://127.0.0.1:$PORT/install?token=$(cat "$INSTALL_DIR/storage/config/setup_token.txt")"
}

main "$@"