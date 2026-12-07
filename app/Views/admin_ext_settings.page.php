<?php $pageTitle='Extension settings'; $adminActive='extensions'; $adminSubtitle='Settings for ' . $extId; require __DIR__.'/_admin_top.php'; ?>
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2><?= e($extId) ?></h2>
            <p>Saved values apply immediately.</p>
        </div>
        <a href="/admin/extensions" class="btn">Back to extensions</a>
    </div>
<?php if (empty($defs)): ?>
    <div class="empty-state">This extension has no settings.</div>
<?php else: ?>
    <form method="POST" action="/admin/extensions/settings" style="display:flex;flex-direction:column;gap:var(--space-3);max-width:520px;">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($extId) ?>">
<?php foreach ($defs as $d): $k = (string)$d['key']; $t = $d['type'] ?? 'text'; $v = $values[$k] ?? ($d['default'] ?? ''); ?>
        <div class="form-group">
<?php if ($t === 'bool' || $t === 'checkbox'): ?>
            <input type="hidden" name="s[<?= e($k) ?>]" value="0">
            <label><input type="checkbox" name="s[<?= e($k) ?>]" value="1" <?= (string)$v === '1' ? 'checked' : '' ?>> <?= e($d['label'] ?? $k) ?></label>
<?php else: ?>
            <label for="s_<?= e($k) ?>"><?= e($d['label'] ?? $k) ?></label>
            <input type="<?= $t === 'number' ? 'number' : 'text' ?>" id="s_<?= e($k) ?>" name="s[<?= e($k) ?>]" class="form-input" value="<?= e((string)$v) ?>">
<?php endif; ?>
        </div>
<?php endforeach; ?>
        <div><button type="submit" class="btn btn-primary">Save settings</button></div>
    </form>
<?php endif; ?>
</section>
<?php require __DIR__.'/_admin_bottom.php'; ?>
