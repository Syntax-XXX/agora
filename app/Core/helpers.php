<?php
/**
 * Moothold Forum — Helper Functions
 * 
 * Global helper functions for:
 * - HTML escaping (e())
 * - URL generation (url(), asset())
 * - Session management
 * - CSRF token generation and validation
 * - Redirect
 * - Flash messages
 * - Configuration
 * - Array helpers (arr_get, arr_set)
 */

// ─── Constants ────────────────────────────────────────────────────────

if (!defined('FORUM_ROOT')) {
    define('FORUM_ROOT', __DIR__ . '/..');
}

if (!defined('BASE_URL')) {
    define('BASE_URL', '/');
}

/**
 * Abort request with an HTTP status code and optional message.
 */
function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    http_response_code($code);
    if ($message) {
        $codeNames = [
            400 => 'Bad Request', 401 => 'Unauthorized', 403 => 'Forbidden',
            404 => 'Not Found', 405 => 'Method Not Allowed', 408 => 'Request Timeout',
            409 => 'Conflict', 410 => 'Gone', 413 => 'Payload Too Large',
            414 => 'URI Too Long', 415 => 'Unsupported Media Type',
            429 => 'Too Many Requests', 500 => 'Internal Server Error',
            502 => 'Bad Gateway', 503 => 'Service Unavailable',
        ];
        $title = $codeNames[$code] ?? 'Error';
        $view = dirname(__DIR__) . '/Views/error.page.php';
        $rendered = false;
        if (is_file($view)) {
            try {
                $errCode = $code; $errTitle = $title; $errMessage = $message;
                ob_start();
                include $view;
                echo ob_get_clean();
                $rendered = true;
            } catch (\Throwable $t) {
                ob_end_clean();
            }
        }
        if (!$rendered) {
            echo "<!DOCTYPE html><html><head><title>{$code} - {$title}</title></head>";
            echo "<body style='font-family:sans-serif;padding:40px'><h1>{$code} - {$title}</h1>";
            echo "<p>" . htmlspecialchars($message) . "</p></body></html>";
        }
    }
    exit(1);
}

// ─── Session ──────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'save_path'       => '/tmp',
        'cookie_lifetime' => 86400 * 30,
        'cookie_path'     => '/',
        'cookie_secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

/**
 * Get or set a session variable.
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function session($key, $default = null) {
    static $data = [];
    if (func_num_args() === 1) {
        if (!isset($data[$key])) {
            $data[$key] = $_SESSION[$key] ?? $default;
        }
        return $data[$key];
    }
    $_SESSION[$key] = $default;
    $data[$key] = $default;
}

/**
 * Get or set a flash message.
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function flash($key, $default = null) {
    $all = &$_SESSION['flash'];
    if (func_num_args() === 1) {
        if (!isset($all[$key])) {
            return $default;
        }
        $val = $all[$key];
        unset($all[$key]);
        return $val;
    }
    $all[$key] = $default;
}

// ─── CSRF ─────────────────────────────────────────────────────────────

/**
 * Generate a CSRF token if one doesn't exist.
 * @return string
 */
function csrf_token() {
    $key = 'moothold_csrf_token';
    $token = session($key);
    if (!$token) {
        $token = bin2hex(random_bytes(32));
        session($key, $token);
    }
    return $token;
}

/**
 * Generate a hidden CSRF input field.
 * @return string
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Generate a <meta> tag for CSRF token.
 */
function csrf_meta() {
    echo '<meta name="csrf-token" content="' . csrf_token() . '">';
}

/**
 * Validate a CSRF token from the request.
 * @param string $token
 * @return bool
 */
function validate_csrf($token) {
    if (!$token) return false;
    $expected = session('moothold_csrf_token');
    if (!$expected) return false;
    return hash_equals($expected, $token);
}

// ─── HTML Helpers ─────────────────────────────────────────────────────

/**
 * Escape HTML output.
 * @param string $value
 * @return string
 */
function e(string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Escape and truncate string.
 * @param string $value
 * @param int $length
 * @return string
 */
function esc(string $value, int $length = 100): string {
    $escaped = htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if (strlen($escaped) > $length) {
        return substr($escaped, 0, $length) . '...';
    }
    return $escaped;
}

// ─── URL Helpers ──────────────────────────────────────────────────────

/**
 * Generate a full URL.
 * @param string $path
 * @return string
 */
function url(string $path = '/'): string {
    $basePath = rtrim($_ENV['APP_BASE_PATH'] ?? '/', '/');
    $path = ltrim($path, '/');
    return $basePath === '/' ? '/' . $path : $basePath . '/' . $path;
}

/**
 * Generate a URL for an asset (CSS, JS, images).
 * @param string $path
 * @return string
 */
function asset(string $path): string {
    return url('/assets/' . ltrim($path, '/'));
}

/**
 * Generate a full URL with query string.
 * @param string $path
 * @param array $query
 * @return string
 */
function add_query(string $path, array $query): string {
    return $path . (count($query) ? '?' . http_build_query($query) : '');
}

// ─── Redirect ─────────────────────────────────────────────────────────

/**
 * Redirect to a URL.
 * @param string $url
 * @param int $code
 * @return never
 */
function redirect(string $url, int $code = 303): void {
    error_log("REDIRECT DEBUG: redirecting to $url with code $code");
    $debugLog = __DIR__ . '/../../storage/redirect_debug.log';
    file_put_contents($debugLog, date('c') . " redirect: url=$url code=$code headers_sent=" . (headers_sent() ? 'true' : 'false') . "\n", FILE_APPEND);
    // Ensure session data is written before redirect
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Location: ' . $url, true, $code);
    file_put_contents($debugLog, date('c') . " redirect: after header headers_sent=" . (headers_sent() ? 'true' : 'false') . "\n", FILE_APPEND);
    exit;
}

// ─── Config ───────────────────────────────────────────────────────────

/**
 * Get a configuration value.
 * @param string $key Dot-notation (e.g., 'app.name')
 * @param mixed $default
 * @return mixed
 */
function config(string $key, $default = null) {
    $configFile = __DIR__ . '/../../storage/config/forum_config.json';
    static $config = null;
    if ($config === null) {
        $config = file_exists($configFile) ? json_decode(file_get_contents($configFile), true) ?? [] : [];
    }
    
    $keys = explode('.', $key);
    $value = $config;
    foreach ($keys as $k) {
        if (!isset($value[$k])) {
            return $default;
        }
        $value = $value[$k];
    }
    return $value;
}

// ─── Array Helpers ────────────────────────────────────────────────────

/**
 * Safely get a value from an array with dot notation.
 * @param array $array
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function arr_get(array $array, string $key, $default = null) {
    $keys = explode('.', $key);
    $value = $array;
    foreach ($keys as $k) {
        if (!isset($value[$k])) {
            return $default;
        }
        $value = $value[$k];
    }
    return $value;
}

/**
 * Safely set a value in an array with dot notation.
 * @param array $array
 * @param string $key
 * @param mixed $value
 * @return array
 */
function arr_set(array $array, string $key, $value): array {
    $keys = explode('.', $key);
    $result = &$array;
    while (count($keys) > 1) {
        $k = array_shift($keys);
        if (!isset($result[$k]) || !is_array($result[$k])) {
            $result[$k] = [];
        }
        $result = &$result[$k];
    }
    $result[array_shift($keys)] = $value;
    return $array;
}

// ─── Debug ────────────────────────────────────────────────────────────

/**
 * Dump a value with HTML formatting.
 * @param mixed $value
 * @param bool $die
 */
function dd(mixed $value, bool $die = true): void {
    echo '<pre>' . htmlspecialchars(print_r($value, true)) . '</pre>';
    if ($die) exit;
}

/**
 * Debug output (only in dev mode).
 * @param mixed $value
 */
function dump(mixed $value): void {
    if ($_ENV['APP_DEBUG'] ?? false) {
        echo '<pre>' . htmlspecialchars(print_r($value, true)) . '</pre>';
    }
}

if (!function_exists('group_has_permission')) {
    function group_has_permission(int $userId, string $permission): bool
    {
        $db = \Moothold\Core\Database::getInstance();
        foreach ($db->select('user_group_members', [], ['user_id' => $userId]) as $m) {
            $rows = $db->select('user_group_permissions', [], ['group_id' => (int)$m['group_id'], 'permission' => $permission]);
            if (count($rows) > 0) return true;
        }
        return false;
    }
}

if (!function_exists('user_can')) {
    /**
     * Permission check (REVIEW 57). admin -> always; moderator role -> all; guest -> view_forum only;
     * member in no group -> defaults (everything except moderate_posts); member in >=1 group -> union of group grants.
     */
    function user_can(string $perm): bool
    {
        $u = \Moothold\Core\Auth\AuthManager::get_current_user();
        if ($u === null) { return $perm === 'view_forum'; }
        $role = (string)($u->role ?? '');
        if ($role === 'admin' || $role === 'moderator') { return true; }
        $db = \Moothold\Core\Database::getInstance();
        $uid = (int)($u->id ?? 0);
        $groups = $db->select('user_group_members', [], ['user_id' => $uid]);
        if (!$groups) { return $perm !== 'moderate_posts'; }
        foreach ($groups as $m) {
            if ($db->select('user_group_permissions', [], ['group_id' => (int)$m['group_id'], 'permission' => $perm])) { return true; }
        }
        return false;
    }

    /** 403 page unless the current user holds $perm. Guests asking for a member permission go to /login. */
    function require_perm(string $perm): void
    {
        if (user_can($perm)) { return; }
        if (\Moothold\Core\Auth\AuthManager::get_current_user() === null) { header('Location: /login'); exit; }
        abort(403, 'You do not have permission to do this.');
    }
}
