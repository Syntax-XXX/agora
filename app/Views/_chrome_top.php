<?php
// Shared page chrome (head, top bar, drawer). Expects: $pageTitle (optional), $forumName, $lang, $theme, $unreadCount.
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
use Moothold\Core\Auth\AuthManager;
if (!isset($lang)) { $lang = is_file(__DIR__.'/../Lang/en.php') ? (require __DIR__.'/../Lang/en.php') : []; }
if (!isset($forumName)) { $cf = __DIR__.'/../../storage/app.config.json'; $cfg = is_file($cf) ? (json_decode(file_get_contents($cf), true) ?: []) : []; $forumName = $cfg['forum_name'] ?? $cfg['site_name'] ?? 'Moothold'; }
if (!isset($theme)) { $theme = $_COOKIE['moothold_theme'] ?? 'light'; if ($theme === 'system') $theme = 'light'; }
if (!isset($unreadCount)) $unreadCount = 0;
$notifCount = 0;
if (\Moothold\Core\Auth\AuthManager::is_authenticated() && ($__nu = \Moothold\Core\Auth\AuthManager::get_current_user())) { require_once __DIR__ . '/../Core/Notifier.php'; $notifCount = \Moothold\Core\Notifier::unreadCount((int)$__nu->id); }
$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' · ' . $forumName : $forumName;
$__cf = __DIR__.'/../../storage/app.config.json'; $__c = is_file($__cf) ? (json_decode(file_get_contents($__cf), true) ?: []) : []; $__ll = $__c['logo_light'] ?? ''; $__ld = $__c['logo_dark'] ?? ''; if ($__ll === '' && $__ld !== '') { $__ll = $__ld; $__ld = ''; }
?>
<!DOCTYPE html>
<html lang="<?= e($__c['language'] ?? 'en') ?>" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <script src="/assets/js/theme.js"></script>
    <script src="/assets/js/keyboard_shortcuts.js" defer></script>
    <link rel="stylesheet" href="/assets/css/moothold_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <?php if (!empty($__c["favicon"] ?? "")): ?><link rel="icon" href="/media/<?= e($__c["favicon"]) ?>"><?php endif; ?>
    <script src="/assets/js/forum_interactions.js" defer></script>
    <meta name="color-scheme" content="light dark">
    <?php if (!empty($__c['appearance']['tagline'] ?? '')): ?><meta name="description" content="<?= e($__c['appearance']['tagline']) ?>"><?php endif; ?>
    <?php require_once __DIR__ . '/../Core/Appearance.php'; ?>
    <style id="moothold-appearance"><?= \Moothold\Core\Appearance::css($__c) ?></style>
    <!-- View slot: head -->
    <?= $viewSlots['head'] ?? '' ?>
</head>
<body class="forum-page">

    <!-- ===== Top Bar (56px sticky) ===== -->
    <header class="forum-header">
      <!-- Logo -->
      <a href="/" class="forum-logo" aria-label="<?= e($forumName) ?>">
        <?php if ($__ll !== ''): ?>
          <img class="forum-logo-img logo-light<?= $__ld !== '' ? ' has-dark' : '' ?>" src="/media/<?= e($__ll) ?>" alt="">
          <?php if ($__ld !== ''): ?><img class="forum-logo-img logo-dark" src="/media/<?= e($__ld) ?>" alt=""><?php endif; ?>
        <?php else: ?>
        <svg class="forum-logo-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
        <?php endif; ?>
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
        <a href="/categories" class="<?= strpos($_SERVER['REQUEST_URI'], '/categories') === 0 ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18v-18H3zM3 7v4h2V7H3zm4 0v4h2V7H7zm4 0v4h2V7H7zm4 0v4h2V7H7zm4 0v4h2V7H7zm4 0v4h2v-4h-4zm4 0v4h2v-4h-4zm4 0v4h2v-4h-4z"/></svg>
          <span><?= e($lang['nav_categories'] ?? 'Categories') ?></span>
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <span><?= e($lang['nav_latest'] ?? 'Latest') ?></span>
        </a>
        <a href="/unread" class="<?= strpos($_SERVER['REQUEST_URI'], '/unread') === 0 ? 'active' : '' ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          <span><?= e($lang['nav_unread'] ?? 'Unread') ?></span>
          <?php if ($unreadCount > 0): ?><span class="forum-nav-badge"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <?php require_once __DIR__ . '/../Core/NavMenu.php'; foreach (\Moothold\Core\NavMenu::load() as $nl): ?>
        <a href="<?= e($nl['url']) ?>"><span><?= e($nl['label']) ?></span></a>
        <?php endforeach; ?>
      </nav>

      <!-- Search (expanding on desktop) -->
      <form class="forum-search" action="/search" method="get" role="search">
        <input type="search" name="q" class="forum-search-input" placeholder="<?= e($lang['nav_search'] ?? 'Search…') ?>" aria-label="<?= e($lang['nav_search'] ?? 'Search') ?>">
        <svg class="forum-search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      </form>

      <!-- Right actions -->
      <div class="forum-header-actions">
        <!-- New thread button (desktop only) -->
<?php if (user_can('post_thread')): ?>        <a href="<?= AuthManager::is_authenticated() ? "/new" : "/login?next=/new" ?>" class="forum-new-thread-btn">
          <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
          <span><?= e($lang['nav_new_thread'] ?? 'New thread') ?></span>
        </a><?php endif; ?>

        <button type="button" class="forum-bell-btn" data-theme-toggle aria-label="Toggle dark mode">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>

        <!-- Notification bell -->
        <?php if (AuthManager::is_authenticated()): ?>
          <button class="forum-bell-btn" aria-label="<?= e($lang['nav_notifications'] ?? 'Notifications') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            <?php if ($notifCount > 0): ?><span class="forum-bell-badge"><?= $notifCount ?></span><?php endif; ?>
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
      <a href="/categories">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18v-18H3zM3 7v4h2V7H3zm4 0v4h2V7H7zm4 0v4h2V7H7zm4 0v4h2V7H7zm4 0v4h2V7H7zm4 0v4h2v-4h-4zm4 0v4h2v-4h-4zm4 0v4h2v-4h-4z"/></svg>
        <?= e($lang['nav_categories'] ?? 'Categories') ?>
      </a>
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <?= e($lang['nav_latest'] ?? 'Latest') ?>
      </a>
      <a href="/unread">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
        <?= e($lang['nav_unread'] ?? 'Unread') ?>
        <?php if ($unreadCount > 0): ?><span class="forum-nav-badge"><?= $unreadCount ?></span><?php endif; ?>
      </a>
 <?php foreach (\Moothold\Core\NavMenu::load() as $nl): ?>
      <a href="<?= e($nl['url']) ?>"><?= e($nl['label']) ?></a>
      <?php endforeach; ?>
      <?php if (AuthManager::is_authenticated()): ?>
        <a href="<?= AuthManager::is_authenticated() ? "/new" : "/login?next=/new" ?>">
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
    <!-- Keyboard shortcuts modal placeholder --_chrome_bottom.php should include this -->
    <div id="keyboard-shortcuts-modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="ks-modal-title" style="display:none;">
      <div class="modal-content">
        <button class="modal-close" aria-label="Close" onclick="document.getElementById('keyboard-shortcuts-modal').style.display='none'">&times;</button>
        <h2 id="ks-modal-title"><?= e($lang['keyboard_shortcuts'] ?? 'Keyboard Shortcuts') ?></h2>
        <ul>
          <li><kbd><kbd>j</kbd></kbd> / <kbd><kbd>k</kbd></kbd> - Navigate up/down</li>
          <li><kbd><kbd>enter</kbd></kbd> - Open selected thread</li>
          <li><kbd><kbd>u</kbd></kbd> - Go to unread</li>
          <li><kbd><kbd>l</kbd></kbd> / <kbd><kbd>/</kbd></kbd> - Focus search</li>
          <li><kbd><kbd>esc</kbd></kbd> - Close modal and return to page</li>
        </ul>
      </div>
    </div>