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

// Installer welcome page
Router::get('/install', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/install_welcome.page.php';
});

// Installer admin setup page
Router::get('/install/admin', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/install_admin.page.php';
});
