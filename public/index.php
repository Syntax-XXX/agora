<?php
/**
 * Moothold Forum — Front Controller (public/index.php)
 *
 * This is the entry point for all forum requests.
 * - Bootstraps the autoloader and framework
 * - Sets up routing
 * - Handles install state
 * - Dispatches to page handlers
 */

// Define the application root
define('FORUM_ROOT', dirname(__DIR__));
define('APP_ROOT', FORUM_ROOT . '/app');
define('STORAGE_ROOT', FORUM_ROOT . '/storage');
define('INCLUDES_DIR', FORUM_ROOT . '/app/Views');

// Load helper functions first (needed before anything else)
require_once APP_ROOT . '/Core/helpers.php';

// Check if already installed
$installed = file_exists(STORAGE_ROOT . '/installed.lock') 
             || (file_exists(STORAGE_ROOT . '/config/installed') && !file_exists(STORAGE_ROOT . '/setup-token.txt'));

// Whitelist routes that are accessible before installation
$preInstallWhitelist = [
    '/install',
    '/setup',
    '/assets',
];

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
error_log("INDEX.PHP: Request URI = $requestUri");
$isWhitelisted = false;
foreach ($preInstallWhitelist as $path) {
    // Exact match or proper prefix (path + /)
    if ($requestUri === $path || strpos($requestUri, $path . '/') === 0) {
        $isWhitelisted = true;
        break;
    }
}

// If not installed and not whitelisted, redirect to installer
if (!$installed && !$isWhitelisted) {
    redirect('/install/');
    exit;
}

// Bootstrap the application
require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Router.php';
require_once APP_ROOT . '/Core/Auth/AuthManager.php';
require_once APP_ROOT . '/Core/Auth/User.php';
require_once APP_ROOT . '/Core/MarkdownRenderer.php';
require_once APP_ROOT . '/Security/RateLimiter.php';
require_once APP_ROOT . '/Extension/ExtensionManager.php';

// Load language
$lang = require APP_ROOT . '/Lang/en.php';

// Boot the router
\Moothold\Core\Router::boot();

// Dispatch the request
error_log("INDEX.PHP: Calling Router::dispatch() for $requestUri");
\Moothold\Core\Router::dispatch();