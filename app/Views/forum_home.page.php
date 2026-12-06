<?php
/**
 * Agora Forum — Forum Home Page
 * Displays the main forum home page with thread lists, categories, navigation.
 * Uses DESIGN.md §4 layout: 56px top bar, dense thread list rows, mobile bottom tabs.
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Agora\Core\Auth\AuthManager;

// Load language
$langFile = __DIR__ . '/../../app/Lang/en.php';
$lang = [];
if (file_exists($langFile)) { $lang = require $langFile; }

// Load config for forum name
$configFile = __DIR__ . '/../../storage/app.config.json';
$config = [];
if (file_exists($configFile)) { $config = json_decode(file_get_contents($configFile), true) ?: []; }
$forumName = $config['forum_name'] ?? $config['site_name'] ?? $lang['forum_name'] ?? 'Agora Forum';

// Get theme
$theme = $_COOKIE['agora_theme'] ?? 'light';
if ($theme === 'system') { $theme = 'light'; }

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
    if (!$author) { $author = $t['author_name'] ?? ($t['author'] ?? 'Unknown'); }

    $categoryName = '';
    $categoryColor = '';
    $categoryId = $t['category_id'] ?? null;
    if ($categoryId) {
        $cats = $db->select('categories', [], ['id' => $categoryId]);
        if (!empty($cats)) {
            $categoryName = $cats[0]['name'] ?? '';
            $categoryColor = $cats[0]['color'] ?? '';
        }
    }
    if (!$categoryName) { $categoryName = $t['category_name'] ?? ($t['category'] ?? ''); }

    $createdAt = $t['created_at'] ?? date('Y-m-d H:i:s');
    $timeDiff = strtotime($createdAt);
    if ($timeDiff) {
        $diff = time() - $timeDiff;
        if ($diff < 60) $relative = 'Just now';
        elseif ($diff < 3600) $relative = floor($diff / 60) . 'm ago';
        elseif ($diff < 86400) $relative = floor($diff / 3600) . 'h ago';
        else $relative = floor($diff / 86400) . 'd ago';
    } else { $relative = 'Just now'; }

    // Last activity (use updated_at or created_at)
    $lastActivityAt = $t['updated_at'] ?? $createdAt;
    $lastDiff = time() - strtotime($lastActivityAt);
    if ($lastDiff < 60) $lastRelative = 'Just now';
    elseif ($lastDiff < 3600) $lastRelative = floor($lastDiff / 60) . 'm ago';
    elseif ($lastDiff < 86400) $lastRelative = floor($lastDiff / 3600) . 'h ago';
    else $lastRelative = floor($lastDiff / 86400) . 'd ago';

    $threads[] = [
        'id' => $t['id'] ?? 0,
        'title' => $t['title'] ?? '',
        'author' => $author,
        'category' => $categoryName,
        'category_color' => $categoryColor,
        'relative_time' => $relative,
        'last_activity' => $lastRelative,
        'created_at' => $createdAt,
        'reply_count' => $t['reply_count'] ?? 0,
        'views' => $t['views'] ?? 0,
        'pinned' => (bool)($t['is_sticky'] ?? $t['pinned'] ?? false),
        'locked' => (bool)($t['is_locked'] ?? false),
        'content' => $t['content'] ?? '',
        'excerpt' => $t['content'] ?? '',
    ];
}
$unreadCount = 0; // TODO: implement unread tracking
$totalPages = 1;
$currentPage = 1;

// Load categories for sidebar
$categories = [];
try { $categories = $db->select('categories'); } catch (\Exception $e) { $categories = []; }

// Compute stats from DB
$statsThreads = 0; $statsPosts = 0; $statsUsers = 0;
try { $statsThreads = count($db->select('threads')); } catch (\Exception $e) {}
try { $statsPosts = count($db->select('posts')); } catch (\Exception $e) {}
try { $statsUsers = count($db->select('users')); } catch (\Exception $e) {}
$config['stats_threads'] = $statsThreads;
$config['stats_posts'] = $statsPosts;
$config['stats_users'] = $statsUsers;
?>
<!DOCTYPE html>
<html lang="de" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($forumName) ?></title>
    <link rel="stylesheet" href="/assets/css/agora_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <script src="/assets/js/forum_interactions.js" defer></script>
    <meta name="color-scheme" content="light dark">
    <!-- View slot: head -->
    <?= $viewSlots['head'] ?? '' ?>
</head>
<body class="forum-page">

    <!-- ===== Top Bar (56px sticky) ===== -->
    <header class="forum-header">
      <!-- Logo -->
      <a href="/" class="forum-logo" aria-label="<?= e($forumName) ?>">
        <svg class="forum-logo-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
        <span class="forum-logo-text"><?= e($forumName) ?></span>
      </a>

      <!-- Primary nav (desktop only) -->
      <nav class="forum-nav" aria-label="Main navigation">
        <a href="/threads" class="<?= (strpos($_SERVER['REQUEST_URI'], '/threads') === 0 || $_SERVER['REQUEST_URI'] === '/') ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <span><?= e($lang['nav_threads'] ?? 'Threads') ?></span>
        </a>
        <a href="/latest" class="<?= strpos($_SERVER['REQUEST_URI'], '/latest') === 0 ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <span><?= e($lang['nav_latest'] ?? 'Latest') ?></span>
        </a>
        <a href="/unread" class="<?= strpos($_SERVER['REQUEST_URI'], '/unread') === 0 ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          <span><?= e($lang['nav_unread'] ?? 'Unread') ?></span>
          <?php if ($unreadCount > 0): ?><span class="forum-nav-badge"><?= $unreadCount ?></span><?php endif; ?>
        </a>
      </nav>

      <!-- Search (expanding on desktop) -->
      <form class="forum-search" action="/search" method="get" role="search">
        <input type="search" name="q" class="forum-search-input" placeholder="<?= e($lang['nav_search'] ?? 'Search…') ?>" aria-label="<?= e($lang['nav_search'] ?? 'Search') ?>">
        <svg class="forum-search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      </form>

      <!-- Right actions -->
      <div class="forum-header-actions">
        <!-- New thread button (desktop only) -->
        <a href="/new" class="forum-new-thread-btn">
          <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          <span><?= e($lang['nav_new_thread'] ?? 'New thread') ?></span>
        </a>

        <!-- Notification bell -->
        <?php if (AuthManager::is_authenticated()): ?>
          <button class="forum-bell-btn" aria-label="<?= e($lang['nav_notifications'] ?? 'Notifications') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <?php if ($unreadCount > 0): ?><span class="forum-bell-badge"><?= $unreadCount ?></span><?php endif; ?>
          </button>
        <?php endif; ?>

        <!-- Mobile menu button (hamburger) -->
        <button class="forum-mobile-menu-btn" aria-label="Menu" aria-expanded="false" aria-controls="mobileDrawer">
          <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>

        <!-- Avatar / login -->
        <?php if (AuthManager::is_authenticated()): ?>
          <?php $currentUser = AuthManager::get_current_user(); ?>
          <a href="/profile" class="forum-avatar-btn" aria-label="Account menu">
            <?php if (!empty($currentUser->avatar_url)): ?>
              <img src="<?= e($currentUser->avatar_url) ?>" alt="">
            <?php else: ?>
              <?= strtoupper(mb_substr($currentUser->username ?? 'U', 0, 1)) ?>
            <?php endif; ?>
          </a>
          <span class="forum-username" aria-hidden="true"><?= e($currentUser->username ?? '') ?></span>
          <div class="forum-user-menu">
            <div class="forum-dropdown">
              <a href="/profile">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <?= e($lang['nav_profile'] ?? 'Profile') ?>
              </a>
              <a href="/settings">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <?= e($lang['nav_settings'] ?? 'Settings') ?>
              </a>
              <?php if (AuthManager::is_admin()): ?>
                <a href="/admin">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
                  <?= e($lang['nav_admin'] ?? 'Admin') ?>
                </a>
              <?php endif; ?>
              <div class="divider"></div>
              <form method="POST" action="/logout">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <button type="submit" class="danger">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                  <?= e($lang['nav_logout'] ?? 'Logout') ?>
                </button>
              </form>
            </div>
          </div>
        <?php else: ?>
          <a href="/login" class="btn btn-secondary btn-sm"><?= e($lang['nav_login'] ?? 'Login') ?></a>
          <a href="/register" class="btn btn-primary btn-sm"><?= e($lang['nav_register'] ?? 'Register') ?></a>
        <?php endif; ?>
      </div>
    </header>

    <!-- ===== Mobile Drawer (nav on mobile) ===== -->
    <div class="forum-mobile-drawer" id="mobileDrawer" role="navigation" aria-label="Mobile menu">
      <a href="/threads">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <?= e($lang['nav_threads'] ?? 'Threads') ?>
      </a>
      <a href="/latest">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <?= e($lang['nav_latest'] ?? 'Latest') ?>
      </a>
      <a href="/unread">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        <?= e($lang['nav_unread'] ?? 'Unread') ?>
        <?php if ($unreadCount > 0): ?><span class="forum-nav-badge"><?= $unreadCount ?></span><?php endif; ?>
      </a>
      <?php if (AuthManager::is_authenticated()): ?>
        <a href="/new">
          <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          <?= e($lang['nav_new_thread'] ?? 'New thread') ?>
        </a>
        <a href="/profile">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <?= e($lang['nav_profile'] ?? 'Profile') ?>
        </a>
        <a href="/settings">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          <?= e($lang['nav_settings'] ?? 'Settings') ?>
        </a>
        <?php if (AuthManager::is_admin()): ?>
          <a href="/admin">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>
            <?= e($lang['nav_admin'] ?? 'Admin') ?>
          </a>
        <?php endif; ?>
        <form method="POST" action="/logout" style="width:100%">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <button type="submit" class="danger" style="width:100%;text-align:left;padding:var(--space-3) var(--space-4);font:inherit;border:none;background:none;cursor:pointer;color:var(--danger)">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <?= e($lang['nav_logout'] ?? 'Logout') ?>
          </button>
        </form>
      <?php else: ?>
        <a href="/login" style="text-align:center">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          <?= e($lang['nav_login'] ?? 'Login') ?>
        </a>
        <a href="/register" style="text-align:center">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 8v6"/><path d="M19 11h6"/></svg>
          <?= e($lang['nav_register'] ?? 'Register') ?>
        </a>
      <?php endif; ?>
    </div>

    <!-- ===== Main Content ===== -->
    <div class="forum-layout">
    <main class="forum-main">
      <div class="forum-container">
        <!-- Thread list - dense rows -->
        <section class="thread-list" aria-label="<?= e($lang['nav_threads'] ?? 'Threads') ?>">
          <?php if (empty($threads)): ?>
            <div class="empty-state" style="padding:var(--space-8) var(--space-4);text-align:center;">
              <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1.5" style="margin:0 auto var(--space-4)">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
              </svg>
              <h2 style="font-family:var(--font-display);font-weight:600;font-size:var(--text-xl);color:var(--text);margin-bottom:var(--space-2)"><?= e($lang['forum_welcome'] ?? 'Welcome') ?></h2>
              <p style="font-size:var(--text-sm);color:var(--text-muted);margin-bottom:var(--space-4)"><?= e($lang['forum_description'] ?? 'No threads yet. Be the first to start a discussion!') ?></p>
              <?php if (AuthManager::is_authenticated()): ?>
                <a href="/new" class="btn btn-primary"><?= e($lang['forum_start_thread'] ?? 'Start Thread') ?></a>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <?php foreach ($threads as $thread): ?>
              <article class="thread-item" data-thread-id="<?= e($thread['id'] ?? '') ?>">
                <!-- Category colour bar -->
                <?php if (!empty($thread['category_color'])): ?>
                  <div class="thread-category-bar" style="background:<?= e($thread['category_color']) ?>"></div>
                <?php else: ?>
                  <div class="thread-category-bar" style="background:var(--border)"></div>
                <?php endif; ?>

                <div class="thread-content">
                  <div class="thread-title-row">
                    <a href="/t/<?= e($thread['id'] ?? '') ?>" class="thread-title"><?= e($thread['title'] ?? '') ?></a>
                    <div class="thread-badges">
                      <?php if ($thread['pinned'] ?? false): ?>
                        <span class="thread-badge pinned">
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L12 12 22 2"/></svg>
                          <?= e($lang['thread_pinned'] ?? 'Pinned') ?>
                        </span>
                      <?php endif; ?>
                      <?php if ($thread['locked'] ?? false): ?>
                        <span class="thread-badge locked">
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                          <?= e($lang['thread_locked'] ?? 'Locked') ?>
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                  <p class="thread-excerpt"><?= e(mb_strimwidth($thread['excerpt'] ?? ($thread['content'] ?? ''), 0, 120, '…')) ?></p>
                  <div class="thread-meta">
                    <span class="thread-author"><a href="/u/<?= e($thread['author'] ?? '') ?>"><?= e($thread['author'] ?? '') ?></a></span>
                    <span class="thread-meta-item">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                      <?= e($thread['last_activity'] ?? $thread['relative_time'] ?? 'Just now') ?>
                    </span>
                    <span class="thread-meta-item">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                      <?= e($thread['reply_count'] ?? '0') ?>
                    </span>
                    <span class="thread-meta-item">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                      <?= e($thread['views'] ?? '0') ?>
                    </span>
                    <?php if (!empty($thread['category'])): ?>
                      <span class="category-badge" style="color:<?= e($thread['category_color'] ?? 'var(--accent)') ?>"><?= e($thread['category']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="thread-stats">
                  <span class="stat-value"><?= e($thread['reply_count'] ?? '0') ?></span>
                  <span class="stat-label"><?= e($lang['forum_replies'] ?? 'Replies') ?></span>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>

          <!-- Pagination -->
          <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Pagination">
              <a href="?page=<?= max(1, $currentPage - 1) ?>" class="pagination-item <?= $currentPage <= 1 ? 'disabled' : '' ?>" aria-label="Previous">
                <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
              </a>
              <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?>" class="pagination-item <?= $i === $currentPage ? 'active' : '' ?>"><?= $i ?></a>
              <?php endfor; ?>
              <a href="?page=<?= min($totalPages, $currentPage + 1) ?>" class="pagination-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>" aria-label="Next">
                <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
              </a>
            </nav>
          <?php endif; ?>
        </section>
      </div>
    </main>

    <!-- ===== Sidebar ===== -->
    <aside class="forum-sidebar" aria-label="Sidebar">
      <!-- Categories -->
      <section class="sidebar-section" aria-labelledby="categories-heading">
        <h3 id="categories-heading"><?= e($lang['nav_categories'] ?? 'Categories') ?></h3>
        <?php if (!empty($categories)): ?>
          <ul style="list-style:none;padding:0;margin:0">
            <?php foreach ($categories as $cat): ?>
              <?php $color = $cat['color'] ?? ''; ?>
              <li>
                <a href="/c/<?= e($cat['slug'] ?? $cat['id'] ?? '') ?>" class="category-item">
                  <span class="category-dot" style="background:<?= e($color ?: 'var(--accent)') ?>"></span>
                  <span class="category-name"><?= e($cat['name'] ?? '') ?></span>
                  <span class="category-count"><?= e($cat['thread_count'] ?? '0') ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p style="padding:var(--space-4);font-size:var(--text-sm);color:var(--text-muted);text-align:center;"><?= e($lang['forum_no_categories'] ?? 'No categories yet.') ?></p>
        <?php endif; ?>
      </section>

      <!-- Stats -->
      <section class="sidebar-section" aria-labelledby="stats-heading">
        <h3 id="stats-heading"><?= e($lang['nav_stats'] ?? 'Statistics') ?></h3>
        <div class="stats-bar">
          <div class="stat-item">
            <span class="stat-number"><?= e($config['stats_threads'] ?? '0') ?></span>
            <span class="stat-label"><?= e($lang['stat_threads'] ?? 'Threads') ?></span>
          </div>
          <div class="stat-item">
            <span class="stat-number"><?= e($config['stats_posts'] ?? '0') ?></span>
            <span class="stat-label"><?= e($lang['stat_posts'] ?? 'Posts') ?></span>
          </div>
          <div class="stat-item">
            <span class="stat-number"><?= e($config['stats_users'] ?? '0') ?></span>
            <span class="stat-label"><?= e($lang['stat_users'] ?? 'Users') ?></span>
          </div>
        </div>
      </section>

      <!-- Latest threads -->
      <section class="sidebar-section" aria-labelledby="latest-heading">
        <h3 id="latest-heading"><?= e($lang['nav_latest'] ?? 'Latest') ?></h3>
        <ul style="list-style:none;">
          <?php if (!empty($threads)): ?>
            <?php $latestThreads = array_slice($threads, 0, 5); ?>
            <?php foreach ($latestThreads as $index => $thread): ?>
              <li style="border-top:<?= $index === 0 ? 'none' : 'var(--border-width) solid var(--border)' ?>;padding:<?= $index === 0 ? '0' : 'var(--space-2)' ?> 0;">
                <a href="/t/<?= e($thread['id'] ?? '') ?>" style="font-size:var(--text-sm);color:var(--text);display:block;margin-bottom:2px;"><?= e($thread['title'] ?? '') ?></a>
                <span style="font-size:var(--text-xs);color:var(--text-muted);"><?= e($thread['relative_time'] ?? '') ?></span>
              </li>
            <?php endforeach; ?>
          <?php else: ?>
            <li style="padding:var(--space-4);text-align:center;font-size:var(--text-sm);color:var(--text-muted);"><?= e($lang['msg_info'] ?? 'No new threads yet.') ?></li>
          <?php endif; ?>
        </ul>
      </section>
    </aside>
    </div>

    <!-- ===== Mobile Bottom Tab Bar ===== -->
    <nav class="forum-mobile-tabs" aria-label="Mobile navigation">
      <a href="/threads" class="forum-mobile-tab<?= (strpos($_SERVER['REQUEST_URI'], '/threads') === 0 || $_SERVER['REQUEST_URI'] === '/') ? ' active' : '' ?>" aria-label="Home">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span><?= e($lang['nav_home'] ?? 'Home') ?></span>
      </a>
      <a href="/search" class="forum-mobile-tab<?= strpos($_SERVER['REQUEST_URI'], '/search') === 0 ? ' active' : '' ?>" aria-label="Search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <span><?= e($lang['nav_search'] ?? 'Search') ?></span>
      </a>
      <?php if (AuthManager::is_authenticated()): ?>
        <a href="/new" class="forum-mobile-tab" aria-label="New thread">
          <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          <span><?= e($lang['nav_new'] ?? 'New') ?></span>
        </a>
        <a href="/notifications" class="forum-mobile-tab<?= $unreadCount > 0 ? ' has-unread' : '' ?>" aria-label="Notifications">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <span><?= e($lang['nav_notifications'] ?? 'Notifications') ?></span>
          <?php if ($unreadCount > 0): ?><span class="forum-tab-badge"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <a href="/profile" class="forum-mobile-tab" aria-label="Profile">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <span><?= e($lang['nav_me'] ?? 'Me') ?></span>
        </a>
      <?php else: ?>
        <a href="/login" class="forum-mobile-tab" aria-label="Login">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
          <span><?= e($lang['nav_login'] ?? 'Login') ?></span>
        </a>
        <a href="/register" class="forum-mobile-tab" aria-label="Register">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 8v6"/><path d="M19 11h6"/></svg>
          <span><?= e($lang['nav_register'] ?? 'Register') ?></span>
        </a>
      <?php endif; ?>
    </nav>

    <!-- ===== Footer ===== -->
    <footer class="forum-footer">
      <div class="footer-inner">
        <div class="footer-links">
          <a href="/legal/imprint"><?= e($lang['footer_imprint'] ?? 'Imprint') ?></a>
          <a href="/legal/privacy"><?= e($lang['footer_privacy'] ?? 'Privacy') ?></a>
          <a href="/legal/rules"><?= e($lang['footer_rules'] ?? 'Rules') ?></a>
        </div>
        <p class="footer-copy"><?= e($lang['footer_powered'] ?? 'Powered by') ?> <?= e($forumName) ?> · v1.0.0</p>
      </div>
    </footer>

    <!-- Theme toggle script -->
    <script>
      (function() {
        var theme = localStorage.getItem('agora_theme') || 'light';
        document.documentElement.setAttribute('data-theme', theme);
      })();
    </script>

    <!-- Mobile drawer toggle -->
    <script>
      (function() {
        var btn = document.querySelector('.forum-mobile-menu-btn');
        var drawer = document.getElementById('mobileDrawer');
        if (!btn || !drawer) return;
        btn.addEventListener('click', function() {
          var open = drawer.classList.toggle('open');
          btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        // Close on link click
        drawer.querySelectorAll('a').forEach(function(a) {
          a.addEventListener('click', function() { drawer.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); });
        });
        // Close on outside click
        document.addEventListener('click', function(e) {
          if (!drawer.contains(e.target) && !btn.contains(e.target)) {
            drawer.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
          }
        });
      })();
    </script>

    <!-- View slot: post.footer -->
    <!-- View slot: profile.tabs -->
    <!-- View slot: settings.tabs -->
    <!-- View slot: admin.menu -->
    <!-- View slot: admin.dashboard.widgets -->
</body>
</html>