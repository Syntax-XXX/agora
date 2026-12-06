<?php
$pageTitle = 'Jobs and email'; $adminActive = 'jobs'; $adminSubtitle = 'Background jobs (outgoing email, clean-up). They run after each request; you can also run them here or with bin/moothold jobs.';
require __DIR__ . '/_admin_top.php';
?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<section class="admin-settings-section card"><h3>Queue</h3>
<p class="section-desc">Queued: <?= (int)$stats['queued'] ?> · Running: <?= (int)$stats['running'] ?> · Completed: <?= (int)$stats['completed'] ?> · Failed: <?= (int)$stats['failed'] ?></p>
<form method="POST" action="/admin/jobs" style="display:flex;gap:var(--space-3,12px);flex-wrap:wrap"><?= csrf_field() ?>
<button class="btn btn-primary" name="do" value="run" type="submit">Run queued mail now</button>
<button class="btn btn-outline" name="do" value="test" type="submit">Send test email to me</button>
<button class="btn btn-outline" name="do" value="cleanup" type="submit">Remove jobs older than 1 day</button>
</form></section>
<section class="admin-settings-section card"><h3>Recent jobs</h3>
<?php if (!$jobs): ?><p class="section-desc">No jobs yet.</p><?php else: ?>
<div class="table-wrap"><table class="admin-table"><thead><tr><th>Type</th><th>Status</th><th>Attempts</th><th>Created</th><th>Detail</th></tr></thead><tbody>
<?php foreach ($jobs as $j): ?>
<tr><td><?= e($j['type'] ?? '') ?></td><td><?= e($j['status'] ?? '') ?></td><td><?= (int)($j['attempts'] ?? 0) ?>/<?= (int)($j['max_attempts'] ?? 0) ?></td>
<td><?= e(date('Y-m-d H:i', (int)($j['created_at'] ?? 0))) ?></td><td><?= e((string)($j['error'] ?? ($j['payload']['subject'] ?? ''))) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?></section>
<?php require __DIR__ . '/_admin_bottom.php'; ?>
