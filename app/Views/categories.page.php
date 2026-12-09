<?php
/**
 * Moothold Forum — Categories List Page
 * Displays all categories with thread counts and latest threads.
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

// Fetch categories with thread counts
require_once __DIR__ . '/../../app/Core/Database.php';
$db = \Moothold\Core\Database::getInstance();

$categories = [];
try {
    $rawCategories = $db->select('categories');
    foreach ($rawCategories as $cat) {
        $catId = $cat['id'] ?? 0;
        $threadCount = 0;
        $latestThread = null;
        try {
            $threads = $db->getThreads();
            foreach ($threads as $t) {
                if (($t['category_id'] ?? 0) == $catId) {
                    $threadCount++;
                    if (!$latestThread) { $latestThread = $t; }
                }
            }
        } catch (\Exception $e) {}
        
        $categories[] = [
            'id' => $catId,
            'name' => $cat['name'] ?? '',
            'description' => $cat['description'] ?? '',
            'color' => $cat['color'] ?? '#6366f1',
            'icon' => $cat['icon'] ?? 'folder',
            'thread_count' => $threadCount,
            'latest_thread' => $latestThread,
        ];
    }
} catch (\Exception $e) { $categories = []; }
?>
<?php $pageTitle = $lang['nav_categories'] ?? 'Categories'; require __DIR__ . '/_chrome_top.php'; ?>
    <!-- ===== Main Content ===== -->
    <div class="forum-layout">
    <main class="forum-main">
      <div class="forum-container">
        <header class="page-header" style="margin-bottom: var(--space-6);">
          <h1 style="font-family: var(--font-display); font-weight: 700; font-size: var(--text-3xl); margin: 0 0 var(--space-2);">
            <?= e($lang['nav_categories'] ?? 'Categories') ?>
          </h1>
          <p style="color: var(--text-muted); margin: 0; font-size: var(--text-lg);">
            <?= e($lang['categories_subtitle'] ?? 'Browse all forum categories') ?>
          </p>
        </header>

        <?php if (empty($categories)): ?>
          <div class="empty-state" style="text-align: center; padding: var(--space-12) var(--space-4);">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="var(--text-faint)" stroke-width="1.5" style="margin: 0 auto var(--space-4);" aria-hidden="true">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>
            </svg>
            <h2 style="font-family: var(--font-display); font-weight: 600; font-size: var(--text-xl); margin-bottom: var(--space-2);">
              <?= e($lang['home_empty_nocat_title'] ?? 'No categories yet') ?>
            </h2>
            <p style="font-size: var(--text-sm); color: var(--text-muted); margin-bottom: var(--space-4);">
              <?= e($lang['home_empty_nocat_text'] ?? 'The forum has no categories yet.') ?>
            </p>
            <?php $homeUser = AuthManager::is_authenticated() ? AuthManager::get_current_user() : null; $homeIsAdmin = $homeUser && (($homeUser->role ?? '') === 'admin' || !empty($homeUser->is_admin)); ?>
            <?php if ($homeIsAdmin): ?>
              <a href="/admin/categories" class="btn btn-primary">
                <?= e($lang['home_empty_nocat_btn'] ?? 'Create a category') ?>
              </a>
            <?php else: ?>
              <a href="/" class="btn btn-primary">
                <?= e($lang['home_empty_guest_btn'] ?? 'Back to forum') ?>
              </a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="categories-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: var(--space-4);">
            <?php foreach ($categories as $category): 
                $cid = $category['id'] ?? 0;
                $cname = $category['name'] ?? '';
                $cdesc = $category['description'] ?? '';
                $ccolor = $category['color'] ?? '#6366f1';
                $ciconId = $category['icon'] ?? 'folder';
                $count = $category['thread_count'] ?? 0;
                $latest = $category['latest_thread'] ?? null;
                $iconPaths = [
                  'folder' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
                  'chat' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
                  'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
                  'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
                  'heart' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
                  'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
                  'tag' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
                  'globe' => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
                  'music' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
                  'video' => '<polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>',
                  'image' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
                  'code' => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
                  'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82-.33l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1.82-.33l-.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
                  'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
                  'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
                  'briefcase' => '<rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
                  'layers' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
                  'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
                  'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
                  'mail' => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
                  'lock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
                  'unlock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9 0v4"/>',
                  'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
                  'eye-off' => '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>',
                  'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
                  'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
                ];
                $cicon = $iconPaths[$ciconId] ?? $iconPaths['folder'];
            ?>
              <article class="category-card" style="background: var(--surface); border: var(--border-width) solid var(--border); border-radius: var(--radius-panel); padding: var(--space-4); transition: border-color var(--transition-fast), box-shadow var(--transition-fast);" onmouseover="this.style.borderColor='var(--accent)'; this.style.boxShadow='var(--shadow-card)'" onmouseout="this.style.borderColor='var(--border)'; this.style.boxShadow='none'">
                <div class="category-card-header" style="display: flex; align-items: flex-start; gap: var(--space-3); margin-bottom: var(--space-2);">
                  <div class="category-icon" style="width: 40px; height: 40px; border-radius: var(--radius-control); background: <?= e($ccolor) ?>20; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: <?= e($ccolor) ?>;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><?= e($cicon) ?></svg>
                  </div>
                  <div class="category-info" style="flex: 1; min-width: 0;">
                    <h3 style="font-family: var(--font-display); font-weight: 600; font-size: var(--text-lg); margin: 0 0 var(--space-1);">
                      <a href="/c/<?= e($cid) ?>" style="text-decoration: none; color: inherit;"><?= e($cname) ?></a>
                    </h3>
                    <?php if ($cdesc): ?>
                      <p style="font-size: var(--text-sm); color: var(--text-muted); margin: 0 0 var(--space-2); line-height: 1.5;"><?= e($cdesc) ?></p>
                    <?php endif; ?>
                  </div>
                </div>
                
                <div class="category-stats" style="display: flex; align-items: center; justify-content: space-between; padding-top: var(--space-3); border-top: var(--border-width) solid var(--border); font-size: var(--text-sm); color: var(--text-muted);">
                  <span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="vertical-align: -2px; margin-right: 4px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <?= e($count) ?> <?= $count === 1 ? ($lang['category_thread_singular'] ?? 'thread') : ($lang['category_thread_plural'] ?? 'threads') ?>
                  </span>
                  <?php if ($latest): 
                      $ltitle = $latest['title'] ?? '';
                      $lauthor = $latest['author_name'] ?? ($latest['author'] ?? 'Unknown');
                      $luserId = $latest['user_id'] ?? null;
                      if ($luserId) {
                          $luser = \Moothold\Core\Auth\User::findUserById((int)$luserId);
                          if ($luser) $lauthor = $luser->username;
                      }
                      $lrelative = 'Just now';
                      $lcreatedAt = $latest['created_at'] ?? date('Y-m-d H:i:s');
                      $ldiff = time() - strtotime($lcreatedAt);
                      if ($ldiff < 60) $lrelative = 'Just now';
                      elseif ($ldiff < 3600) $lrelative = floor($ldiff / 60) . 'm ago';
                      elseif ($ldiff < 86400) $lrelative = floor($ldiff / 3600) . 'h ago';
                      else $lrelative = floor($ldiff / 86400) . 'd ago';
                  ?>
                    <a href="/t/<?= e($latest['id'] ?? 0) ?>" class="latest-thread-link" style="display: flex; flex-direction: column; align-items: flex-end; gap: 2px; text-decoration: none; color: var(--text-muted); max-width: 60%; text-align: right;">
                      <span style="font-size: var(--text-xs); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= e($ltitle) ?></span>
                      <span style="font-size: var(--text-xs);"><?= e($lrelative) ?></span>
                    </a>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </main>

    <aside class="forum-sidebar">
      <!-- Quick stats -->
      <section class="sidebar-section" aria-labelledby="stats-heading">
        <h3 id="stats-heading"><?= e($lang['nav_stats'] ?? 'Statistics') ?></h3>
        <div class="stats-bar">
          <?php
          $statsThreads = 0; $statsPosts = 0; $statsUsers = 0;
          try { $statsThreads = count($db->select('threads')); } catch (\Exception $e) {}
          try { $statsPosts = count($db->select('posts')); } catch (\Exception $e) {}
          try { $statsUsers = count($db->select('users')); } catch (\Exception $e) {}
          ?>
          <div class="stat-item">
            <span class="stat-number"><?= e($statsThreads) ?></span>
            <span class="stat-label"><?= e($lang['stat_threads'] ?? 'Threads') ?></span>
          </div>
          <div class="stat-item">
            <span class="stat-number"><?= e($statsPosts) ?></span>
            <span class="stat-label"><?= e($lang['stat_posts'] ?? 'Posts') ?></span>
          </div>
          <div class="stat-item">
            <span class="stat-number"><?= e($statsUsers) ?></span>
            <span class="stat-label"><?= e($lang['stat_users'] ?? 'Users') ?></span>
          </div>
        </div>
      </section>
    </aside>
    </div>
<?php require __DIR__ . '/_chrome_bottom.php'; ?>