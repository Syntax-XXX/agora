<?php
$pageTitle = 'Updates';
$adminActive = 'updates';
$adminSubtitle = 'Check for and apply updates to the application.';
require __DIR__ . '_admin_top.php';

if (!empty($success)):
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>
if (!empty($error)):
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<!-- Installed Version -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Installed version</h2>
        </div>
    </div>
    <p class="muted"><?= e($info['current'] ?? '') ?></p>
    <?php if (!empty($info['error'])): ?>
        <div class="alert alert-warning" role="alert">
            <strong>Could not check for updates: </strong><?= e($info['error']) ?>
        </div>
    <?php elseif (isset($info['has_update']) && $info['has_update']): ?>
        <section class="admin-section">
            <div class="admin-section-header">
                <div>
                    <h2>Update available</h2>
                </div>
            </div>
            <p><strong>Version:</strong> <?= e($info['version']) ?></p>
            <pre class="muted"><?= e($info['changelog']) ?></pre>
            <form method="POST" action="/admin/updates/apply" style="display: flex; flex-wrap: wrap; gap: var(--space-3); align-items: center; margin-top: var(--space-2);">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-primary">Update now</button>
                <p class="muted">A backup is created first.</p>
            </form>
        </section>
    <?php else: ?>
        <p class="muted">You are up to date.</p>
    <?php endif; ?>

    <!-- Rollback -->
    <section class="admin-section">
        <div class="admin-section-header">
            <div>
                <h2>Rollback</h2>
            </div>
        </div>
        <form method="POST" action="/admin/updates/rollback" style="display: flex; flex-wrap: wrap; gap: var(--space-3); align-items: center;">
            <?= csrf_field() ?>
            <input type="text" name="confirm" placeholder="type rollback" class="form-input" style="width: 100%; font-size: var(--text-xs); padding: 0.25rem; margin: 0; border-radius: 0.25rem;" />
            <button type="submit" class="btn <?= (file_exists('public/assets/css/rollback.css') ? 'btn-danger' : 'btn') ?>">
                Roll back to previous version
            </button>
        </form>
    </section>
</section>
<?php require __DIR__ . '_admin_bottom.php'; ?>
