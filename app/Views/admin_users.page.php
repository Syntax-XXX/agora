<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
use Moothold\Core\Auth\AuthManager;

AuthManager::require_admin();
$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
?>
<?php $pageTitle='Users'; $adminActive='users'; $adminSubtitle='Manage forum users and their roles'; require __DIR__.'/_admin_top.php'; ?>
            <!-- Search and Actions -->
            <div class="admin-actions">
                <div class="search-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/><path d="M21 21l-4.3-4.3"/></svg>
                    <input type="text" id="userSearch" placeholder="Search users..."
                           class="search-input"
                           value="<?= e($search ?? '') ?>"
                           oninput="filterUsers(this.value)">
                </div>
                <a class="btn btn-outline" href="/admin/users.csv">Export CSV</a>
                
            </div>

            <!-- User Table -->
            <?php if (empty($users)): ?>
                <div class="empty-state">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 6h7l1-3H9l1 3z"/>
                    </svg>
                    <h3>No users yet</h3>
                    <p>Members appear here after they register.</p>
                    
                </div>
            <?php else: ?>
                <div class="admin-table-wrapper">
                    <table class="admin-table" id="userTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Posts</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="small-text"><?= e($u->id) ?></td>
                                <td>
                                    <div class="username-display">
                                        <?= e($u->username) ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($u->email): ?>
                                        <a href="mailto:<?= e($u->email) ?>" class="text-muted text-small"><?= e(substr($u->email, 0, 20) . (strlen($u->email) > 20 ? '...' : '')) ?></a>
                                    <?php else: ?>
                                        <span class="text-muted text-small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="role-badge <?= $u->role === 'admin' ? 'accent' : ($u->role === 'mod' ? 'highlight' : 'muted') ?>">
                                        <?= ucfirst(e($u->role)) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php $ust = $u->status === 'banned' ? 'banned' : ($u->status === 'suspended' ? 'suspended' : 'active'); ?>
                                    <span class="status-badge <?= $ust === 'active' ? 'success' : ($ust === 'banned' ? 'danger' : 'warning') ?>">
                                        <?= ucfirst(e($ust)) ?>
                                    </span>
                                </td>
                                <td class="small-text"><?= e($u->posts_count ?? 0) ?></td>
                                <td class="small-text text-muted">
                                    <?= $u->created_at ? date('M j, Y', strtotime($u->created_at)) : '—' ?>
                                </td>
                                <td class="actions-cell">
                                    <div class="actions-btn-group">
                                        <a class="btn btn-outline" href="/admin/users/<?= e($u->id) ?>/edit">Edit</a>
                                        <?php if ($u->role !== 'admin'): ?>
                                        <form action="/admin/users/action/<?= e($u->id) ?>" method="POST" style="display:inline">
                                            <?= csrf_field() ?>
                                            <?php if ($u->status === 'active'): ?>
                                                <input type="text" name="reason" placeholder="Reason" maxlength="300" class="form-input" aria-label="Suspension reason" style="width:9rem">
                                                <select name="days" class="form-input" aria-label="Suspension duration"><option value="1">1 day</option><option value="7">7 days</option><option value="30">30 days</option><option value="0">Indefinite</option></select>
                                                <button class="btn btn-outline" name="action" value="suspend" type="submit">Suspend</button>
                                                <button class="btn btn-outline danger" name="action" value="ban" type="submit" onclick="return confirm('Ban this user?')">Ban</button>
                                            <?php elseif ($u->status === 'pending'): ?>
                                                <button class="btn btn-primary" name="action" value="approve" type="submit">Approve</button>
                                            <?php else: ?>
                                                <button class="btn btn-outline" name="action" value="unsuspend" type="submit">Reactivate</button>
                                            <?php endif; ?>
                                            <button class="btn btn-outline danger" name="action" value="delete" type="submit" onclick="return confirm('Delete this user permanently?')">Delete</button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="admin-pagination">
                    <?= $pagination ?? '' ?>
                </div>
            <?php endif; ?>

            <script>
                // Search filter
                function filterUsers(query) {
                    const rows = document.querySelectorAll('#userTable tbody tr');
                    const lowerQuery = query.toLowerCase();
                    rows.forEach(row => {
                        const username = row.querySelector('.username-display').textContent.toLowerCase();
                        const email = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
                        if (username.includes(lowerQuery) || email.includes(lowerQuery)) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    });
                }

                // Show/hide add user form
                function showAddUserForm() {
                    document.getElementById('addUserForm').style.display = 'block';
                }

                function hideAddUserForm() {
                    document.getElementById('addUserForm').style.display = 'none';
                }

                // Toggle user status (ban/unban)
                function toggleUserStatus(userId, currentStatus) {
                    if (confirm(currentStatus === 'banned' ? 'Unban this user?' : 'Ban this user?')) {
                        window.location.href = '/admin/users/toggle-status/' + userId;
                    }
                }

                // Confirm delete
                function confirmDelete(userId) {
                    if (confirm('Are you sure you want to delete this user?')) {
                        document.getElementById('delete-user-' + userId).submit();
                    }
                }

                // Initialize search
                document.getElementById('userSearch')?.focus();
            </script>
<?php require __DIR__.'/_admin_bottom.php'; ?>
