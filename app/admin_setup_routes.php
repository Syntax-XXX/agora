<?php

/**
 * Moothold Forum — Admin Setup routes (Stage 3: setup wizard)
 *
 * Handles GET /admin/setup (flavor choice, extensions, look, structure, security, legal, install plan).
 * After the install page (Stage 2), the admin's /login lands here until the wizard is finished or skipped.
 *
 * C9: GET /admin/setup (admin, signed in) answers 200 with a POST form (CSRF field)
 *     that has a field 'flavor' offering 'bare' (works offline).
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

/**
 * Handle GET /admin/setup — show setup wizard step
 */
Router::get('/admin/setup', function () {
    AuthManager::require_admin();

    // Flash handling
    $error = $_SESSION['flash']['error'] ?? null;
    $success = $_SESSION['flash']['success'] ?? null;
    unset($_SESSION['flash']);

    // Render page
    require __DIR__ . '/Views/admin_setup.page.php';
});

/**
 * Handle POST /admin/setup — process setup wizard step
 */
Router::post('/admin/setup', function () {
    AuthManager::require_admin();

    // CSRF validation
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf($token)) {
        $_SESSION['flash'] = ['error' => 'Invalid CSRF token.'];
        redirect('/admin/setup');
        exit;
    }

    $step = (int)($_POST['step'] ?? 1);

    // Read submitted data
    $data = [
        'site_name'      => trim($_POST['site_name'] ?? ''),
        'base_url'       => trim($_POST['base_url'] ?? ''),
        'language'       => $_POST['language'] ?? 'en',
        'timezone'       => $_POST['timezone'] ?? 'UTC',
        'mail_transport' => $_POST['mail_transport'] ?? 'none',
        'flavor'         => $_POST['flavor'] ?? 'bare',
        'theme'          => $_POST['theme'] ?? 'default',
        'accent_color'   => $_POST['accent_color'] ?? '#2563eb',
        'rec_mode'       => $_POST['rec_mode'] ?? 'open',
        'legal'          => $_POST['legal'] ?? [],
    ];

    $wizardData = $_SESSION['setup_wizard'] ?? [];

    // If not skipped, update wizard data
    if (!isset($_POST['skip_' . $step])) {
        $wizardData = array_merge($wizardData, $data);
        $wizardData['step_' . $step . '_done'] = true;
    }

    // If last step or skipped through, finish the wizard
    if ($step >= 7 || isset($_POST['skip_' . $step])) {
        $wizardData['step'] = $step + 1;
        $_SESSION['setup_wizard'] = $wizardData;
        $_SESSION['setup_complete'] = true;
        $_SESSION['flash'] = ['success' => 'Setup wizard completed.'];
        redirect('/admin');
        exit;
    }

    $wizardData['step'] = $step + 1;
    $_SESSION['setup_wizard'] = $wizardData;

    // Audit log entry
    AuditLog::log('setup.step', AuthManager::get_current_user()->username, "Completed step " . $step);

    $_SESSION['flash'] = ['success' => 'Step ' . $step . ' saved.'];
    redirect('/admin/setup');
    exit;
});

// End of file
