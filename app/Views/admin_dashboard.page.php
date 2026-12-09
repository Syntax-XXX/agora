<?php
$pageTitle = 'Dashboard'; $adminActive = 'dashboard'; $adminSubtitle = 'Overview of your forum.';
require __DIR__ . '/_admin_top.php';
?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php
// Show extension install errors once (consume after showing)
$__installErrors = $_SESSION['install_errors'] ?? null;
$_SESSION['install_errors'] = null;
if (!empty($__installErrors)):
?>
<div class="alert alert-warning" role="alert">
  <strong>Extension install notes:</strong>
  <ul style="margin: 8px 0 0 0; padding-left: 20px;">
  <?php foreach ($__installErrors as $__err): ?>
    <li><?= e($__err) ?></li>
  <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>
<?php
// Show flash messages once (consume after showing)
$__flash = $_SESSION['flash'] ?? null;
$_SESSION['flash'] = null;
if (is_array($__flash)):
    if (isset($__flash['success'])):
?>
<div class="alert alert-success" role="status"><?= e($__flash['success']) ?></div>
<?php
    endif;
    if (isset($__flash['error'])):
?>
<div class="alert alert-error" role="alert"><?= e($__flash['error']) ?></div>
<?php
    endif;
endif;
?>
<section class="admin-settings-section card"><h3>Statistics</h3>
<p class="section-desc">Members: <?= (int)$memberCount ?> · Threads: <?= (int)$threadCount ?> · Posts: <?= (int)$postCount ?> · Active members: <?= (int)$active7 ?> (7 days), <?= (int)$active30 ?> (30 days)</p>
<div class="dash-trends">
<?php require_once __DIR__ . '/../Core/DashStats.php'; foreach ($series as $label => $vals): ?>
  <figure class="dash-trend"><figcaption><?= e($label) ?> <span>last 30 days: <?= (int)array_sum($vals) ?></span></figcaption><?= \Moothold\Core\DashStats::sparkline($vals) ?></figure>
<?php endforeach; ?>
</div></section>
<section class="admin-settings-section card"><h3>Setup checklist</h3>
<ul class="section-desc">
<li><?= $onboarding['logo'] ? '✓' : '○' ?> Logo — <a href="/admin/appearance">Configure logo</a></li>
<li><?= $onboarding['categories'] ? '✓' : '○' ?> Categories / first thread — <a href="/admin/categories">Create a category</a></li>
<li><?= $onboarding['legal'] ? '✓' : '○' ?> Legal pages — <a href="/admin/legal">Add imprint, privacy, rules</a></li>
<li><?= $onboarding['mail'] ? '✓' : '○' ?> Email (SMTP) — <a href="/admin/email">Configure SMTP</a></li>
<li><?= $onboarding['members'] ? '✓' : '○' ?> Invite members — <a href="/admin/invites">Send invites</a></li>
</ul></section>
<?php $__rc = @json_decode((string)@file_get_contents(__DIR__.'/../../storage/cache/registry-index.json'), true); $__cv = $__rc['index']['core']['version'] ?? ''; $__cur = trim((string)@file_get_contents(__DIR__.'/../../VERSION')); if ($__cv !== '' && version_compare($__cv, $__cur, '>')): ?><div class="alert alert-info" role="status"><strong>Moothold <?= e($__cv) ?> is available.</strong> <a href="/admin/updates">Review and update</a></div><?php endif; ?>
<?php require_once __DIR__.'/../Core/CronStatus.php'; if (\Moothold\Core\CronStatus::isStale()): ?><div class="alert alert-warning" role="alert"><strong>No background worker has run in the last 24 hours.</strong> Scheduled backups and mail need cron: <code><?= e(\Moothold\Core\CronStatus::cronLine()) ?></code></div><?php endif; ?>
<section class="admin-settings-section card"><h3>Health</h3>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Check</th><th>Status</th></tr></thead><tbody>
<tr><td>PHP</td><td><?= e((string)$health['php']) ?></td></tr>
<tr><td>Disk</td><td><?= e(is_callable($health['disk']) ? $health['disk']() : $health['disk']) ?></td></tr>
<tr><td>Cron</td><td><?= \Moothold\Core\CronStatus::isStale() ? 'not running' : 'last run '.e(date('Y-m-d H:i', \Moothold\Core\CronStatus::lastRun())) ?></td></tr>
<tr><td>Mail queue</td><td><?= e(is_callable($health['mail_queue']) ? $health['mail_queue']() : $health['mail_queue']) ?></td></tr>
<tr><td>Moothold version</td><td><?= e($version) ?></td></tr>
</tbody></table></div>
</section>
<?php require __DIR__ . '/_admin_bottom.php'; ?>
