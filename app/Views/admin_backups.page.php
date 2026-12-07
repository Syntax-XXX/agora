<?php $pageTitle='Backups'; $adminActive='backups'; $adminSubtitle='Create, download and restore backups.'; require __DIR__.'/_admin_top.php'; ?>

<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<?php require_once __DIR__.'/../Core/CronStatus.php'; if (\Moothold\Core\CronStatus::isStale()): ?><div class="alert alert-warning" role="alert"><strong>No background worker has run in the last 24 hours.</strong> Scheduled backups only run when cron is set up. Add this line to your crontab:<br><code><?= e(\Moothold\Core\CronStatus::cronLine()) ?></code></div><?php endif; ?>

<!-- Create Backup Form -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Create backup</h2>
            <p>Generate a new database backup.</p>
        </div>
    </div>
    <form method="POST" action="/admin/backups/create" style="display: flex; flex-wrap: wrap; gap: var(--space-3); align-items: end;">
        <?= csrf_field() ?>
        <div class="form-group" style="flex: 1; min-width: 160px;">
            <label for="label">Label</label>
            <input type="text" id="label" name="label" class="form-input" maxlength="40" pattern="[A-Za-z0-9_]*" placeholder="e.g. Monthly backup" style="width: 100%;">
        </div>
        <button type="submit" class="btn btn-primary">Create backup</button>
    </form>
</section>

<!-- Automatic Backups -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Automatic backups</h2>
            <p>Set up scheduled backups to run automatically.</p>
        </div>
    </div>
    <form method="POST" action="/admin/backups/schedule" style="display: flex; flex-wrap: wrap; gap: var(--space-3); align-items: end;">
        <?= csrf_field() ?>
        <div class="form-group" style="flex: 1; min-width: 160px;">
            <label for="schedule">Schedule</label>
            <select id="schedule" name="schedule" class="form-input" style="width: 100%;">
                <option value="off">Off</option>
                <option value="daily" <?= !empty($schedule) && $schedule === 'daily' ? 'selected' : '' ?>>Daily</option>
                <option value="weekly" <?= !empty($schedule) && $schedule === 'weekly' ? 'selected' : '' ?>>Weekly</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
</section>

<!-- Existing Backups Table -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Existing backups</h2>
            <p>Manage your saved backups.</p>
        </div>
    </div>
    <div class="admin-table-wrapper" style="overflow-x: auto;">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Date</th>
                    <th>Size</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($backups)): ?>
                    <tr>
                        <td colspan="4" class="empty-state">No backups yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($backups as $backup): ?>
                        <tr>
                            <td><?= e($backup['name']) ?></td>
                            <td><?= e($backup['date']) ?></td>
                            <td>
                                <?= e(number_format($backup['size'] / 1024, 1)) ?> KB
                            </td>
                            <td>
                                <form action="/admin/backups/download" method="POST" style="display: inline-flex; align-items: center; gap: var(--space-2);">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="name" value="<?= e($backup['name']) ?>">
                                    <button type="submit" class="btn btn-outline-secondary" title="Download backup">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" y1="3" x2="12" y2="15" /></svg>
                                        <span style="font-size: var(--text-xs);">Download</span>
                                    </button>
                                </form>
                                <form action="/admin/backups/restore" method="POST" style="display: inline-flex; align-items: center; gap: var(--space-2);">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="name" value="<?= e($backup['name']) ?>">
                                    <input type="text" name="confirm" required autocomplete="off" aria-label="Type the file name to confirm restore" class="form-input" placeholder="type the file name to confirm" style="width: 100%; font-size: var(--text-xs); padding: 0.25rem; margin: 0; border-radius: 0.25rem;" />
                                    <button type="submit" class="btn btn-danger" title="Restore backup">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M19 9l-7 7-7-7" /><path d="M12 14h6v-6h-6v6z" /></svg>
                                        <span style="font-size: var(--text-xs);">Restore</span>
                                    </button>
                                </form>
                                <form action="/admin/backups/delete" method="POST" style="display: inline-flex; align-items: center; gap: var(--space-2);" onsubmit="return confirm('Delete this backup? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="name" value="<?= e($backup['name']) ?>">
                                    <button type="submit" class="btn btn-outline-danger" title="Delete backup">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><polyline points="17 8 12 3 7 8" /><line x1="12" y1="3" x2="12" y2="15" /></svg>
                                        <span style="font-size: var(--text-xs);">Delete</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__.'/_admin_bottom.php'; ?>