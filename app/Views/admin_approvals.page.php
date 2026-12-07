<?php
$pageTitle='Approval queue';
$adminActive='approvals';
$adminSubtitle='Posts of new members waiting for approval';
require __DIR__.'/_admin_top.php';
?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- Approval Queue Table -->
<?php if (empty($items)): ?>
    <p class="empty-state">Nothing is waiting for approval.</p>
<?php else: ?>
    <div class="admin-table-wrapper">
        <table class="admin-table reports-table">
            <thead>
                <tr>
                    <th>Author</th>
                    <th>Thread</th>
                    <th>Content</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td data-label="Author"><?= e($item['author']) ?></td>
                    <td data-label="Thread">
                        <?php $threadId = $item['thread_id']; $threadTitle = $item['thread_title']; $isOp = $item['is_op']; ?>
                        <a href="/thread/<?= (int)$threadId ?>"><?= e($threadTitle) ?>
                        <?php if ($isOp): ?>
                            <span class="badge badge-new">(new thread)</span>
                        <?php endif; ?>
                        </a>
                    </td>
                    <td data-label="Content"><?= e($item['excerpt']) ?></td>
                    <td data-label="Date"><?= date('M j, Y', strtotime($item['created_at'])) ?></td>
                    <td data-label="Actions">
                        <form action="/admin/approvals/<?= (int)$item['id'] ?>/approve" method="POST">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary" type="submit">Approve</button>
                        </form>
                        <form action="/admin/approvals/<?= (int)$item['id'] ?>/reject" method="POST">
                            <?= csrf_field() ?>
                            <button class="btn btn-outline btn-danger" type="submit" onclick="return confirm('Reject and delete this post?')">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__.'/_admin_bottom.php'; ?>