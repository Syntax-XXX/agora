<?php
/**
 * Moothold Forum — Admin Backups routes
 *
 * Handles /admin/backups (list), POST /admin/backups/create,
 * POST /admin/backups/download (field name), POST /admin/backups/restore (fields name, confirm; confirm must equal name),
 * POST /admin/backups/delete (field name), POST /admin/backups/schedule (field schedule).
 *
 * Data is stored in storage/app.config.json via config management.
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
require_once __DIR__ . '/Services/BackupService.php';
use Moothold\Services\BackupService;

/**
 * Handle GET /admin/backups
 */
Router::get('/admin/backups', function () {
    AuthManager::require_admin();
    $backupService = new BackupService();
    $backupService->runIfDue();
    $backups = $backupService->listBackups();
    $schedule = $backupService->getSchedule();

    // Set page variables
    $pageTitle = 'Backups';
    $adminActive = 'backups';
    $adminSubtitle = 'Create, download and restore backups.';

    // Flash handling
    $error = $_SESSION['flash']['error'] ?? null;
    $success = $_SESSION['flash']['success'] ?? null;
    unset($_SESSION['flash']);

    // Render page
    require __DIR__ . '/Views/admin_backups.page.php';
});

/**
 * Handle POST /admin/backups/create
 */
Router::post('/admin/backups/create', function () {
    AuthManager::require_admin();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $label = (string)($_POST['label'] ?? '');
    $backupService = new BackupService();
    $result = $backupService->create($label);

    if (!$result['ok']) {
        $_SESSION['flash'] = ['error' => $result['message']];
    } else {
        $_SESSION['flash'] = ['success' => "Backup created: {$result['name']}"];
    }

    AuditLog::log('create_backup', AuthManager::get_current_user()->username, "Label: {$label}");
    redirect('/admin/backups');
    exit;
});

/**
 * Handle POST /admin/backups/download
 */
Router::post('/admin/backups/download', function () {
    AuthManager::require_admin();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $name = (string)($_POST['name'] ?? '');

    $backupService = new BackupService();
    if (!BackupService::isValidName($name) || !$backupService->path($name)) {
        $_SESSION['flash'] = ['error' => 'Invalid backup name or file not found.'];
    } else {
        $filePath = $backupService->path($name);
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    $_SESSION['flash'] = ['error' => 'Invalid backup name or file not found.'];
    redirect('/admin/backups');
    exit;
});

/**
 * Handle POST /admin/backups/restore
 */
Router::post('/admin/backups/restore', function () {
    AuthManager::require_admin();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $name = (string)($_POST['name'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');

    $backupService = new BackupService();
    if ($name !== $confirm) {
        $_SESSION['flash'] = ['error' => 'Type the backup name to confirm.'];
    } else {
        $result = $backupService->restore($name);
        if (!$result['ok']) {
            $_SESSION['flash'] = ['error' => $result['message']];
        } else {
            $_SESSION['flash'] = ['success' => $result['message']];
        }
    }

    AuditLog::log('restore_backup', AuthManager::get_current_user()->username, "Backup: {$name}");
    redirect('/admin/backups');
    exit;
});

/**
 * Handle POST /admin/backups/delete
 */
Router::post('/admin/backups/delete', function () {
    AuthManager::require_admin();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $name = (string)($_POST['name'] ?? '');

    $backupService = new BackupService();
    if (!BackupService::isValidName($name) || !$backupService->path($name)) {
        $_SESSION['flash'] = ['error' => 'Invalid backup name or file not found.'];
    } else {
        $backupService->delete($name);
        $_SESSION['flash'] = ['success' => "Deleted backup: {$name}"];
    }

    AuditLog::log('delete_backup', AuthManager::get_current_user()->username, "Backup: {$name}");
    redirect('/admin/backups');
    exit;
});

/**
 * Handle POST /admin/backups/schedule
 */
Router::post('/admin/backups/schedule', function () {
    AuthManager::require_admin();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $schedule = (string)($_POST['schedule'] ?? '');
    $backupService = new BackupService();
    if (!$backupService->setSchedule($schedule)) {
        $_SESSION['flash'] = ['error' => 'Invalid schedule value. Must be off, daily, or weekly.'];
    } else {
        $_SESSION['flash'] = ['success' => "Backup schedule set to {$schedule}"];
    }

    AuditLog::log('set_backup_schedule', AuthManager::get_current_user()->username, "Schedule: {$schedule}");
    redirect('/admin/backups');
    exit;
});