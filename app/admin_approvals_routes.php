<?php
// Admin post approval routes (A6)
require_once __DIR__ . '/Core/PostApproval.php';
require_once __DIR__ . '/Core/Moderation/AuditLog.php';
use Moothold\Core\Router;

// Staff check helper: admin or moderator required
function moothold_approvals_staff_check(): void {
    $u = \Moothold\Core\Auth\AuthManager::get_current_user();
    if ($u === null || (!in_array($u->role ?? '', ['admin', 'moderator'], true) && !user_can('moderate_posts'))) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

// GET /admin/approvals
Router::get('/admin/approvals', function () {
    moothold_approvals_staff_check();

    $ok = $_GET['ok'] ?? '';
    $success = '';
    $error = '';
    if ($ok === 'approved') {
        $success = 'Post approved.';
    } elseif ($ok === 'rejected') {
        $success = 'Post rejected and removed.';
    } elseif ($ok === 'error') {
        $error = 'Something went wrong.';
    }

    $items = \Moothold\Core\PostApproval::pending();
    
    // Enrich each row with author, excerpt, and thread title
    $enriched = [];
    foreach ($items as $row) {
        // Author name
        $authorUser = \Moothold\Core\Auth\User::findUserById((int)$row['user_id']);
        $authorName = $authorUser ? ($authorUser->username ?? '?') : '?';

        // Excerpt from pending content (first 200 chars, stripped of HTML)
        $excerpt = mb_substr(strip_tags((string)$row['pending_content']), 0, 200);

        // Thread title from thread table
        $threadTitle = '';
        $threadRow = \Moothold\Core\Database::getInstance()->select('threads', [], ['id' => (int)$row['thread_id']])[0] ?? null;
        $threadTitle = $threadRow ? $threadRow['title'] ?? '' : '';

        $enriched[] = array_merge($row, [
            'author' => $authorName,
            'excerpt' => $excerpt,
            'thread_title' => $threadTitle
        ]);
    }

    $items = $enriched;
    $lang = moothold_lang();
    $viewSlots = [];
    include __DIR__ . '/Views/admin_approvals.page.php';
});

// POST /admin/approvals/{id}/approve
Router::post('/admin/approvals/{id}/approve', function ($params) {
    moothold_approvals_staff_check();

    // CSRF check
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $id = (int)$params['id'];

    // Approve the post
    if (!\Moothold\Core\PostApproval::approve($id)) {
        redirect('/admin/approvals?ok=error');
        exit;
    }

    // Audit log
    $u = \Moothold\Core\Auth\AuthManager::get_current_user();
    \Moothold\Core\Moderation\AuditLog::log('approve_post', $u->username, "Post #{$id} approved");

    redirect('/admin/approvals?ok=approved');
    exit;
});

// POST /admin/approvals/{id}/reject
Router::post('/admin/approvals/{id}/reject', function ($params) {
    moothold_approvals_staff_check();

    // CSRF check
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $id = (int)$params['id'];

    // Reject the post
    if (!\Moothold\Core\PostApproval::reject($id)) {
        redirect('/admin/approvals?ok=error');
        exit;
    }

    // Audit log
    $u = \Moothold\Core\Auth\AuthManager::get_current_user();
    \Moothold\Core\Moderation\AuditLog::log('reject_post', $u->username, "Post #{$id} rejected");

    redirect('/admin/approvals?ok=rejected');
    exit;
});