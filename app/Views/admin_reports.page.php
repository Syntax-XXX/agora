<?php
?>
<?php $pageTitle='Reports'; $adminActive='reports'; $adminSubtitle='Review and manage user-submitted reports'; require __DIR__.'/_admin_top.php'; ?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- Filter tabs -->
<div class="admin-actions">
    <div class="report-tabs">
        <a href="/admin/reports?status=pending" class="report-tab<?= $filter === 'pending' ? ' is-active' : '' ?>">Pending</a>
        <a href="/admin/reports?status=resolved" class="report-tab<?= $filter === 'resolved' ? ' is-active' : '' ?>">Resolved</a>
        <a href="/admin/reports?status=dismissed" class="report-tab<?= $filter === 'dismissed' ? ' is-active' : '' ?>">Dismissed</a>
    </div>
</div>

<!-- Reports Table -->
<?php if (empty($reports)): ?>
    <p class="empty-state">No <?= e($filter) ?> reports.</p>
<?php else: ?>
    <div class="admin-table-wrapper">
        <table class="admin-table reports-table">
            <thead>
                <tr>
                    <th>Reporter</th>
                    <th>Post</th>
                    <th>Reason</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reports as $r): ?>
                <tr>
                    <td data-label="Reporter"><?= e($r['reporter_name'] ?? 'Unknown') ?></td>
                    <td data-label="Post">
                        <?php $threadId = $r['thread_id'] ?? 0; $postId = $r['target_id'] ?? 0; ?>
                        <?php if ($threadId > 0): ?>
                            <a href="/t/<?= (int)$threadId ?>#post-<?= (int)$postId ?>">Post #<?= (int)$postId ?></a>
                        <?php else: ?>
                            Post #<?= (int)$postId ?>
                        <?php endif; ?>
                        <div class="report-excerpt"><?= e($r['excerpt'] ?? '') ?></div>
                    </td>
                    <td data-label="Reason"><?= e($r['reason'] ?? '') ?></td>
                    <td data-label="Date"><?= isset($r['created_at']) ? date('M j, Y', strtotime($r['created_at'])) : '—' ?></td>
                    <td data-label="Actions">
                        <?php if ($r['status'] === 'pending'): ?>
                            <form action="/admin/reports/<?= (int)$r['id'] ?>/resolve" method="POST">
                                <?= csrf_field() ?>
                                <select name="action">
                                    <option value="">Resolve only</option>
                                    <option value="hide_post">Resolve and hide post</option>
                                    <option value="delete_post">Resolve and delete post</option>
                                </select>
                                <button class="btn btn-primary btn-sm" type="submit">Resolve</button>
                            </form>
                            <form action="/admin/reports/<?= (int)$r['id'] ?>/dismiss" method="POST">
                                <?= csrf_field() ?>
                                <button class="btn btn-outline btn-sm" type="submit">Dismiss</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__.'/_admin_bottom.php'; ?>
