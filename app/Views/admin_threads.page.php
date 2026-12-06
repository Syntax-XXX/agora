<?php
/**
 * Moothold Forum — Admin Thread Management
 * 
 * Administrators-only panel for thread moderation:
 * - View, pin/unpin, lock/unlock, delete threads
 * - Search/filter by category, status, author
 * - Pagination
 */


require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Moothold\Core\Auth\AuthManager;

// Require admin access
AuthManager::require_admin();

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../..//app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';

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
?>
<?php $pageTitle='Threads'; $adminActive='threads'; $adminSubtitle='Moderate threads: pin, lock, delete'; require __DIR__.'/_admin_top.php'; ?>
<div class="admin-container">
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
<?php require __DIR__.'/_admin_bottom.php'; ?>
