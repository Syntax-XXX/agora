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
    $links = array_values($existingLinks);
    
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
            $label = $link['label'] ?? '';
            $url = $link['url'] ?? '';
            
            // Skip entry if both label and url are empty
            if (trim($label) === '' && trim($url) === '') {
                continue;
            }
            
            $validLinks[$index] = ["label" => $label, "url" => $url];
        }
    }
    
    // Reindex with array_values to ensure proper keys
    $validLinks = array_values($validLinks);
    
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
