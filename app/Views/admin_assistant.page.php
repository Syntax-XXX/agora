<?php $pageTitle='Setup assistant'; $adminActive='extensions'; $adminSubtitle='Pick a flavor to add its extensions. Nothing is deleted or reset'; require __DIR__.'/_admin_top.php'; ?>
<section class="admin-section">
    <div class="admin-section-header">
        <div>
                        <p>Pick a flavor to add its extensions. Nothing is deleted or reset.</p>
        </div>
        <a href="/admin/extensions" class="btn">Back to extensions</a>
    </div>

<?php if (empty($flavors)): ?>
    <div class="empty-state">No flavors are installed locally yet. Install extensions one by one from the extensions page.</div>
<?php else: ?>
    <?php foreach ($flavors as $f): ?>
    <form method="POST" action="/admin/extensions/assistant">
        <?= csrf_field() ?>
        <input type="hidden" name="flavor" value="<?= e($f['id'] ?? '') ?>">
        <h3><?= e($f['name'] ?? $f['id']) ?></h3>
        <p><?= e($f['description'] ?? '') ?></p>
        <button type="submit" class="btn btn-primary">Apply flavor</button>
    </form>
    <?php endforeach; ?>
<?php endif; ?>
</section>
<?php require __DIR__.'/_admin_bottom.php'; ?>