<?php $pageTitle = 'Settings'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="page-header"><h1>Settings</h1></div>
<div class="panel">
<?php if (!empty($success)): ?><div class="alert-inline ok" role="status"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert-inline err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="POST" action="/settings">
<?= csrf_field() ?>
<div class="form-group"><label class="form-label" for="bio">Bio</label><textarea class="form-textarea form-input" id="bio" name="bio" rows="3" placeholder="Tell us about yourself"></textarea></div>
<div class="form-group"><label class="form-label" for="new_password">New password</label><input class="form-input" type="password" id="new_password" name="new_password" autocomplete="new-password"><p class="form-hint">Leave blank to keep your current password.</p></div>
<button type="submit" class="btn btn-primary">Save settings</button>
</form>
</div>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
