<?php $pageTitle='Legal pages'; $adminActive='legal'; $adminSubtitle='Imprint, privacy policy and forum rules'; require __DIR__.'/_admin_top.php'; ?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="POST" action="/admin/legal" class="settings-form">
<?= csrf_field() ?>
<?php foreach ([['legal_imprint','Imprint','/legal/imprint'],['legal_privacy','Privacy policy','/legal/privacy'],['legal_rules','Forum rules','/legal/rules']] as [$k,$label,$url]): ?>
<section class="admin-settings-section card">
  <h3><?= e($label) ?></h3>
  <p class="section-desc">Plain text; a blank line starts a new paragraph. Leave empty to show the built-in template. <a href="<?= e($url) ?>">View page</a></p>
  <textarea name="<?= e($k) ?>" rows="10" class="form-textarea" style="width:100%"><?= e((string)($config[$k] ?? '')) ?></textarea>
</section>
<?php endforeach; ?>
<div class="save-bar"><span>Texts are shown to all visitors.</span><button type="submit" class="btn btn-primary">Save legal pages</button></div>
</form>
<?php require __DIR__.'/_admin_bottom.php'; ?>
