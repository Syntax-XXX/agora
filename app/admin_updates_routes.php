<?php

/**
 * Moothold Forum — Admin Updates routes
 *
 * Handles /admin/updates (list), POST /admin/updates/apply, POST /admin/updates/rollback.
 *
 * Uses Moothold\Services\CoreUpdater (require_once __DIR__.'/Services/CoreUpdater.php');
 * API: new CoreUpdater() ->currentVersion(); ->check() returns ['has_update','current','version','changelog','error'?];
 * ->apply() and ->rollback() return ['ok','message','version'?].
 *
 * Routes follow the structure of admin_backups_routes.php.
 */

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
require_once __DIR__ . '/Services/CoreUpdater.php';
use Moothold\Services\CoreUpdater;

/**
 * Handle GET /admin/updates
 */
Router::get('/admin/updates', function () {
    AuthManager::require_admin();

    $coreUpdater = new CoreUpdater();
    $checkResult = $coreUpdater->check();
    $info = $checkResult;

    // Set page variables
    $pageTitle = 'Updates';
    $adminActive = 'updates';
    $adminSubtitle = 'Keep Moothold up to date.';

    // Flash handling
    $error = $_SESSION['flash']['error'] ?? null;
    $success = $_SESSION['flash']['success'] ?? null;
    unset($_SESSION['flash']);

    // Render page
    require __DIR__ . '/Views/admin_updates.page.php';
});

/**
 * Handle POST /admin/updates/apply
 */
Router::post('/admin/updates/apply', function () {
    AuthManager::require_admin();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $coreUpdater = new CoreUpdater();
    $result = $coreUpdater->apply();

    if (isset($result['ok']) && $result['ok']) {
        $_SESSION['flash'] = ['success' => $result['message'] ?? 'Update applied successfully.'];
    } else {
        $_SESSION['flash'] = ['error' => $result['message'] ?? 'Failed to apply update.'];
    }

    // Audit log entry
    AuditLog::log('core.update', AuthManager::get_current_user()->username, "Updated to version: " . ($result["version"] ?? ""));
    redirect('/admin/updates');
    exit;
});

/**
 * Handle POST /admin/updates/rollback
 */
Router::post('/admin/updates/rollback', function () {
    AuthManager::require_admin();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $confirm = (string)($_POST['confirm'] ?? '');
    if ($confirm !== 'rollback') {
        $_SESSION['flash'] = ['error' => 'Confirmation required to rollback.'];
        redirect('/admin/updates');
        exit;
    }

    $coreUpdater = new CoreUpdater();
    $result = $coreUpdater->rollback();

    if (isset($result['ok']) && $result['ok']) {
        $_SESSION['flash'] = ['success' => $result['message'] ?? 'Rollback completed successfully.'];
    } else {
        $_SESSION['flash'] = ['error' => $result['message'] ?? 'Failed to rollback.'];
    }

    // Audit log entry
    AuditLog::log('core.rollback', AuthManager::get_current_user()->username, "Rolled back to previous version.");
    redirect('/admin/updates');
    exit;
});

// End of file
