<?php
// Admin moderation report routes (A6)
require_once __DIR__ . '/Core/Moderation/ModerationQueue.php';
require_once __DIR__ . '/Core/Moderation/AuditLog.php';
use Moothold\Core\Router;

// Staff check helper: admin or moderator required
function moothold_reports_staff_check(): void {
    $u = \Moothold\Core\Auth\AuthManager::get_current_user();
    if ($u === null || (!in_array($u->role ?? '', ['admin', 'moderator'], true) && !user_can('moderate_posts'))) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

// GET /admin/reports
Router::get('/admin/reports', function () {
    moothold_reports_staff_check();

    $filter = $_GET['status'] ?? 'pending';
    if (!in_array($filter, ['pending', 'resolved', 'dismissed'], true)) {
        $filter = 'pending';
    }

    $ok = $_GET['ok'] ?? '';
    $success = '';
    $error = '';
    if ($ok === 'resolved') {
        $success = 'Report resolved.';
    } elseif ($ok === 'dismissed') {
        $success = 'Report dismissed.';
    } elseif ($ok === 'error') {
        $error = 'Something went wrong.';
    }

    $reports = (new \Moothold\Core\Moderation\ModerationQueue())->listReports($filter);

    // Enrich each row
    $db = \Moothold\Core\Database::getInstance();
    $enriched = [];
    foreach ($reports as $r) {
        // Reporter name
        $reporterId = (int)($r['reporter_id'] ?? 0);
        $reporterUser = \Moothold\Core\Auth\User::findUserById($reporterId);
        $reporterName = $reporterUser ? ($reporterUser->username ?? '?') : '?';

        // Post data for thread_id and excerpt
        $postRow = $db->select('posts', [], ['id' => (int)($r['target_id'] ?? 0)])[0] ?? null;
        $threadId = $postRow ? ((int)($postRow['thread_id'] ?? 0)) : 0;
        $excerpt = '';
        if ($postRow && isset($postRow['content'])) {
            $excerpt = mb_substr(strip_tags($postRow['content']), 0, 120);
        }

        $enriched[] = array_merge($r, [
            'reporter_name' => $reporterName,
            'thread_id'     => $threadId,
            'excerpt'       => $excerpt,
        ]);
    }
    $reports = $enriched;

    $lang = moothold_lang();
    $viewSlots = [];
    include __DIR__ . '/Views/admin_reports.page.php';
});

// POST /admin/reports/{id}/resolve
Router::post('/admin/reports/{id}/resolve', function ($params) {
    moothold_reports_staff_check();

    // CSRF check
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $reportId = (int)$params['id'];

    // Load the report
    $rep = \Moothold\Core\Database::getInstance()->select('moderation_reports', [], ['id' => $reportId])[0] ?? null;
    if (!$rep || ($rep['status'] ?? '') !== 'pending') {
        redirect('/admin/reports?ok=error');
        exit;
    }

    $action = $_POST['action'] ?? 'none';

    // Only admins may delete_post
    $u = \Moothold\Core\Auth\AuthManager::get_current_user();

    // Perform the chosen action on the TARGET post
    if ($action === 'hide_post') {
        \Moothold\Core\Database::getInstance()->update('posts', ['content' => '[Hidden by a moderator]', 'body_html' => '<p><em>[Hidden by a moderator]</em></p>'], ['id' => (int)$rep['target_id']]);
    } elseif ($action === 'delete_post') {
        if (($u->role ?? '') !== 'admin') {
            redirect('/admin/reports?ok=error');
            exit;
        }
        \Moothold\Core\Database::getInstance()->deleteWhere('posts', ['id' => (int)$rep['target_id']]);
    }

    // Resolve the report
    (new \Moothold\Core\Moderation\ModerationQueue())->resolveReport($reportId, (int)$u->id);

    // Audit log
    \Moothold\Core\Moderation\AuditLog::log('resolve_report', $u->username, "Report #$reportId resolved (action: $action)");

    redirect('/admin/reports?ok=resolved');
    exit;
});

// POST /admin/reports/{id}/dismiss
Router::post('/admin/reports/{id}/dismiss', function ($params) {
    moothold_reports_staff_check();

    // CSRF check
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(403);
        echo 'Invalid CSRF token.';
        exit;
    }

    $reportId = (int)$params['id'];

    // Load the report
    $rep = \Moothold\Core\Database::getInstance()->select('moderation_reports', [], ['id' => $reportId])[0] ?? null;
    if (!$rep || ($rep['status'] ?? '') !== 'pending') {
        redirect('/admin/reports?ok=error');
        exit;
    }

    // Dismiss the report
    $u = \Moothold\Core\Auth\AuthManager::get_current_user();
    (new \Moothold\Core\Moderation\ModerationQueue())->dismissReport($reportId, (int)$u->id);

    // Audit log
    \Moothold\Core\Moderation\AuditLog::log('dismiss_report', $u->username, "Report #$reportId dismissed");

    redirect('/admin/reports?ok=dismissed');
    exit;
});
