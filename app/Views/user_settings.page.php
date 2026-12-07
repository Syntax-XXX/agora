<?php $pageTitle = 'Settings'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="page-header"><h1>Settings</h1></div>
<div class="panel">
<?php if (!empty($success)): ?><div class="alert-inline ok" role="status"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert-inline err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="POST" action="/settings">
<?= csrf_field() ?>
<div class="form-group"><label class="form-label" for="bio">Bio</label><textarea class="form-textarea form-input" id="bio" name="bio" rows="3" placeholder="Tell us about yourself"><?= e((string)($user->bio ?? "")) ?></textarea></div>
<div class="form-group"><label class="form-label" for="current_password">Current password</label><input class="form-input" type="password" id="current_password" name="current_password" autocomplete="current-password"><p class="form-hint">Only needed when you set a new password.</p></div>
<div class="form-group"><label class="form-label" for="new_password">New password</label><input class="form-input" type="password" id="new_password" name="new_password" autocomplete="new-password"><p class="form-hint">Leave blank to keep your current password.</p></div>
<button type="submit" class="btn btn-primary">Save settings</button>
</form>

<!-- Avatar preview and upload form -->
<?php if (!empty($user->avatar_url)): ?>
<img class="avatar-preview" src="<?= e($user->avatar_url) ?>" alt="Your avatar" width="64" height="64">
<?php endif; ?>

<!-- Avatar upload form -->
<form method="POST" action="/settings/avatar" enctype="multipart/form-data" class="avatar-upload">
<?= csrf_field() ?>
<div class="form-group">
<label class="form-label" for="avatar">Upload avatar</label>
<input type="file" class="form-input" id="avatar" name="avatar" accept="image/png,image/jpeg,image/gif,image/webp" required>
</div>
<button type="submit" class="btn btn-primary">Upload avatar</button>
</form>

<!-- Remove avatar form -->
<?php if (!empty($user->avatar_url)): ?>
<form method="POST" action="/settings/avatar/remove" class="avatar-remove">
<?= csrf_field() ?>
<button type="submit" class="btn btn-secondary">Remove avatar</button>
</form>
<?php endif; ?>

<!-- Status message -->
<?php if (isset($_GET['avatar'])): ?><div class="alert" role="status">
<?php if (isset($_GET['avatar']) && $_GET['avatar'] === 'ok'): ?>
    Avatar updated.
<?php elseif (isset($_GET['avatar']) && $_GET['avatar'] === 'removed'): ?>
    Avatar removed.
<?php elseif (isset($_GET['avatar']) && $_GET['avatar'] === 'error'): ?>
    That file is not a valid image (png, jpg, gif, webp, max 2 MB).
<?php elseif (isset($_GET['avatar']) && $_GET['avatar'] === 'missing'): ?>
    Choose a file first.
<?php endif; ?>
</div><?php endif; ?>

<style>
.avatar-preview { border-radius: 50%; object-fit: cover; display: block; margin-bottom: var(--space-3, 12px); }
</style>
</div>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>