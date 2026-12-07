<?php
require_once __DIR__ . '/Core/Moderation/ModerationQueue.php';
require_once __DIR__ . '/Core/Moderation/AuditLog.php';
use Moothold\Core\Router;

Router::post('/post/{id}/report', function ($params) {
    $u = \Moothold\Core\Auth\AuthManager::get_current_user();
    if ($u === null) {
        header('Location: /login');
        exit;
    }

    require_perm('report');
    if (!validate_csrf($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $postId = (int) $params['id'];
    $reason = trim($_POST['reason'] ?? '');

    if (mb_strlen($reason) < 3 || mb_strlen($reason) > 500) {
        $_SESSION['flash'] = ['error' => 'Please give a reason (3-500 characters).'];
        header('Location: /');
        exit;
    }

    $post = \Moothold\Core\Database::getInstance()->select('posts', [], ['id' => $postId])[0] ?? null;
    if (!$post) {
        http_response_code(404);
        echo 'Post not found.';
        exit;
    }

    $existing = \Moothold\Core\Database::getInstance()->select('moderation_reports', [], [
        'reporter_id' => (int) $u->id,
        'target_id'   => $postId,
        'status'      => 'pending',
    ]);
    if (!empty($existing)) {
        $_SESSION['flash'] = ['error' => 'You already reported this post.'];
        header('Location: /t/' . (int) $post['thread_id']);
        exit;
    }

    (new \Moothold\Core\Moderation\ModerationQueue())->reportPost((int) $u->id, $postId, $reason);
    $_SESSION['flash'] = ['success' => 'Thanks, the moderators will look at it.'];
    header('Location: /t/' . (int) $post['thread_id']);
    exit;
});
