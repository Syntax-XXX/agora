<?php $pageTitle='User Groups'; $adminActive='groups'; $adminSubtitle='Organise members into groups with custom badges.'; require __DIR__.'/_admin_top.php'; ?>
<?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<!-- Create Group Form -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Create group</h2>
            <p>Add a new user group with a custom badge colour.</p>
        </div>
    </div>
    <form method="POST" action="/admin/groups/create" style="display: flex; flex-wrap: wrap; gap: var(--space-3); align-items: end;">
        <?= csrf_field() ?>
        <div class="form-group" style="flex: 1; min-width: 160px;">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" class="form-input" required maxlength="40" placeholder="e.g. Moderators" style="width: 100%;">
        </div>
        <div class="form-group" style="width: 100px; min-width: 80px;">
            <label for="colour">Colour</label>
            <input type="color" id="colour" name="colour" value="#1F6F5C" class="form-input" style="width: 100%; height: 40px; padding: 2px;">
        </div>
        <div class="form-group" style="flex: 0 0 140px;">
            <label for="badge">Badge</label>
            <input type="text" id="badge" name="badge" class="form-input" maxlength="12" placeholder="STAFF" style="width: 100%;">
        </div>
        <button type="submit" class="btn btn-primary">Create</button>
    </form>
</section>

<!-- Groups Table -->
<section class="admin-section">
    <div class="admin-section-header">
        <div>
            <h2>Groups</h2>
            <p>Manage groups and their members.</p>
        </div>
    </div>
    <?php if (empty($groups)): ?>
        <div class="empty-state" style="text-align: center; padding: var(--space-8); color: var(--text-muted);">
            <p>No groups yet. Create one above to get started.</p>
        </div>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 40px;">Colour</th>
                        <th>Name</th>
                        <th>Badge</th>
                        <th style="width: 80px;">Members</th>
                        <th style="width: 200px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groups as $group): ?>
                        <tr>
                            <td>
                                <span class="color-dot"
                                      style="width: 20px; height: 20px; background: <?= e($group['colour'] ?? '#1F6F5C') ?>; border: 2px solid var(--border); border-radius: var(--radius-sm); display: inline-block;"></span>
                            </td>
                            <td><?= e($group['name'] ?? '') ?></td>
                            <td style="font-size: var(--text-sm);">
                                <?php $gt = $group['badge_text'] ?? ''; ?>
                                <?php if ($gt !== ''): ?>
                                    <span style="display: inline-block; padding: 2px 8px; border-radius: var(--radius-control); background: <?= e($group['colour'] ?? '#1F6F5C') ?>22; color: <?= e($group['colour'] ?? '#1F6F5C') ?>; font-size: var(--text-xs); font-weight: var(--fw-semibold);"><?= e($gt) ?></span>
                                <?php else: ?>
                                    <span style="color: var(--text-muted); font-size: var(--text-xs);">—</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-family: var(--font-mono); font-size: var(--text-sm);"><?= e((string)$group['member_count']) ?></td>
                            <td>
                                <div style="display: flex; gap: var(--space-1); flex-wrap: wrap;">
                                    <!-- Add member form -->
                                    <form action="/admin/groups/<?= e($group['id']) ?>/members" method="POST" style="display: inline-flex; gap: var(--space-1); align-items: center;" onsubmit="return confirm('Add this user to the group?');">
                                        <?= csrf_field() ?>
                                        <input type="text" name="username" class="form-input" placeholder="Username" style="width: 100px; min-width: 70px; height: 32px; font-size: var(--text-sm); padding: 0 var(--space-2);" required>
                                        <button type="submit" class="admin-action-btn" title="Add member">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                        </button>
                                    </form>
                                    <!-- Delete group form -->
                                    <form action="/admin/groups/<?= e($group['id']) ?>/delete" method="POST" style="display: inline-flex; align-items: center;" onsubmit="return confirm('Delete group \'<?= e($group['name']) ?>\'? This cannot be undone.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="admin-action-btn danger" title="Delete group">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 6h7l1-3H9l1 3z"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <!-- Member list rows -->
                        <?php
                        $members = $group['member_details'] ?? [];
                        ?>
                        <?php foreach ($members as $member): ?>
                            <tr style="background: var(--surface-2);">
                                <td></td>
                                <td style="padding-left: var(--space-6);"><?= e($member['username'] ?? '') ?></td>
                                <td></td>
                                <td></td>
                                <td>
                                    <form action="/admin/groups/<?= e($group['id']) ?>/members/remove" method="POST" style="display: inline-flex; align-items: center;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="user_id" value="<?= e((string)$member['id']) ?>">
                                        <button type="submit" class="admin-action-btn" title="Remove member" style="color: var(--text-muted);" onsubmit="return confirm('Remove this member?');">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                                            <span style="font-size: var(--text-xs);">Remove</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__.'/_admin_bottom.php'; ?>
