<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
use Agora\Core\Auth\AuthManager;

AuthManager::require_admin();
$lang = require __DIR__ . '/../../app/Lang/en.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Users | Agora</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Admin Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-sidebar-brand">
                <a href="/" class="forum-logo" aria-label="Agora Forum">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 3v8l6 4L12 15l-6-4 6-4z"/></svg>
                    <span>Agora</span>
                </a>
            </div>
            <nav class="admin-nav" aria-label="Main navigation">
                <ul role="menu">
                    <li>
                        <a href="/admin/users" class="active"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                            Users
                        </a>
                    </li>
                    <li>
                        <a href="/admin/threads">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/></svg>
                            Thread Management
                        </a>
                    </li>
                    <li>
                        <a href="/admin/categories">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                            Categories
                        </a>
                    </li>
                    <li>
                        <a href="/admin/extensions">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                            Extensions
                        </a>
                    </li>
                    <li>
                        <a href="/admin/settings">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                            Settings
                        </a>
                    </li>
                    <li>
                        <a href="/admin/logs">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                            Logs
                        </a>
                    </li>
                    <li>
                        <a href="/admin/backups">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Backups
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Admin Content -->
        <main class="admin-content">
            <div class="admin-header">
                <h1>Users</h1>
                <p class="admin-header-help">Manage forum users and their roles</p>
            </div>

            <!-- Search and Actions -->
            <div class="admin-actions">
                <div class="search-wrapper">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.3-4.3"/><path d="M21 21l-4.3-4.3"/></svg>
                    <input type="text" id="userSearch" placeholder="Search users..."
                           class="search-input"
                           value="<?= e($search ?? '') ?>"
                           oninput="filterUsers(this.value)">
                </div>
                <button class="btn btn-primary" onclick="showAddUserForm()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Add User
                </button>
            </div>

            <!-- User Table -->
            <?php if (empty($users)): ?>
                <div class="empty-state">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 6h7l1-3H9l1 3z"/>
                    </svg>
                    <h3>No users yet</h3>
                    <p>Be the first to register, or add a user above.</p>
                    <button class="btn btn-primary" onclick="showAddUserForm()">Add First User</button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table>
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
                                    <span class="status-badge <?= $u->status === 'active' ? 'success' : ($u->status === 'banned' ? 'danger' : 'warning') ?>">
                                        <?= ucfirst(e($u->status)) ?>
                                    </span>
                                </td>
                                <td class="small-text"><?= e($u->posts_count ?? 0) ?></td>
                                <td class="small-text text-muted">
                                    <?= $u->created_at ? date('M j, Y', strtotime($u->created_at)) : '—' ?>
                                </td>
                                <td class="actions-cell">
                                    <div class="actions-btn-group">
                                        <button class="btn btn-icon" onclick="editUser(<?= e($u->id) ?>)" title="Edit user"
                                                aria-label="Edit user<?= e($u->id) ?>">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2 2 0 0 1 2 2.5v13.5a2 2 0 0 1-2 2.5h-13a2 2 0 0 1-2-2.5v-13.5a2 2 0 0 1 2-2.5h7z"/></svg>
                                        </button>
                                        <button class="btn btn-icon" onclick="toggleUserStatus(<?= e($u->id) ?>, '<?= e($u->status) ?>')" title="Ban/unban user"
                                                aria-label="Ban/unban user<?= e($u->id) ?>">
                                            <?php if ($u->status === 'banned'): ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><line x1="1" y1="1" x2="23" y2="23"/><line x1="23" y1="1" x2="1" y2="23"/></svg>
                                            <?php else: ?>
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/><path d="M14 2v4l6 6"/></svg>
                                            <?php endif; ?>
                                        </button>
                                        <button class="btn btn-icon danger" onclick="confirmDelete(<?= e($u->id) ?>)" title="Delete user"
                                                aria-label="Delete user<?= e($u->id) ?>">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M3 6h7l1-3H9l1 3z"/></svg>
                                        </button>
                                        <form action="/admin/users/delete/<?= e($u->id) ?>" method="POST" id="delete-user-<?= e($u->id) ?>" style="display:none;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="confirm" value="1">
                                        </form>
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

            <!-- Add User Form -->
            <div id="addUserForm" class="admin-form-overlay" style="display:none;">
                <div class="admin-form-container">
                    <h3>Add New User</h3>
                    <form action="/admin/users/create" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="create">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" required
                                   class="form-input"
                                   placeholder="Enter username">
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email"
                                   class="form-input"
                                   placeholder="Enter email">
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role" class="form-select">
                                <option value="user">User</option>
                                <option value="mod">Moderator</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status" class="form-select">
                                <option value="active">Active</option>
                                <option value="pending">Pending</option>
                                <option value="banned">Banned</option>
                            </select>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Create User</button>
                            <button type="button" class="btn btn-outline" onclick="hideAddUserForm()" aria-label="Cancel">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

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
        </main>
    </div>
</body>
</lint>
</html>