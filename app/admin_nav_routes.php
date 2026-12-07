<?php
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Moderation/AuditLog.php';
require_once __DIR__ . '/Core/Auth/User.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/NavMenu.php';
use Moothold\Core\NavMenu;

use Moothold\Core\Database;
use Moothold\Core\Moderation\AuditLog;
use Moothold\Core\Auth\User;
use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Router;

/**
 * Handle GET /admin/navigation
 */
Router::get('/admin/navigation', function () {
    AuthManager::require_admin();

    $existingLinks = NavMenu::load();
    
    // Prepare form with up to 12 rows (existing + 2 empty)
    $links = [];
    foreach ($existingLinks as $index => $link) {
        $links[$index] = $link;
    }
    
    // Add 2 empty rows for new entries
    for ($i = count($links); $i < 12; $i++) {
        $links[$i] = ['label' => '', 'url' => ''];
    }
    
    // Set flash messages
    $flash = $_SESSION['flash'] ?? null;
    $_SESSION['flash'] = null;
    $error = $flash['error'] ?? null;
    $success = $flash['success'] ?? null;
    
    $pageTitle = 'Navigation';
    $adminActive = 'navigation';
    $adminSubtitle = 'Manage navigation menu items.';
    
    ob_start();
    require __DIR__ . '/Views/admin_nav.page.php';
    echo ob_get_clean();
});

/**
 * Handle POST /admin/navigation/save
 */
Router::post('/admin/navigation/save', function () {
    AuthManager::require_admin();
    
    // Validate CSRF token
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }
    
    // Extract links from POST
    $linksData = is_array($_POST['links'] ?? null) ? $_POST['links'] : [];
    
    // Filter out non-arrays and ensure valid structure
    $validLinks = [];
    foreach ($linksData as $index => $link) {
        if (is_array($link)) {
            $validLinks[$index] = ["label" => $link['label'] ?? '', "url" => $link['url'] ?? ''];
        }
    }
    
    // Save links using NavMenu::save()
    \Moothold\Core\NavMenu::save($validLinks);
    
    // Log action
    $currentUser = AuthManager::get_current_user();
    AuditLog::log('save_nav_menu', $currentUser->username, 'Updated navigation menu');
    
    // Set success flash message
    $_SESSION['flash'] = ['success' => 'Navigation saved.'];
    
    redirect('/admin/navigation');
    exit;
});

