<?php $pageTitle='Permissions'; $adminActive='permissions'; $adminSubtitle='Set which permissions are granted to each group.'; require __DIR__.'/_admin_top.php'; ?>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- Permissions Table -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Permissions</h2>
            <p>Set which permissions are granted to each group.</p>
        </div>
    </div>

    <?php if (empty($groups)): ?>
        <p class="empty-state">No groups yet. Create one on the Groups page.</p>
    <?php else: ?>
        <form method="POST" action="/admin/permissions/save" style="display: block;">
            <?= csrf_field() ?>
            <div class="admin-table-wrapper" style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Permission</th>
                            <?php foreach ($groups as $group): ?>
                                <th><?= e($group['name']) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($perms as $key => $label): ?>
                            <tr>
                                <td><?= e($label) ?></td>
                                <?php foreach ($groups as $group): ?>
                                    <td>
                                        <input type="checkbox" name="perm[<?= e($group['id']) ?>][<?= e($key) ?>]" value="1" aria-label="<?= e($group['name']) ?> - <?= e($label) ?>" <?= !empty($granted[$group['id']][$key]) ? 'checked' : '' ?>>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="actions" style="margin-top: var(--space-4);">
                <button type="submit" class="btn btn-primary">Save permissions</button>
            </div>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__.'/_admin_bottom.php'; ?>