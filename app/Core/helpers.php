<?php
/**
 * Agora Forum — Helper Functions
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

namespace Agora\Core;

use Agora\Core\Auth\AuthManager;

// ─── Session ──────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_lifetime' => 86400 * 30,
        'cookie_path'     => '/',
        'cookie_secure'   => isset($_SERVER['HTTPS']),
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
    $key = 'csrf_token';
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
    $expected = session('csrf_token');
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
    header('Location: ' . $url, true, $code);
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
