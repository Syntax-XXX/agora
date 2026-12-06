<?php
/**
 * Agora Forum — Admin Thread Management
 * 
 * Administrators-only panel for thread moderation:
 * - View, pin/unpin, lock/unlock, delete threads
 * - Search/filter by category, status, author
 * - Pagination
 */


require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Agora\Core\Auth\AuthManager;

// Require admin access
AuthManager::require_admin();

$lang = require __DIR__ . '/../..//app/Lang/en.php';
$theme = $_COOKIE['agora_theme'] ?? 'light';

// Handle actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$redirect = '';

switch ($action) {
    case 'pin_thread':
    case 'unpin_thread':
        $redirect = '/admin/threads';
        break;
    case 'lock_thread':
    case 'unlock_thread':
        $redirect = '/admin/threads';
        break;
    case 'delete_thread':
        $redirect = '/admin/threads';
        break;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Thread Management</title>
    <link rel="stylesheet" href="/assets/css/agora_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
    <script src="/assets/js/forum_interactions.js" defer></script>
</head>
<body class="admin-page">

    <!-- Admin sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <a href="/" class="logo">
                <span class="logo-text"><?= e($lang['forum_name'] ?? 'Agora') ?></span>
                <span class="logo-badge">Admin</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <a href="/admin" class="nav-link active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Dashboard
            </a>
            <a href="/admin/threads" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                Threads
            </a>
            <a href="/admin/users" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                Users
            </a>
            <a href="/admin/settings" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Users
            </a>
            <a href="/admin/settings" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Settings
            </a>
            <a href="/admin/extensions" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                Extensions
            </a>
            <a href="/admin/logs" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Logs
            </a>
            <div class="sidebar-divider"></div>
            <a href="/forum" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                View Forum
            </a>
            <form method="POST" action="/logout" class="logout-form">
                <button type="submit" name="action" value="logout" class="nav-link logout">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Logout
                </button>
            </form>
        </nav>
    </aside>

    <!-- Admin main -->
    <main class="admin-main">
        <div class="admin-container">
            <div class="admin-header">
                <h1>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Thread Management
                </h1>
            </div>

            <!-- Search/Filter Form -->
            <div class="admin-filter">
                <form method="GET" action="/admin/threads" class="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="category_filter" class="filter-label">Category</label>
                            <select name="category" id="category_filter" class="filter-select">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= e($cat['id']) ?>" <?= ($cat['id'] ?? '') == ($GET['category'] ?? '') ? 'selected' : '' ?>>
                                        <?= e($cat['name'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="status_filter" class="filter-label">Status</label>
                            <select name="status" id="status_filter" class="filter-select">
                                <option value="">All Statuses</option>
                                <option value="normal" <?= ($status ?? '') == 'normal' ? 'selected' : '' ?>>Normal</option>
                                <option value="pinned" <?= ($status ?? '') == 'pinned' ? 'selected' : '' ?>>Pinned</option>
                                <option value="locked" <?= ($status ?? '') == 'locked' ? 'selected' : '' ?>>Locked</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="author_filter" class="filter-label">Author</label>
                            <input type="text" name="author" id="author_filter" class="filter-input"
                                   placeholder="Username" value="<?= e($author ?? '') ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-secondary filter-btn">Filter</button>
                    <a href="/admin/threads" class="btn btn-link reset-link">Reset</a>
                </form>
            </div>

            <!-- Threads Table -->
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>Replies</th>
                            <th>Views</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($threads as $t): ?>
                        <tr>
                            <td><?= e($t['id'] ?? '') ?></td>
                            <td><a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a></td>
                            <td><?= e($t['author_name'] ?? 'Unknown') ?></td>
                            <td><?= e($t['category_name'] ?? '') ?></td>
                            <td><?= e($t['reply_count'] ?? 0) ?></td>
                            <td><?= e($t['views'] ?? 0) ?></td>
                            <td>
                                <?php
                                $status = $t['status'] ?? 'normal';
                                $status_class = match($status) {
                                    'pinned' => 'status-pinned',
                                    'locked' => 'status-locked',
                                    default => 'status-normal'
                                };
                                $status_text = match($status) {
                                    'pinned' => 'Pinned',
                                    'locked' => 'Locked',
                                    default => 'Normal'
                                };
                                ?>
                                <span class="status-badge <?= e($status_class) ?>"><?= e($status_text) ?></span>
                                </td>
                            <td><?= e($t['created_at'] ?? '') ?></td>
                            <td>
                                <div class="action-btns">
                                    <a href="/t/<?= e($t['id'] ?? '') ?>" class="action-btn view-btn"
                                       title="View Thread">👁️</a>
                                    <?php if ($status !== 'pinned'): ?>
                                        <a href="/admin/threads?action=pin_thread&id=<?= e($t['id']) ?>" class="action-btn pin-btn"
                                           title="Pin Thread">📌</a>
                                    <?php else: ?>
                                        <a href="/admin/threads?action=unpin_thread&id=<?= e($t['id']) ?>" class="action-btn unpin-btn"
                                           title="Unpin Thread">📌</a>
                                    <?php endif; ?>
                                    <?php if ($status !== 'locked'): ?>
                                        <a href="/admin/threads?action=lock_thread&id=<?= e($t['id']) ?>" class="action-btn lock-btn"
                                           title="Lock Thread">🔒</a>
                                    <?php else: ?>
                                        <a href="/admin/threads?action=unlock_thread&id=<?= e($t['id']) ?>" class="action-btn unlock-btn"
                                           title="Unlock Thread">🔓</a>
                                    <?php endif; ?>
                                    <a href="/admin/threads?action=delete_thread&id=<?= e($t['id']) ?>" class="action-btn delete-btn"
                                       title="Delete Thread" onclick="return confirm('Delete this thread?')">🗑️</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if (function_exists('pagination_links')): ?>
                <div class="pagination">
                    <?= pagination_links($total_pages, $current_page, '/admin/threads?' . http_build_query($_GET)) ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>