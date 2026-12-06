<?php
/**
 * Agora Forum — Forum Home Page
 * 
 * Displays the main forum home page with thread lists, categories,
 * navigation, and latest threads sidebar.
 * 
 * Template: Renders into the base layout with view slots.
 */


require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Agora\Core\Auth\AuthManager;

// Load language
$langFile = __DIR__ . '/../../app/Lang/en.php';
$lang = [];
if (file_exists($langFile)) {
    $lang = require $langFile;
}

// Load config for forum name
$configFile = __DIR__ . '/../../storage/app.config.json';
$config = [];
if (file_exists($configFile)) {
    $config = json_decode(file_get_contents($configFile), true) ?: [];
}

// Get theme (light/dark/system)
$theme = $_COOKIE['agora_theme'] ?? 'light';
if ($theme === 'system') {
    $theme = 'light'; // fallback
}

// Get latest threads from GBDB
require_once __DIR__ . '/../../app/Core/Database.php';
$db = \Agora\Core\Database::getInstance();
$rawThreads = $db->getThreads();

// Build display-ready thread data
$threads = [];
foreach ($rawThreads as $t) {
    $author = '';
    $userId = $t['user_id'] ?? null;
    if ($userId) {
        $user = \Agora\Core\Auth\User::findUserById((int)$userId);
        if ($user) $author = $user->username;
    }
    if (!$author) {
        $author = $t['author_name'] ?? ($t['author'] ?? 'Unknown');
    }

    $categoryName = '';
    $categoryId = $t['category_id'] ?? null;
    if ($categoryId) {
        $cats = $db->select('categories', [], ['id' => $categoryId]);
        if (!empty($cats)) {
            $categoryName = $cats[0]['name'] ?? '';
        }
    }
    if (!$categoryName) {
        $categoryName = $t['category_name'] ?? ($t['category'] ?? '');
    }

    $createdAt = $t['created_at'] ?? date('Y-m-d H:i:s');
    $timeDiff = strtotime($createdAt);
    if ($timeDiff) {
        $diff = time() - $timeDiff;
        if ($diff < 60) $relative = 'Just now';
        elseif ($diff < 3600) $relative = floor($diff / 60) . 'm ago';
        elseif ($diff < 86400) $relative = floor($diff / 3600) . 'h ago';
        else $relative = floor($diff / 86400) . 'd ago';
    } else {
        $relative = 'Just now';
    }

    $threads[] = [
        'id' => $t['id'] ?? 0,
        'title' => $t['title'] ?? '',
        'author' => $author,
        'category' => $categoryName,
        'category_color' => $t['category_color'] ?? '',
        'relative_time' => $relative,
        'created_at' => $createdAt,
        'reply_count' => $t['reply_count'] ?? 0,
        'views' => $t['views'] ?? 0,
        'pinned' => (bool)($t['is_sticky'] ?? $t['pinned'] ?? false),
        'locked' => (bool)($t['is_locked'] ?? false),
    ];
}
$unreadCount = 0;
$totalPages = 1;
$currentPage = 1;

// Load categories
$categories = [];
try {
    $categories = $db->select('categories');
} catch (\Exception $e) {
    $categories = [];
}

?>
<!DOCTYPE html>
<html lang="de" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($config['forum_name'] ?? $config['site_name'] ?? $lang['forum_name'] ?? 'Agora') ?></title>
    <link rel="stylesheet" href="/assets/css/agora_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <script src="/assets/js/forum_interactions.js" defer></script>
    <meta name="color-scheme" content="light dark">
    <!-- View slot: head -->
    <?= $viewSlots['head'] ?? '' ?>
</head>
<body class="forum-page">

    <!-- Sticky header -->
    <header class="forum-header">
        <div class="forum-container header-inner">
            <a href="/" class="logo">
                <svg class="logo-icon" width="32" height="32" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="14" stroke="var(--primary)" stroke-width="2"/>
                    <circle cx="16" cy="16" r="6" fill="var(--primary)"/>
                    <line x1="16" y1="2" x2="16" y2="8" stroke="var(--primary)" stroke-width="2"/>
                    <line x1="16" y1="24" x2="16" y2="30" stroke="var(--primary)" stroke-width="2"/>
                    <line x1="2" y1="16" x2="8" y2="16" stroke="var(--primary)" stroke-width="2"/>
                    <line x1="24" y1="16" x2="30" y2="16" stroke="var(--primary)" stroke-width="2"/>
                </svg>
                <span class="logo-text"><?= e($config['forum_name'] ?? $config['site_name'] ?? $lang['forum_name'] ?? 'Agora') ?></span>
            </a>

            <form class="header-search" action="/search" method="get" role="search">
                <input type="text" name="q" placeholder="<?= e($lang['nav_search'] ?? 'Search') ?>" aria-label="<?= e($lang['nav_search'] ?? 'Search') ?>">
                <button type="submit" class="search-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </button>
            </form>

            <nav class="header-nav">
                <!-- View slot: nav.main -->
                <a href="/threads" class="nav-link"><?= e($lang['nav_threads'] ?? 'Threads') ?></a>
                <a href="/latest" class="nav-link"><?= e($lang['nav_latest'] ?? 'Latest') ?></a>
                <a href="/unread" class="nav-link">
                    <?= e($lang['nav_unread'] ?? 'Unread') ?>
                    <?php if ($unreadCount > 0): ?>
                    <span class="badge badge-primary"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <!-- View slot: nav.user -->
                <?php if (AuthManager::is_authenticated()): ?>
                    <?php $currentUser = AuthManager::get_current_user(); ?>
                    <span class="current-user"><?= e($currentUser->username ?? '') ?></span>
                    <div class="user-menu">
                        <div class="notification-bell" id="notificationBell">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            <?php if ($unreadCount > 0): ?>
                            <span class="badge badge-danger notification-dot"><?= $unreadCount ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="/profile" class="avatar-btn">
                            <div class="avatar" style="background: var(--primary);"><?= strtoupper(mb_substr($currentUser->username ?? 'U', 0, 1)) ?></div>
                        </a>
                        <div class="dropdown-menu">
                            <a href="/profile"><?= e($lang['nav_profile'] ?? 'Profile') ?></a>
                            <a href="/settings"><?= e($lang['nav_settings'] ?? 'Settings') ?></a>
                            <?php if (AuthManager::is_admin()): ?>
                                <a href="/admin"><?= e($lang['nav_admin'] ?? 'Admin') ?></a>
                            <?php endif; ?>
                            <form method="POST" action="/logout">
                                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                <button type="submit" class="dropdown-item logout">Logout</button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="/login" class="btn btn-primary"><?= e($lang['nav_login'] ?? 'Login') ?></a>
                    <a href="/register" class="btn btn-secondary"><?= e($lang['nav_register'] ?? 'Register') ?></a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Main content -->
    <main class="forum-main">
        <div class="forum-container main-layout">
            <div class="main-content">
                <!-- View slot: thread.header -->

                <!-- Thread list -->
                <section class="thread-list">
                    <?php if (empty($threads)): ?>
                        <div class="empty-state">
                            <svg class="empty-icon" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1.5">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            </svg>
                            <h2><?= e($lang['forum_welcome'] ?? 'Welcome') ?></h2>
                            <p><?= e($lang['forum_description'] ?? 'No threads yet. Be the first to start a discussion!') ?></p>
                            <?php if (AuthManager::is_authenticated()): ?>
                                <a href="/new" class="btn btn-primary"><?= e($lang['forum_start_thread'] ?? 'Start Thread') ?></a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($threads as $thread): ?>
                            <article class="thread-item" data-thread-id="<?= e($thread['id'] ?? '') ?>">
                                <div class="thread-avatar">
                                    <div class="avatar" style="background: var(--primary);"><?= e(mb_substr($thread['author'] ?? 'A', 0, 1)) ?></div>
                                </div>
                                <div class="thread-body">
                                    <div class="thread-meta">
                                        <?php if (!empty($thread['category_color'])): ?>
                                            <span class="badge" style="background: <?= e($thread['category_color']) ?>; color: var(--bg-secondary);"><?= e($thread['category'] ?? '') ?></span>
                                        <?php endif; ?>
                                        <?php if ($thread['pinned'] ?? false): ?>
                                            <span class="badge badge-warning">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L12 12 22 2"/></svg>
                                                Pinned
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($thread['locked'] ?? false): ?>
                                            <span class="badge badge-secondary">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                                Locked
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="thread-title">
                                        <a href="/t/<?= e($thread['id'] ?? '') ?>">
                                            <?php if ($thread['pinned'] ?? false): ?><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L12 12 22 2"/></svg><?php endif; ?>
                                            <?= e($thread['title'] ?? '') ?>
                                        </a>
                                    </h3>
                                    <div class="thread-meta-info">
                                        <span class="thread-author"><?= e($thread['author'] ?? '') ?></span>
                                        <span class="thread-time" data-relative-time="<?= e($thread['created_at'] ?? '') ?>"><?= e($thread['relative_time'] ?? 'Just now') ?></span>
                                    </div>
                                </div>
                                <div class="thread-stats">
                                    <div class="stat">
                                        <span class="stat-value"><?= e($thread['reply_count'] ?? '0') ?></span>
                                        <span class="stat-label"><?= e($lang['forum_replies'] ?? 'Replies') ?></span>
                                    </div>
                                    <div class="stat">
                                        <span class="stat-value"><?= e($thread['views'] ?? '0') ?></span>
                                        <span class="stat-label"><?= e($lang['forum_views'] ?? 'Views') ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <nav class="pagination">
                        <a href="?page=<?= max(1, $currentPage - 1) ?>" class="page-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                        </a>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?= $i ?>" class="page-link <?= $i === $currentPage ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        <a href="?page=<?= min($totalPages, $currentPage + 1) ?>" class="page-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                        </a>
                    </nav>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Sidebar -->
            <aside class="sidebar">
                <!-- Categories section -->
                <div class="sidebar-card">
                    <h3>Categories</h3>
                    <?php if (!empty($categories)): ?>
                    <ul class="category-list">
                        <?php foreach ($categories as $cat): ?>
                            <li>
                                <?php $color = isset($cat['color']) ? $cat['color'] : ''; ?>
                                <?php if (!empty($color)): ?>
                                    <span class="badge" style="background: <?= e($color) ?>; color: var(--bg-secondary);"><?= e($cat['name'] ?? '') ?></span>
                                <?php else: ?>
                                    <span><?= e($cat['name'] ?? '') ?></span>
                                <?php endif; ?>
                                <?php if (!empty($cat['description'])): ?>
                                    <small><?= e($cat['description']) ?></small>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <p class="text-muted">No categories yet.</p>
                    <?php endif; ?>
                </div>
                <!-- View slot: sidebar -->
                <div class="sidebar-card">
                    <h3><?= e($lang['nav_latest'] ?? 'Latest') ?></h3>
                    <div class="latest-list">
                        <p class="text-muted"><?= e($lang['msg_info'] ?? 'No new threads yet.') ?></p>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <!-- Footer -->
    <footer class="forum-footer">
        <div class="forum-container footer-inner">
            <div class="footer-links">
                <a href="/legal/imprint"><?= e($lang['footer_imprint'] ?? 'Imprint') ?></a>
                <a href="/legal/privacy"><?= e($lang['footer_privacy'] ?? 'Privacy') ?></a>
                <a href="/legal/rules"><?= e($lang['footer_rules'] ?? 'Rules') ?></a>
            </div>
            <p class="footer-copy"><?= e($lang['footer_powered'] ?? 'Powered by Agora Forum') ?> · v1.0.0</p>
        </div>
        <!-- View slot: footer -->
    </footer>

    <!-- Theme toggle script -->
    <script>
        (function() {
            var theme = localStorage.getItem('agora_theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- View slot: post.footer -->
    <!-- View slot: profile.tabs -->
    <!-- View slot: settings.tabs -->
    <!-- View slot: admin.menu -->
    <!-- View slot: admin.dashboard.widgets -->
</body>
</html>
