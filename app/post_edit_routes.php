<?php
/** M15: edit own post (author, or staff) with kept history; GET /post/{id}/history. */
require_once __DIR__ . '/Core/Database.php';
require_once __DIR__ . '/Core/MarkdownRenderer.php';
require_once __DIR__ . '/Core/helpers.php';
require_once __DIR__ . '/Core/Auth/AuthManager.php';

use Moothold\Core\Database;
use Moothold\Core\MarkdownRenderer;
use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Router;

/** Loads the post and checks that the current user may edit it. Exits with 404/403/redirect otherwise. */
function moothold_editable_post(array $params): array
{
    $user = AuthManager::get_current_user();
    if (!$user) { header('Location: /login'); exit; }
    $rows = Database::getInstance()->select('posts', [], ['id' => (int)($params['id'] ?? 0)]);
    if (!$rows) { abort(404, 'Post not found.'); }
    $isStaff = in_array($user->role ?? '', ['admin', 'moderator'], true);
    $own = (string)$rows[0]['user_id'] === (string)$user->id && user_can('reply');
    if (!$own && !$isStaff) { abort(403, 'You cannot edit this post.'); }
    return [$rows[0], $user];
}

Router::get('/post/{id}/edit', function ($params) {
    [$post] = moothold_editable_post($params);
    $pageTitle = 'Edit post'; $lang = moothold_lang(); $viewSlots = []; $error = '';
    require __DIR__ . '/Views/post_edit.page.php';
});

Router::post('/post/{id}/edit', function ($params) {
    [$post, $user] = moothold_editable_post($params);
    if (!validate_csrf($_POST['csrf_token'] ?? '')) { http_response_code(403); echo 'Invalid CSRF token.'; exit; }
    $content = trim((string)($_POST['content'] ?? ''));
    $error = '';
    if ($content === '') { $error = 'Post cannot be empty.'; }
    elseif (mb_strlen($content) > 20000) { $error = 'Post is too long.'; }
    else { $error = moothold_post_safety_error($content, $user); }
    if ($error !== '') {
        http_response_code(422);
        $pageTitle = 'Edit post'; $lang = moothold_lang(); $viewSlots = [];
        $post['content'] = $content;
        require __DIR__ . '/Views/post_edit.page.php';
        exit;
    }
    if ($content !== (string)$post['content']) {
        $db = Database::getInstance();
        $db->insert('post_edits', ['post_id' => (int)$post['id'], 'content' => (string)$post['content'], 'editor_id' => $user->id, 'edited_at' => date('Y-m-d H:i:s')]);
        $db->update('posts', [
            'content' => $content,
            'body_html' => MarkdownRenderer::sanitize_post($content),
            'edited_at' => date('Y-m-d H:i:s'),
            'edit_count' => (int)($post['edit_count'] ?? 0) + 1,
        ], ['id' => (int)$post['id']]);
    }
    redirect('/t/' . (int)$post['thread_id']);
    exit;
});

Router::get('/post/{id}/history', function ($params) {
    require_perm('view_forum');
    $db = Database::getInstance();
    $rows = $db->select('posts', [], ['id' => (int)($params['id'] ?? 0)]);
    if (!$rows) { abort(404, 'Post not found.'); }
    $post = $rows[0];
    $edits = $db->select('post_edits', [], ['post_id' => (int)$post['id']]);
    usort($edits, fn($a, $b) => [$b['edited_at'] ?? '', $b['id'] ?? 0] <=> [$a['edited_at'] ?? '', $a['id'] ?? 0]);
    $pageTitle = 'Edit history'; $lang = moothold_lang(); $viewSlots = [];
    require __DIR__ . '/Views/post_history.page.php';
});
