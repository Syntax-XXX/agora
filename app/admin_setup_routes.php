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
    error_log("ADMIN_SETUP_ROUTES: GET /admin/setup handler called");
    AuthManager::require_admin();

    // If setup is already complete, redirect to admin dashboard
    if (!empty($_SESSION['setup_complete'])) {
        redirect('/admin');
        exit;
    }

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

    // Read submitted data - only include fields that are actually in the POST for this step
    $data = [];
    if (isset($_POST['site_name'])) $data['site_name'] = trim($_POST['site_name']);
    if (isset($_POST['base_url'])) $data['base_url'] = trim($_POST['base_url']);
    if (isset($_POST['language'])) $data['language'] = $_POST['language'];
    if (isset($_POST['timezone'])) $data['timezone'] = $_POST['timezone'];
    if (isset($_POST['mail_transport'])) $data['mail_transport'] = $_POST['mail_transport'];
    if (isset($_POST['flavor'])) $data['flavor'] = $_POST['flavor'];
    if (isset($_POST['theme'])) $data['theme'] = $_POST['theme'];
    if (isset($_POST['accent_color'])) $data['accent_color'] = $_POST['accent_color'];
    if (isset($_POST['rec_mode'])) $data['rec_mode'] = $_POST['rec_mode'];
    if (isset($_POST['legal'])) $data['legal'] = $_POST['legal'];
    if (isset($_POST['extensions'])) $data['extensions'] = $_POST['extensions'];
    if (isset($_POST['enable_captcha'])) $data['enable_captcha'] = $_POST['enable_captcha'];
    if (isset($_POST['enable_rate_limit'])) $data['enable_rate_limit'] = $_POST['enable_rate_limit'];
    if (isset($_POST['require_email_verify'])) $data['require_email_verify'] = $_POST['require_email_verify'];

    $wizardData = $_SESSION['setup_wizard'] ?? [];

    // If not skipped, update wizard data
    if (!isset($_POST['skip_' . $step])) {
        $wizardData = array_merge($wizardData, $data);
        $wizardData['step_' . $step . '_done'] = true;
    }

    error_log("SETUP WIZARD DEBUG: step=$step, wizardData step=" . ($wizardData['step'] ?? 'not set') . ", new step=" . ($step + 1));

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

/**
 * Apply the setup wizard configuration to the forum.
 * Saves config, enables extensions, creates initial categories, sets up legal pages.
 */
function applySetupConfiguration(array $wizardData): array {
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
        // Default extensions for each flavor
        $flavorExtensions = [
            'bare' => [],
            'community' => ['reactions', 'mentions', 'polls', 'badges', 'trustlevels', 'tags', 'bookmarks', 'search', 'rss', 'link-preview', 'anti-spam', 'drafts'],
            'support' => ['solved', 'voting', 'tags', 'search', 'wiki', 'anti-spam'],
            'intranet' => ['oidc', '2fa', 'groups', 'announcements', 'webhooks', 'api'],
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
    
    // Enable extensions in the database (JSON storage)
    if (!empty($extensions)) {
        $db = \Moothold\Core\Database::getInstance();
        foreach ($extensions as $ext) {
            try {
                // Check if extension already exists
                $existing = $db->select('extensions', [], ['name' => $ext]);
                if (empty($existing)) {
                    $db->insert('extensions', [
                        'name' => $ext,
                        'enabled' => 1,
                        'version' => '1.0.0',
                        'installed_at' => date('c'),
                    ]);
                } else {
                    $db->update('extensions', ['enabled' => 1], ['name' => $ext]);
                }
            } catch (\Throwable $e) {
                // Log but continue
            }
        }
    }
    
    // Create initial category if not exists
    $db = \Moothold\Core\Database::getInstance();
    $catCount = count($db->select('categories'));
    if ($catCount == 0) {
        $db->insert('categories', [
            'slug' => 'general',
            'title' => 'General Discussion',
            'description' => 'General discussion forum',
            'display_order' => 1,
            'created_at' => date('c'),
        ]);
    }
    
    // Create legal pages if URLs provided
    if (!empty($config['tos_url']) || !empty($config['privacy_url'])) {
        // Legal pages are configured via admin/legal, just ensure config is saved
    }
    
    // Mark setup as applied
    $wizardData['applied'] = true;
    $wizardData['applied_at'] = date('c');
    
    return $wizardData;
}
