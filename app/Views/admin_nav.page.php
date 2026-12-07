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
            <ul class="nav-editor" id="nav-editor">
                <?php if (!empty($links)): ?>
                    <?php foreach ($links as $index => $link): ?>
                        <li class="nav-row">
                            <input type="text" name="links[<?= e($index) ?>][label]" value="<?= e($link['label'] ?? '') ?>" class="form-input" placeholder="Enter label" aria-label="Label for row <?= e($index) ?>">
                            <input type="text" name="links[<?= e($index) ?>][url]" value="<?= e($link['url'] ?? '') ?>" class="form-input" placeholder="Enter URL" aria-label="URL for row <?= e($index) ?>">
                            <button type="button" data-act="up" class="btn btn-sm" aria-label="Move up" title="Move up">
                                ↑
                            </button>
                            <button type="button" data-act="down" class="btn btn-sm" aria-label="Move down" title="Move down">
                                ↓
                            </button>
                            <button type="button" data-act="remove" class="btn btn-sm" aria-label="Remove" title="Remove">
                                Remove
                            </button>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty-state" id="nav-empty">No custom links yet.</p>
                <?php endif; ?>
            </ul>

            <div class="actions" style="margin-top: var(--space-4);">
                <button type="button" id="nav-add" class="btn">Add item</button>
                <button type="submit" class="btn btn-primary">Save navigation</button>
            </div>
        </div>
    </form>
</section>
<?php require __DIR__.'/_admin_bottom.php'; ?>