<?php
// Moderation reports page — GET /admin/reports
// Requires admin or moderator role.
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
require_once __DIR__ . '/../../app/Core/Moderation/ModerationQueue.php';
require_once __DIR__ . '/../../app/Core/Moderation/AuditLog.php';
use Moothold\Core\Auth\AuthManager;
use Moothold\Core\Moderation\ModerationQueue;
use Moothold\Core\Moderation\AuditLog;

AuthManager::require_admin(); // already ensures admin or moderator

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');

$success = '';
$error = '';

// Handle flash messages from redirect
if (!empty($_GET['ok'])) {
    $ok = $_GET['ok'];
    if ($ok === 'resolved') $success = 'Report resolved.';
    elseif ($ok === 'dismissed') $success = 'Report dismissed.';
    elseif ($ok === 'error') $error = 'An error occurred.';
}

// Determine filter from query string
$filter = isset($_GET['status']) ? $_GET['status'] : 'pending';
if (!in_array($filter, ['pending', 'resolved', 'dismissed'], true)) {
    $filter = 'pending';
}

// Get reports
$reports = ModerationQueue::listReports($filter);

$pageTitle = 'Moderation Reports';
$adminActive = 'reports';
$adminSubtitle = 'Review and manage user-submitted reports.';
require __DIR__ . '/_admin_top.php';
?>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- Filter tabs -->
<div class="admin-actions">
    <div class="filter-tabs">
        <a href="/admin/reports?status=pending" class="filter-tab<?= $filter === 'pending' ? ' active' : '' ?>">Pending</a>
        <a href="/admin/reports?status=resolved" class="filter-tab<?= $filter === 'resolved' ? ' active' : '' ?>">Resolved</a>
        <a href="/admin/reports?status=dismissed" class="filter-tab<?= $filter === 'dismissed' ? ' active' : '' ?>">Dismissed</a>
    </div>
</div>

<!-- Reports table / cards -->
<?php if (empty($reports)): ?>
    <div class="empty-state">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>
        </svg>
        <h3>No reports</h3>
        <p>No <?= $filter ?> reports at this time.</p>
    </div>
<?php else: ?>
    <div class="admin-table-wrapper reports-table-wrapper">
        <table class="admin-table reports-table" id="reportsTable">
            <thead>
                <tr>
                    <th>Reported By</th>
                    <th>Post / Thread</th>
                    <th>Reason</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reports as $r): ?>
                <?php
                $statusClass = match($r['status'] ?? '') {
                    'pending' => 'warning',
                    'resolved' => 'success',
                    'dismissed' => 'muted',
                    default => ''
                };
                $statusLabel = ucfirst(e($r['status'] ?? 'unknown'));
                ?>
                <tr data-report-id="<?= e($r['id'] ?? '') ?>">
                    <td class="small-text"><?= e($r['reporter_id'] ?? '?') ?></td>
                    <td>
                        <?php
                        $postId = $r['target_id'] ?? 0;
                        $threadId = $r['thread_id'] ?? 0;
                        $postExcerpt = isset($r['excerpt']) ? e($r['excerpt']) : '';
                        // Build link to the thread
                        $linkText = 'Post #' . ($postId ?: '?');
                        if ($threadId > 0) {
                            $linkHtml = '<a href="/thread/' . (int)$threadId . '">' . $linkText . '</a>';
                        } else {
                            $linkHtml = '<span class="text-muted">' . $linkText . '</span>';
                        }
                        echo $linkHtml;
                        ?>
                        <?php if ($postExcerpt): ?>
                            <div class="post-excerpt text-muted small-text"><?= $postExcerpt ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="report-reason"><?= e($r['reason'] ?? '') ?></td>
                    <td>
                        <span class="status-badge <?= $statusClass ?>"><?= $statusLabel ?></span>
                    </td>
                    <td class="small-text text-muted">
                        <?= isset($r['created_at']) ? date('M j, Y H:i', strtotime($r['created_at'])) : '—' ?>
                    </td>
                    <td class="actions-cell">
                        <?php if ($r['status'] === 'pending'): ?>
                        <div class="action-buttons">
                            <!-- Resolve -->
                            <form action="/admin/reports/<?= (int)($r['id'] ?? 0) ?>/resolve" method="POST" style="display:inline" class="resolve-form" data-report-id="<?= (int)($r['id'] ?? 0) ?>">
                                <?= csrf_field() ?>
                                <select name="action" class="action-select" style="display:none">
                                    <option value="">Resolve action</option>
                                    <option value="none">Resolve without action</option>
                                </select>
                                <button class="btn btn-primary btn-sm" type="submit">Resolve</button>
                            </form>
                            <!-- Dismiss -->
                            <form action="/admin/reports/<?= (int)($r['id'] ?? 0) ?>/dismiss" method="POST" style="display:inline">
                                <?= csrf_field() ?>
                                <button class="btn btn-outline btn-sm" type="submit">Dismiss</button>
                            </form>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<style>
/* Report-specific styles */
.filter-tabs {
    display: flex;
    gap: 4px;
}
.filter-tab {
    display: inline-block;
    padding: 6px 16px;
    border-radius: 6px 6px 0 0;
    background: var(--surface-2, #FBFAF7);
    color: var(--text-muted, #676C73);
    text-decoration: none;
    font-size: 14px;
    border: 1px solid var(--border, #E3DED4);
    border-bottom: none;
}
.filter-tab.active {
    background: var(--surface, #FFFFFF);
    color: var(--text, #1E2226);
    font-weight: 600;
}
.filter-tab:hover {
    background: var(--surface, #FFFFFF);
}
.report-reason {
    max-width: 200px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.post-excerpt {
    font-size: 12px;
    color: var(--text-muted, #676C73);
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 300px;
}
.action-buttons {
    display: flex;
    gap: 4px;
    align-items: center;
}
.btn-sm {
    padding: 4px 10px;
    font-size: 12px;
}
/* Mobile: stack report cards */
@media (max-width: 767px) {
    .reports-table-wrapper {
        display: none;
    }
    .reports-cards {
        display: block;
    }
    .report-card {
        background: var(--surface, #FFFFFF);
        border: 1px solid var(--border, #E3DED4);
        border-radius: 10px;
        padding: 16px;
        margin-bottom: 12px;
    }
    .report-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 8px;
    }
    .report-card-body {
        margin-bottom: 8px;
    }
    .report-card-footer {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
}
/* Show cards on mobile, hide table */
@media (max-width: 767px) {
    .reports-table-wrapper {
        display: none;
    }
}
</style>

<!-- Mobile card view (shown on small screens) -->
<?php if (!empty($reports)): ?>
<div class="reports-cards" style="display:none">
<?php foreach ($reports as $r): ?>
    <?php
    $statusClass = match($r['status'] ?? '') {
        'pending' => 'warning',
        'resolved' => 'success',
        'dismissed' => 'muted',
        default => ''
    };
    $statusLabel = ucfirst(e($r['status'] ?? 'unknown'));
    ?>
    <div class="report-card">
        <div class="report-card-header">
            <span class="status-badge <?= $statusClass ?>"><?= $statusLabel ?></span>
            <span class="small-text text-muted"><?= isset($r['created_at']) ? date('M j, Y', strtotime($r['created_at'])) : '—' ?></span>
        </div>
        <div class="report-card-body">
            <p><strong>By:</strong> <?= e($r['reporter_id'] ?? '?') ?></p>
            <p><strong>Post:</strong>
                <?php
                $postId = $r['target_id'] ?? 0;
                $threadId = $r['thread_id'] ?? 0;
                if ($threadId > 0) {
                    echo '<a href="/thread/' . (int)$threadId . '">Post #' . $postId . '</a>';
                } else {
                    echo 'Post #' . ($postId ?: '?');
                }
                ?>
            </p>
            <p><strong>Reason:</strong> <?= e($r['reason'] ?? '') ?></p>
        </div>
        <?php if ($r['status'] === 'pending'): ?>
        <div class="report-card-footer">
            <form action="/admin/reports/<?= (int)($r['id'] ?? 0) ?>/resolve" method="POST" style="display:inline">
                <?= csrf_field() ?>
                <button class="btn btn-primary btn-sm" type="submit">Resolve</button>
            </form>
            <form action="/admin/reports/<?= (int)($r['id'] ?? 0) ?>/dismiss" method="POST" style="display:inline">
                <?= csrf_field() ?>
                <button class="btn btn-outline btn-sm" type="submit">Dismiss</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>

<script>
// Show cards on mobile
(function() {
    function checkMobile() {
        var cards = document.querySelector('.reports-cards');
        if (!cards) return;
        cards.style.display = window.innerWidth < 768 ? 'block' : 'none';
    }
    checkMobile();
    window.addEventListener('resize', checkMobile);
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/_admin_bottom.php'; ?>
