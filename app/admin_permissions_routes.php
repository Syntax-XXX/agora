<?php
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Moderation/AuditLog.php';
require_once __DIR__ . '/Core/Auth/User.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/helpers.php';

use Moothold\Core\Database;
use Moothold\Core\Moderation\AuditLog;
use Moothold\Core\Auth\User;
use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Router;

/**
 * Define permission keys with their descriptions.
 * Used for the UI and permissions management.
 */
function admin_permission_keys(): array {
    return [
        'view_forum' => 'View forum',
        'post_thread' => 'Start threads',
        'reply' => 'Reply',
        'upload' => 'Upload files',
        'report' => 'Report posts',
        'moderate_posts' => 'Moderate posts'
    ];
}

/**
 * Handle GET /admin/permissions
 */
Router::get('/admin/permissions', function () {
    AuthManager::require_admin();

    $db = Database::getInstance();
    
    // Get all groups sorted by name
    $groups = $db->select('user_groups', [], []);
    usort($groups, function($a, $b) {
        return strcmp($a['name'] ?? '', $b['name'] ?? '');
    });

    // Get granted permissions for each group
    $granted = $db->select('user_group_permissions', [], []);
    $granted_map = [];
    foreach ($granted as $g) {
        $gid = (int)($g['group_id'] ?? 0);
        $key = (string)($g['permission'] ?? '');
        if (!isset($granted_map[$gid])) {
            $granted_map[$gid] = [];
        }
        $granted_map[$gid][$key] = true;
    }
    
    // Set granted to the map
    $granted = $granted_map;

    // Get all permission keys
    $perms = admin_permission_keys();

    // Read flash messages safely
    $flash = $_SESSION['flash'] ?? null;
    $_SESSION['flash'] = null;
    $error = $flash['error'] ?? null;
    $success = $flash['success'] ?? null;
    
    $pageTitle = 'Permissions';
    $adminActive = 'permissions';
    $adminSubtitle = 'Choose what each group may do.';
    
    ob_start();
    require __DIR__ . '/Views/admin_permissions.page.php';
    echo ob_get_clean();
});

/**
 * Handle POST /admin/permissions/save
 */
Router::post('/admin/permissions/save', function () {
    AuthManager::require_admin();
    
    // Validate CSRF token
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    // Process permissions
    $db = Database::getInstance();
    $permData = is_array($_POST['perm'] ?? null) ? $_POST['perm'] : [];
    $validKeys = array_keys(admin_permission_keys());
    
    // Clear existing permissions for all groups
    foreach ($db->select('user_groups', [], []) as $g) {
        $gid = (int)$g['id'];
        $db->deleteWhere('user_group_permissions', ['group_id' => $gid]);
    }
    
    // Re-populate with new permissions
    foreach ($permData as $gid => $row) {
        $gid = (int)$gid;
        if ($gid <= 0) continue;
        
        if (!is_array($row)) continue;
        
        foreach ($row as $key => $val) {
            if (!in_array($key, $validKeys, true) || !$val) continue;
            $db->insert('user_group_permissions', ['group_id' => $gid, 'permission' => $key]);
        }
    }
    
    // Log the action
    $currentUser = AuthManager::get_current_user();
    AuditLog::log('save_permissions', $currentUser->username, 'Updated permission matrix');
    
    // Set success flash message
    $_SESSION['flash'] = ['success' => 'Permissions saved.'];
    
    redirect('/admin/permissions');
    exit;
});
