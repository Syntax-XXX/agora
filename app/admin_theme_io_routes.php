<?php
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Moderation/AuditLog.php';
require_once __DIR__ . '/Core/Auth/User.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Appearance.php';

use Moothold\Core\Database;
use Moothold\Core\Moderation\AuditLog;
use Moothold\Core\Auth\User;
use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Router;

/**
 * Handle GET /admin/appearance/export
 */
Router::get('/admin/appearance/export', function () {
    AuthManager::require_admin();

    $cfgFile = dirname(__DIR__) . '/storage/app.config.json';
    $cfg = is_file($cfgFile) ? (json_decode((string)file_get_contents($cfgFile), true) ?: []) : [];
    $appearance = $cfg['appearance'] ?? [];
    $defaults = \Moothold\Core\Appearance::defaults();
    $mergedAppearance = array_merge($defaults, (array)$appearance);

    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="moothold-theme.json"');
    echo json_encode(['moothold_theme' => 1, 'appearance' => $mergedAppearance], JSON_PRETTY_PRINT);
    exit;
});

/**
 * Handle POST /admin/appearance/import (multipart, file field `theme`)
 */
Router::post('/admin/appearance/import', function () {
    AuthManager::require_admin();

    // Validate CSRF token
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    // Handle file upload
    $file = $_FILES['theme'] ?? null;
    if (!isset($file) || !is_uploaded_file($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 50000) {
        $_SESSION['flash'] = ['error' => 'Invalid theme file.'];
        redirect('/admin/appearance');
        exit;
    }

    $content = file_get_contents($file['tmp_name']);
    $data = json_decode($content, true);

    // Validate data structure
    if (!is_array($data) || !isset($data['moothold_theme']) || $data['moothold_theme'] !== 1 || !isset($data['appearance'])) {
        $_SESSION['flash'] = ['error' => 'Invalid theme file.'];
        redirect('/admin/appearance');
        exit;
    }

    // Sanitize appearance data
    $newAppearance = $data['appearance'];
    [$sanitizedAppearance, $errors] = \Moothold\Core\Appearance::sanitize($newAppearance, \Moothold\Core\Appearance::defaults());
    
    if (!empty($errors)) {
        $_SESSION['flash'] = ['error' => implode(' ', $errors)];
        redirect('/admin/appearance');
        exit;
    }

    // Update configuration
    $cfgFile = dirname(__DIR__) . '/storage/app.config.json';
    $cfg = is_file($cfgFile) ? (json_decode((string)file_get_contents($cfgFile), true) ?: []) : [];
    $cfg['appearance'] = $sanitizedAppearance;
    file_put_contents($cfgFile, json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);

    // Log action
    $currentUser = AuthManager::get_current_user();
    AuditLog::log('import_theme', $currentUser->username, 'Imported theme');

    // Set success flash message
    $_SESSION['flash'] = ['success' => 'Theme imported.'];
    redirect('/admin/appearance');
});