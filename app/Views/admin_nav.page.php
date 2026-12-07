<?php $pageTitle='Navigation'; $adminActive='navigation'; $adminSubtitle='Manage navigation menu items.'; require __DIR__.'/_admin_top.php'; ?>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- Navigation Form -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Navigation</h2>
            <p>Manage navigation menu items.</p>
        </div>
    </div>

    <form method="POST" action="/admin/navigation/save" style="display: block;">
        <?= csrf_field() ?>
        
        <div class="admin-table-wrapper" style="overflow-x: auto;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Label</th>
                        <th>URL</th>
                        <th>Order</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($links as $index => $link): ?>
                        <tr>
                            <td>
                                <input type="text" name="links[<?= e($index) ?>][label]" value="<?= e($link['label'] ?? '') ?>" class="form-input" placeholder="Enter label" aria-label="Label for row <?= e($index) ?>">
                            </td>
                            <td>
                                <input type="text" name="links[<?= e($index) ?>][url]" value="<?= e($link['url'] ?? '') ?>" class="form-input" placeholder="Enter URL" aria-label="URL for row <?= e($index) ?>">
                            </td>
                            <td>
                                <strong><?= e($index + 1) ?></strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <div class="actions" style="margin-top: var(--space-4);">
            <button type="submit" class="btn btn-primary">Save navigation</button>
        </div>
    </form>
</section>
<?php require __DIR__.'/_admin_bottom.php'; ?>