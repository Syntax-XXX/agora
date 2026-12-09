<?php
/**
 * Moothold Forum — Route Definitions
 *
 * This file is included by Router::boot() to register all application routes.
 * Each .page.php template in app/Views/ is loaded by a matching route handler.
 */

use Moothold\Core\Router;

/** Word filter + link limit for new members (admin settings). Returns an error message or ''. */
function moothold_post_safety_error(string $text, $user): string {
    require_once __DIR__ . '/app/Core/Safety.php';
    $cfg = @json_decode((string)@file_get_contents(__DIR__ . '/storage/app.config.json'), true) ?: [];
    if (\Moothold\Core\Safety::bannedWord($text, (string)($cfg['word_filter'] ?? '')) !== null) {
        return 'Your post contains a word that is not allowed on this forum.';
    }
    $limit = (int)($cfg['new_user_link_limit'] ?? 0);
    $isStaff = in_array($user->role ?? '', ['admin', 'moderator'], true);
    if ($limit > 0 && !$isStaff && (int)($user->post_count ?? 0) < 3 && \Moothold\Core\Safety::linkCount($text) > $limit) {
        return 'New members can include at most ' . $limit . ' link(s) per post.';
    }
    // extension veto point: a listener of 'post.validate' returns a non-empty string to reject the post
    foreach (moothold_event('post.validate', [$text, ['id' => (int)($user->id ?? 0), 'username' => (string)($user->username ?? ''), 'role' => (string)($user->role ?? 'member'), 'post_count' => (int)($user->post_count ?? 0)]]) as $__veto) { if (is_string($__veto) && $__veto !== '') { return $__veto; } }
    return '';
}

/** UI strings: English default, overlaid with the language the admin picked in Settings (config 'language'). */
function moothold_lang(): array {
    static $cache = null;
    if ($cache !== null) { return $cache; }
    $lang = require __DIR__ . '/app/Lang/en.php';
    $cfg = @json_decode((string)@file_get_contents(__DIR__ . '/storage/app.config.json'), true) ?: [];
    $code = preg_replace('/[^a-z_-]/', '', strtolower((string)($cfg['language'] ?? 'en')));
    if ($code !== '' && $code !== 'en' && is_file(__DIR__ . '/app/Lang/' . $code . '.php')) {
        $lang = array_merge($lang, require __DIR__ . '/app/Lang/' . $code . '.php');
    }
    return $cache = $lang;
}

/**
 * Fire a Moothold extension event.
 * Delegates to \Moothold\Extension\Api::fire() if available.
 */
function moothold_event(string $event, array $args = []): array {
    return class_exists('Moothold\Extension\Api') ? \Moothold\Extension\Api::fire($event, $args) : [];
}
/**
 * Validate a redirect path: must be relative, safe.
 * Accepts only paths starting with '/' that do NOT start with '//' or '/\'
 * and contain no ':' before the first '?'.
 */
function moothold_validate_redirect(string $path): bool {
    if ($path === '' || $path[0] !== '/') return false;
    // Reject protocol-relative URLs and backslash
    if (strlen($path) >= 2 && $path[1] === '/') return false;
    if (strlen($path) >= 2 && $path[1] === '\\') return false;
    // Reject absolute URLs: no ':' before first '?'
    $qpos = strpos($path, '?');
    $searchEnd = $qpos !== false ? $qpos : strlen($path);
    $colon = strpos($path, ':', 1);
    if ($colon !== false && $colon < $searchEnd) return false;
    // Reject control characters and newlines
    for ($i = 0; $i < strlen($path); $i++) {
        $c = ord($path[$i]);
        if ($c < 0x20 || $c === 0x7F) return false;
    }
    return true;
}


// ─── Public Pages ─────────────────────────────────────────────────────

// Home page
Router::get('/', function () {
    $lang = moothold_lang();
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_home.page.php';
});

// Thread listing (all threads)
Router::get('/threads', function () {
    require_perm('view_forum');
    $lang = moothold_lang();
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_home.page.php';
});

// Individual thread page
Router::get('/t/{id}', function ($params) {
    require_perm('view_forum');
    $lang = moothold_lang();
    $threadId = (int)($params['id'] ?? 0);
    $viewSlots = [];

    $db = \Moothold\Core\Database::getInstance();
    $thread = $db->getThread($threadId);

    if (!$thread) {
        http_response_code(404);
        echo '<!DOCTYPE html><html><head><title>Thread Not Found</title></head>';
        echo '<body><h1>Thread not found</h1><a href="/">← Back to forum</a></body></html>';
        exit;
    }

    // Load posts for this thread
    $posts = $db->getPosts($threadId);

    // Enrich posts with user data
    foreach ($posts as &$post) {
        $post['author'] = '';
        $post['author_id'] = null;
        $post['role'] = 'member';
        $post['avatar_url'] = '';
        $postId = $post['user_id'] ?? null;
        if ($postId) {
            $u = \Moothold\Core\Auth\User::findUserById((int)$postId);
            if ($u) {
                $post['author'] = $u->username;
                $post['author_id'] = $u->id;
                $post['role'] = $u->role;
                $post['avatar_url'] = $u->avatar_url ?? '';
            }
        }
        // Fallback: use author_name from post data if available
        if (!$post['author']) {
            $post['author'] = $post['author_name'] ?? $post['author'] ?? 'Unknown';
        }
    }
    unset($post);

    // Fire post.rendering event for extensions (reactions count, mentions, etc.)
    foreach ($posts as &$post) {
        $__orig = $post;
        foreach (moothold_event('post.rendering', [$__orig]) as $__r) {
            if (!is_array($__r)) { continue; }
            // merge only what a listener changed, so listeners do not overwrite each other's keys
            foreach ($__r as $__k => $__v) {
                if (!array_key_exists($__k, $__orig) || $__orig[$__k] !== $__v) { $post[$__k] = $__v; }
            }
        }
    }
    unset($post);

    // Enrich thread with author data
    $thread['author'] = '';
    $thread['author_id'] = null;
    if ($thread['user_id'] ?? null) {
        $u = \Moothold\Core\Auth\User::findUserById((int)$thread['user_id']);
        if ($u) {
            $thread['author'] = $u->username;
            $thread['author_id'] = $u->id;
        }
    }
    if (!$thread['author']) {
        $thread['author'] = $thread['author_name'] ?? $thread['author'] ?? 'Unknown';
    }

    // Compute relative time for thread
    $createdAt = $thread['created_at'] ?? '';
    $timeDiff = strtotime($createdAt);
    if ($timeDiff) {
        $diff = time() - $timeDiff;
        if ($diff < 60) $thread['relative_time'] = 'Just now';
        elseif ($diff < 3600) $thread['relative_time'] = floor($diff / 60) . 'm ago';
        elseif ($diff < 86400) $thread['relative_time'] = floor($diff / 3600) . 'h ago';
        else $thread['relative_time'] = floor($diff / 86400) . 'd ago';
    } else {
        $thread['relative_time'] = '';
    }

    $thread['posts'] = $posts;

    // Increment view count
    $db->incrementViews($threadId);

    // Fire thread.viewed event
    moothold_event('thread.viewed', [$thread]);
    $threadBlocks = array_values(array_filter(moothold_event('thread.blocks', [$thread]), 'is_string'));
    include __DIR__ . '/app/Views/forum_thread.page.php';
});

// POST /t/{id}/reply - Handle thread reply
Router::post('/t/{id}/reply', function ($params) {
    if (\Moothold\Core\Auth\AuthManager::is_authenticated()) require_perm('reply');
    if (!\Moothold\Core\Auth\AuthManager::is_authenticated()) {
        header('Location: /login');
        exit;
    }

    $threadId = (int)($params['id'] ?? 0);
    $lang = moothold_lang();

    $db = \Moothold\Core\Database::getInstance();
    $thread = $db->getThread($threadId);

    if (!$thread) {
        http_response_code(404);
        exit;
    }

    if ($thread['is_locked'] ?? false) {
        http_response_code(403);
        exit;
    }

    // Validate CSRF
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(419);
        exit;
    }

    $content = trim($_POST['content'] ?? '');
    if (strlen($content) < 1) {
        http_response_code(400);
        exit;
    }
    if (($__why = moothold_post_safety_error($content, \Moothold\Core\Auth\AuthManager::get_current_user())) !== '') {
        http_response_code(422);
        echo 'Your reply was rejected: ' . htmlspecialchars($__why, ENT_QUOTES, 'UTF-8');
        exit;
    }

    // Sanitize and render markdown
    $sanitizedContent = \Moothold\Core\MarkdownRenderer::sanitize_post($content);

    $currentUser = \Moothold\Core\Auth\AuthManager::get_current_user();
    if (!$currentUser) {
        header('Location: /login');
        exit;
    }

    // Insert post (capture the row data)
    $replyRow = $db->insert('posts', [
        'thread_id' => $threadId,
        'user_id' => $currentUser->id,
        'username' => $currentUser->username,
        'content' => $content,
        'body_html' => $sanitizedContent,
        'is_op' => false,
        'created_at' => date('Y-m-d H:i:s'),
    ]);

    require_once __DIR__ . '/app/Core/PostApproval.php';
    $heldForApproval = $replyRow && \Moothold\Core\PostApproval::needed($currentUser);
    if ($heldForApproval) { \Moothold\Core\PostApproval::hold((int)$replyRow['id']); }

    // Update thread
    $db->update('threads', [
        'updated_at' => date('Y-m-d H:i:s'),
        'reply_count' => (($thread['reply_count'] ?? 0) + 1),
    ], ['id' => $threadId]);

    // Increment user post count
    $currentUser->incrementPosts();
    $currentUser->save();

    if ($replyRow && !$heldForApproval) { require_once __DIR__ . '/app/Core/Notifier.php'; \Moothold\Core\Notifier::onReply($replyRow + ['username' => $currentUser->username]); }
    // Fire post.created event (reply)
    if ($replyRow && !$heldForApproval) {
        moothold_event('post.created', [$replyRow, 'reply']);
    }

    // Redirect back to thread
    header('Location: /t/' . $threadId);
    exit;
});

// Forum post (reply) page
Router::get('/post/{id}', function ($params) {
    $lang = moothold_lang();
    $threadId = $params['id'] ?? '0';
    $viewSlots = [];
    include __DIR__ . '/app/Views/forum_post.page.php';
});

// Admin page (protected)
Router::get('/admin', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();

    $lang = moothold_lang();
    $viewSlots = [];

    $db = \Moothold\Core\Database::getInstance();
    $stats = [];
    try {
        $stats['total_threads'] = count($db->getThreads());
    } catch (\Exception $e) {
        $stats['total_threads'] = 0;
    }
    try {
        $stats['total_users'] = count(\Moothold\Core\Auth\User::all());
    } catch (\Exception $e) {
        $stats['total_users'] = 0;
    }
    try {
        $allPosts = $db->select('posts');
        $stats['total_posts'] = count($allPosts);
    } catch (\Exception $e) {
        $stats['total_posts'] = 0;
    }
    try {
        $stats['total_categories'] = count($db->select('categories'));
    } catch (\Exception $e) {
        $stats['total_categories'] = 0;
    }

    include __DIR__ . '/app/Views/forum_admin.page.php';
});

// ─── Auth Pages ───────────────────────────────────────────────────────

// Login page
Router::any('/login', function () {
    require_once __DIR__ . '/app/Core/helpers.php';
    require_once __DIR__ . '/app/Core/Auth/AuthManager.php';

    // Handle POST login
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $_SESSION['flash'] = ['error' => 'Invalid CSRF token. Please try again.'];
            header('Location: /login');
            exit;
        }
        $identifier = trim($_POST['username'] ?? '');
        $password   = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $_SESSION['flash'] = ['error' => 'Please enter your username and password.', 'old' => ['username' => $identifier]];
            header('Location: /login');
            exit;
        }

        require_once __DIR__ . '/app/Core/RateLimit.php';
        $__rk = \Moothold\Core\RateLimit::ip() . '|' . mb_strtolower($identifier);
        if (\Moothold\Core\RateLimit::tooMany('login', $__rk, 8, 900) || \Moothold\Core\RateLimit::tooMany('loginip', \Moothold\Core\RateLimit::ip(), 40, 900)) {
            $_SESSION['flash'] = ['error' => 'Too many failed sign-in attempts. Please wait 15 minutes and try again.', 'old' => ['username' => $identifier]];
            header('Location: /login');
            exit;
        }
        $__prev = \Moothold\Core\Auth\User::findByUsernameOrEmail($identifier); $__first = $__prev && empty($__prev->last_login_at);
        $user = \Moothold\Core\Auth\AuthManager::attempt($identifier, $password);
        if ($user === null) {
            \Moothold\Core\RateLimit::hit('login', $__rk, 900);
            \Moothold\Core\RateLimit::hit('loginip', \Moothold\Core\RateLimit::ip(), 900);
        } else {
            \Moothold\Core\RateLimit::clear('login', $__rk);
        }
        if ($user !== null) {
            // sso_only (REVIEW 38): members must use SSO; only admins may sign in locally
            $__pf = __DIR__ . '/storage/config/oidc_providers.json';
            $__pv = is_file($__pf) ? (json_decode(file_get_contents($__pf), true) ?: []) : [];
            $__sso = false; foreach ($__pv as $__p) { if (!empty($__p['sso_only'])) { $__sso = true; } }
            if ($__sso && ($user->role ?? '') !== 'admin') {
                \Moothold\Core\Auth\AuthManager::logout();
                if (session_status() !== PHP_SESSION_ACTIVE) { session_start(['save_path' => '/tmp', 'cookie_path' => '/', 'cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]); }
                $_SESSION['flash'] = ['error' => 'Password sign-in is disabled. Please use single sign-on.'];
                header('Location: /login');
                exit;
            }
            // second-factor hook: an extension listener returns ['redirect' => '/path'] to demand another step.
            // The password-authenticated session is dropped; only a 'pending_2fa' marker survives (see moothold/auth-2fa).
            foreach (moothold_event('login.second_factor', [['id' => (int)$user->id, 'username' => (string)$user->username, 'role' => (string)($user->role ?? 'member')]]) as $__sf) {
                if (is_array($__sf) && !empty($__sf['redirect'])) {
                    $__nx = (string)($_GET['next'] ?? $_POST['next'] ?? '');
                    \Moothold\Core\Auth\AuthManager::logout();
                    if (session_status() !== PHP_SESSION_ACTIVE) { session_start(['save_path' => '/tmp', 'cookie_path' => '/', 'cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]); }
                    $_SESSION['pending_2fa'] = ['user_id' => (int)$user->id, 'ts' => time(), 'next' => ($__nx !== '' && moothold_validate_redirect($__nx)) ? $__nx : '/', 'tries' => 0];
                    header('Location: ' . $__sf['redirect']);
                    exit;
                }
            }
            // Fire user.login event
            $userData = [
                'id' => $user->id,
                'username' => $user->username,
                'email' => $user->email ?? '',
                'role' => $user->role ?? 'member',
                'created_at' => $user->created_at ?? '',
            ];
            moothold_event('user.login', [$userData]);

            // Determine redirect: support next=/path in GET or POST
            $next = $_GET['next'] ?? $_POST['next'] ?? '';
            $redirect = ($user->role ?? '') === 'admin' ? '/admin' : ($__first ? '/welcome' : '/');
            if ($next !== '' && moothold_validate_redirect($next)) {
                $redirect = $next;
            }
            header('Location: ' . $redirect);
            exit;
        }

        $_SESSION['flash'] = ['error' => 'Invalid username or password.', 'old' => ['username' => $identifier]];
        header('Location: /login');
        exit;
    }

    // Generate CSRF token for the form
    csrf_token();

    $lang = moothold_lang();
    $viewSlots = [];

    // Load OIDC providers for SSO buttons
    $oidcProviders = [];
    $oidcConfigFile = __DIR__ . '/storage/config/oidc_providers.json';
    if (file_exists($oidcConfigFile)) {
        $oidcProviders = json_decode(file_get_contents($oidcConfigFile), true) ?: [];
    }

    include __DIR__ . '/app/Views/forum_login.page.php';
});

// Logout page
Router::post('/logout', function () {
    require_once __DIR__ . '/app/Core/Auth/AuthManager.php';
    \Moothold\Core\Auth\AuthManager::logout();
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

    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);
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
    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);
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

    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);
    $result = $manager->installExtension($zipPath);
    header('Content-Type: application/json');
    if ($result['ok']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
});


/**
 * Helper for extension action endpoints.
 * If the caller is a normal browser form post (not JSON/Accept and not XHR),
 * sets a flash message and redirects back to /admin/extensions.
 * Otherwise returns the JSON response as-is for API/XHR callers.
 */
if (!function_exists('moothold_ext_respond')) {
    function moothold_ext_respond(array $result): void {
        $isBrowserFormPost = (
            strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') === false
            && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
        );
        if ($isBrowserFormPost) {
            // Ensure session is started for flash messages
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            $flashType = $result['ok'] ? 'success' : 'error';
            $flashMessage = $result['message'] ?? ($result['ok'] ? 'Done.' : 'Failed.');
            $_SESSION['flash'] = [$flashType => $flashMessage];
            header('Location: /admin/extensions');
            exit;
        }
        header('Content-Type: application/json');
        if (!$result['ok']) {
            http_response_code(400);
        }
        echo json_encode($result);
    }
}

// POST /api/extensions/enable - Enable an extension
Router::api('POST', '/extensions/enable', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_POST['id'] ?? '';
    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);
    try {
        $result = $manager->enableExtension($id);
    } catch (\Throwable $e) {
        $result = ['ok' => false, 'message' => 'Action failed: ' . $e->getMessage()];
    }
    moothold_ext_respond($result);
});

// POST /api/extensions/disable - Disable an extension
Router::api('POST', '/extensions/disable', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_POST['id'] ?? '';
    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);
    try {
        $result = $manager->disableExtension($id);
    } catch (\Throwable $e) {
        $result = ['ok' => false, 'message' => 'Action failed: ' . $e->getMessage()];
    }
    moothold_ext_respond($result);
});

// POST /api/extensions/uninstall - Uninstall an extension
Router::api('POST', '/extensions/uninstall', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_POST['id'] ?? '';
    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);
    try {
        $result = $manager->uninstallExtension($id);
    } catch (\Throwable $e) {
        $result = ['ok' => false, 'message' => 'Action failed: ' . $e->getMessage()];
    }
    moothold_ext_respond($result);
});

// POST /api/extensions/update - Update an extension
Router::api('POST', '/extensions/update', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';

    $id = $_POST['id'] ?? '';
    $newPath = $_POST['path'] ?? '';
    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);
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
    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);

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
    require_once __DIR__ . '/app/Extension/Registry.php';

    $lang = moothold_lang();
    $viewSlots = [];

    $manager = new \Moothold\Extension\ExtensionManager(__DIR__);
    $extensions = $manager->listExtensions();
    $inSafeMode = $manager->isSafeMode();

    // Registry data for the page
    $registry = new \Moothold\Extension\Registry(__DIR__);
    $index = $registry->fetchIndex();
    $registryError = $registry->lastError();
    $available = $index['packages'] ?? [];
    $installedIds = array_column($extensions, 'id');
    // If registry was unreachable, $available will be empty and $registryError set
    // In that case try a non-verified fetch as a fallback
    if (empty($available) && isset($index['error'])) {
        // Try without signature verification
        $context = stream_context_create(['http' => ['timeout' => 15]]);
        $fallbackContent = @file_get_contents($registry->url() . '/index.json', false, $context);
        if ($fallbackContent !== false) {
            $fallback = json_decode($fallbackContent, true);
            if (is_array($fallback)) {
                $available = $fallback['packages'] ?? [];
                $registryError = null; // show no error, just no registry features
            }
        }
    }

    include __DIR__ . '/app/Views/admin_extensions.page.php';
});

// POST /admin/extensions/install - Install extension from registry (admin only)
Router::post('/admin/extensions/install', function () {
    require_once __DIR__ . '/app/Extension/ExtensionInterface.php';
    require_once __DIR__ . '/app/Extension/Api.php';
    require_once __DIR__ . '/app/Extension/ExtensionManager.php';
    require_once __DIR__ . '/app/Extension/Registry.php';

    // CSRF check
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        $_SESSION['flash'] = ['error' => 'Invalid CSRF token. Please try again.'];
        header('Location: /admin/extensions?msg=csrf_error');
        exit;
    }

    $id = trim($_POST['id'] ?? '');
    if ($id === '') {
        $_SESSION['flash'] = ['error' => 'Missing extension id.'];
        header('Location: /admin/extensions?msg=missing_id');
        exit;
    }

    $registry = new \Moothold\Extension\Registry(__DIR__);
    $__stab = 'placeholder';
    foreach ((($registry->fetchIndex())['packages'] ?? []) as $__pk) { if (($__pk['id'] ?? '') === $id) { $__stab = $__pk['stability'] ?? 'placeholder'; } }
    if ($__stab === 'placeholder' && ($_POST['allow_placeholder'] ?? '') !== '1') {
        $_SESSION['flash'] = ['error' => "$id is a placeholder (stub) and was not installed."];
        header('Location: /admin/extensions?msg=placeholder_refused');
        exit;
    }
    try {
        $result = $registry->install($id);
    } catch (\Throwable $e) {
        $result = ['ok' => false, 'message' => 'Installation failed: ' . $e->getMessage()];
    }

    if ($result['ok']) {
        $_SESSION['flash'] = ['success' => $result['message'] ?? "Extension '$id' installed successfully"];
    } else {
        $_SESSION['flash'] = ['error' => $result['message'] ?? "Failed to install '$id'"];
    }

    header('Location: /admin/extensions?msg=' . urlencode($result['ok'] ? 'installed' : 'install_failed'));
    exit;
});

// ─── Public Pages ─────────────────────────────────────────────────────

// GET /register - Registration form
Router::any('/register', function () {
    require_once __DIR__ . '/app/Core/helpers.php';
    require_once __DIR__ . '/app/Core/Auth/AuthManager.php';
    require_once __DIR__ . '/app/Core/Auth/User.php';
    require_once __DIR__ . '/app/Core/Safety.php';

    // Handle POST registration
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $_SESSION['flash'] = ['errors' => ['csrf' => 'Invalid CSRF token. Please try again.'], 'old' => $_POST];
            header('Location: /register');
            exit;
        }
        require_once __DIR__ . '/app/Core/RateLimit.php';
        if (\Moothold\Core\RateLimit::tooMany('register', \Moothold\Core\RateLimit::ip(), 10, 3600)) {
            $_SESSION['flash'] = ['errors' => ['rate' => 'Too many registrations from your network. Please try again later.'], 'old' => []];
            header('Location: /register');
            exit;
        }
        \Moothold\Core\RateLimit::hit('register', \Moothold\Core\RateLimit::ip(), 3600);
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password2 = $_POST['password_confirm'] ?? '';

        $regErrors = [];
        // Honeypot: bots fill the hidden "website" field. Pretend success, create nothing.
        if (trim((string)($_POST['website'] ?? '')) !== '') {
            $_SESSION['flash'] = ['success' => 'Registration successful! Please log in.'];
            header('Location: /login?registered=1');
            exit;
        }
        if (!$username || !$email || !$password) {
            $regErrors['required'] = 'All fields are required.';
        }
        if ($password !== $password2) {
            $regErrors['password'] = 'Passwords do not match.';
        }
        if (!$regErrors && (strlen($username) < 3 || strlen($username) > 32)) {
            $regErrors['username'] = 'Username must be 3-32 characters.';
        }
        if (!$regErrors && !ctype_alnum($username)) {
            $regErrors['username'] = 'Username must be alphanumeric.';
        }
        if (!$regErrors && strlen($password) < 6) {
            $regErrors['password'] = 'Password must be at least 6 characters.';
        }
        if (!$regErrors) {
            $existing = \Moothold\Core\Auth\User::find($username);
            if ($existing) {
                $regErrors['username'] = 'Username already taken.';
            } elseif (\Moothold\Core\Auth\User::findByEmail($email)) {
                $regErrors['email'] = 'Email already registered.';
            } else {
                // Get registration mode
                $configFile = __DIR__ . '/storage/app.config.json';
                $config = [];
                if (file_exists($configFile)) {
                    $config = json_decode(file_get_contents($configFile), true) ?: [];
                }
                $regMode = $config['registration_mode'] ?? 'public';

                if ($regMode === 'closed') {
                    $regErrors['system'] = 'Registration is currently closed.';
                } elseif ($regMode === 'invite' && !\Moothold\Core\Safety::inviteValid(trim((string)($_POST['invite_code'] ?? '')))) {
                    $regErrors['code'] = 'A valid invite code is required.';
                } elseif (trim((string)($config['signup_question'] ?? '')) !== '' && mb_strtolower(trim((string)($_POST['signup_reply'] ?? ''))) !== mb_strtolower(trim((string)($config['signup_answer'] ?? '')))) {
                    $regErrors['question'] = 'The answer to the security question is wrong.';
                } else {
                    if ($regMode === 'invite') { \Moothold\Core\Safety::consumeInvite(trim((string)$_POST['invite_code'])); }
                    // Create user
                    $storageDir = __DIR__ . '/storage/data/';
                    $usersFile = $storageDir . 'users.json';
                    $users = file_exists($usersFile) ? json_decode(file_get_contents($usersFile), true) ?? [] : [];

                    $maxId = 0;
                    foreach ($users as $u) {
                        if (isset($u['id']) && $u['id'] > $maxId) $maxId = $u['id'];
                    }

                    $newUser = [
                        'id' => $maxId + 1,
                        'username' => $username,
                        'email' => $email,
                        'password_hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                        'role' => 'member',
                        'status' => $regMode === 'approval' ? 'pending' : 'active',
                        'created_at' => date('Y-m-d H:i:s'),
                        'is_suspended' => false,
                    ];
                    $users[] = $newUser;
                    file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));

                    // Send verification email if user has email (non-blocking, don't break registration if mail fails)
                    if ($email !== '') {
                        try {
                            require_once __DIR__ . '/app/Core/JobQueue.php';
                            require_once __DIR__ . '/app/Core/Worker.php';
                            require_once __DIR__ . '/app/Core/Mailer.php';
                            require_once __DIR__ . '/app/Core/MailTokens.php';
                            require_once __DIR__ . '/app/Core/MailTemplates.php';
                            $token = \Moothold\Core\MailTokens::create($maxId + 1, 'verify');
                            $baseUrl = \Moothold\Core\Mailer::baseUrl();
                            $link = $baseUrl . '/verify/' . $token;
                            $rendered = \Moothold\Core\MailTemplates::render('verify', [
                                'site' => $lang['site_name'] ?? 'Moothold',
                                'user' => $username,
                                'link' => $link,
                            ]);
                            \Moothold\Core\Mailer::queue($email, $rendered['subject'], $rendered['body']);
                            \Moothold\Core\Mailer::drain(5);
                        } catch (\Throwable $e) {
                            // Silently fail - don't break registration
                            error_log('Verification email failed: ' . $e->getMessage());
                        }
                    }

                    // Fire user.registered event (strip password_hash)
                    $userRow = $newUser;
                    unset($userRow['password_hash']);
                    moothold_event('user.registered', [$userRow]);

                    $_SESSION['flash'] = ['success' => $regMode === 'approval' ? 'Registration received. An administrator has to approve your account before you can log in.' : (((string)(json_decode((string)@file_get_contents(__DIR__ . '/storage/app.config.json'), true)['smtp_host'] ?? '') !== '') ? 'Registration successful! Please check your email for a verification link.' : 'Registration successful! You can sign in now.')];
                    header('Location: /login?registered=1');
                    exit;
                }
            }
        }
        $_SESSION['flash'] = ['errors' => $regErrors, 'old' => $_POST];
        header('Location: /register');
        exit;
    }

    // Generate CSRF token for the form
    csrf_token();

    $lang = moothold_lang();
    $viewSlots = [];
    $regCfg = @json_decode((string)@file_get_contents(__DIR__ . '/storage/app.config.json'), true) ?: [];
    $regMode = $regCfg['registration_mode'] ?? 'public';
    $regQuestion = trim((string)($regCfg['signup_question'] ?? ''));

    include __DIR__ . '/app/Views/forum_register.page.php';
});

// GET|POST /forgot - Forgot password form
Router::any('/forgot', function () {
    require_once __DIR__ . '/app/Core/helpers.php';
    require_once __DIR__ . '/app/Core/Auth/AuthManager.php';
    require_once __DIR__ . '/app/Core/Auth/User.php';
    require_once __DIR__ . '/app/Core/JobQueue.php';
    require_once __DIR__ . '/app/Core/Worker.php';
    require_once __DIR__ . '/app/Core/Mailer.php';
    require_once __DIR__ . '/app/Core/MailTokens.php';
    require_once __DIR__ . '/app/Core/MailTemplates.php';

    $lang = moothold_lang();
    $error = '';
    $success = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = $lang['error_csrf'] ?? 'Invalid CSRF token. Please try again.';
        } else {
            $email = trim($_POST['email'] ?? '');
            require_once __DIR__ . '/app/Core/RateLimit.php';
            $__limited = \Moothold\Core\RateLimit::tooMany('forgot', \Moothold\Core\RateLimit::ip(), 5, 3600);
            \Moothold\Core\RateLimit::hit('forgot', \Moothold\Core\RateLimit::ip(), 3600);
            if ($__limited) { $email = ''; }
            
            // Always show the same message (no user enumeration)
            $success = $lang['auth_reset_sent'] ?? 'If that email address exists, we have sent a password reset link.';
            
            // Find user by email (case-insensitive)
            if ($email !== '') {
                $users = \Moothold\Core\Auth\User::all();
                $user = null;
                foreach ($users as $u) {
                    if (strcasecmp($u->email ?? '', $email) === 0) {
                        $user = $u;
                        break;
                    }
                }
                
                if ($user) {
                    try {
                        $token = \Moothold\Core\MailTokens::create($user->id, 'reset');
                        $baseUrl = \Moothold\Core\Mailer::baseUrl();
                        $link = $baseUrl . '/reset/' . $token;
                        $rendered = \Moothold\Core\MailTemplates::render('reset', [
                            'site' => $lang['site_name'] ?? 'Moothold',
                            'user' => $user->username,
                            'link' => $link,
                        ]);
                        \Moothold\Core\Mailer::queue($user->email, $rendered['subject'], $rendered['body']);
                        \Moothold\Core\Mailer::drain(5);
                    } catch (\Throwable $e) {
                        // Silently fail - don't reveal whether email exists
                        error_log('Password reset email failed: ' . $e->getMessage());
                    }
                }
            }
        }
    }

    // Generate CSRF token for the form
    csrf_token();

    $viewSlots = [];
    include __DIR__ . '/app/Views/forgot.page.php';
});

// GET|POST /reset/{token} - Reset password with token
Router::any('/reset/{token}', function ($params) {
    require_once __DIR__ . '/app/Core/helpers.php';
    require_once __DIR__ . '/app/Core/Auth/AuthManager.php';
    require_once __DIR__ . '/app/Core/Auth/User.php';
    require_once __DIR__ . '/app/Core/MailTokens.php';

    $lang = moothold_lang();
    $token = $params['token'] ?? '';
    $error = '';
    $success = '';

    // Validate token first
    $userId = \Moothold\Core\MailTokens::check($token, 'reset');
    if (!$userId) {
        $error = $lang['auth_reset_invalid'] ?? 'This reset link is invalid or has expired.';
    }

    $user = $userId ? \Moothold\Core\Auth\User::findUserById($userId) : null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = $lang['error_csrf'] ?? 'Invalid CSRF token. Please try again.';
        } else {
            $password = $_POST['password'] ?? '';
            $password2 = $_POST['password_confirm'] ?? '';

            if (strlen($password) < 8) {
                $error = sprintf($lang['error_min_length'] ?? 'Must be at least %d characters.', 8);
            } elseif ($password !== $password2) {
                $error = $lang['auth_password_mismatch'] ?? 'Passwords do not match.';
            } else {
                // Consume the token (single-use)
                $consumed = \Moothold\Core\MailTokens::consume($token, 'reset');
                if ($consumed === $userId) {
                    // Update password using the same code path as /settings
                    $user->password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                    $user->save();
                    $success = $lang['auth_password_reset'] ?? 'Your password has been reset. You can now log in.';
                } else {
                    $error = $lang['auth_reset_invalid'] ?? 'This reset link is invalid or has already been used.';
                }
            }
        }
    }

    // Generate CSRF token for the form
    csrf_token();

    $viewSlots = [];
    include __DIR__ . '/app/Views/reset.page.php';
});

// GET /verify/{token} - Email verification
Router::get('/verify/{token}', function ($params) {
    require_once __DIR__ . '/app/Core/helpers.php';
    require_once __DIR__ . '/app/Core/Auth/AuthManager.php';
    require_once __DIR__ . '/app/Core/Auth/User.php';
    require_once __DIR__ . '/app/Core/MailTokens.php';

    $lang = moothold_lang();
    $token = $params['token'] ?? '';
    $error = '';
    $success = '';

    $userId = \Moothold\Core\MailTokens::consume($token, 'verify');
    if ($userId) {
        $user = \Moothold\Core\Auth\User::findUserById($userId);
        if ($user) {
            $user->email_verified_at = date('Y-m-d H:i:s');
            $user->status = 'active';
            $user->save();
            $success = $lang['auth_email_verified'] ?? 'Your email has been verified. You can now log in.';
        } else {
            $error = $lang['auth_verify_invalid'] ?? 'This verification link is invalid.';
        }
    } else {
        $error = $lang['auth_verify_invalid'] ?? 'This verification link is invalid or has expired.';
    }

    $viewSlots = [];
    // Reuse the login page with a message
    $_SESSION['flash'] = $success ? ['success' => $success] : ['error' => $error];
    header('Location: /login');
    exit;
});


// GET /new - New thread form (requires login); guests get redirect
Router::any('/new', function () {
    if (\Moothold\Core\Auth\AuthManager::is_authenticated()) require_perm('post_thread');
    if (!\Moothold\Core\Auth\AuthManager::is_authenticated()) {
        header('Location: /login');
        exit;
    }

    $lang = moothold_lang();
    $viewSlots = [];
    $error = '';
    $success = false;

    $db = \Moothold\Core\Database::getInstance();
    $routeHandledPost = true; // the view must not process the POST a second time

    // Load categories BEFORE the POST block so we can validate $categoryId
    $categories = [];
    try {
        $categories = $db->select('categories');
    } catch (\Exception $e) {
        $categories = [];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = 'Invalid CSRF token.';
        } else {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $categoryId = $_POST['category_id'] ?? '';

            if (!$title || !$content) {
                $error = 'Title and content are required.';
            } elseif (($safety = moothold_post_safety_error($title . "\n" . $content, \Moothold\Core\Auth\AuthManager::get_current_user())) !== '') {
                $error = $safety;
            } elseif (empty($categories)) {
                $error = 'No category exists yet - ask an admin to create one.';
            } else {
                // Validate $categoryId against DB categories (compare as strings)
                $validIds = array_map(function ($row) { return (string)($row['id'] ?? ''); }, $categories);
                if (!in_array((string)$categoryId, $validIds, true)) {
                    // Empty or invalid – fall back to first category's id
                    $categoryId = (string)$categories[0]['id'];
                }

                $currentUserId = \Moothold\Core\Auth\AuthManager::get_current_user_id();

                $thread = $db->insert('threads', [
                    'user_id' => $currentUserId,
                    'title' => $title,
                    'content' => $content,
                    'category_id' => $categoryId,
                    'is_sticky' => false,
                    'is_locked' => false,
                    'views' => 0,
                    'reply_count' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                $threadId = $thread['id'];

                // Create the first post (the thread starter) - sanitize and render markdown
                $sanitizedContent = \Moothold\Core\MarkdownRenderer::sanitize_post($content);
                $opRow = $db->insert('posts', [
                    'thread_id' => $threadId,
                    'user_id' => $currentUserId,
                    'content' => $content,
                    'body_html' => $sanitizedContent,
                    'is_op' => true,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                require_once __DIR__ . '/app/Core/PostApproval.php';
                $opHeld = $opRow && \Moothold\Core\PostApproval::needed(\Moothold\Core\Auth\AuthManager::get_current_user());
                if ($opHeld) { \Moothold\Core\PostApproval::hold((int)$opRow['id']); }

                // Update user post count
                $user = \Moothold\Core\Auth\User::findUserById($currentUserId);
                if ($user) {
                    $user->incrementPosts();
                    $user->save();
                }

                // Fire post.created event (thread)
                $threadRow = $db->getThread($threadId);
                if ($threadRow) { moothold_event('thread.created', [$threadRow]); }
                if ($threadRow && !$opHeld) {
                    moothold_event('post.created', [$threadRow, 'thread']);
                }

                $success = true;
                header('Location: /t/' . $threadId);
                exit;
            }
        }
    }

    include __DIR__ . '/app/Views/forum_post.page.php';
});
// GET /latest - Latest threads
Router::get('/latest', function () {
    require_perm('view_forum');
    $lang = moothold_lang();
    $viewSlots = [];

    $db = \Moothold\Core\Database::getInstance();
    $rawThreads = $db->getThreads();

    $threads = [];
    foreach ($rawThreads as $t) {
        $author = $t['author_name'] ?? ($t['author'] ?? 'Unknown');
        $userId = $t['user_id'] ?? null;
        if ($userId) {
            $user = \Moothold\Core\Auth\User::findUserById((int)$userId);
            if ($user) $author = $user->username;
        }
        $categoryName = '';
        $categoryId = $t['category_id'] ?? null;
        if ($categoryId) {
            $cats = $db->select('categories', [], ['id' => $categoryId]);
            if (!empty($cats)) $categoryName = $cats[0]['name'] ?? '';
        }
        if (!$categoryName) $categoryName = $t['category_name'] ?? '';

        $threads[] = [
            'id' => $t['id'] ?? 0,
            'title' => $t['title'] ?? '',
            'author' => $author,
            'category' => $categoryName,
            'category_color' => $t['category_color'] ?? '',
            'relative_time' => 'Just now',
            'created_at' => $t['created_at'] ?? date('Y-m-d H:i:s'),
            'reply_count' => $t['reply_count'] ?? 0,
            'views' => $t['views'] ?? 0,
            'pinned' => (bool)($t['is_sticky'] ?? false),
            'locked' => (bool)($t['is_locked'] ?? false),
        ];
    }

    include __DIR__ . '/app/Views/latest.page.php';
});

// GET /unread - Unread threads
Router::get('/unread', function () {
    require_perm('view_forum');
    $lang = moothold_lang();
    $viewSlots = [];

    $db = \Moothold\Core\Database::getInstance();
    $rawThreads = $db->getThreads();

    $threads = [];
    foreach ($rawThreads as $t) {
        $author = $t['author_name'] ?? ($t['author'] ?? 'Unknown');
        $userId = $t['user_id'] ?? null;
        if ($userId) {
            $user = \Moothold\Core\Auth\User::findUserById((int)$userId);
            if ($user) $author = $user->username;
        }
        $categoryName = '';
        $categoryId = $t['category_id'] ?? null;
        if ($categoryId) {
            $cats = $db->select('categories', [], ['id' => $categoryId]);
            if (!empty($cats)) $categoryName = $cats[0]['name'] ?? '';
        }
        if (!$categoryName) $categoryName = $t['category_name'] ?? '';

        $threads[] = [
            'id' => $t['id'] ?? 0,
            'title' => $t['title'] ?? '',
            'author' => $author,
            'category' => $categoryName,
            'category_color' => $t['category_color'] ?? '',
            'relative_time' => 'Just now',
            'created_at' => $t['created_at'] ?? date('Y-m-d H:i:s'),
            'reply_count' => $t['reply_count'] ?? 0,
            'views' => $t['views'] ?? 0,
            'pinned' => (bool)($t['is_sticky'] ?? false),
            'locked' => (bool)($t['is_locked'] ?? false),
        ];
    }

    include __DIR__ . '/app/Views/unread.page.php';
});

// GET /categories - List all categories
Router::get('/categories', function () {
    require_perm('view_forum');
    $lang = moothold_lang();
    $viewSlots = [];

    $db = \Moothold\Core\Database::getInstance();
    $categories = [];
    try { $categories = $db->select('categories'); } catch (\Exception $e) { $categories = []; }

    include __DIR__ . '/app/Views/categories.page.php';
});

// GET /profile - Current user's profile (redirect to /u/{username})
Router::get('/profile', function () {
    if (!\Moothold\Core\Auth\AuthManager::is_authenticated()) {
        header('Location: /login');
        exit;
    }
    $user = \Moothold\Core\Auth\AuthManager::get_current_user();
    if ($user) {
        header('Location: /u/' . urlencode($user->username));
        exit;
    }
    header('Location: /');
    exit;
});

// GET /u/{name} - User profile
Router::get('/u/{name}', function ($params) {
    $lang = moothold_lang();
    $viewSlots = [];

    $username = $params['name'] ?? '';
    $user = \Moothold\Core\Auth\User::find($username);

    if (!$user) {
        http_response_code(404);
        echo '<!DOCTYPE html><html><head><title>User Not Found</title></head>';
        echo '<body><h1>User not found: ' . e($username) . '</h1>';
        echo '<a href="/">← Back to forum</a></body></html>';
        exit;
    }

    // Get user's threads
    $db = \Moothold\Core\Database::getInstance();
    $threads = [];
    try {
        $rawThreads = $db->getThreads();
        foreach ($rawThreads as $t) {
            $userId = $t['user_id'] ?? null;
            if ($userId == $user->id) {
                $threads[] = $t;
            }
        }
    } catch (\Exception $e) {
        $threads = [];
    }

    include __DIR__ . '/app/Views/user_profile.page.php';
});

// GET /settings - User settings page
Router::any('/settings', function () {
    if (!\Moothold\Core\Auth\AuthManager::is_authenticated()) {
        header('Location: /login');
        exit;
    }

    $lang = moothold_lang();
    $viewSlots = [];
    $success = '';
    $error = '';

    $currentUserId = \Moothold\Core\Auth\AuthManager::get_current_user_id();
    $user = \Moothold\Core\Auth\User::findUserById($currentUserId);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = 'Invalid CSRF token.';
        } else {
            $newPassword = $_POST['new_password'] ?? '';
            $bio = trim($_POST['bio'] ?? '');
            $avatar = trim($_POST['avatar_url'] ?? '');

            if ($user) {
                $pwOk = true;
                if ($newPassword) {
                    if (!password_verify((string)($_POST['current_password'] ?? ''), (string)$user->password_hash)) { $error = 'Your current password is wrong.'; $pwOk = false; }
                    elseif (mb_strlen($newPassword) < 10) { $error = 'The new password must be at least 10 characters.'; $pwOk = false; }
                    else { $user->password_hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]); }
                }
                if (!$pwOk) { include __DIR__ . '/app/Views/user_settings.page.php'; return; }
                $user->bio = $bio;
                if ($avatar === '' || preg_match('#^/media/avatar-[0-9a-f]{8,32}\.[a-z]+$#', $avatar)) { $user->avatar_url = $avatar === '' ? $user->avatar_url : $avatar; }
                $user->save();
                $success = 'Settings saved successfully.';
            }
        }
    }

    include __DIR__ . '/app/Views/user_settings.page.php';
});

// GET /search - Search
Router::get('/search', function () {
    require_perm('view_forum');
    $lang = moothold_lang();
    $viewSlots = [];

    $q = trim($_GET['q'] ?? '');
    $threads = [];

    if ($q) {
        $db = \Moothold\Core\Database::getInstance();
        $allThreads = $db->getThreads();
        $qLower = mb_strtolower($q);

        foreach ($allThreads as $t) {
            $title = mb_strtolower($t['title'] ?? '');
            $content = mb_strtolower($t['content'] ?? '');
            if (strpos($title, $qLower) !== false || strpos($content, $qLower) !== false) {
                $threads[] = $t;
            }
        }
    }

    include __DIR__ . '/app/Views/search.page.php';
});

// GET /notifications - Notifications page


// ─── Legal Pages ──────────────────────────────────────────────────────

// GET /legal/imprint
Router::get('/legal/imprint', function () {
    $lang = moothold_lang();
    $viewSlots = [];
    include __DIR__ . '/app/Views/legal_imprint.page.php';
});

// GET /legal/privacy
Router::get('/legal/privacy', function () {
    $lang = moothold_lang();
    $viewSlots = [];
    include __DIR__ . '/app/Views/legal_privacy.page.php';
});

// GET /legal/rules
Router::get('/legal/rules', function () {
    $lang = moothold_lang();
    $viewSlots = [];
    include __DIR__ . '/app/Views/legal_rules.page.php';
});

// ─── Admin Pages ──────────────────────────────────────────────────────

// GET /admin - Admin dashboard (A11): onboarding checklist, stats, health checks
Router::any('/admin', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();

    // Redirect to setup wizard if not completed
    $configFile = __DIR__ . '/storage/config/forum_config.json';
    $config = file_exists($configFile) ? (json_decode(file_get_contents($configFile), true) ?: []) : [];
    if (empty($config['setup_complete'])) {
        redirect('/admin/setup');
        exit;
    }

    $lang = moothold_lang();
    $viewSlots = [];
    $success = '';
    $error = '';

    $db = \Moothold\Core\Database::getInstance();
    $memberCount = 0;
    $threadCount = 0;
    $postCount = 0;
    try {
        $users = $db->select('users');
        $memberCount = count($users);
    } catch (\Exception $e) { $users = []; }
    try {
        $threads = $db->select('threads');
        $threadCount = count($threads);
    } catch (\Exception $e) { $threads = []; }
    try {
        $posts = $db->select('posts');
        $postCount = count($posts);
    } catch (\Exception $e) { $posts = []; }

    $configFile = __DIR__ . '/storage/app.config.json';
    $config = file_exists($configFile) ? (json_decode(file_get_contents($configFile), true) ?: []) : [];

    $onboarding = [
        'logo' => !empty($config['logo_light']) || !empty($config['logo_dark']),
        'categories' => $threadCount > 0,
        'legal' => !empty($config['legal_imprint']) || !empty($config['legal_privacy']) || !empty($config['legal_rules']),
        'mail' => !empty($config['smtp_host']),
        'members' => $memberCount > 1,
    ];

    $health = [
        'php' => phpversion(),
        'disk' => function () { $s = disk_free_space('/'); return $s !== false ? round($s / 1024 / 1024 / 1024, 1) . ' GB free' : 'unknown'; },
        'cron' => file_exists(__DIR__ . '/storage/cron_tasks.json') ? 'configured' : 'none',
        'mail_queue' => function () use ($db) { try { return count($db->select('mail_queue')) . ' queued'; } catch (\Exception $e) { return 'n/a'; } },
    ];

    require_once __DIR__ . '/app/Core/DashStats.php';
    $series = [
        'Members' => \Moothold\Core\DashStats::perDay($users, 'created_at', 30),
        'Threads' => \Moothold\Core\DashStats::perDay($threads, 'created_at', 30),
        'Posts' => \Moothold\Core\DashStats::perDay($posts, 'created_at', 30),
    ];
    $active7 = \Moothold\Core\DashStats::activeUsers($users, 7);
    $active30 = \Moothold\Core\DashStats::activeUsers($users, 30);
    $version = is_file(__DIR__ . '/VERSION') ? trim((string)file_get_contents(__DIR__ . '/VERSION')) : 'dev';
    include __DIR__ . '/app/Views/admin_dashboard.page.php';
});

// GET /admin/categories - Admin categories page
Router::any('/admin/categories', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();

    $lang = moothold_lang();
    $viewSlots = [];
    $success = '';

    $db = \Moothold\Core\Database::getInstance();
    $categories = [];
    try {
        $categories = $db->select('categories');
    } catch (\Exception $e) {
        $categories = [];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = 'Invalid CSRF token.';
        } else {
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $color = trim($_POST['color'] ?? '#1F6F5C');

            if (!$name) { $error = 'Please enter a category name.'; }
            if ($name) {
                try {
                    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name)), '-');
                    if ($slug === '') $slug = 'category-' . substr(bin2hex(random_bytes(3)), 0, 6);
                    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) $color = '#1F6F5C';
                    $db->insert('categories', [
                        'name' => $name,
                        'slug' => $slug,
                        'description' => $description,
                        'color' => $color,
                    ]);
                    $success = 'Category created successfully.';
                    // Reload categories
                    $categories = $db->select('categories');
                } catch (\Exception $e) {
                    $error = 'Failed to create category: ' . $e->getMessage();
                }
            }
        }
    }

    include __DIR__ . '/app/Views/admin_categories.page.php';
});

// GET|POST /admin/appearance - theme customizer (A1): accent colours, radius, density, tagline, footer, custom CSS
Router::any('/admin/appearance', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();
    require_once __DIR__ . '/app/Core/Appearance.php';
    $lang = moothold_lang(); $viewSlots = []; $success = $_SESSION['flash']['success'] ?? ''; $error = $_SESSION['flash']['error'] ?? ''; unset($_SESSION['flash']);
    $configFile = __DIR__ . '/storage/app.config.json';
    $config = file_exists($configFile) ? (json_decode(file_get_contents($configFile), true) ?: []) : [];
    $cur = array_merge(\Moothold\Core\Appearance::defaults(), (array)($config['appearance'] ?? []));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = 'Invalid CSRF token.';
        } elseif (!empty($_POST['reset'])) {
            unset($config['appearance']); $cur = \Moothold\Core\Appearance::defaults();
            file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT), LOCK_EX);
            $success = 'Appearance reset to the defaults.';
        } else {
            [$new, $errs] = \Moothold\Core\Appearance::sanitize($_POST, $cur);
            if ($errs) { $error = implode(' ', $errs); $cur = array_merge($cur, array_intersect_key($_POST, $cur)); }
            else {
                $config['appearance'] = $new; $cur = $new;
                file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT), LOCK_EX);
                $success = 'Appearance published.';
            }
        }
    }
    include __DIR__ . '/app/Views/admin_appearance.page.php';
});

// GET|POST /admin/invites - invite links (single/multi use, expiry)
Router::any('/admin/invites', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();
    require_once __DIR__ . '/app/Core/Safety.php';
    $lang = moothold_lang(); $viewSlots = []; $success = ''; $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) { http_response_code(403); $error = 'Invalid CSRF token.'; }
        elseif (($_POST['do'] ?? '') === 'revoke') { \Moothold\Core\Safety::revokeInvite((string)($_POST['code'] ?? '')); $success = 'Invite revoked.'; }
        else {
            $uses = max(0, min(10000, (int)($_POST['max_uses'] ?? 1)));
            $days = max(0, min(365, (int)($_POST['days'] ?? 0)));
            \Moothold\Core\Safety::createInvite($uses, $days, (string)($_POST['note'] ?? ''));
            $success = 'Invite created.';
        }
    }
    $invites = array_reverse(\Moothold\Core\Safety::invites());
    include __DIR__ . '/app/Views/admin_invites.page.php';
});

// GET|POST /admin/email - Admin email templates page
Router::any('/admin/email', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();
    require_once __DIR__ . '/app/Core/MailTemplates.php';
    $lang = moothold_lang(); $viewSlots = []; $success = ''; $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = 'Invalid CSRF token.';
        } else {
            foreach (['reset', 'verify', 'notification'] as $name) {
                if (isset($_POST['save_' . $name])) {
                    $subj = trim((string)($_POST['subject_' . $name] ?? ''));
                    $body = trim((string)($_POST['body_' . $name] ?? ''));
                    if ($subj && $body) {
                        \Moothold\Core\MailTemplates::set($name, $subj, $body);
                        $success = 'Email templates saved.';
                    }
                } elseif (isset($_POST['reset_' . $name])) {
                    \Moothold\Core\MailTemplates::reset($name);
                    $success = 'Template reset to default.';
                }
            }
        }
    }
    $templates = \Moothold\Core\MailTemplates::all();
    include __DIR__ . '/app/Views/admin_email.page.php';
});

// GET|POST /admin/jobs - background job queue (email etc.)
Router::any('/admin/jobs', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();
    foreach (['JobQueue', 'Worker', 'Mailer'] as $c) { require_once __DIR__ . '/app/Core/' . $c . '.php'; }
    $lang = moothold_lang(); $viewSlots = []; $success = ''; $error = '';
    $queue = new \Moothold\Core\JobQueue(__DIR__);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) { http_response_code(403); $error = 'Invalid CSRF token.'; }
        else {
            $do = (string)($_POST['do'] ?? '');
            if ($do === 'run') { $success = \Moothold\Core\Mailer::drain(20) . ' mail job(s) processed.'; }
            elseif ($do === 'cleanup') { $success = $queue->cleanup(86400) . ' old job(s) removed.'; }
            elseif ($do === 'test') {
                $me = \Moothold\Core\Auth\AuthManager::get_current_user();
                $id = $me ? \Moothold\Core\Mailer::queue((string)$me->email, 'Moothold test email', "This is a test email from your forum.\n") : '';
                if ($id === '') { $error = 'Your account has no valid email address.'; } else { \Moothold\Core\Mailer::drain(1); $success = 'Test email queued and processed.'; }
            }
        }
    }
    $stats = $queue->getStats();
    $jobs = array_slice(array_reverse($queue->listJobs()), 0, 50);
    include __DIR__ . '/app/Views/admin_jobs.page.php';
});

// GET|POST /admin/legal - edit imprint / privacy / rules
Router::any('/admin/legal', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();
    $lang = []; $viewSlots = []; $success = '';
    $configFile = __DIR__ . '/storage/app.config.json';
    $config = file_exists($configFile) ? (json_decode(file_get_contents($configFile), true) ?: []) : [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            http_response_code(403); $error = 'Invalid CSRF token.';
        } else {
            foreach (['legal_imprint', 'legal_privacy', 'legal_rules'] as $k) {
                $config[$k] = mb_substr(trim((string)($_POST[$k] ?? '')), 0, 50000);
            }
            file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
            $success = 'Legal pages saved.';
        }
    }
    include __DIR__ . '/app/Views/admin_legal.page.php';
});

// POST /admin/categories/delete/{id} - delete a category (threads are moved to "no category")
Router::post('/admin/categories/delete/{id}', function ($params) {
    \Moothold\Core\Auth\AuthManager::require_admin();
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) { http_response_code(403); echo 'Invalid CSRF token.'; exit; }
    $db = \Moothold\Core\Database::getInstance();
    $id = (int)($params['id'] ?? 0);
    $db->update('threads', ['category_id' => null], ['category_id' => $id]);
    $db->deleteWhere('categories', ['id' => $id]);
    header('Location: /admin/categories');
    exit;
});

// GET|POST /admin/categories/edit/{id} - edit a category
Router::any('/admin/categories/edit/{id}', function ($params) {
    \Moothold\Core\Auth\AuthManager::require_admin();
    $lang = []; $viewSlots = []; $success = '';
    $db = \Moothold\Core\Database::getInstance();
    $id = (int)($params['id'] ?? 0);
    $rows = $db->select('categories', [], ['id' => $id]);
    if (empty($rows)) { http_response_code(404); include __DIR__ . '/app/Views/404.page.php'; exit; }
    $cat = $rows[0];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = 'Invalid CSRF token.';
        } else {
            $name = trim((string)($_POST['name'] ?? ''));
            $color = trim((string)($_POST['color'] ?? ''));
            $icon = trim((string)($_POST['icon'] ?? ''));
            if ($name === '') { $error = 'Please enter a category name.'; }
            else {
                $db->update('categories', [
                    'name' => $name,
                    'description' => trim((string)($_POST['description'] ?? '')),
                    'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : ($cat['color'] ?? '#1F6F5C'),
                    'icon' => $icon !== '' ? $icon : ($cat['icon'] ?? 'folder'),
                ], ['id' => $id]);
                $success = 'Category saved.';
                $cat = $db->select('categories', [], ['id' => $id])[0];
            }
        }
    }
    include __DIR__ . '/app/Views/admin_category_edit.page.php';
});

// GET /admin/users - Admin users page
Router::get('/admin/users', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();

    $lang = moothold_lang();
    $viewSlots = [];

    $users = \Moothold\Core\Auth\User::all();

    include __DIR__ . '/app/Views/admin_users.page.php';
});

// POST /admin/users/action/{id} - suspend / unsuspend / ban / unban / role / delete
Router::post('/admin/users/action/{id}', function ($params) {
    \Moothold\Core\Auth\AuthManager::require_admin();
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) { http_response_code(403); echo 'Invalid CSRF token.'; exit; }
    $id = (int)($params['id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');
    $u = \Moothold\Core\Auth\User::findUserById($id);
    $me = \Moothold\Core\Auth\AuthManager::get_current_user();
    $msg = 'error=1';
    if ($u && $u->role !== 'admin' && (!$me || (int)$me->id !== $id)) {
        if (in_array($action, ['suspend', 'ban'], true)) { $u->status = $action === 'ban' ? 'banned' : 'suspended'; $u->remember_token = null; $u->save(); require_once __DIR__ . '/app/Core/Suspension.php'; $days = (int)($_POST['days'] ?? 0); \Moothold\Core\Suspension::set($id, mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 300), ($action === 'suspend' && $days > 0) ? time() + min($days, 3650) * 86400 : null); $msg = 'ok=' . $action; }
        elseif (in_array($action, ['unsuspend', 'unban', 'approve'], true)) { $u->status = 'active'; $u->save(); require_once __DIR__ . '/app/Core/Suspension.php'; \Moothold\Core\Suspension::clear($id); $msg = 'ok=' . $action; }
        elseif ($action === 'role' && in_array($_POST['role'] ?? '', ['member', 'moderator'], true)) { $u->role = $_POST['role']; $u->save(); $msg = 'ok=role'; }
        elseif ($action === 'delete') { $u->delete(); $msg = 'ok=delete'; }
    }
    header('Location: /admin/users?' . $msg);
    exit;
});

// GET /admin/users.csv - CSV export
Router::get('/admin/users.csv', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="users.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id', 'username', 'email', 'role', 'status', 'created_at']);
    foreach (\Moothold\Core\Auth\User::all() as $u) {
        $cell = fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v;
        fputcsv($out, [$u->id, $cell($u->username), $cell($u->email), $u->role, $u->status, $u->created_at]);
    }
    exit;
});

require_once __DIR__ . '/app/admin_groups_routes.php';
require_once __DIR__ . '/app/admin_ext_settings_routes.php';
require_once __DIR__ . '/app/admin_assistant_routes.php';
require_once __DIR__ . '/app/admin_permissions_routes.php';
require_once __DIR__ . '/app/admin_nav_routes.php';
require_once __DIR__ . '/app/upload_routes.php';
require_once __DIR__ . '/app/notification_routes.php';
require_once __DIR__ . '/app/post_edit_routes.php';
require_once __DIR__ . '/app/draft_routes.php';
require_once __DIR__ . '/app/poll_routes.php';
require_once __DIR__ . '/app/welcome_routes.php';
require_once __DIR__ . '/app/ext_assets_routes.php';
require_once __DIR__ . '/app/admin_theme_io_routes.php';
require_once __DIR__ . '/app/admin_user_edit_routes.php';
require_once __DIR__ . '/app/admin_reports_routes.php';
require_once __DIR__ . '/app/admin_approvals_routes.php';
require_once __DIR__ . '/app/post_report_routes.php';

// GET /media/{file} - serve uploaded branding images (whitelisted names only)
Router::get('/media/{file}', function ($params) {
    $fn = basename((string)($params['file'] ?? ''));
    $path = __DIR__ . '/storage/uploads/' . $fn;
    $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'ico' => 'image/x-icon'];
    $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
    if (!preg_match('/^[a-z_]+-[0-9a-f]{8,32}\.[a-z]+$/', $fn) || !isset($types[$ext]) || !is_file($path)) { http_response_code(404); echo 'Not found'; exit; }
    header('Content-Type: ' . $types[$ext]);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    readfile($path);
    exit;
});

// GET /admin/settings - Admin settings page
Router::any('/admin/settings', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();

    $lang = moothold_lang();
    $viewSlots = [];
    $success = '';

    // Load current config
    $configFile = __DIR__ . '/storage/app.config.json';
    $config = [];
    if (file_exists($configFile)) {
        $config = json_decode(file_get_contents($configFile), true) ?: [];
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
            $error = 'Invalid CSRF token.';
        } else {
            $str = function ($k, $def = '') use (&$config) { return trim((string)($_POST[$k] ?? $config[$k] ?? $def)); };
            $int = function ($k, $def, $min = 0) use (&$config) { return max($min, (int)($_POST[$k] ?? $config[$k] ?? $def)); };
            $name = trim((string)($_POST['forum_name'] ?? ''));
            if ($name !== '') { $config['forum_name'] = $name; $config['site_name'] = $name; }
            $config['maintenance_mode'] = isset($_POST['maintenance_mode']);
            $lc = $str('language', 'en');
            $config['language'] = in_array($lc, ['en', 'de'], true) ? $lc : 'en';
            $config['max_threads_per_page'] = $int('max_threads_per_page', 20, 1);
            $mode = $str('registration_mode', 'public');
            $config['registration_mode'] = in_array($mode, ['public', 'approval', 'invite', 'closed'], true) ? $mode : 'public';
            $config['require_activation'] = isset($_POST['require_activation']);
            $config['signup_question'] = mb_substr($str('signup_question'), 0, 200);
            $config['signup_answer'] = mb_substr($str('signup_answer'), 0, 100);
            $config['word_filter'] = mb_substr(trim((string)($_POST['word_filter'] ?? $config['word_filter'] ?? '')), 0, 5000);
            $config['new_user_link_limit'] = $int('new_user_link_limit', 0);
            $config['first_post_approval'] = $int('first_post_approval', 0);
            $config['captcha_enabled'] = (($_POST['captcha_enabled'] ?? 'no') === 'yes') ? 'yes' : 'no';
            $th = $str('theme', 'system');
            $config['theme'] = in_array($th, ['light', 'dark', 'system'], true) ? $th : 'system';
            $config['max_posts_per_day'] = $int('max_posts_per_day', 0);
            $config['min_time_between_posts'] = $int('min_time_between_posts', 0);
            $config['enable_post_editing'] = isset($_POST['enable_post_editing']);
            $config['edit_time_limit'] = $int('edit_time_limit', 60);
            $su = rtrim($str('site_url'), '/');
            $config['site_url'] = preg_match('#^https?://[A-Za-z0-9.\-:\[\]]+(/[^\s]*)?$#', $su) ? $su : '';
            $config['smtp_host'] = $str('smtp_host');
            $config['smtp_port'] = $int('smtp_port', 587);
            $config['smtp_username'] = $str('smtp_username');
            if (($_POST['smtp_password'] ?? '') !== '') { $config['smtp_password'] = (string)$_POST['smtp_password']; }
            $fe = $str('from_email');
            $config['from_email'] = ($fe === '' || filter_var($fe, FILTER_VALIDATE_EMAIL)) ? $fe : ($config['from_email'] ?? '');
            $config['session_lifetime'] = $int('session_lifetime', 43200, 1);
            $config['debug_mode'] = isset($_POST['debug_mode']);
            $config['cache_ttl'] = $int('cache_ttl', 300);

            // Image uploads (logo light/dark, favicon): png/jpg/gif/webp/ico only, verified, stored outside the web root
            $uploadDir = __DIR__ . '/storage/uploads';
            foreach (['logo_light', 'logo_dark', 'favicon'] as $field) {
                if (!empty($_POST['remove_' . $field])) { $config[$field] = ''; }
                $f = $_FILES[$field] ?? null;
                if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) { $error = 'Upload failed (max 2 MB): ' . $field; continue; }
                $info = @getimagesize($f['tmp_name']);
                $ext = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'][$info['mime'] ?? ''] ?? null;
                if (!$ext) { $error = 'Unsupported image type for ' . $field . ' (png, jpg, gif, webp, ico).'; continue; }
                if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true);
                $fn = $field . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
                if (move_uploaded_file($f['tmp_name'], $uploadDir . '/' . $fn)) { $config[$field] = $fn; }
                else { $error = 'Could not store ' . $field; }
            }
            file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
            if (empty($error)) $success = 'Settings saved successfully.';
        }
    }

    include __DIR__ . '/app/Views/admin_settings.page.php';
});

// GET /admin/threads - Admin threads management
Router::get('/admin/threads', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();

    $lang = moothold_lang();
    $viewSlots = [];

    $db = \Moothold\Core\Database::getInstance();
    $threads = [];
    try {
        $threads = $db->getThreads();
    } catch (\Exception $e) {
        $threads = [];
    }
    $categories = [];
    try {
        $categories = $db->select('categories');
    } catch (\Throwable $e) {
        $categories = [];
    }

    include __DIR__ . '/app/Views/admin_threads.page.php';
});

// GET /admin/logs - Admin logs page
Router::get('/admin/logs', function () {
    \Moothold\Core\Auth\AuthManager::require_admin();

    $lang = moothold_lang();
    $viewSlots = [];

    $logs = [];
    $logFile = __DIR__ . '/storage/logs/app.log';
    if (is_readable($logFile)) {
        foreach (array_slice(file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -200) as $line) {
            $logs[] = ['timestamp' => '', 'level' => 'info', 'channel' => 'app', 'message' => $line, 'context' => ''];
        }
        $logs = array_reverse($logs);
    }

    include __DIR__ . '/app/Views/admin_logs.page.php';
});

require_once __DIR__ . '/app/admin_backups_routes.php';
require_once __DIR__ . '/app/admin_updates_routes.php';
require_once __DIR__ . '/app/admin_setup_routes.php';

// GET /c/{id} - Category threads
Router::get('/c/{id}', function ($params) {
    require_perm('view_forum');
    $lang = moothold_lang();
    $viewSlots = [];

    $categoryId = (int)($params['id'] ?? 0);
    $db = \Moothold\Core\Database::getInstance();

    // Get category
    $category = null;
    try {
        $cats = $db->select('categories', [], ['id' => $categoryId]);
        if (empty($cats)) {
            foreach ($db->select('categories') as $__c) { if (($__c['slug'] ?? null) === (string)($params['id'] ?? '')) { $cats = [$__c]; break; } }
        }
        if (!empty($cats)) { $category = $cats[0]; $categoryId = (int)$category['id']; }
    } catch (\Exception $e) {}

    if (!$category) {
        http_response_code(404);
        include __DIR__ . '/app/Views/404.page.php';
        exit;
    }

    // Get threads in this category
    $threads = [];
    try {
        $rawThreads = $db->getThreads();
        foreach ($rawThreads as $t) {
            if (($t['category_id'] ?? 0) == $categoryId) {
                $author = '';
                $userId = $t['user_id'] ?? null;
                if ($userId) {
                    $user = \Moothold\Core\Auth\User::findUserById((int)$userId);
                    if ($user) $author = $user->username;
                }
                if (!$author) { $author = $t['author_name'] ?? ($t['author'] ?? 'Unknown'); }

                $createdAt = $t['created_at'] ?? date('Y-m-d H:i:s');
                $timeDiff = strtotime($createdAt);
                if ($timeDiff) {
                    $diff = time() - $timeDiff;
                    if ($diff < 60) $relative = 'Just now';
                    elseif ($diff < 3600) $relative = floor($diff / 60) . 'm ago';
                    elseif ($diff < 86400) $relative = floor($diff / 3600) . 'h ago';
                    else $relative = floor($diff / 86400) . 'd ago';
                } else { $relative = 'Just now'; }

                $lastActivityAt = $t['updated_at'] ?? $createdAt;
                $lastDiff = time() - strtotime($lastActivityAt);
                if ($lastDiff < 60) $lastRelative = 'Just now';
                elseif ($lastDiff < 3600) $lastRelative = floor($lastDiff / 60) . 'm ago';
                elseif ($lastDiff < 86400) $lastRelative = floor($lastDiff / 3600) . 'h ago';
                else $lastRelative = floor($lastDiff / 86400) . 'd ago';

                $threads[] = [
                    'id' => $t['id'] ?? 0,
                    'title' => $t['title'] ?? '',
                    'author' => $author,
                    'category' => $category['name'] ?? '',
                    'category_color' => $category['color'] ?? '',
                    'relative_time' => $relative,
                    'last_activity' => $lastRelative,
                    'created_at' => $createdAt,
                    'reply_count' => $t['reply_count'] ?? 0,
                    'views' => $t['views'] ?? 0,
                    'pinned' => (bool)($t['is_sticky'] ?? $t['pinned'] ?? false),
                    'locked' => (bool)($t['is_locked'] ?? false),
                ];
            }
        }
    } catch (\Exception $e) { $threads = []; }

    // Load all categories for sidebar
    $categories = [];
    try { $categories = $db->select('categories'); } catch (\Exception $e) { $categories = []; }

    include __DIR__ . '/app/Views/category_threads.page.php';
});

// ─── API ──────────────────────────────────────────────────────────────



// ─── Install Wizard Routes ────────────────────────────────────────

// Unified wizard handler — serves /install and /setup paths
$wizardHandler = function () {
    require_once __DIR__ . '/app/Core/helpers.php';

    // Session is started by helpers.php; do not call session_start() again
    // as it generates notices in PHP built-in server and may interfere with redirects

    $basePath = __DIR__ . '/';
    $lockFile = $basePath . '/storage/installed.lock';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $isSetup = (strpos($uri, '/setup') === 0);

    // If already installed, return 404 for /install routes, but allow /setup routes
    if (file_exists($lockFile)) {
        if (!$isSetup) {
            http_response_code(404);
            $views = __DIR__ . '/app/Views/404.page.php';
            if (file_exists($views)) {
                include $views;
            } else {
                echo '<!DOCTYPE html><html><head><title>404</title></head><body><h1>404 Not Found</h1><p>Installation is complete.</p></body></html>';
            }
            exit;
        }
        // For /setup routes after install, continue to setup wizard
    }

    // Include and run the wizard
    require_once __DIR__ . '/app/Install/Wizard.php';
    $wizard = new \Moothold\Install\Wizard($basePath);
    $result = $wizard->handle();



    // If wizard returned 'done', redirect to home (for legacy)
    if ($result === 'done') {
        header('Location: /');
        exit;
    }

    // No 'done_setup' redirect needed - wizard now renders completion page with link
    // Setup wizard for /admin/setup after installation
    if ($isSetup && file_exists($lockFile)) {
        // Only serve setup wizard for /admin/setup path
        $path = parse_url($uri, PHP_URL_PATH) ?? '';
        if ($path === '/admin/setup' || strpos($path, '/admin/setup/') === 0) {
            // Handle admin setup wizard POST and render
            $setupHandler = function () {
                require_once __DIR__ . '/app/Core/helpers.php';
                require_once __DIR__ . '/app/Core/Auth/AuthManager.php';

                // Ensure admin is logged in
                $user = \Moothold\Core\Auth\AuthManager::get_current_user();
                if (!$user || $user->role !== 'admin') {
                    http_response_code(403);
                    echo 'Admin access required';
                    exit;
                }

                $basePath = __DIR__ . '/';
                $lockFile = $basePath . '/storage/installed.lock';

                // Initialize setup wizard session
                if (!isset($_SESSION['setup_wizard'])) {
                    $_SESSION['setup_wizard'] = [
                        'step'           => 1,
                        'flavor'         => 'bare',
                        'site_name'      => '',
                        'base_url'       => '',
                        'language'       => 'en',
                        'timezone'       => 'UTC',
                        'mail_transport' => 'none',
                        'theme'          => 'system',
                        'accent_color'   => '#2563eb',
                        'create_default_categories' => true,
                        'require_activation' => false,
                        'captcha_enabled' => 'no',
                        'privacy_policy' => '',
                        'terms_of_service' => '',
                    ];
                }

                $wizard = &$_SESSION['setup_wizard'];
                $currentStep = (int)($wizard['step'] ?? 1);
                $totalSteps = 7;

                // CSRF validation
                function validateCsrf(): bool {
                    $token = $_POST['csrf_token'] ?? '';
                    if (!$token) return false;
                    $key = 'moothold_csrf_token';
                    $expected = $_SESSION[$key] ?? '';
                    if (!$expected) return false;
                    return hash_equals($expected, $token);
                }

                // Handle POST
                if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                    if (!validateCsrf()) {
                        http_response_code(419);
                        // Re-render with error - include the view which will show flash error
                        $_SESSION['flash']['error'] = 'CSRF token missing or invalid.';
                    } else {
                        $stepSubmitted = (int)($_POST['step'] ?? 0);

                        // Only process if the submitted step matches current step
                        if ($stepSubmitted === $currentStep) {
                            switch ($currentStep) {
                                case 1:
                                    // Flavor step
                                    $wizard['flavor'] = $_POST['flavor'] ?? 'bare';
                                    // Install flavor's default extensions immediately
                                    $wizard['extensions'] = getFlavorDefaultExtensions($wizard['flavor']);
                                    installExtensions($wizard['extensions'], $basePath);
                                    $wizard['step'] = 2;
                                    break;
                                case 2:
                                    // Extensions step
                                    $wizard['extensions'] = $_POST['extensions'] ?? [];
                                    $wizard['step'] = 3;
                                    break;
                                case 3:
                                    // Look step
                                    $wizard['theme'] = $_POST['theme'] ?? 'system';
                                    $wizard['accent_color'] = $_POST['accent_color'] ?? '#2563eb';
                                    $wizard['step'] = 4;
                                    break;
                                case 4:
                                    // Structure step
                                    $wizard['create_default_categories'] = isset($_POST['create_default_categories']);
                                    $wizard['step'] = 5;
                                    break;
                                case 5:
                                    // Security step
                                    $wizard['require_activation'] = isset($_POST['require_activation']);
                                    $wizard['captcha_enabled'] = $_POST['captcha_enabled'] ?? 'no';
                                    $wizard['step'] = 6;
                                    break;
                                case 6:
                                    // Legal step
                                    $wizard['privacy_policy'] = $_POST['privacy_policy'] ?? '';
                                    $wizard['terms_of_service'] = $_POST['terms_of_service'] ?? '';
                                    $wizard['step'] = 7;
                                    break;
                                case 7:
                                    // Review & Apply step - apply all configuration
                                    if (applySetupWizard($wizard, $basePath, $user)) {
                                        $wizard['step'] = $totalSteps;
                                        $_SESSION['setup_complete'] = true;
                                        $_SESSION['flash']['success'] = 'Setup completed successfully!';
                                    } else {
                                        $_SESSION['flash']['error'] = 'Setup failed. Check server logs.';
                                    }
                                    break;
                            }
                            // Re-render the (possibly new) step
                        }
                    }
                }

                // GET or POST - render current step
                $viewPath = __DIR__ . '/app/Views/admin_setup.page.php';
                if (file_exists($viewPath)) {
                    include $viewPath;
                } else {
                    echo '<!DOCTYPE html><html><head><title>Setup Wizard</title></head><body><h1>Setup Wizard</h1><p>Template not found.</p></body></html>';
                }
            };

            $setupHandler();
            exit;
        }
        // Other /setup/* routes return 404 after install
        http_response_code(404);
        $views = __DIR__ . '/app/Views/404.page.php';
        if (file_exists($views)) {
            include $views;
        } else {
            echo '<!DOCTYPE html><html><head><title>404</title></head><body><h1>404 Not Found</h1><p>Installation is complete.</p></body></html>';
        }
        exit;
    }

    // ─── Admin Setup Wizard: Apply Configuration (Step 7) ──────────────────
    function applySetupWizard(array &$wizard, string $basePath, \Moothold\Core\Auth\User $user): bool {
        try {
            $dataDir = $basePath . '/storage/data';
            $configDir = $basePath . '/storage/config';
            $extDir = $basePath . '/extensions';

            // 1) Update forum config with wizard choices
            $configPath = $configDir . '/forum_config.json';
            $config = file_exists($configPath) ? json_decode(file_get_contents($configPath), true) : [];
            $config = array_merge($config, [
                'forum_name'        => $wizard['site_name'] ?: $config['forum_name'] ?? 'Moothold Forum',
                'site_name'         => $wizard['site_name'] ?: $config['site_name'] ?? 'Moothold Forum',
                'base_url'          => $wizard['base_url'] ?: $config['base_url'] ?? '',
                'language'          => $wizard['language'] ?? 'en',
                'timezone'          => $wizard['timezone'] ?? 'UTC',
                'mail_transport'    => $wizard['mail_transport'] ?? 'none',
                'theme'             => $wizard['theme'] ?? 'system',
                'accent_color'      => $wizard['accent_color'] ?? '#2563eb',
                'flavor'            => $wizard['flavor'] ?? 'bare',
                'require_activation'=> $wizard['require_activation'] ?? false,
                'captcha_enabled'   => $wizard['captcha_enabled'] ?? 'no',
                'privacy_policy'    => $wizard['privacy_policy'] ?? '',
                'terms_of_service'  => $wizard['terms_of_service'] ?? '',
            ]);
            file_put_contents($configPath, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
            // Also update app.config.json (legacy)
            file_put_contents($basePath . '/storage/app.config.json', json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

            // 2) Install selected extensions from registry
            $selectedExtensions = $wizard['extensions'] ?? [];
            if (!empty($selectedExtensions)) {
                require_once $basePath . '/app/Extension/Registry.php';
                $registry = new \Moothold\Extension\Registry($basePath);
                foreach ($selectedExtensions as $extId) {
                    $result = $registry->install($extId);
                    if (!$result['ok']) {
                        @file_put_contents('/tmp/setup_wizard.log', date('c') . " Failed to install $extId: " . $result['message'] . PHP_EOL, FILE_APPEND);
                        // Continue with other extensions
                    }
                }
            }

            // 3) Create default categories if requested
            if (!empty($wizard['create_default_categories'])) {
                $categoriesPath = $dataDir . '/categories.json';
                $categories = file_exists($categoriesPath) ? json_decode(file_get_contents($categoriesPath), true) : [];
                $existingNames = array_column($categories, 'name');
                $defaultCategories = [
                    ['name' => 'General', 'description' => 'General discussions', 'icon' => 'message-square', 'sort_order' => 1, 'is_locked' => false],
                    ['name' => 'Announcements', 'description' => 'Official announcements', 'icon' => 'megaphone', 'sort_order' => 2, 'is_locked' => true],
                ];
                foreach ($defaultCategories as $cat) {
                    if (!in_array($cat['name'], $existingNames)) {
                        $cat['id'] = $categories ? max(array_column($categories, 'id')) + 1 : 1;
                        $cat['created_at'] = date('Y-m-d H:i:s');
                        $categories[] = $cat;
                    }
                }
                file_put_contents($categoriesPath, json_encode($categories, JSON_PRETTY_PRINT) . "\n");
            }

            return true;
        } catch (\Throwable $e) {
            @file_put_contents('/tmp/setup_wizard.log', date('c') . ' Setup wizard error: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
            return false;
        }
    }

    // ─── Helper: Get default extensions for a flavor ──────────────────────
    function getFlavorDefaultExtensions(string $flavor): array {
        $defaults = [
            'bare' => [],
            'community' => ['moothold/reactions', 'moothold/mentions', 'moothold/polls', 'moothold/badges', 'moothold/trustlevels', 'moothold/tags', 'moothold/bookmarks', 'moothold/search', 'moothold/rss', 'moothold/link-preview', 'moothold/anti-spam', 'moothold/drafts'],
            'support' => ['moothold/solved', 'moothold/voting', 'moothold/tags', 'moothold/search', 'moothold/wiki', 'moothold/anti-spam'],
            'intranet' => ['moothold/oidc', 'moothold/2fa', 'moothold/groups', 'moothold/announcements', 'moothold/webhooks', 'moothold/api'],
        ];
        return $defaults[$flavor] ?? [];
    }

    // ─── Helper: Install extensions from registry ─────────────────────────
    function installExtensions(array $extIds, string $basePath): void {
        if (empty($extIds)) return;
        require_once $basePath . '/app/Extension/Registry.php';
        $registry = new \Moothold\Extension\Registry($basePath);
        foreach ($extIds as $extId) {
            $result = $registry->install($extId);
            if (!$result['ok']) {
                @file_put_contents('/tmp/setup_wizard.log', date('c') . " Failed to install $extId: " . $result['message'] . PHP_EOL, FILE_APPEND);
            }
        }
    }

};

// Register for all install and setup paths
Router::any('/install/', $wizardHandler);
Router::any('/install', $wizardHandler);
Router::any('/install/{any}', $wizardHandler);
Router::any('/setup/{any}', $wizardHandler);
