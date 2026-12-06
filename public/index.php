<?php
/**
 * Agora Forum — Front Controller (public/index.php)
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
$installed = file_exists(STORAGE_ROOT . '/config/installed') 
             || file_exists(STORAGE_ROOT . '/installed.lock');

// If not installed, redirect to installer
if (!$installed) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Allow installer POST requests even when not installed
        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (strpos($requestUri, '/install/') !== false) {
            // Let installer pages handle their own flow
        } else {
            redirect('/install/');
            exit;
        }
    } else {
        redirect('/install/');
        exit;
    }
}

// Bootstrap the application
require_once APP_ROOT . '/Core/Database.php';
require_once APP_ROOT . '/Core/Router.php';
require_once APP_ROOT . '/Core/Auth/AuthManager.php';
require_once APP_ROOT . '/Core/Auth/User.php';
require_once APP_ROOT . '/Core/MarkdownRenderer.php';
require_once APP_ROOT . '/Security/RateLimiter.php';

// Load language
$lang = require APP_ROOT . '/Lang/en.php';

// Boot the router
\Agora\Core\Router::boot();

// Dispatch the request
\Agora\Core\Router::dispatch();
