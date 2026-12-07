<?php

require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/helpers.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Router;

Router::get('/admin/extensions/assistant', function () {
    AuthManager::require_admin();
    require_once __DIR__ . '/Core/FlavorManager.php';
    $flavors = \Moothold\Core\FlavorManager::listFlavors();
    $pageTitle = 'Setup assistant';
    $adminActive = 'extensions';
    $adminSubtitle = 'Add or remove extensions - your data is never reset';
    ob_start();
    require __DIR__ . '/Views/admin_assistant.page.php';
    echo ob_get_clean();
});

Router::post('/admin/extensions/assistant', function () {
    AuthManager::require_admin();
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        return;
    }
    $id = (string)($_POST['flavor'] ?? '');
    if (!preg_match('/^[a-z0-9_-]+$/', $id)) {
        http_response_code(404);
        echo 'Not found';
        return;
    }
    require_once __DIR__ . '/Core/FlavorManager.php';
    try {
        $r = \Moothold\Core\FlavorManager::installFlavor($id);
        $_SESSION['flash'] = !empty($r['ok']) ? ['success' => (string)($r['message'] ?? 'Flavor applied')] : ['error' => (string)($r['message'] ?? 'Failed')];
    } catch (Throwable $e) {
        $_SESSION['flash'] = ['error' => 'Failed to install flavor: ' . $e->getMessage()];
    }
    header('Location: /admin/extensions/assistant');
    exit;
});