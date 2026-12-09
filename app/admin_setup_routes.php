<?php

/**
 * Moothold Forum — Admin Setup Wizard Routes
 *
 * Handles the web setup wizard: steps, validation, and final configuration.
 * Steps: 1=Flavor, 2=Extensions, 3=Site, 4=Legal, 5=Security, 6=Theme, 7=Review, 8=Complete
 */

require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/Moderation/AuditLog.php';
require_once __DIR__ . '/Core/Auth/User.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Router.php';
require_once __DIR__ . '/Extension/Registry.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Moderation\AuditLog;
use Moothold\Core\Database;
use Moothold\Core\Router;

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// CSRF protection - use standard helpers

// Helper to get wizard data from session
function getWizardData(): array
{
    return $_SESSION['setup_wizard'] ?? ['step' => 1];
}

/**
 * GET /admin/setup — show setup wizard step
 */
Router::get('/admin/setup', function () {
    AuthManager::require_admin();

    // Redirect to install if not installed
    $configFile = __DIR__ . '/../storage/config/forum_config.json';
    if (!file_exists($configFile)) {
        redirect('/install');
        return;
    }

    $wizardData = getWizardData();
    $step = $wizardData['step'] ?? 1;

    // If setup already complete and no wizard data, redirect to admin
    $config = file_exists($configFile) ? json_decode(file_get_contents($configFile), true) : [];
    if (!empty($config['setup_complete']) && empty($wizardData)) {
        redirect('/admin');
        return;
    }

    // Flash handling
    $error = $_SESSION['flash']['error'] ?? null;
    $success = $_SESSION['flash']['success'] ?? null;
    unset($_SESSION['flash']);

    // Render page - use standard CSRF token
    $csrf_token = csrf_token();
    require __DIR__ . '/Views/admin_setup.page.php';
});

/**
 * POST /admin/setup — process setup wizard step
 */
Router::post('/admin/setup', function () {
    AuthManager::require_admin();

    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash'] = ['error' => 'Invalid CSRF token. Please try again.'];
        redirect('/admin/setup');
        return;
    }

    $wizardData = getWizardData();
    $step = $wizardData['step'] ?? 1;

    // Capture old flavor for change detection (step 1)
    $oldFlavor = $wizardData['flavor'] ?? 'bare';

    // Step validation and data collection
    switch ($step) {
        case 1:
            // Flavor selection
            $wizardData['flavor'] = $_POST['flavor'] ?? 'bare';
            break;
        case 2:
            // Extensions selection
            $wizardData['extensions'] = array_values(array_filter((array)($_POST['extensions'] ?? []), fn($v) => is_string($v) && preg_match('#^[a-z0-9-]+/[a-z0-9-]+$#', $v)));
            break;
        case 3:
            // Site settings
            $wizardData['site_name'] = trim($_POST['site_name'] ?? '');
            $wizardData['base_url'] = trim($_POST['base_url'] ?? '');
            $wizardData['language'] = $_POST['language'] ?? 'en';
            $wizardData['timezone'] = $_POST['timezone'] ?? 'UTC';
            break;
        case 4:
            // Legal
            $wizardData['tos_url'] = trim($_POST['tos_url'] ?? '');
            $wizardData['privacy_url'] = trim($_POST['privacy_url'] ?? '');
            $wizardData['gdpr_consent'] = !empty($_POST['gdpr_consent']);
            break;
        case 5:
            // Security
            $wizardData['enable_captcha'] = !empty($_POST['enable_captcha']);
            $wizardData['enable_rate_limit'] = !empty($_POST['enable_rate_limit']);
            $wizardData['require_email_verify'] = !empty($_POST['require_email_verify']);
            break;
        case 6:
            // Theme
            $wizardData['theme'] = $_POST['theme'] ?? 'default';
            $wizardData['accent_color'] = $_POST['accent_color'] ?? '#2563eb';
            $wizardData['rec_mode'] = $_POST['rec_mode'] ?? 'open';
            break;
    }

    // Handle flavor selection (step 1) - install extensions from registry immediately
    if ($step === 1 && !empty($_POST['flavor'])) {
        $newFlavor = $_POST['flavor'];
        if ($oldFlavor !== $newFlavor) {
            $wizardData['flavor'] = $newFlavor;
            // Install flavor extensions from registry (use registry flavor requires)
            $forumRoot = __DIR__ . '/../';
            $flavorExtensions = [
                'bare' => [],
                'community' => ['moothold/reactions', 'moothold/mentions', 'moothold/auth-2fa', 'moothold/anti-spam'],
                'support' => ['moothold/announcements', 'moothold/wiki-posts', 'moothold/drafts'],
                'intranet' => ['moothold/auth-2fa', 'moothold/api-webhooks', 'moothold/seo-feeds', 'moothold/search-advanced'],
            ];
            $extensionsToInstall = $flavorExtensions[$newFlavor] ?? [];
            if (!empty($extensionsToInstall)) {
                try {
                    $registry = new \Moothold\Extension\Registry($forumRoot);
                    foreach ($extensionsToInstall as $ext) {
                        if (is_file($forumRoot . 'extensions/' . $ext . '/extension.json')) { continue; }
                        try {
                            $result = $registry->install($ext);
                            if (!($result['ok'] ?? false)) {
                                if (stripos($result['message'] ?? '', 'already installed') === false) {
                                    $msg = $result['message'] ?? 'unknown error';
                                    error_log('Setup wizard: failed to install extension ' . $ext . ': ' . $msg);
                                    $wizardData['install_errors'] = $wizardData['install_errors'] ?? [];
                                    $wizardData['install_errors'][] = "$ext: $msg";
                                    $_SESSION['install_errors'] = $_SESSION['install_errors'] ?? [];
                                    $_SESSION['install_errors'][] = "$ext: $msg";
                                }
                            }
                        } catch (\Throwable $e) {
                            $msg = $e->getMessage();
                            error_log('Setup wizard: exception installing extension ' . $ext . ': ' . $msg);
                            $wizardData['install_errors'] = $wizardData['install_errors'] ?? [];
                            $wizardData['install_errors'][] = "$ext: $msg";
                            $_SESSION['install_errors'] = $_SESSION['install_errors'] ?? [];
                            $_SESSION['install_errors'][] = "$ext: $msg";
                        }
                    }
                } catch (\Throwable $e) {
                    error_log('Setup wizard: registry initialization failed: ' . $e->getMessage());
                }
            }
        }
    }

    // If last step or skipped through, finish the wizard
    if ($step >= 7 || isset($_POST['skip_' . $step])) {
        $wizardData['step'] = $step + 1;
        $_SESSION['setup_wizard'] = $wizardData;

        // Apply the configuration (step 7: Review & Apply)
        if ($step >= 7) {
            $wizardData = applySetupConfiguration($wizardData);
        }

        $_SESSION['setup_complete'] = true;
        $_SESSION['flash'] = ['success' => 'Setup wizard completed.'];
        redirect('/admin');
        return;
    }

    $wizardData['step'] = $step + 1;
    $_SESSION['setup_wizard'] = $wizardData;

    // Audit log entry
    AuditLog::log('setup.step', AuthManager::get_current_user()->username, 'Completed step ' . $step);

    $_SESSION['flash'] = ['success' => 'Step ' . $step . ' saved.'];
    redirect('/admin/setup');
    return;
});

// End of routes

/**
 * Apply the setup wizard configuration to the forum.
 * Saves config, enables extensions, creates initial categories, sets up legal pages.
 */
function applySetupConfiguration(array $wizardData): array
{
    // Forum root: admin_setup_routes.php is in app/, so forum root is one level up
    $forumRoot = __DIR__ . '/../';
    $storagePath = $forumRoot . 'storage/';

    // Load existing config or create new
    $configFile = $storagePath . 'config/forum_config.json';
    $config = [];
    if (file_exists($configFile)) {
        $config = json_decode(file_get_contents($configFile), true) ?? [];
    }

    // Merge wizard data into config
    $config['flavor'] = $wizardData['flavor'] ?? 'bare';
    $config['site_name'] = $wizardData['site_name'] ?? 'My Forum';
    $config['base_url'] = $wizardData['base_url'] ?? '';
    $config['language'] = $wizardData['language'] ?? 'en';
    $config['timezone'] = $wizardData['timezone'] ?? 'UTC';
    $config['mail_transport'] = $wizardData['mail_transport'] ?? 'none';
    $config['theme'] = $wizardData['theme'] ?? 'default';
    $config['accent_color'] = $wizardData['accent_color'] ?? '#2563eb';
    $config['rec_mode'] = $wizardData['rec_mode'] ?? 'open';

    // Legal settings
    if (!empty($wizardData['tos_url'])) {
        $config['tos_url'] = $wizardData['tos_url'];
    }
    if (!empty($wizardData['privacy_url'])) {
        $config['privacy_url'] = $wizardData['privacy_url'];
    }
    if (!empty($wizardData['gdpr_consent'])) {
        $config['gdpr_consent'] = $wizardData['gdpr_consent'];
    }

    // Security settings
    $config['enable_captcha'] = !empty($wizardData['enable_captcha']);
    $config['enable_rate_limit'] = !empty($wizardData['enable_rate_limit']);
    $config['require_email_verify'] = !empty($wizardData['require_email_verify']);

    // Extensions to enable based on flavor and selections
    $extensions = $wizardData['extensions'] ?? [];
    if (empty($extensions) && !empty($wizardData['flavor'])) {
        // Default extensions for each flavor (using full vendor/name IDs for registry install)
        $flavorExtensions = [
            'bare' => [],
            'community' => ['moothold/reactions', 'moothold/mentions', 'moothold/auth-2fa', 'moothold/anti-spam'],
            'support' => ['moothold/announcements', 'moothold/wiki-posts', 'moothold/drafts'],
            'intranet' => ['moothold/auth-2fa', 'moothold/api-webhooks', 'moothold/seo-feeds', 'moothold/search-advanced'],
        ];
        $extensions = $flavorExtensions[$wizardData['flavor']] ?? [];
    }
    $config['enabled_extensions'] = $extensions;

    // Mark setup as complete
    $config['setup_complete'] = true;

    // Save config
    $configDir = dirname($configFile);
    if (!is_dir($configDir)) {
        mkdir($configDir, 0755, true);
    }
    file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    // Install extensions from the signed registry (when flavor is not 'bare')
    if (!empty($extensions) && ($config['flavor'] ?? 'bare') !== 'bare') {
        try {
            $registry = new \Moothold\Extension\Registry($forumRoot);
            foreach ($extensions as $ext) {
                if (is_file($forumRoot . 'extensions/' . $ext . '/extension.json')) { continue; }
                try {
                    $result = $registry->install($ext);
                    if (!($result['ok'] ?? false)) {
                        if (stripos($result['message'] ?? '', 'already installed') === false) {
                            $msg = $result['message'] ?? 'unknown error';
                            error_log('Setup wizard: failed to install extension ' . $ext . ': ' . $msg);
                            $wizardData['install_errors'] = $wizardData['install_errors'] ?? [];
                            $wizardData['install_errors'][] = "$ext: $msg";
                            $_SESSION['install_errors'] = $_SESSION['install_errors'] ?? [];
                            $_SESSION['install_errors'][] = "$ext: $msg";
                        }
                    }
                } catch (\Throwable $e) {
                    $msg = $e->getMessage();
                    error_log('Setup wizard: exception installing extension ' . $ext . ': ' . $msg);
                    $wizardData['install_errors'] = $wizardData['install_errors'] ?? [];
                    $wizardData['install_errors'][] = "$ext: $msg";
                    $_SESSION['install_errors'] = $_SESSION['install_errors'] ?? [];
                    $_SESSION['install_errors'][] = "$ext: $msg";
                }
            }
        } catch (\Throwable $e) {
            error_log('Setup wizard: registry initialization failed: ' . $e->getMessage());
        }
    }

    // Create initial categories
    $db = Database::getInstance();
    if (!empty($config['flavor']) && $config['flavor'] !== 'bare') {
        $defaultCategories = [
            'community' => ['General Discussion', 'Announcements', 'Introductions', 'Off-Topic'],
            'support' => ['General Support', 'FAQ', 'Feature Requests', 'Bug Reports'],
            'intranet' => ['Company News', 'Department Announcements', 'Policies', 'IT Support'],
        ];
        $flavor = $config['flavor'];
        if (isset($defaultCategories[$flavor])) {
            foreach ($defaultCategories[$flavor] as $catName) {
                try {
                    $db->insert('categories', [
                        'name' => $catName,
                        'slug' => strtolower(str_replace(' ', '-', $catName)),
                        'description' => '',
                        'display_order' => 0,
                        'color' => '#2563eb',
                        'icon' => 'chat',
                        'is_private' => 0,
                        'min_trust_level' => 0,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                } catch (\Throwable $e) {
                    // Category might already exist
                }
            }
        }
    }

    // Create legal pages if URLs provided
    if (!empty($config['tos_url']) || !empty($config['privacy_url'])) {
        // These would be created as static pages - placeholder for now
    }


    // Persist install errors to session so they show on redirect to /admin
    if (!empty($wizardData['install_errors'])) {
        $_SESSION['install_errors'] = array_merge($_SESSION['install_errors'] ?? [], $wizardData['install_errors']);
    }

    return $wizardData;
}