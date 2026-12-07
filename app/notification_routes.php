<?php
/** M15 notification centre: list, mark read, watch/mute a thread, per-type settings, unread count API. */
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';
require_once __DIR__ . '/Core/Notifier.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Notifier;
use Moothold\Core\Router;

/** Current user or redirect to /login. For POST also checks the CSRF token (403). */
function moothold_notif_user(bool $post = false)
{
    $user = AuthManager::get_current_user();
    if (!$user) { header('Location: /login'); exit; }
    if ($post && !validate_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo 'Invalid CSRF token.'; exit; }
    return $user;
}

Router::get('/notifications', function ($params = []) {
    $user = moothold_notif_user();
    $items = Notifier::recent((int)$user->id);
    $unread = Notifier::unreadCount((int)$user->id);
    $pageTitle = 'Notifications'; $lang = moothold_lang(); $viewSlots = [];
    require __DIR__ . '/Views/notifications.page.php';
});

Router::post('/notifications/read', function ($params = []) {
    $user = moothold_notif_user(true);
    if (isset($_POST['id']) && ctype_digit((string)$_POST['id'])) { Notifier::markRead((int)$user->id, (int)$_POST['id']); }
    else { Notifier::markAllRead((int)$user->id); }
    redirect('/notifications');
    exit;
});

Router::get('/api/notifications/count', function ($params = []) {
    header('Content-Type: application/json');
    $user = AuthManager::get_current_user();
    echo json_encode(['count' => $user ? Notifier::unreadCount((int)$user->id) : 0]);
    exit;
});

Router::post('/thread/{id}/watch', function ($params = []) {
    $user = moothold_notif_user(true);
    $tid = (int)($params['id'] ?? 0);
    if (!Notifier::setWatch((int)$user->id, $tid, (string)($_POST['state'] ?? ''))) { http_response_code(400); echo 'Invalid state.'; exit; }
    redirect('/t/' . $tid);
    exit;
});

Router::get('/settings/notifications', function ($params = []) {
    $user = moothold_notif_user();
    $prefs = Notifier::prefs((int)$user->id); $types = Notifier::TYPES; $saved = !empty($_GET['saved']);
    $pageTitle = 'Notification settings'; $lang = moothold_lang(); $viewSlots = [];
    require __DIR__ . '/Views/notification_settings.page.php';
});

Router::post('/settings/notifications', function ($params = []) {
    $user = moothold_notif_user(true);
    Notifier::setPrefs((int)$user->id, $_POST);
    redirect('/settings/notifications?saved=1');
    exit;
});
