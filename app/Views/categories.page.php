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
                $count = $category['thread_count'] ?? 0;
                $latest = $category['latest_thread'] ?? null;
            ?>
              <article class="category-card" style="background: var(--surface); border: var(--border-width) solid var(--border); border-radius: var(--radius-panel); padding: var(--space-4); transition: border-color var(--transition-fast), box-shadow var(--transition-fast);" onmouseover="this.style.borderColor='var(--accent)'; this.style.boxShadow='var(--shadow-card)'" onmouseout="this.style.borderColor='var(--border)'; this.style.boxShadow='none'">
                <div class="category-card-header" style="display: flex; align-items: flex-start; gap: var(--space-3); margin-bottom: var(--space-2);">
                  <div class="category-icon" style="width: 40px; height: 40px; border-radius: var(--radius-control); background: <?= e($ccolor) ?>20; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: <?= e($ccolor) ?>;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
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