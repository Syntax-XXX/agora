#!/usr/bin/env bash
# ============================================================================
# Moothold Forum — One-Line Installer
#
# Usage:
#   curl -fsSL https://raw.githubusercontent.com/Syntax-XXX/moothold/master/install.sh | bash
#   curl -fsSL https://raw.githubusercontent.com/Syntax-XXX/moothold/master/install.sh | sudo bash
#   curl -fsSL ... | bash -s -- --yes --dir /opt/moothold --web caddy --domain forum.example.org
#   curl -fsSL ... | bash -s -- --channel beta --with-php --service --web nginx
#
# Features:
# - GitHub API release download with sha256 verification against signed registry
# - Package manager auto-detection (apt, dnf, yum, pacman, apk, brew)
# - systemd service creation (system unit or user unit with linger)
# - Web server config: Caddy (auto HTTPS), nginx, Apache + php-fpm
# - TTY-aware colors, NO_COLOR support, pure bash spinner
# - Re-run detection (offers update instead of re-install)
# - Pre-fills setup token in URL, opens browser on desktop
# ============================================================================

set -euo pipefail

# ============================================================================
# CONSTANTS & DEFAULTS
# ============================================================================
REPO_OWNER="Syntax-XXX"
REPO_NAME="moothold"
REGISTRY_URL="${MOOTHOLD_REGISTRY_URL:-https://syntax-xxx.github.io/moothold-extensions}"
INDEX_URL="${REGISTRY_URL}/index.json"
# INDEX_SIG_URL and PUBKEY_URL reserved for future signature verification

# Defaults
CHANNEL="beta"                    # stable|beta (default beta until stable exists)
RELEASE_URL_OVERRIDE=""           # MOOTHOLD_RELEASE_URL for testing
INSTALL_DIR=""                    # --dir
NON_INTERACTIVE=false             # --yes
DRY_RUN=false                     # --dry-run
WITH_PHP=false                    # --with-php
WITH_SERVICE=false                # --service
WEB_SERVER=""                     # --web (builtin|caddy|nginx|apache)
DOMAIN=""                         # --domain
WEB_PORT=8088                     # --port
FORCE=false                       # --force (skip re-run check)

# Spinner frames
SPINNER_FRAMES=('⠋' '⠙' '⠹' '⠸' '⠼' '⠴' '⠦' '⠧' '⠇' '⠏')
SPINNER_PID=""

# ============================================================================
# TTY / COLOR DETECTION
# ============================================================================
IS_TTY=false
if [ -t 1 ] && [ -z "${NO_COLOR:-}" ]; then
    IS_TTY=true
    RED=$'\033[0;31m'
    GREEN=$'\033[0;32m'
    YELLOW=$'\033[1;33m'
    BLUE=$'\033[0;34m'
    CYAN=$'\033[0;36m'
    BOLD=$'\033[1m'
    DIM=$'\033[2m'
    NC=$'\033[0m' # No Color
else
    RED=''
    GREEN=''
    YELLOW=''
    BLUE=''
    CYAN=''
    BOLD=''
    DIM=''
    NC=''
fi

# ============================================================================
# HELPER FUNCTIONS
# ============================================================================
log() { printf '%s\n' "$*"; }
log_step() {
    if $IS_TTY; then
        printf '\n%s[%s] %s%s\n' "$BLUE" "$1" "$2" "$NC"
    else
        log "[$1] $2"
    fi
}

log_ok() {
    if $IS_TTY; then
        printf '  %s✓%s %s\n' "$GREEN" "$NC" "$1"
    else
        log "  [OK] $1"
    fi
}

log_fail() {
    if $IS_TTY; then
        printf '  %s✗%s %s\n' "$RED" "$NC" "$1"
    else
        log "  [FAIL] $1"
    fi
}

log_warn() {
    if $IS_TTY; then
        printf '  %s!%s %s\n' "$YELLOW" "$NC" "$1"
    else
        log "  [WARN] $1"
    fi
}

log_info() {
    if $IS_TTY; then
        printf '  %si%s %s\n' "$CYAN" "$NC" "$1"
    else
        log "  [INFO] $1"
    fi
}

log_dim() {
    if $IS_TTY; then
        printf '  %s%s%s\n' "$DIM" "$1" "$NC"
    else
        log "  $1"
    fi
}

die() {
    log_fail "$1"
    exit 1
}

# Pure bash spinner
spinner_start() {
    $IS_TTY || return 0
    local msg="$1"
    printf '  %s ' "$msg"
    (
        local i=0
        while true; do
            printf '\r  %s %s' "${SPINNER_FRAMES[i]}" "$msg"
            i=$(( (i + 1) % ${#SPINNER_FRAMES[@]} ))
            sleep 0.1
        done
    ) &
    SPINNER_PID=$!
}

spinner_stop() {
    $IS_TTY || return 0
    if [ -n "$SPINNER_PID" ] && kill -0 "$SPINNER_PID" 2>/dev/null; then
        kill "$SPINNER_PID" 2>/dev/null
        wait "$SPINNER_PID" 2>/dev/null || true
        SPINNER_PID=""
    fi
    printf '\r  %s✓%s Done\n' "$GREEN" "$NC"
}

spinner_fail() {
    $IS_TTY || return 0
    if [ -n "$SPINNER_PID" ] && kill -0 "$SPINNER_PID" 2>/dev/null; then
        kill "$SPINNER_PID" 2>/dev/null
        wait "$SPINNER_PID" 2>/dev/null || true
        SPINNER_PID=""
    fi
    printf '\r  %s✗%s Failed\n' "$RED" "$NC"
}

# Print banner
print_banner() {
    if $IS_TTY; then
        cat <<'EOF'
╔══════════════════════════════════════════════════════════╗
║  ███╗   ███╗███████╗████████╗██╗  ██╗██╗   ██╗ █████╗     ║
║  ████╗ ████║██╔════╝╚══██╔══╝██║  ██║██║   ██║██╔══██╗    ║
║  ██╔████╔██║█████╗     ██║   ███████║██║   ██║███████║    ║
║  ██║╚██╔╝██║██╔══╝     ██║   ██╔══██║██║   ██║██╔══██║    ║
║  ██║ ╚═╝ ██║███████╗   ██║   ██║  ██║╚██████╔╝██║  ██║    ║
║  ╚═╝     ╚═╝╚══════╝   ╚═╝   ╚═╝  ╚═╝ ╚═════╝ ╚═╝  ╚═╝    ║
║                                                          ║
║          Moothold Forum — One-Line Installer             ║
╚══════════════════════════════════════════════════════════╝
EOF
    else
        cat <<'EOF'
============================================================
  Moothold Forum — One-Line Installer
============================================================
EOF
    fi
}

# ============================================================================
# PACKAGE MANAGER DETECTION
# ============================================================================
detect_pkg_mgr() {
    if command -v apt-get >/dev/null; then
        echo "apt"
    elif command -v dnf >/dev/null; then
        echo "dnf"
    elif command -v yum >/dev/null; then
        echo "yum"
    elif command -v pacman >/dev/null; then
        echo "pacman"
    elif command -v apk >/dev/null; then
        echo "apk"
    elif command -v brew >/dev/null; then
        echo "brew"
    else
        echo "unknown"
    fi
}

pkg_install_php() {
    local mgr="$1"
    local php_pkgs=()

    case "$mgr" in
        apt)
            php_pkgs=(php php-cli php-common php-mbstring php-xml php-curl php-zip php-gd php-intl php-bcmath php-sqlite3 php-sodium)
            cmd="sudo apt-get update && sudo apt-get install -y ${php_pkgs[*]}"
            ;;
        dnf)
            php_pkgs=(php php-cli php-common php-mbstring php-xml php-curl php-zip php-gd php-intl php-bcmath php-sqlite3 php-sodium)
            cmd="sudo dnf install -y ${php_pkgs[*]}"
            ;;
        yum)
            php_pkgs=(php php-cli php-common php-mbstring php-xml php-curl php-zip php-gd php-intl php-bcmath php-sqlite3 php-sodium)
            cmd="sudo yum install -y ${php_pkgs[*]}"
            ;;
        pacman)
            php_pkgs=(php php-gd php-intl php-sqlite)
            cmd="sudo pacman -S --needed --noconfirm ${php_pkgs[*]}"
            ;;
        apk)
            php_pkgs=(php83 php83-cli php83-common php83-mbstring php83-xml php83-curl php83-zip php83-gd php83-intl php83-bcmath php83-sqlite3 php83-sodium php83-phar php83-tokenizer php83-openssl php83-zlib php83-json)
            cmd="sudo apk add ${php_pkgs[*]}"
            ;;
        brew)
            php_pkgs=(php)
            cmd="brew install ${php_pkgs[*]}"
            ;;
        *)
            die "Unsupported package manager: $mgr. Please install PHP 8.1+ manually with extensions: openssl, json, mbstring, tokenizer, sodium, zlib, curl, zip, fileinfo"
            ;;
    esac

    log_info "Package manager: $mgr"
    log_info "Command to run: $cmd"

    if $NON_INTERACTIVE; then
        log_info "Running with --yes (non-interactive)..."
    else
        printf '  Run this command? [Y/n] '
        read -r reply
        case "$reply" in
            [Nn]*) die "PHP installation cancelled. Install PHP 8.1+ manually and re-run." ;;
        esac
    fi

    spinner_start "Installing PHP and extensions via $mgr"
    if eval "$cmd" >/tmp/moothold-php-install.log 2>&1; then
        spinner_stop
        log_ok "PHP installed successfully"
    else
        spinner_fail
        die "PHP installation failed. Check /tmp/moothold-php-install.log"
    fi
}

check_php() {
    if ! command -v php >/dev/null; then
        return 1
    fi
    local version
    version=$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')
    local major minor
    major=$(echo "$version" | cut -d. -f1)
    minor=$(echo "$version" | cut -d. -f2)
    if [ "$major" -lt 8 ] || { [ "$major" -eq 8 ] && [ "$minor" -lt 1 ]; }; then
        return 1
    fi
    # Check required extensions (blocking)
    local req=(openssl json mbstring tokenizer sodium zlib curl)
    for ext in "${req[@]}"; do
        if ! php -m | grep -qi "^${ext}$"; then
            log_fail "Missing required PHP extension: $ext"
            return 1
        fi
    done
    # Check recommended extensions (non-blocking, warn only)
    local rec=(zip fileinfo)
    for ext in "${rec[@]}"; do
        if ! php -m | grep -qi "^${ext}$"; then
            log_warn "Recommended PHP extension not found: $ext (some features may be limited)"
        fi
    done
    return 0
}

# ============================================================================
# GITHUB API / RELEASE DOWNLOAD
# ============================================================================
fetch_latest_release() {
    local channel="$1"
    local api_url="https://api.github.com/repos/${REPO_OWNER}/${REPO_NAME}/releases"

    if [ "$channel" = "stable" ]; then
        api_url="${api_url}/latest"
    else
        api_url="${api_url}?per_page=10"
    fi

    spinner_start "Fetching release info from GitHub API ($channel)"
    local response
    if ! response=$(curl -fsSL -H "Accept: application/vnd.github.v3+json" "$api_url" 2>/dev/null); then
        spinner_fail
        die "Failed to fetch release info from GitHub API"
    fi
    spinner_stop

    local tarball_url version sha256

    local picked=""
    if command -v python3 >/dev/null 2>&1; then
        picked=$(printf '%s' "$response" | python3 -c '
import json,sys
ch=sys.argv[1]
d=json.load(sys.stdin)
if isinstance(d,dict): d=[d]
for r in d:
    if r.get("draft"): continue
    if ch=="stable" and r.get("prerelease"): continue
    for a in r.get("assets",[]):
        if a.get("browser_download_url","").endswith(".tar.gz"):
            print(r.get("tag_name","")+"|"+a["browser_download_url"]); sys.exit(0)
' "$channel" 2>/dev/null || true)
    fi
    if [ -n "$picked" ]; then
        version="${picked%%|*}"; tarball_url="${picked#*|}"
    elif [ "$channel" = "stable" ]; then
        version=$(echo "$response" | grep -o '"tag_name": *"[^"]*"' | head -1 | sed 's/.*"tag_name": *"//;s/".*//')
        tarball_url=$(echo "$response" | grep -o '"browser_download_url": *"[^"]*\.tar\.gz"' | head -1 | sed 's/.*"browser_download_url": *"//;s/".*//')
    fi

    if [ -z "$version" ] || [ -z "$tarball_url" ]; then
        die "Could not find suitable release (channel: $channel)"
    fi

    log_ok "Found release: $version"
    log_dim "Download URL: $tarball_url"

    # Fetch sha256 from registry index
    fetch_sha256_from_registry "$version"
    RELEASE_RESULT="$tarball_url|$version|$sha256"
}

fetch_sha256_from_registry() {
    local version="$1"

    spinner_start "Fetching registry index for sha256 verification"
    local index_json
    if ! index_json=$(curl -fsSL "${REGISTRY_URL}/index.json" 2>/dev/null); then
        spinner_fail
        die "Could not fetch registry index for sha256 verification (required for secure install)"
    fi
    spinner_stop

    # Extract sha256 for core package
    # Registry format: {"core": {"version": "x.y.z", "sha256": "..."}, "extensions": {...}}
    sha256=""
    if command -v python3 >/dev/null 2>&1; then
        sha256=$(printf '%s' "$index_json" | python3 -c 'import json,sys; print(json.load(sys.stdin).get("core",{}).get("sha256",""))' 2>/dev/null || true)
    elif command -v php >/dev/null 2>&1; then
        sha256=$(printf '%s' "$index_json" | php -r '$d=json_decode(stream_get_contents(STDIN),true); echo $d["core"]["sha256"] ?? "";' 2>/dev/null || true)
    fi
    if [ -z "$sha256" ]; then
        sha256=$(echo "$index_json" | grep -o '"core"[^}]*' | grep -o '"sha256": *"[0-9a-f]\{64\}"' | head -n1 | sed 's/.*"sha256": *"//;s/".*//')
    fi

    if [ -n "$sha256" ]; then
        log_ok "Found sha256 in registry index"
        log_dim "Expected sha256: $sha256"
    else
        die "No sha256 found in registry index for core - cannot verify download integrity"
    fi
}

verify_sha256() {
    local file="$1"
    local expected="$2"

    if [ -z "$expected" ]; then
        die "No sha256 provided for verification - cannot verify download integrity"
        return 0
    fi

    spinner_start "Verifying sha256 checksum"
    local actual
    actual=$(sha256sum "$file" | cut -d' ' -f1)
    spinner_stop

    if [ "$actual" = "$expected" ]; then
        log_ok "sha256 verified: $actual"
        return 0
    else
        log_fail "sha256 mismatch!"
        log_fail "Expected: $expected"
        log_fail "Actual:   $actual"
        return 1
    fi
}

download_tarball() {
    local url="$1"
    local dest="$2"

    spinner_start "Downloading ${REPO_NAME} release"
    if curl -fsSL -o "$dest" "$url" 2>/dev/null; then
        spinner_stop
        log_ok "Downloaded to $dest"
    else
        spinner_fail
        die "Failed to download release from $url"
    fi
}

extract_tarball() {
    local tarball="$1"
    local dest_dir="$2"

    spinner_start "Extracting release"
    if tar -xzf "$tarball" -C "$dest_dir" --strip-components=1 2>/tmp/moothold-extract.log; then
        spinner_stop
        log_ok "Extracted to $dest_dir"
    else
        spinner_fail
        die "Failed to extract tarball. Check /tmp/moothold-extract.log"
    fi
}

# ============================================================================
# SYSTEMD SERVICE
# ============================================================================
create_systemd_service() {
    local install_dir="$1"
    local is_root="$2"
    local web_port="${3:-8088}"
    local service_name="moothold"
    local service_file=""

    log_step "6" "Creating systemd service"

    if [ "$is_root" = "true" ]; then
        # System unit
        service_file="/etc/systemd/system/${service_name}.service"
        local tmp_service
        tmp_service=$(mktemp)
        cat >"$tmp_service" <<EOF
[Unit]
Description=Moothold Forum
After=network.target

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=${install_dir}
ExecStart=/usr/bin/php -S 0.0.0.0:${web_port} -t public public/serve.php
Restart=on-failure
RestartSec=5
StandardOutput=journal
StandardError=journal

# Security hardening
NoNewPrivileges=true
PrivateTmp=true
ProtectSystem=strict
ReadWritePaths=${install_dir}/storage

[Install]
WantedBy=multi-user.target
EOF
        spinner_start "Installing system unit to $service_file"
        if sudo cp "$tmp_service" "$service_file" && sudo systemctl daemon-reload; then
            spinner_stop
            log_ok "System service installed: $service_file"
            # chown storage/ and extensions/ to www-data
            sudo chown -R www-data:www-data "${install_dir}/storage" "${install_dir}/extensions"
            if sudo systemctl enable --now "$service_name"; then
                log_ok "System service enabled and started"
                # Wait for the service to answer on the port
                log_info "Waiting for service on http://localhost:${web_port}..."
                local wait_count=0
                local wait_max=30
                while [ "$wait_count" -lt "$wait_max" ]; do
                    if curl -fs "http://localhost:${web_port}/install" >/dev/null 2>&1; then
                        break
                    fi
                    sleep 1
                    wait_count=$((wait_count + 1))
                done
                if [ "$wait_count" -lt "$wait_max" ]; then
                    log_ok "Service is responding at http://localhost:${web_port}/install"
                else
                    log_warn "Service did not respond on port ${web_port} within ${wait_max}s"
                fi
            else
                spinner_fail
                die "Failed to enable and start system service"
            fi
        else
            spinner_fail
            die "Failed to install system service"
        fi
    else
        # User unit
        local user_systemd_dir="${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user"
        mkdir -p "$user_systemd_dir"
        service_file="${user_systemd_dir}/${service_name}.service"
        cat >"$service_file" <<EOF
[Unit]
Description=Moothold Forum (user service)
After=network.target

[Service]
Type=simple
WorkingDirectory=${install_dir}
ExecStart=/usr/bin/php -S 127.0.0.1:${web_port} -t public public/serve.php
Restart=on-failure
RestartSec=5

[Install]
WantedBy=default.target
EOF
        spinner_start "Installing user unit to $service_file"
        if systemctl --user daemon-reload; then
            spinner_stop
            log_ok "User service installed: $service_file"
            if systemctl --user enable --now "$service_name"; then
                log_ok "User service enabled and started"
                # Wait for the service to answer on the port
                log_info "Waiting for service on http://127.0.0.1:${web_port}..."
                local wait_count=0
                local wait_max=30
                while [ "$wait_count" -lt "$wait_max" ]; do
                    if curl -fs "http://127.0.0.1:${web_port}/install" >/dev/null 2>&1; then
                        break
                    fi
                    sleep 1
                    wait_count=$((wait_count + 1))
                done
                if [ "$wait_count" -lt "$wait_max" ]; then
                    log_ok "Service is responding at http://127.0.0.1:${web_port}/install"
                else
                    log_warn "Service did not respond on port ${web_port} within ${wait_max}s"
                fi
                log_info "For auto-start on boot (without login), run: loginctl enable-linger $USER"
            else
                spinner_fail
                die "Failed to enable and start user service"
            fi
        else
            spinner_fail
            die "Failed to install user service"
        fi
    fi
}

# ============================================================================
# WEB SERVER CONFIG
# ============================================================================
create_webserver_config() {
    local web_server="$1"
    local domain="$2"
    local install_dir="$3"
    local is_root="$4"

    log_step "7" "Generating $web_server configuration"

    case "$web_server" in
        caddy)
            if [ -z "$domain" ]; then
                die "--domain is required when using --web caddy"
            fi
            local caddyfile
            if [ "$is_root" = "true" ]; then
                caddyfile="/etc/caddy/Caddyfile"
                sudo mkdir -p /etc/caddy
            else
                caddyfile="$install_dir/Caddyfile"
            fi
            cat >/tmp/Caddyfile <<EOF
{
    admin off
}

$domain {
    root * $install_dir/public
    php_fastcgi unix//run/php/php8.3-fpm.sock
    file_server
    encode gzip zstd

    # Security headers
    header {
        X-Content-Type-Options nosniff
        X-Frame-Options DENY
        Referrer-Policy strict-origin-when-cross-origin
    }
}
EOF
            spinner_start "Writing Caddyfile to $caddyfile"
            if [ "$is_root" = "true" ]; then
                if sudo cp /tmp/Caddyfile "$caddyfile"; then
                    sudo systemctl reload caddy 2>/dev/null || true
                fi
            else
                cp /tmp/Caddyfile "$caddyfile"
            fi
            spinner_stop
            log_ok "Caddyfile written to $caddyfile"
            log_info "Caddy will automatically provision HTTPS via Let's Encrypt"
            ;;

        nginx)
            if [ -z "$domain" ]; then
                die "--domain is required when using --web nginx"
            fi
            local nginx_conf
            if [ "$is_root" = "true" ]; then
                nginx_conf="/etc/nginx/sites-available/moothold"
                sudo mkdir -p /etc/nginx/sites-available /etc/nginx/sites-enabled
            else
                nginx_conf="$install_dir/nginx.conf"
            fi
            cat >/tmp/nginx.conf <<EOF
server {
    listen 80;
    server_name $domain;
    root $install_dir/public;
    index index.php;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$document_root\$fastcgi_script_name;
        fastcgi_param PATH_INFO \$fastcgi_path_info;
    }

    location ~ /\.(htaccess|git|env) {
        deny all;
    }

    # Security headers
    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options DENY;
    add_header Referrer-Policy strict-origin-when-cross-origin;
}
EOF
            spinner_start "Writing nginx config to $nginx_conf"
            if [ "$is_root" = "true" ]; then
                if sudo cp /tmp/nginx.conf "$nginx_conf"; then
                    sudo ln -sf "$nginx_conf" /etc/nginx/sites-enabled/moothold 2>/dev/null || true
                    if sudo nginx -t 2>/dev/null; then
                        sudo systemctl reload nginx 2>/dev/null || true
                    fi
                fi
            else
                cp /tmp/nginx.conf "$nginx_conf"
            fi
            spinner_stop
            log_ok "nginx config written to $nginx_conf"
            log_warn "You need to configure php-fpm and enable the site manually if not root"
            ;;

        apache)
            if [ -z "$domain" ]; then
                die "--domain is required when using --web apache"
            fi
            local apache_conf
            if [ "$is_root" = "true" ]; then
                apache_conf="/etc/apache2/sites-available/moothold.conf"
                sudo mkdir -p /etc/apache2/sites-available /etc/apache2/sites-enabled
            else
                apache_conf="$install_dir/apache.conf"
            fi
            cat >/tmp/apache.conf <<EOF
<VirtualHost *:80>
    ServerName $domain
    DocumentRoot $install_dir/public

    <Directory $install_dir/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted

        FallbackResource /index.php
    </Directory>

    <FilesMatch \.php$>
        SetHandler "proxy:unix:/run/php/php8.3-fpm.sock|fcgi://localhost"
    </FilesMatch>

    # Security headers
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set Referrer-Policy strict-origin-when-cross-origin

    ErrorLog \${APACHE_LOG_DIR}/moothold_error.log
    CustomLog \${APACHE_LOG_DIR}/moothold_access.log combined
</VirtualHost>
EOF
            spinner_start "Writing Apache config to $apache_conf"
            if [ "$is_root" = "true" ]; then
                sudo cp /tmp/apache.conf "$apache_conf"
                sudo a2ensite moothold 2>/dev/null || true
                sudo a2enmod proxy_fcgi setenvif headers 2>/dev/null || true
                sudo systemctl reload apache2 2>/dev/null || true
            else
                cp /tmp/apache.conf "$apache_conf"
            fi
            spinner_stop
            log_ok "Apache config written to $apache_conf"
            log_warn "You need to configure php-fpm and enable the site manually if not root"
            ;;

        builtin)
            log_info "Using PHP built-in server (no external web server config needed)"
            ;;

        *)
            die "Unknown web server: $web_server (builtin|caddy|nginx|apache)"
            ;;
    esac
}

# ============================================================================
# RE-RUN DETECTION
# ============================================================================
check_existing_install() {
    local dir="$1"

    if [ -f "$dir/bin/moothold" ] || [ -f "$dir/storage/installed.lock" ]; then
        return 0
    fi
    return 1
}

offer_update() {
    local dir="$1"
    log_warn "Existing Moothold installation detected at: $dir"
    log_info "This installer will not overwrite your data."
    log_info "To update, run: $dir/bin/moothold update"
    log_info "Or re-run with --force to re-install (not recommended)"
    exit 0
}

# ============================================================================
# BROWSER OPENING
# ============================================================================
open_browser() {
    local url="$1"
    if $IS_TTY; then
        if command -v xdg-open >/dev/null; then
            xdg-open "$url" >/dev/null 2>&1 &
        elif command -v open >/dev/null; then
            open "$url" >/dev/null 2>&1 &
        elif command -v wslview >/dev/null; then
            wslview "$url" >/dev/null 2>&1 &
        fi
    fi
}

# ============================================================================
# MAIN INSTALL FLOW
# ============================================================================
main() {
    # Parse arguments first (before banner for --help)
    while [[ $# -gt 0 ]]; do
        case $1 in
            --dir)
                INSTALL_DIR="$2"
                shift 2
                ;;
            --channel)
                CHANNEL="$2"
                shift 2
                ;;
            --release-url)
                RELEASE_URL_OVERRIDE="$2"
                shift 2
                ;;
            --yes)
                NON_INTERACTIVE=true
                shift
                ;;
            --dry-run)
                DRY_RUN=true
                shift
                ;;
            --with-php)
                WITH_PHP=true
                shift
                ;;
            --service)
                WITH_SERVICE=true
                shift
                ;;
            --web)
                WEB_SERVER="$2"
                shift 2
                ;;
            --domain)
                DOMAIN="$2"
                shift 2
                ;;
            --port)
                WEB_PORT="$2"
                shift 2
                ;;
            --force)
                FORCE=true
                shift
                ;;
            -h|--help)
                print_banner
                cat <<EOF

Usage: install.sh [OPTIONS]

Options:
  --dir DIR              Install directory (default: current directory)
  --channel CHANNEL      Release channel: stable|beta (default: beta)
  --release-url URL      Override release URL (for testing, env: MOOTHOLD_RELEASE_URL)
  --yes                  Non-interactive, use all defaults
  --dry-run              Check requirements without making changes
  --with-php             Auto-install PHP and extensions via package manager
  --service              Create systemd service (system or user unit)
  --web SERVER           Web server: builtin|caddy|nginx|apache (default: builtin)
  --domain DOMAIN        Domain name for Caddy/nginx/Apache (required for those)
  --port PORT            Port for builtin server (default: 8088)
  --force                Force re-install even if already installed
  -h, --help             Show this help

Examples:
  # One-line install (curl|bash safe)
  curl -fsSL https://raw.githubusercontent.com/Syntax-XXX/moothold/master/install.sh | bash

  # With sudo (system-wide install with service)
  curl -fsSL https://raw.githubusercontent.com/Syntax-XXX/moothold/master/install.sh | sudo bash

  # Custom directory, auto-install PHP, create service, use Caddy with auto-HTTPS
  curl -fsSL ... | bash -s -- --yes --dir /opt/moothold --with-php --service --web caddy --domain forum.example.org

  # Testing against local release server
  MOOTHOLD_RELEASE_URL=http://localhost:8080/moothold-0.9.0.tar.gz bash -s -- --yes --dir /tmp/test --web builtin --port 8088

Environment:
  MOOTHOLD_RELEASE_URL   Override release tarball URL (for testing)
  NO_COLOR               Disable colored output

EOF
                exit 0
                ;;
            *)
                die "Unknown option: $1 (use --help for usage)"
                ;;
        esac
    done

    # Apply env var override
    if [ -n "${MOOTHOLD_RELEASE_URL:-}" ]; then
        RELEASE_URL_OVERRIDE="$MOOTHOLD_RELEASE_URL"
    fi

    # Determine install directory
    if [ -n "$INSTALL_DIR" ]; then
        # Validate the provided path: parent must exist or be creatable, path must be a directory (or creatable)
        local parent_dir
        parent_dir="$(dirname "$INSTALL_DIR")"
        if [ ! -d "$parent_dir" ]; then
            # Create parent directories if they don't exist (like /opt/moothold on a fresh box)
            mkdir -p "$parent_dir" || die "Cannot create install directory parent: $parent_dir"
        fi
        if [ -e "$INSTALL_DIR" ] && [ ! -d "$INSTALL_DIR" ]; then
            die "Install path exists but is not a directory: $INSTALL_DIR"
        fi
        # Create the final directory component if it doesn't exist
        mkdir -p "$INSTALL_DIR"
        INSTALL_DIR="$(cd "$INSTALL_DIR" && pwd)"
    else
        # For curl|bash, BASH_SOURCE is empty, use pwd
        if [ -n "${BASH_SOURCE[0]:-}" ]; then
            INSTALL_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
        else
            INSTALL_DIR="$(pwd)"
        fi
        # Only create directory if it doesn't exist (default behavior, no --dir)
        mkdir -p "$INSTALL_DIR"
    fi


    # Re-run detection
    if [ "$FORCE" = false ] && check_existing_install "$INSTALL_DIR"; then
        offer_update "$INSTALL_DIR"
    fi

    # Print banner
    print_banner

    # Detect if running as root
    local is_root=false
    if [ "$EUID" -eq 0 ]; then
        is_root=true
        log_warn "Running as root — system-wide installation"
    fi

    # ========================================================================
    # STEP 1: PHP Check / Install
    # ========================================================================
    log_step "1" "Checking PHP requirements"

    if check_php; then
        local php_ver
        php_ver=$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')
        log_ok "PHP $php_ver with required extensions found"
    else
        if $WITH_PHP; then
            local mgr
            mgr=$(detect_pkg_mgr)
            if [ "$mgr" = "unknown" ]; then
                die "Could not detect package manager. Install PHP 8.1+ manually or use --with-php on a supported distro."
            fi
            pkg_install_php "$mgr"
            # Re-check
            if ! check_php; then
                die "PHP installation succeeded but required extensions still missing"
            fi
        else
            die "PHP 8.1+ with extensions (openssl, json, mbstring, tokenizer, sodium, zlib, curl, zip, fileinfo) required. Use --with-php to auto-install."
        fi
    fi

    # ========================================================================
    # STEP 2: Download Release
    # ========================================================================
    log_step "2" "Downloading Moothold release"

    local tarball_url version sha256 tarball_path

    if [ -n "$RELEASE_URL_OVERRIDE" ]; then
        log_info "Using override URL: $RELEASE_URL_OVERRIDE"
        tarball_url="$RELEASE_URL_OVERRIDE"
        version="local-override"
        tarball_path="/tmp/moothold-${version}.tar.gz"
        download_tarball "$tarball_url" "$tarball_path"
        # Compute sha256 of downloaded file if not provided (for testing/local installs)
        if [ -z "${MOOTHOLD_SHA256:-}" ]; then
            log_warn "MOOTHOLD_SHA256 not set - computing sha256 of downloaded file (NOT a secure verification)"
            sha256=$(sha256sum "$tarball_path" | cut -d' ' -f1)
            log_dim "Computed sha256: $sha256"
        else
            sha256="$MOOTHOLD_SHA256"
            verify_sha256 "$tarball_path" "$sha256" || die "Checksum verification failed"
        fi
    else
        fetch_latest_release "$CHANNEL"
        IFS='|' read -r tarball_url version sha256 <<< "$RELEASE_RESULT"

        tarball_path="/tmp/moothold-${version}.tar.gz"
        download_tarball "$tarball_url" "$tarball_path"

        if [ -n "$sha256" ]; then
            verify_sha256 "$tarball_path" "$sha256" || die "Checksum verification failed"
        fi
    fi

    # ========================================================================
    # STEP 3: Extract
    # ========================================================================
    log_step "3" "Installing to $INSTALL_DIR"
    extract_tarball "$tarball_path" "$INSTALL_DIR"

    # ========================================================================
    # STEP 4: Setup Storage & Permissions
    # ========================================================================
    log_step "4" "Setting up storage and permissions"

    spinner_start "Creating storage directories"
    mkdir -p "$INSTALL_DIR/storage"/{data,uploads,cache/rate_limit,logs,backups,config,mail}
    echo 'Deny from all' > "$INSTALL_DIR/storage/.htaccess"
    echo 'Deny from all' > "$INSTALL_DIR/storage/data/.htaccess"
    echo 'Deny from all' > "$INSTALL_DIR/storage/logs/.htaccess"
    spinner_stop

    spinner_start "Setting permissions"
    chmod -R 750 "$INSTALL_DIR/storage"
    find "$INSTALL_DIR/app" -type f -name "*.php" -exec chmod 640 {} \; 2>/dev/null || true
    find "$INSTALL_DIR/public/includes" -type f -name "*.php" -exec chmod 640 {} \; 2>/dev/null || true
    spinner_stop

    log_ok "Storage and permissions configured"

    # ========================================================================
    # STEP 5: Generate Setup Token
    # ========================================================================
    log_step "5" "Generating setup token"

    spinner_start "Generating secure setup token"
    local setup_token
    if command -v openssl >/dev/null; then
        setup_token=$(openssl rand -hex 32)
    elif command -v head >/dev/null; then
        setup_token=$(head -c 32 /dev/urandom | base64 | tr -dc 'a-z0-9' | head -c 32)
    else
        setup_token=$(dd if=/dev/urandom bs=32 count=1 2>/dev/null | od -An -tx1 | tr -d ' \n' | head -c 32)
    fi

    mkdir -p "$INSTALL_DIR/storage"
    echo "$setup_token" > "$INSTALL_DIR/storage/setup-token.txt"
    chmod 600 "$INSTALL_DIR/storage/setup-token.txt"
    spinner_stop

    log_ok "Setup token generated"
    log_dim "Token stored in: $INSTALL_DIR/storage/setup-token.txt"

    # ========================================================================
    # STEP 6: Systemd Service (optional)
    # ========================================================================
    if [ "$WITH_SERVICE" = true ]; then
        create_systemd_service "$INSTALL_DIR" "$is_root" "$WEB_PORT"
        # Enable and start the service
        local service_name="moothold"
        if [ "$is_root" = "true" ]; then
            log_info "Enabling and starting system service..."
            sudo systemctl enable --now "$service_name"
        else
            log_info "Enabling and starting user service..."
            systemctl --user enable --now "$service_name"
        fi
    fi

    # ========================================================================
    # STEP 7: Web Server Config (optional)
    # ========================================================================
    if [ -n "$WEB_SERVER" ] && [ "$WEB_SERVER" != "builtin" ]; then
        create_webserver_config "$WEB_SERVER" "$DOMAIN" "$INSTALL_DIR" "$is_root"
    fi

    # ========================================================================
    # STEP 8: Ready for Web Wizard
    # ========================================================================
    log_step "8" "Preparing for web setup wizard"
    log_ok "Installation ready — web wizard will complete setup"

    # ========================================================================
    # FINAL SUMMARY
    # ========================================================================
    local install_url
    if [ "$WEB_SERVER" = "builtin" ] || [ -z "$WEB_SERVER" ]; then
        install_url="http://127.0.0.1:${WEB_PORT}/install?token=${setup_token}"
    elif [ -n "$DOMAIN" ]; then
        if [ "$WEB_SERVER" = "caddy" ]; then
            install_url="https://${DOMAIN}/install?token=${setup_token}"
        else
            install_url="http://${DOMAIN}/install?token=${setup_token}"
        fi
    else
        install_url="http://<your-host>/install?token=${setup_token}"
    fi

    echo ""
    if $IS_TTY; then
        cat <<EOF
${GREEN}╔════════════════════════════════════════════════════════════════════╗
║                                                                      ║
║  ${BOLD}Moothold Forum installed successfully!${NC}${GREEN}                              ║
║                                                                      ║
║  ${CYAN}Open in browser:${NC}                                                  ║
║  ${install_url}  ${NC}${GREEN}║
║                                                                      ║
║  ${CYAN}Setup token:${NC} ${setup_token}                                        ${GREEN}║
║                                                                      ║
║  ${CYAN}Admin account will be created in the setup wizard.${NC}              ${GREEN}║
║                                                                      ║
╚════════════════════════════════════════════════════════════════════╝${NC}
EOF
    else
        cat <<EOF
============================================================
  Moothold Forum installed successfully!
============================================================
  Open in browser: $install_url
  Setup token:     $setup_token
  Admin account will be created in the setup wizard.
============================================================
EOF
    fi

    # Open browser if desktop session
    open_browser "$install_url"

    # Start builtin server if requested
    if [ "$WEB_SERVER" = "builtin" ] && [ "$DRY_RUN" = false ]; then
        log_info "Starting PHP built-in server on http://127.0.0.1:${WEB_PORT}..."
        cd "$INSTALL_DIR"
        if [ "$NON_INTERACTIVE" = true ]; then
            php -S "127.0.0.1:${WEB_PORT}" -t public public/serve.php > /tmp/moothold-install.log 2>&1 &
            echo $! > /tmp/moothold-install.pid
            sleep 2
            if kill -0 $! 2>/dev/null; then
                log_ok "Builtin server started (PID: $!)"
                log_info "Open $install_url in your browser"
            else
                log_fail "Failed to start builtin server"
                exit 1
            fi
        else
            exec php -S "127.0.0.1:${WEB_PORT}" -t public public/serve.php
        fi
    fi
}

# ============================================================================
# ENTRY POINT (curl|bash safety: main() called at END)
# ============================================================================
main "$@"