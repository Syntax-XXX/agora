<?php $pageTitle='Settings'; $adminActive='settings'; $adminSubtitle='General forum settings'; require __DIR__.'/_admin_top.php'; ?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<form method="POST" action="/admin/settings" enctype="multipart/form-data" id="settingsForm" class="settings-form">
<?= csrf_field() ?>
<section class="admin-settings-section card"><h3>General</h3><p class="section-desc">Name and basic behaviour of your forum.</p>
<div class="setting-row"><div class="setting-label"><label>Forum name</label><small>Shown in the header and page titles.</small></div><div class="setting-control"><input type="text" id="forum_name" name="forum_name" value="<?= e((string)($config['forum_name'] ?? $config['site_name'] ?? '')) ?>" class="form-input" placeholder=""></div></div>
<div class="setting-row"><div class="setting-label"><label>Maintenance mode</label></div><div class="setting-control"><label class="switch-line"><input type="checkbox" id="maintenance_mode" name="maintenance_mode" <?= ($config['maintenance_mode'] ?? false) ? 'checked' : '' ?>> <span>Only admins can browse the forum</span></label></div></div>
<div class="setting-row"><div class="setting-label"><label>Threads per page</label></div><div class="setting-control"><input type="number" min="0" id="max_threads_per_page" name="max_threads_per_page" value="<?= (int)($config['max_threads_per_page'] ?? 20) ?>" class="form-input"></div></div>
</section>
<section class="admin-settings-section card"><h3>Appearance</h3><p class="section-desc">Logo, favicon and default theme. Images are stored on this server.</p>
<div class="setting-row"><div class="setting-label"><label>Default theme</label></div><div class="setting-control"><select id="theme" name="theme" class="form-select"><option value="system" <?= ($config['theme'] ?? 'system') === 'system' ? 'selected' : '' ?>>System</option><option value="light" <?= ($config['theme'] ?? 'system') === 'light' ? 'selected' : '' ?>>Light</option><option value="dark" <?= ($config['theme'] ?? 'system') === 'dark' ? 'selected' : '' ?>>Dark</option></select></div></div>
<div class="setting-row"><div class="setting-label"><label>Logo (light mode)</label><small>PNG, JPG, WebP; max 2 MB</small></div><div class="setting-control"><?php if (!empty($config['logo_light'])): ?><img class="setting-preview" src="/media/<?= e($config['logo_light']) ?>" alt=""><label class="switch-line"><input type="checkbox" name="remove_logo_light" value="1"> <span>Remove</span></label><?php endif; ?>
<input type="file" id="logo_light" name="logo_light" accept="image/png,image/jpeg,image/gif,image/webp,image/x-icon" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label>Logo (dark mode)</label><small>Used on dark backgrounds</small></div><div class="setting-control"><?php if (!empty($config['logo_dark'])): ?><img class="setting-preview" src="/media/<?= e($config['logo_dark']) ?>" alt=""><label class="switch-line"><input type="checkbox" name="remove_logo_dark" value="1"> <span>Remove</span></label><?php endif; ?>
<input type="file" id="logo_dark" name="logo_dark" accept="image/png,image/jpeg,image/gif,image/webp,image/x-icon" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label>Favicon</label><small>PNG or ICO, square</small></div><div class="setting-control"><?php if (!empty($config['favicon'])): ?><img class="setting-preview" src="/media/<?= e($config['favicon']) ?>" alt=""><label class="switch-line"><input type="checkbox" name="remove_favicon" value="1"> <span>Remove</span></label><?php endif; ?>
<input type="file" id="favicon" name="favicon" accept="image/png,image/jpeg,image/gif,image/webp,image/x-icon" class="form-input"></div></div>
</section>
<section class="admin-settings-section card"><h3>Registration</h3><p class="section-desc">Who can join.</p>
<div class="setting-row"><div class="setting-label"><label>Registration</label></div><div class="setting-control"><select id="registration_mode" name="registration_mode" class="form-select"><option value="public" <?= ($config['registration_mode'] ?? 'public') === 'public' ? 'selected' : '' ?>>Public</option><option value="invite" <?= ($config['registration_mode'] ?? 'public') === 'invite' ? 'selected' : '' ?>>Invite only</option><option value="closed" <?= ($config['registration_mode'] ?? 'public') === 'closed' ? 'selected' : '' ?>>Closed</option></select></div></div>
<div class="setting-row"><div class="setting-label"><label>Email activation</label></div><div class="setting-control"><label class="switch-line"><input type="checkbox" id="require_activation" name="require_activation" <?= ($config['require_activation'] ?? false) ? 'checked' : '' ?>> <span>Require email activation</span></label></div></div>
<div class="setting-row"><div class="setting-label"><label>CAPTCHA</label></div><div class="setting-control"><select id="captcha_enabled" name="captcha_enabled" class="form-select"><option value="no" <?= ($config['captcha_enabled'] ?? 'no') === 'no' ? 'selected' : '' ?>>Off</option><option value="yes" <?= ($config['captcha_enabled'] ?? 'no') === 'yes' ? 'selected' : '' ?>>On</option></select></div></div>
</section>
<section class="admin-settings-section card"><h3>Posting</h3><p class="section-desc">Rules for posts.</p>
<div class="setting-row"><div class="setting-label"><label>Max posts per day</label><small>0 = unlimited</small></div><div class="setting-control"><input type="number" min="0" id="max_posts_per_day" name="max_posts_per_day" value="<?= (int)($config['max_posts_per_day'] ?? 0) ?>" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label>Minutes between posts</label><small>0 = no limit</small></div><div class="setting-control"><input type="number" min="0" id="min_time_between_posts" name="min_time_between_posts" value="<?= (int)($config['min_time_between_posts'] ?? 0) ?>" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label>Editing</label></div><div class="setting-control"><label class="switch-line"><input type="checkbox" id="enable_post_editing" name="enable_post_editing" <?= ($config['enable_post_editing'] ?? true) ? 'checked' : '' ?>> <span>Allow members to edit posts</span></label></div></div>
<div class="setting-row"><div class="setting-label"><label>Edit time limit (minutes)</label></div><div class="setting-control"><input type="number" min="0" id="edit_time_limit" name="edit_time_limit" value="<?= (int)($config['edit_time_limit'] ?? 60) ?>" class="form-input"></div></div>
</section>
<section class="admin-settings-section card"><h3>Email</h3><p class="section-desc">SMTP for notifications and activation.</p>
<div class="setting-row"><div class="setting-label"><label>SMTP host</label></div><div class="setting-control"><input type="text" id="smtp_host" name="smtp_host" value="<?= e((string)($config['smtp_host'] ?? '')) ?>" class="form-input" placeholder=""></div></div>
<div class="setting-row"><div class="setting-label"><label>SMTP port</label></div><div class="setting-control"><input type="number" min="0" id="smtp_port" name="smtp_port" value="<?= (int)($config['smtp_port'] ?? 587) ?>" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label>SMTP username</label></div><div class="setting-control"><input type="text" id="smtp_username" name="smtp_username" value="<?= e((string)($config['smtp_username'] ?? '')) ?>" class="form-input" placeholder=""></div></div>
<div class="setting-row"><div class="setting-label"><label>SMTP password</label><small>Leave empty to keep the current password.</small></div><div class="setting-control"><input type="password" id="smtp_password" name="smtp_password" class="form-input" autocomplete="new-password" placeholder="unchanged"></div></div>
<div class="setting-row"><div class="setting-label"><label>From address</label></div><div class="setting-control"><input type="email" id="from_email" name="from_email" value="<?= e((string)($config['from_email'] ?? '')) ?>" class="form-input" placeholder=""></div></div>
</section>
<section class="admin-settings-section card"><h3>Advanced</h3><p class="section-desc">For experienced admins.</p>
<div class="setting-row"><div class="setting-label"><label>Session lifetime (minutes)</label></div><div class="setting-control"><input type="number" min="0" id="session_lifetime" name="session_lifetime" value="<?= (int)($config['session_lifetime'] ?? 43200) ?>" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label>Cache TTL (seconds)</label></div><div class="setting-control"><input type="number" min="0" id="cache_ttl" name="cache_ttl" value="<?= (int)($config['cache_ttl'] ?? 300) ?>" class="form-input"></div></div>
<div class="setting-row"><div class="setting-label"><label>Debug</label></div><div class="setting-control"><label class="switch-line"><input type="checkbox" id="debug_mode" name="debug_mode" <?= ($config['debug_mode'] ?? false) ? 'checked' : '' ?>> <span>Debug mode</span></label></div></div>
</section>
<div class="save-bar" id="saveBar" hidden><span>You have unsaved changes.</span><button type="submit" class="btn btn-primary">Save changes</button></div>
</form>
<script>
(function(){var f=document.getElementById('settingsForm'),b=document.getElementById('saveBar');
function show(){b.hidden=false;}f.addEventListener('input',show);f.addEventListener('change',show);})();
</script>
<?php require __DIR__.'/_admin_bottom.php'; ?>
