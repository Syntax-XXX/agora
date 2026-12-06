<?php
/**
 * Moothold Forum — Category Threads Page
 * Displays threads filtered by category.
 * Uses DESIGN.md §4 layout.
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Moothold\Core\Auth\AuthManager;

// Load language
$langFile = __DIR__ . '/../../app/Lang/en.php';
$lang = [];
if (function_exists("moothold_lang")) { $lang = moothold_lang(); } elseif (file_exists($langFile)) { $lang = require $langFile; }

// Load config for forum name
$configFile = __DIR__ . '/../../storage/app.config.json';
$config = [];
if (file_exists($configFile)) { $config = json_decode(file_get_contents($configFile), true) ?: []; }
$forumName = $config['forum_name'] ?? $config['site_name'] ?? $lang['forum_name'] ?? 'Moothold Forum';

// Get theme
$theme = $_COOKIE['moothold_theme'] ?? 'light';
if ($theme === 'system') { $theme = 'light'; }

$unreadCount = 0; // TODO: implement unread tracking
$totalPages = 1;
$currentPage = 1;
?>
<?php $pageTitle = 'Category'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<?php if (empty($category ?? [])): ?>
  <div class="empty-state"><h2><?= e($lang['category_empty_title'] ?? 'No threads yet') ?></h2><p><?= e($lang['category_empty_desc'] ?? 'Be the first to start a discussion in this category!') ?></p>
  <?php if (AuthManager::is_authenticated()): ?>
    <a href="/new" class="btn btn-primary"><?= e($lang['forum_start_thread'] ?? 'Start Thread') ?></a>
  <?php endif; ?></div>
<?php else: ?>
<ul class="row-list">
<?php foreach ($threads as $thread): ?>
  <li><a href="/t/<?= e($thread['id'] ?? '') ?>"><?= e($thread['title'] ?? '') ?></a>
  <span class="meta"><?= e($thread['author'] ?? '') ?><?= !empty($thread['category']) ? ' · ' . e($thread['category']) : '' ?></span></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>