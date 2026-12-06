<?php
/**
 * Agora Forum — Route Definitions
 *
 * This file is included by Router::boot() to register all application routes.
 * Each .page.php template in app/Views/ is loaded by a matching route handler.
 */

use Agora\Core\Router;

// ─── Public Pages ─────────────────────────────────────────────────────

// Home page
Router::get('/', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_home.page.php';
});

// Thread listing (all threads)
Router::get('/threads', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_home.page.php';
});

// Individual thread page
Router::get('/thread/{id}', function ($params) {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $threadId = $params['id'] ?? '0';
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_thread.page.php';
});

// Forum post (reply) page
Router::get('/post/{id}', function ($params) {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $threadId = $params['id'] ?? '0';
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_post.page.php';
});

// Admin page (protected)
Router::get('/admin', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_admin.page.php';
});

// ─── Installer Pages ──────────────────────────────────────────────────

// Installer welcome page (handles GET + POST)
Router::any('/install', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/install_welcome.page.php';
});

// Database setup redirect (POST from welcome page)
Router::post('/setup/database', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];

    // Validate CSRF token
    require_once __DIR__ . '/app/Core/helpers.php';
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(419);
        echo json_encode(['error' => 'CSRF token missing or invalid']);
        return;
    }

    // Set setup token for step tracking
    $token = bin2hex(random_bytes(32));
    $configDir = __DIR__ . '/storage/config/';
    mkdir($configDir, 0755, true);
    file_put_contents($configDir . 'setup_token.txt', $token);

    // Redirect to admin step
    header('Location: /install/admin');
    exit;
});

// Installer admin setup page (handles GET + POST)
Router::any('/install/admin', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/install_admin.page.php';
});

// ─── Auth Pages ───────────────────────────────────────────────────────

// Login page
Router::any('/login', function () {
    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];
    include __DIR__ . '/app/Views/login.page.php';
});

// Logout page
Router::post('/logout', function () {
    require_once __DIR__ . '/app/Core/Auth/AuthManager.php';
    \Agora\Core\Auth\AuthManager::logout();
    header('Location: /');
    exit;
});

// ─── Extension API ───────────────────────────────────────────────

// Extension API base: /api/extensions

// GET /api/extensions/list - List all extensions
Router::api('GET', '/extensions/list', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $manager = new \Agora\Extension\ExtensionManager(__DIR__);
    $extensions = $manager->listExtensions();
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'extensions' => $extensions]);
});

// GET /api/extensions/info - Get extension info
Router::api('GET', '/extensions/info', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_GET['id'] ?? '';
    $manager = new \Agora\Extension\ExtensionManager(__DIR__);
    $ext = $manager->getInstalledExtension($id);
    header('Content-Type: application/json');
    if ($ext) {
        echo json_encode(['ok' => true, 'extension' => $ext]);
    } else {
        echo json_encode(['ok' => false, 'message' => "Extension '$id' not found."]);
    }
});

// POST /api/extensions/install - Install an extension
Router::api('POST', '/extensions/install', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $zipPath = $_POST['path'] ?? '';
    if (empty($zipPath)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Missing path.']);
        return;
    }

    $manager = new \Agora\Extension\ExtensionManager(__DIR__);
    $result = $manager->installExtension($zipPath);
    header('Content-Type: application/json');
    if ($result['ok']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
});

// POST /api/extensions/enable - Enable an extension
Router::api('POST', '/extensions/enable', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_POST['id'] ?? '';
    $manager = new \Agora\Extension\ExtensionManager(__DIR__);
    $result = $manager->enableExtension($id);
    header('Content-Type: application/json');
    if ($result['ok']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
});

// POST /api/extensions/disable - Disable an extension
Router::api('POST', '/extensions/disable', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_POST['id'] ?? '';
    $manager = new \Agora\Extension\ExtensionManager(__DIR__);
    $result = $manager->disableExtension($id);
    header('Content-Type: application/json');
    if ($result['ok']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
});

// POST /api/extensions/uninstall - Uninstall an extension
Router::api('POST', '/extensions/uninstall', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_POST['id'] ?? '';
    $manager = new \Agora\Extension\ExtensionManager(__DIR__);
    $result = $manager->uninstallExtension($id);
    header('Content-Type: application/json');
    if ($result['ok']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
});

// POST /api/extensions/update - Update an extension
Router::api('POST', '/extensions/update', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_POST['id'] ?? '';
    $newPath = $_POST['path'] ?? '';
    $manager = new \Agora\Extension\ExtensionManager(__DIR__);
    $result = $manager->updateExtension($id, $newPath);
    header('Content-Type: application/json');
    if ($result['ok']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
});

// POST /api/extensions/safe-mode - Toggle safe mode
Router::api('POST', '/extensions/safe-mode', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $action = $_POST['action'] ?? 'status';
    $manager = new \Agora\Extension\ExtensionManager(__DIR__);

    if ($action === 'on') {
        $result = $manager->enableSafeMode();
    } elseif ($action === 'off') {
        $result = $manager->disableSafeMode();
    } else {
        $result = ['ok' => true, 'safe_mode' => $manager->isSafeMode()];
    }
    header('Content-Type: application/json');
    echo json_encode($result);
});

// GET /admin/extensions - Extensions admin page (HTML)
Router::get('/admin/extensions', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $langFile = __DIR__ . '/app/Lang/en.php';
    $lang = file_exists($langFile) ? require $langFile : [];
    $viewSlots = [];

    $manager = new \Agora\Extension\ExtensionManager(__DIR__);
    $extensions = $manager->listExtensions();
    $inSafeMode = $manager->isSafeMode();

    include __DIR__ . '/app/Views/admin_extensions.page.php';
});
