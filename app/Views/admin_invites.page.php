<?php
$pageTitle = 'Invites'; $adminActive = 'invites'; $adminSubtitle = 'Invite links let people register when registration is set to "Invite only" in Settings.';
require __DIR__ . '/_admin_top.php';
$origin = (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https' : 'http') . '://' . preg_replace('/[^a-zA-Z0-9.:\-\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<section class="admin-settings-section card"><h3>New invite</h3>
<form method="POST" action="/admin/invites" class="settings-form">
<?= csrf_field() ?>
<div class="setting-row"><div class="setting-label"><label for="max_uses">Uses</label><small>0 = unlimited</small></div><div class="setting-control"><input type="number" min="0" id="max_uses" name="max_uses" value="1" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label for="days">Valid for (days)</label><small>0 = never expires</small></div><div class="setting-control"><input type="number" min="0" max="365" id="days" name="days" value="7" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label for="note">Note</label></div><div class="setting-control"><input type="text" id="note" name="note" maxlength="80" class="form-input"></div></div>
<button type="submit" class="btn btn-primary">Create invite</button>
</form></section>
<section class="admin-settings-section card"><h3>Active invites</h3>
<?php if (!$invites): ?><p class="section-desc">No invites yet.</p><?php else: ?>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Link</th><th>Uses</th><th>Expires</th><th>Note</th><th></th></tr></thead><tbody>
<?php foreach ($invites as $i): ?>
<tr><td><input type="text" readonly class="form-input" style="width:100%;min-width:260px" value="<?= e($origin . '/register?invite=' . $i['code']) ?>" aria-label="Invite link" onclick="this.select()"></td>
<td><?= (int)$i['uses'] ?> / <?= $i['max_uses'] ? (int)$i['max_uses'] : '∞' ?></td>
<td><?= $i['expires_at'] ? e($i['expires_at']) : 'never' ?></td><td><?= e($i['note']) ?></td>
<td><form method="POST" action="/admin/invites"><?= csrf_field() ?><input type="hidden" name="do" value="revoke"><input type="hidden" name="code" value="<?= e($i['code']) ?>"><button class="btn btn-outline danger" type="submit">Revoke</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?></section>
<?php require __DIR__ . '/_admin_bottom.php'; ?>
