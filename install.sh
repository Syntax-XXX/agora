#!/usr/bin/env bash
# ============================================================================
# Moothold Forum — Shell Installer
# 
# Automated installation script that:
# 1. Checks PHP version (8.1+) and required extensions
# 2. Creates/verifies storage directories
# 3. Prompts for admin account creation
# 4. Generates a setup token
# 5. Sets file permissions
# 
# Usage: install.sh [--dir|--dry-run|--web]
#   --dir DIR       Install to specified directory (default: current dir)
#   --dry-run       Check requirements without making changes
#   --web           Web-installer mode (prints JSON for web frontend)
# ============================================================================

set -euo pipefail

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
STORAGE_DIR="$PROJECT_DIR/storage"
DRY_RUN=false
WEB_MODE=false
INSTALL_DIR=""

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
            shift
            ;;
        -h|--help)
            echo "Usage: install.sh [OPTIONS]"
            echo ""
            echo "Moothold Forum installer script"
            echo ""
            echo "Options:"
            echo "  --dir DIR       Install to specified directory"
            echo "  --dry-run       Check requirements without making changes"
            echo "  --web           Web-installer mode (JSON output)"
            echo "  -h, --help      Show this help message"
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

# ─── Web Mode Helper ──────────────────────────────────────────────────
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
if ! $WEB_MODE; then
    echo -e "${BLUE}╔══════════════════════════════════════════╗${NC}"
    echo -e "${BLUE}║         Moothold Forum Installer v1.0.0     ║${NC}"
    echo -e "${BLUE}╚══════════════════════════════════════════╝${NC}"
    echo ""
fi

# ─── Step 1: PHP Version Check ──────────────────────────────────────
if ! $WEB_MODE; then
    echo -e "${YELLOW}[1/6] Checking PHP requirements...${NC}"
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
    echo -e "${YELLOW}[2/6] Setting up storage directories...${NC}"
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
    echo -e "${YELLOW}[3/6] Setting file permissions...${NC}"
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
    echo -e "${YELLOW}[4/6] Generating setup token...${NC}"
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

# ─── Step 5: Create Admin User ──────────────────────────────────────
if ! $WEB_MODE; then
    echo -e "${YELLOW}[5/6] Creating administrator account...${NC}"
fi

# In web mode or dry-run, skip interactive prompts
if $WEB_MODE || $DRY_RUN; then
    ADMIN_USER="admin"
    ADMIN_EMAIL="admin@localhost"
    ADMIN_PASS="changeme123"
    PASSWORD_HASH=$(php -r "echo password_hash('$ADMIN_PASS', PASSWORD_BCRYPT, ['cost' => 12]);")
else
    # Interactive mode
    while true; do
        read -rp "  Username [admin]: " ADMIN_USER
        ADMIN_USER=${ADMIN_USER:-admin}
        if [ -n "$ADMIN_USER" ] && [[ "$ADMIN_USER" =~ ^[a-zA-Z0-9_]+$ ]]; then
            break
        fi
        echo -e "${RED}  Invalid username. Use only letters, numbers, and underscores.${NC}"
    done

    while true; do
        read -rsp "  Password: " ADMIN_PASS
        echo ""
        read -rsp "  Password (confirm): " ADMIN_PASS_CONFIRM
        echo ""
        if [ "$ADMIN_PASS" = "$ADMIN_PASS_CONFIRM" ]; then
            if [ ${#ADMIN_PASS} -ge 8 ]; then
                break
            fi
            echo -e "${RED}  Password must be at least 8 characters.${NC}"
        else
            echo -e "${RED}  Passwords do not match.${NC}"
        fi
    done

    ADMIN_EMAIL=""
    while true; do
        read -rp "  Email (optional, press Enter to skip): " ADMIN_EMAIL
        if [ -z "$ADMIN_EMAIL" ] || [[ "$ADMIN_EMAIL" =~ ^[^@]+@[^@]+\.[^@]+$ ]]; then
            break
        fi
        echo -e "${RED}  Invalid email address.${NC}"
    done

    # Generate password hash
    PASSWORD_HASH=$(php -r "echo password_hash('$ADMIN_PASS', PASSWORD_BCRYPT, ['cost' => 12]);")
fi

# Create admin user in data store
if ! $DRY_RUN; then
    ADMIN_DATA=$(php -r "
    \$data = [
        'username' => '$ADMIN_USER',
        'email' => '$ADMIN_EMAIL',
        'password_hash' => '$PASSWORD_HASH',
        'role' => 'admin',
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
    ];
    echo json_encode(\$data);
    ")

    echo "$ADMIN_DATA" > "$STORAGE_DIR/data/admin_user.json"
    chmod 640 "$STORAGE_DIR/data/admin_user.json"
fi

print_result ok "Administrator account: $ADMIN_USER"
echo ""

# ─── Step 6: Final Summary ──────────────────────────────────────────
if ! $WEB_MODE; then
    echo -e "${YELLOW}[6/6] Installation complete!${NC}"
    echo ""
    echo -e "${GREEN}┌──────────────────────────────────────────────────┐${NC}"
    echo -e "${GREEN}│                                                  │${NC}"
    echo -e "${GREEN}│  Moothold Forum has been installed successfully!    │${NC}"
    echo -e "${GREEN}│                                                  │${NC}"
    echo -e "${GREEN}│  Admin username: ${ADMIN_USER}                       ${NC}"
    echo -e "${GREEN}│  Setup token: ${SETUP_TOKEN:0:16}...                     ${NC}"
    echo -e "${GREEN}│                                                  │${NC}"
    echo -e "${GREEN}│  Next steps:                                     │${NC}"
    echo -e "${GREEN}│  1. Configure your web server (Apache/Nginx)     │${NC}"
    echo -e "${GREEN}│     to serve this directory.                      ${NC}"
    echo -e "${GREEN}│  2. Visit the setup wizard at:                   ${NC}"
    echo -e "${GREEN}│     /install/welcome                             ${NC}"
    echo -e "${GREEN}│  3. Follow the on-screen instructions.           ${NC}"
    echo -e "${GREEN}│                                                  │${NC}"
    echo -e "${GREEN}└──────────────────────────────────────────────────┘${NC}"
    echo ""
fi

exit 0
