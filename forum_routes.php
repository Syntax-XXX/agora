<?php
/**
 * Agora Forum — Route Definitions
 *
 * This file is included by Router::boot() to register all application routes.
 * Each .page.php template in app/Views/ is loaded by a matching route handler.
 */

use Agora\Core\Router;

// ─── Public Pages ─────────────────────────────────────────────────────

// Home page
Router::get('/', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_home.page.php';
});

// Thread listing (all threads)
Router::get('/threads', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_home.page.php';
});

// Individual thread page
Router::get('/thread/{id}', function ($params) {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $threadId = $params['id'] ?? '0';
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_thread.page.php';
});

// Forum post (reply) page
Router::get('/post/{id}', function ($params) {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $threadId = $params['id'] ?? '0';
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_post.page.php';
});

// Admin page (protected)
Router::get('/admin', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_admin.page.php';
});

// ─── Installer Pages ──────────────────────────────────────────────────

// Installer welcome page (handles GET + POST)
Router::any('/install', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/install_welcome.page.php';
});

// Database setup redirect (POST from welcome page)
Router::post('/setup/database', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];

    // Validate CSRF token
    require_once __DIR__ . '/app/Core/helpers.php';
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(419);
        echo json_encode(['error' => 'CSRF token missing or invalid']);
        return;
    }

    // Set setup token for step tracking
    $token = bin2hex(random_bytes(32));
    $configDir = __DIR__ . '/storage/config/';
    mkdir($configDir, 0755, true);
    file_put_contents($configDir . 'setup_token.txt', $token);

    // Redirect to admin step
    header('Location: /install/admin');
    exit;
});

// Installer admin setup page (handles GET + POST)
Router::any('/install/admin', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/install_admin.page.php';
});

// ─── Auth Pages ───────────────────────────────────────────────────────

// Login page
Router::any('/login', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/login.page.php';
});

// Logout page
Router::post('/logout', function () {
    require_once __DIR__ . '/app/Core/Auth/AuthManager.php';
    \Agora\Core\Auth\AuthManager::logout();
    header('Location: /');
    exit;
});
