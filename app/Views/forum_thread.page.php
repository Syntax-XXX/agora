<?php
/**
 * Agora Forum — Thread Page
 * Displays a single thread with its posts and reply form.
 * Uses DESIGN.md §4: thread title in Fraunces, post list with avatar 40px left column,
 * quiet action row on hover, composer as bottom drawer.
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

// $thread and $thread['posts'] are passed from controller
$thread = $thread ?? [];
$posts = $thread['posts'] ?? [];

// Compute relative times for posts
foreach ($posts as &$post) {
    $createdAt = $post['created_at'] ?? '';
    $timeDiff = strtotime($createdAt);
    if ($timeDiff) {
        $diff = time() - $timeDiff;
        if ($diff < 60) $post['relative_time'] = 'Just now';
        elseif ($diff < 3600) $post['relative_time'] = floor($diff / 60) . 'm ago';
        elseif ($diff < 86400) $post['relative_time'] = floor($diff / 3600) . 'h ago';
        else $post['relative_time'] = floor($diff / 86400) . 'd ago';
    } else {
        $post['relative_time'] = 'Just now';
    }
}
unset($post);

$unreadCount = 0; // TODO
?>
<!DOCTYPE html>
<html lang="de" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($thread['title'] ?? '') ?> — <?= e($forumName) ?></title>
    <link rel="stylesheet" href="/assets/css/agora_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <script src="/assets/js/forum_interactions.js" defer></script>
    <meta name="color-scheme" content="light dark">
    <!-- View slot: head -->
    <?= $viewSlots['head'] ?? '' ?>
</head>
<body class="thread-page">

    <!-- ===== Top Bar (56px sticky) ===== -->
    <header class="forum-header">
      <a href="/" class="forum-logo" aria-label="<?= e($forumName) ?>">
        <svg class="forum-logo-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
        <span class="forum-logo-text"><?= e($forumName) ?></span>
      </a>

      <nav class="forum-nav" aria-label="Main navigation">
        <a href="/threads">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <span><?= e($lang['nav_threads'] ?? 'Threads') ?></span>
        </a>
        <a href="/latest">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <span><?= e($lang['nav_latest'] ?? 'Latest') ?></span>
        </a>
        <a href="/unread">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          <span><?= e($lang['nav_unread'] ?? 'Unread') ?></span>
        </a>
      </nav>

      <form class="forum-search" action="/search" method="get" role="search">
        <input type="search" name="q" class="forum-search-input" placeholder="<?= e($lang['nav_search'] ?? 'Search…') ?>" aria-label="<?= e($lang['nav_search'] ?? 'Search') ?>">
        <svg class="forum-search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      </form>

      <div class="forum-header-actions">
        <a href="/new" class="forum-new-thread-btn">
          <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          <span><?= e($lang['nav_new_thread'] ?? 'New thread') ?></span>
        </a>

        <?php if (AuthManager::is_authenticated()): ?>
          <button class="forum-bell-btn" aria-label="<?= e($lang['nav_notifications'] ?? 'Notifications') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <?php if ($unreadCount > 0): ?><span class="forum-bell-badge"><?= $unreadCount ?></span><?php endif; ?>
          </button>
        <?php endif; ?>

        <button class="forum-mobile-menu-btn" aria-label="Menu" aria-expanded="false" aria-controls="mobileDrawer">
          <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>

        <?php if (AuthManager::is_authenticated()): ?>
          <?php $currentUser = AuthManager::get_current_user(); ?>
          <a href="/profile" class="forum-avatar-btn" aria-label="Account menu">
            <?php if (!empty($currentUser->avatar_url)): ?>
              <img src="<?= e($currentUser->avatar_url) ?>" alt="">
            <?php else: ?>
              <?= strtoupper(mb_substr($currentUser->username ?? 'U', 0, 1)) ?>
            <?php endif; ?>
          </a>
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

    <!-- Mobile Drawer -->
    <div class="forum-mobile-drawer" id="mobileDrawer" role="navigation" aria-label="Mobile menu">
      <a href="/threads"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><?= e($lang['nav_threads'] ?? 'Threads') ?></a>
      <a href="/latest"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg><?= e($lang['nav_latest'] ?? 'Latest') ?></a>
      <a href="/unread"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg><?= e($lang['nav_unread'] ?? 'Unread') ?></a>
      <?php if (AuthManager::is_authenticated()): ?>
        <a href="/new"><svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg><?= e($lang['nav_new_thread'] ?? 'New thread') ?></a>
        <a href="/profile"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><?= e($lang['nav_profile'] ?? 'Profile') ?></a>
        <a href="/settings"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg><?= e($lang['nav_settings'] ?? 'Settings') ?></a>
        <?php if (AuthManager::is_admin()): ?>
          <a href="/admin"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg><?= e($lang['nav_admin'] ?? 'Admin') ?></a>
        <?php endif; ?>
        <form method="POST" action="/logout" style="width:100%"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><button type="submit" class="danger" style="width:100%;text-align:left;padding:var(--space-3) var(--space-4);font:inherit;border:none;background:none;cursor:pointer;color:var(--danger)"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg><?= e($lang['nav_logout'] ?? 'Logout') ?></button></form>
      <?php else: ?>
        <a href="/login" style="text-align:center"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg><?= e($lang['nav_login'] ?? 'Login') ?></a>
        <a href="/register" style="text-align:center"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 8v6"/><path d="M19 11h6"/></svg><?= e($lang['nav_register'] ?? 'Register') ?></a>
      <?php endif; ?>
    </div>

    <!-- ===== Thread Content ===== -->
    <main class="thread-main">
      <div class="forum-container thread-container">
        <!-- Breadcrumb -->
        <nav class="forum-breadcrumb" aria-label="Breadcrumb">
          <a href="/"><?= e($lang['breadcrumb_home'] ?? 'Home') ?></a>
          <span class="forum-breadcrumb-separator" aria-hidden="true">/</span>
          <a href="/threads"><?= e($lang['breadcrumb_threads'] ?? 'Threads') ?></a>
          <span class="forum-breadcrumb-separator" aria-hidden="true">/</span>
          <span class="forum-breadcrumb-current"><?= e($thread['title'] ?? '') ?></span>
        </nav>

        <!-- Thread header -->
        <div class="thread-header">
          <h1 class="thread-title"><?= e($thread['title'] ?? '') ?></h1>
          <div class="thread-meta">
            <span class="thread-author">
              <a href="/u/<?= e($thread['author_id'] ?? '') ?>"><?= e($thread['author'] ?? '') ?></a>
            </span>
            <span class="thread-time"><?= e($thread['relative_time'] ?? $thread['created_at'] ?? '') ?></span>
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
              <?php if ($thread['solved'] ?? false): ?>
                <span class="thread-badge solved">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                  <?= e($lang['thread_solved'] ?? 'Solved') ?>
                </span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Posts -->
        <div class="thread-posts" role="feed" aria-label="Replies">
          <?php foreach ($posts as $post): ?>
            <article class="post-row" data-post-id="<?= e($post['id'] ?? '') ?>">
              <aside class="post-author-col" aria-label="Author">
                <div class="post-avatar">
                  <?php if (!empty($post['avatar_url'])): ?>
                    <img src="<?= e($post['avatar_url']) ?>" alt="">
                  <?php else: ?>
                    <?= e(mb_substr($post['author'] ?? 'U', 0, 1)) ?>
                  <?php endif; ?>
                </div>
                <a href="/u/<?= e($post['author_id'] ?? '') ?>" class="post-author-name"><?= e($post['author'] ?? '') ?></a>
                <?php if (!empty($post['username']) && $post['username'] !== ($post['author'] ?? '')): ?>
                  <span class="post-author-handle">@<?= e($post['username']) ?></span>
                <?php endif; ?>
                <span class="post-author-role <?= e(strtolower($post['role'] ?? 'member')) ?>">
                  <?= e(ucfirst($post['role'] ?? 'member')) ?>
                </span>
                <span class="post-post-number">#<?= e($post['number'] ?? '') ?></span>
              </aside>

              <div class="post-content-col">
                <header class="post-header-row">
                  <time class="post-time" datetime="<?= e($post['created_at'] ?? '') ?>"><?= e($post['relative_time'] ?? '') ?></time>
                  <div class="post-badges">
                    <?php if ($post['edited'] ?? false): ?>
                      <span class="thread-badge" style="background:var(--surface-2);color:var(--text-muted);border:var(--border-width) solid var(--border)">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/></svg>
                        <?= e($lang['thread_edited'] ?? 'Edited') ?>
                      </span>
                    <?php endif; ?>
                  </div>
                </header>

                <div class="post-body">
                  <?= ($post['body_html'] ?? '') ?>
                </div>

                <?php if ($post['edited'] ?? false): ?>
                  <div class="post-edited">
                    <?= e($lang['thread_edited'] ?? 'Edited') ?> <?= e($post['edited_at'] ?? '') ?>
                  </div>
                <?php endif; ?>

                <?php if (AuthManager::is_authenticated() && !($thread['locked'] ?? false)): ?>
                  <footer class="post-actions" aria-label="Post actions">
                    <button class="post-action-btn" data-action="reply" data-post-id="<?= e($post['id'] ?? '') ?>" aria-label="Reply to this post">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                      <?= e($lang['thread_reply'] ?? 'Reply') ?>
                    </button>
                    <button class="post-action-btn" data-action="quote" data-post-id="<?= e($post['id'] ?? '') ?>" aria-label="Quote this post">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V16c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s1 .755 1 1.5z"/><path d="M14 3.23v5.8c2.117.674 3.5 2.22 3.5 4.47 0 2.702-2.103 4.5-4.5 4.5s-4.5-1.798-4.5-4.5c0-2.25 1.383-3.796 3.5-4.47V3.23h1z"/></svg>
                      <?= e($lang['thread_quote'] ?? 'Quote') ?>
                    </button>
                    <button class="post-action-btn" data-action="report" data-post-id="<?= e($post['id'] ?? '') ?>" aria-label="Report this post">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                      <?= e($lang['thread_report'] ?? 'Report') ?>
                    </button>
                  </footer>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <!-- Reply form / composer bottom drawer -->
        <?php if (AuthManager::is_authenticated() && !($thread['locked'] ?? false)): ?>
          <div class="reply-form-wrapper" id="replyFormWrapper">
            <h3><?= e($lang['thread_reply'] ?? 'Reply') ?></h3>
            <form id="replyForm" class="reply-form" method="POST" action="/t/<?= e($thread['id'] ?? '') ?>/reply">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['agora_csrf_token'] ?? '') ?>">
              <div class="markdown-toolbar" aria-label="Markdown formatting">
                <button type="button" class="md-btn" data-md="bold" title="<?= e($lang['md_bold'] ?? 'Bold') ?>"><strong>B</strong></button>
                <button type="button" class="md-btn" data-md="italic" title="<?= e($lang['md_italic'] ?? 'Italic') ?>"><em>I</em></button>
                <button type="button" class="md-btn" data-md="strikethrough" title="<?= e($lang['md_strikethrough'] ?? 'Strikethrough') ?>"><s>S</s></button>
                <button type="button" class="md-btn" data-md="quote" title="<?= e($lang['md_quote'] ?? 'Quote') ?>">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V16c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s1 .755 1 1.5z"/><path d="M14 3.23v5.8c2.117.674 3.5 2.22 3.5 4.47 0 2.702-2.103 4.5-4.5 4.5s-4.5-1.798-4.5-4.5c0-2.25 1.383-3.796 3.5-4.47V3.23h1z"/></svg>
                </button>
                <button type="button" class="md-btn" data-md="code" title="<?= e($lang['md_code'] ?? 'Code') ?>">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                </button>
                <button type="button" class="md-btn" data-md="link" title="<?= e($lang['md_link'] ?? 'Link') ?>">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                </button>
                <button type="button" class="md-btn" data-md="list" title="<?= e($lang['md_list'] ?? 'List') ?>">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                </button>
                <button type="button" class="md-btn" data-md="image" title="<?= e($lang['md_image'] ?? 'Image') ?>">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                </button>
              </div>
              <textarea name="content" id="replyContent" rows="8" placeholder="<?= e($lang['thread_reply_placeholder'] ?? 'Write your reply…') ?>" class="form-textarea" aria-label="Reply content"></textarea>
              <div class="form-actions">
                <div class="markdown-preview-toggle">
                  <button type="button" class="md-preview-btn" id="mdPreviewBtn">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    Preview
                  </button>
                  <div id="previewContent" class="markdown-preview" style="display:none" aria-live="polite"></div>
                </div>
                <div class="form-buttons">
                  <button type="submit" class="btn btn-primary" id="submitReply">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <?= e($lang['thread_reply'] ?? 'Reply') ?>
                  </button>
                </div>
              </div>
            </form>
          </div>
        <?php elseif ($thread['locked'] ?? false): ?>
          <div class="alert alert-warning">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <?= e($lang['thread_locked'] ?? 'This thread has been locked. No new replies can be posted.') ?>
          </div>
        <?php else: ?>
          <div class="alert alert-info">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <a href="/login"><?= e($lang['thread_login_reply'] ?? 'Login to reply') ?></a>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <!-- Mobile Bottom Tab Bar -->
    <nav class="forum-mobile-tabs" aria-label="Mobile navigation">
      <a href="/threads" class="forum-mobile-tab" aria-label="Home"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg><span><?= e($lang['nav_home'] ?? 'Home') ?></span></a>
      <a href="/search" class="forum-mobile-tab" aria-label="Search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg><span><?= e($lang['nav_search'] ?? 'Search') ?></span></a>
      <?php if (AuthManager::is_authenticated()): ?>
        <a href="/new" class="forum-mobile-tab" aria-label="New thread"><svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg><span><?= e($lang['nav_new'] ?? 'New') ?></span></a>
        <a href="/notifications" class="forum-mobile-tab<?= $unreadCount > 0 ? ' has-unread' : '' ?>" aria-label="Notifications"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg><span><?= e($lang['nav_notifications'] ?? 'Notifications') ?></span><?php if ($unreadCount > 0): ?><span class="forum-tab-badge"><?= $unreadCount ?></span><?php endif; ?></a>
        <a href="/profile" class="forum-mobile-tab" aria-label="Profile"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg><span><?= e($lang['nav_me'] ?? 'Me') ?></span></a>
      <?php else: ?>
        <a href="/login" class="forum-mobile-tab" aria-label="Login"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg><span><?= e($lang['nav_login'] ?? 'Login') ?></span></a>
        <a href="/register" class="forum-mobile-tab" aria-label="Register"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 8v6"/><path d="M19 11h6"/></svg><span><?= e($lang['nav_register'] ?? 'Register') ?></span></a>
      <?php endif; ?>
    </nav>

    <!-- Footer -->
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
      (function() { var theme = localStorage.getItem('agora_theme') || 'light'; document.documentElement.setAttribute('data-theme', theme); })();
    </script>

    <!-- Mobile drawer toggle -->
    <script>
      (function() { var btn = document.querySelector('.forum-mobile-menu-btn'); var drawer = document.getElementById('mobileDrawer'); if (!btn || !drawer) return; btn.addEventListener('click', function() { var open = drawer.classList.toggle('open'); btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }); drawer.querySelectorAll('a').forEach(function(a) { a.addEventListener('click', function() { drawer.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); }); }); document.addEventListener('click', function(e) { if (!drawer.contains(e.target) && !btn.contains(e.target)) { drawer.classList.remove('open'); btn.setAttribute('aria-expanded', 'false'); } }); })();
    </script>

    <!-- View slot: post.footer -->
    <!-- View slot: profile.tabs -->
    <!-- View slot: settings.tabs -->
    <!-- View slot: admin.menu -->
    <!-- View slot: admin.dashboard.widgets -->
</body>
</html>