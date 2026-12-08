#!/usr/bin/env bash
# ============================================================================
# Moothold Forum — Shell Installer
# 
# Automated installation script that:
# 1. Checks PHP version (8.1+) and required extensions
# 2. Creates/verifies storage directories
# 3. Sets file permissions
# 4. Generates a setup token
# 
# Usage: install.sh [OPTIONS]
#   --dir DIR              Install to specified directory (default: current dir)
#   --dry-run              Check requirements without making changes
#   --web MODE [OPTS]      Web-installer mode (JSON output)
#                          MODE: builtin (start PHP builtin server)
#                          OPTS: --port PORT (default 8088) --yes (non-interactive)
#   --yes                  Non-interactive, use all defaults
#   -h, --help             Show this help message
# ============================================================================

set -euo pipefail

# Color support detection
if [ -t 1 ] && [ -z "${NO_COLOR:-}" ]; then
    RED='\033[0;31m'
    GREEN='\033[0;32m'
    YELLOW='\033[1;33m'
    BLUE='\033[0;34m'
    NC='\033[0m' # No Color
else
    RED=''
    GREEN=''
    YELLOW=''
    BLUE=''
    NC=''
fi

# Defaults
WEB_MODE=false
WEB_SUBMODE=""
WEB_PORT=8088
NON_INTERACTIVE=false
DRY_RUN=false
INSTALL_DIR=""

# Detect project directory (works for both direct execution and curl|bash)
# If BASH_SOURCE is not available (curl|bash), use pwd
if [ -n "${BASH_SOURCE[0]:-}" ]; then
    PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
else
    PROJECT_DIR="$(pwd)"
fi
STORAGE_DIR="$PROJECT_DIR/storage"

# ─── Argument Parsing ────────────────────────────────────────────────
while [[ $# -gt 0 ]]; do
    case $1 in
        --dir)
            INSTALL_DIR="$2"
            shift 2
            ;;
        --dry-run)
            DRY_RUN=true
            shift
            ;;
        --web)
            WEB_MODE=true
            WEB_SUBMODE="$2"
            shift 2
            ;;
        --port)
            WEB_PORT="$2"
            shift 2
            ;;
        --yes)
            NON_INTERACTIVE=true
            shift
            ;;
        -h|--help)
            echo "Usage: install.sh [OPTIONS]"
            echo ""
            echo "Moothold Forum installer script"
            echo ""
            echo "Options:"
            echo "  --dir DIR              Install to specified directory"
            echo "  --dry-run              Check requirements without making changes"
            echo "  --web MODE [OPTS]      Web-installer mode"
            echo "                         MODE: builtin (start PHP builtin server)"
            echo "                         OPTS: --port PORT (default 8088) --yes (non-interactive)"
            echo "  --yes                  Non-interactive, use all defaults"
            echo "  -h, --help             Show this help message"
            echo ""
            echo "One-line install (curl|bash safe):"
            echo "  curl -fsSL https://raw.githubusercontent.com/Syntax-XXX/moothold/master/install.sh | bash"
            echo "  curl -fsSL https://raw.githubusercontent.com/Syntax-XXX/moothold/master/install.sh | bash -s -- --web builtin --yes"
            exit 0
            ;;
        *)
            echo "Unknown option: $1"
            exit 1
            ;;
    esac
done

# Override project dir if --dir was specified
if [ -n "$INSTALL_DIR" ]; then
    PROJECT_DIR="$(cd "$INSTALL_DIR" 2>/dev/null && pwd)"
    STORAGE_DIR="$PROJECT_DIR/storage"
fi
web_json() {
    if $WEB_MODE; then
        echo "{\"status\":\"$1\",\"message\":\"$2\"}"
    fi
}

# ─── Helper Functions ─────────────────────────────────────────────────
print_status() {
    if ! $WEB_MODE; then
        echo -e "  $1 $2"
    fi
}

print_result() {
    case $1 in
        ok)   print_status "${GREEN}✓${NC}" "$2" ;;
        fail) print_status "${RED}✗${NC}" "$2" ;;
        skip) print_status "${YELLOW}-${NC}" "$2" ;;
        info) print_status "${BLUE}i${NC}" "$2" ;;
    esac
}

# ─── Header ───────────────────────────────────────────────────────────
print_header() {
    if ! $WEB_MODE; then
        echo -e "${BLUE}╔══════════════════════════════════════════╗${NC}"
        echo -e "${BLUE}║         Moothold Forum Installer         ║${NC}"
        echo -e "${BLUE}╚══════════════════════════════════════════╝${NC}"
        echo ""
    fi
}

# ─── Main Function (curl|bash safety) ─────────────────────────────────
main() {
    print_header

    # ─── Step 1: PHP Version Check ──────────────────────────────────────
    if ! $WEB_MODE; then
        echo -e "${YELLOW}[1/5] Checking PHP requirements...${NC}"
    fi

    PHP_VERSION=$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')
    PHP_MAJOR=$(echo "$PHP_VERSION" | cut -d. -f1)
    PHP_MINOR=$(echo "$PHP_VERSION" | cut -d. -f2)

    if [ "$PHP_MAJOR" -lt 8 ] || { [ "$PHP_MAJOR" -eq 8 ] && [ "$PHP_MINOR" -lt 1 ]; }; then
        if $DRY_RUN; then
            print_result fail "PHP 8.1+ required, found ${PHP_VERSION}"
            echo ""
            echo "SOME TESTS FAILED"
            exit 1
        fi
        echo -e "${RED}ERROR: PHP 8.1 or higher is required. Found PHP ${PHP_VERSION}${NC}"
        exit 1
    fi

    print_result ok "PHP ${PHP_VERSION}"

    # Check required extensions
    EXTENSIONS=("openssl" "json" "mbstring" "tokenizer" "sodium" "zlib" "curl")
    for ext in "${EXTENSIONS[@]}"; do
        if php -m | grep -qi "^${ext}$"; then
            print_result ok "$ext"
        else
            if $DRY_RUN; then
                print_result fail "Missing extension: $ext"
                echo ""
                echo "SOME TESTS FAILED"
                exit 1
            fi
            echo -e "${RED}  ERROR: Required extension '${ext}' is missing.${NC}"
            echo "    Install it with: sudo apt install php-${ext}"
            exit 1
        fi
    done

    echo ""

    # ─── Step 2: Create Storage Directories ─────────────────────────────
    if ! $WEB_MODE; then
        echo -e "${YELLOW}[2/5] Setting up storage directories...${NC}"
    fi

    if ! $DRY_RUN; then
        mkdir -p "$STORAGE_DIR/data"
        mkdir -p "$STORAGE_DIR/uploads"
        mkdir -p "$STORAGE_DIR/cache/rate_limit"
        mkdir -p "$STORAGE_DIR/logs"
        mkdir -p "$STORAGE_DIR/backups"
        mkdir -p "$STORAGE_DIR/config"
        mkdir -p "$STORAGE_DIR/mail"

        # Create .htaccess files for security
        echo 'Deny from all' > "$STORAGE_DIR/.htaccess"
        echo 'Deny from all' > "$STORAGE_DIR/data/.htaccess"
        echo 'Deny from all' > "$STORAGE_DIR/logs/.htaccess"
    fi

    print_result ok "Storage directories ready"

    if ! $WEB_MODE; then
        echo ""
    fi

    # ─── Step 3: Set Permissions ────────────────────────────────────────
    if ! $WEB_MODE; then
        echo -e "${YELLOW}[3/5] Setting file permissions...${NC}"
    fi

    if ! $DRY_RUN; then
        # Storage must be writable
        chmod -R 750 "$STORAGE_DIR"

        # PHP files should be readable
        find "$PROJECT_DIR/app" -type f -name "*.php" -exec chmod 640 {} \; 2>/dev/null || true
        find "$PROJECT_DIR/public/includes" -type f -name "*.php" -exec chmod 640 {} \; 2>/dev/null || true
    fi

    print_result ok "Permissions set"

    if ! $WEB_MODE; then
        echo ""
    fi

    # ─── Step 4: Generate Setup Token ───────────────────────────────────
    if ! $WEB_MODE; then
        echo -e "${YELLOW}[4/5] Generating setup token...${NC}"
    fi

    if ! $DRY_RUN; then
        if command -v openssl &>/dev/null; then
            SETUP_TOKEN=$(openssl rand -hex 32)
        elif command -v head &>/dev/null; then
            SETUP_TOKEN=$(head -c 32 /dev/urandom | base64 | tr -dc 'a-z0-9' | head -c 32)
        else
            SETUP_TOKEN=$(dd if=/dev/urandom bs=32 count=1 2>/dev/null | od -An -tx1 | tr -d ' \n' | head -c 32)
        fi

        # Write setup token to config
        mkdir -p "$STORAGE_DIR/config"
        echo "${SETUP_TOKEN}" > "$STORAGE_DIR/config/setup_token.txt"
        chmod 600 "$STORAGE_DIR/config/setup_token.txt"
    else
        SETUP_TOKEN="dry-run-token-placeholder"
    fi

    print_result ok "Setup token generated"
    if ! $WEB_MODE; then
        echo -e "${BLUE}    (Stored in storage/config/setup_token.txt — keep this file secure!)${NC}"
    fi
    echo ""

    # ─── Step 5: Final Summary ──────────────────────────────────────────
    if ! $WEB_MODE; then
        echo -e "${YELLOW}[5/5] Server preparation complete!${NC}"
        echo ""
    fi

    # Determine the install URL
    if [ "$WEB_MODE" = true ] && [ "$WEB_SUBMODE" = "builtin" ]; then
        INSTALL_URL="http://127.0.0.1:${WEB_PORT}/install?token=${SETUP_TOKEN}"
        if ! $WEB_MODE; then
            echo -e "${GREEN}┌──────────────────────────────────────────────────┐${NC}"
            echo -e "${GREEN}│                                                  │${NC}"
            echo -e "${GREEN}│  Moothold server is ready!                      │${NC}"
            echo -e "${GREEN}│                                                  │${NC}"
            echo -e "${GREEN}│  Open in browser:                               │${NC}"
            echo -e "${GREEN}│  ${INSTALL_URL}  ${NC}"
            echo -e "${GREEN}│                                                  │${NC}"
            echo -e "${GREEN}│  Setup token: ${SETUP_TOKEN}  ${NC}"
            echo -e "${GREEN}│                                                  │${NC}"
            echo -e "${GREEN}│  (Admin account will be created in the wizard)  │${NC}"
            echo -e "${GREEN}└──────────────────────────────────────────────────┘${NC}"
            echo ""
        fi
    else
        INSTALL_URL="http://<your-host>/install?token=${SETUP_TOKEN}"
        if ! $WEB_MODE; then
            echo -e "${GREEN}┌──────────────────────────────────────────────────┐${NC}"
            echo -e "${GREEN}│                                                  │${NC}"
            echo -e "${GREEN}│  Server preparation complete!                   │${NC}"
            echo -e "${GREEN}│                                                  │${NC}"
            echo -e "${GREEN}│  Open in browser:                               │${NC}"
            echo -e "${GREEN}│  ${INSTALL_URL}  ${NC}"
            echo -e "${GREEN}│                                                  │${NC}"
            echo -e "${GREEN}│  Setup token: ${SETUP_TOKEN}  ${NC}"
            echo -e "${GREEN}│                                                  │${NC}"
            echo -e "${GREEN}│  (Admin account will be created in the wizard)  │${NC}"
            echo -e "${GREEN}└──────────────────────────────────────────────────┘${NC}"
            echo ""
        fi
    fi

    # Web mode JSON output for frontend
    if $WEB_MODE; then
        echo "{\"status\":\"ready\",\"token\":\"${SETUP_TOKEN}\",\"url\":\"${INSTALL_URL}\"}"
    fi

    # ─── Start builtin server if requested ──────────────────────────────
    if [ "$WEB_MODE" = true ] && [ "$WEB_SUBMODE" = "builtin" ] && [ "$DRY_RUN" = false ]; then
        if [ "$NON_INTERACTIVE" = true ]; then
            # Start PHP builtin server in background
            cd "$PROJECT_DIR"
            php -S "127.0.0.1:${WEB_PORT}" -t public public/serve.php > /tmp/moothold-install.log 2>&1 &
            SERVER_PID=$!
            echo $SERVER_PID > /tmp/moothold-install.pid
            
            # Wait for server to start
            sleep 2
            
            # Check if server is running
            if kill -0 $SERVER_PID 2>/dev/null; then
                if ! $WEB_MODE; then
                    echo -e "${GREEN}Builtin server started on http://127.0.0.1:${WEB_PORT} (PID: ${SERVER_PID})${NC}"
                    echo -e "${BLUE}Press Ctrl+C to stop the server${NC}"
                fi
                # In non-interactive mode, we could exit here or wait
                # For curl|bash, we should probably just print the URL and exit
                if [ "$NON_INTERACTIVE" = true ]; then
                    if ! $WEB_MODE; then
                        echo -e "${BLUE}Open ${INSTALL_URL} in your browser${NC}"
                    fi
                fi
            else
                if ! $WEB_MODE; then
                    echo -e "${RED}Failed to start builtin server${NC}"
                fi
                exit 1
            fi
        else
            # Interactive mode - run server in foreground
            if ! $WEB_MODE; then
                echo -e "${BLUE}Starting builtin server on http://127.0.0.1:${WEB_PORT}...${NC}"
                echo -e "${BLUE}Press Ctrl+C to stop${NC}"
            fi
            cd "$PROJECT_DIR"
            exec php -S "127.0.0.1:${WEB_PORT}" -t public public/serve.php
        fi
    fi
}

# ─── Entry Point ──────────────────────────────────────────────────────
main "$@"