<?php
/**
 * Moothold Forum — Forum Home Page
 * Displays the main forum home page with thread lists, categories, navigation.
 * Uses DESIGN.md §4 layout: 56px top bar, dense thread list rows, mobile bottom tabs.
 * Filter/sort bar: sticky, with sort tabs (Latest/Top/New/Unanswered) + category dropdown.
 * URL params: ?sort=latest|top|new|unanswered&cat=<id>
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

// Get latest threads from GBDB
require_once __DIR__ . '/../../app/Core/Database.php';
$db = \Moothold\Core\Database::getInstance();

// ── Read filter/sort params from URL ──────────────────────────────
$validSorts = ['latest', 'top', 'new', 'unanswered'];
$sort       = in_array($_GET['sort'] ?? '', $validSorts) ? $_GET['sort'] : 'latest';
$catParam   = $_GET['cat'] ?? ''; // empty = all categories, otherwise numeric id

// ── Load categories (needed for the dropdown) ─────────────────────
$categories = [];
try { $categories = $db->select('categories'); } catch (\Exception $e) { $categories = []; }

// Build category options: 'All categories' + each category
$catOptions = [['id' => '', 'name' => $lang['filter_all_cats'] ?? 'All categories']];
foreach ($categories as $c) {
    $catOptions[] = $c;
}

// ── Fetch threads with filter/sort ────────────────────────────────
$rawThreads = $db->getThreads($catParam, 100, 0, $sort);

// Build display-ready thread data
$threads = [];
foreach ($rawThreads as $t) {
    $author = '';
    $userId = $t['user_id'] ?? null;
    if ($userId) {
        $user = \Moothold\Core\Auth\User::findUserById((int)$userId);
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
        'excerpt' => trim(preg_replace('/\s+/', ' ', preg_replace('/[`*_#>\[\]]|^\s*[-+]\s+/m', '', (string)($t['content'] ?? '')))),
    ];
}
$unreadCount = 0; // TODO: implement unread tracking
$totalPages = 1;
$currentPage = 1;

// Compute stats from DB
$statsThreads = 0; $statsPosts = 0; $statsUsers = 0;
try { $statsThreads = count($db->select('threads')); } catch (\Exception $e) {}
try { $statsPosts = count($db->select('posts')); } catch (\Exception $e) {}
try { $statsUsers = count($db->select('users')); } catch (\Exception $e) {}
$config['stats_threads'] = $statsThreads;
$config['stats_posts'] = $statsPosts;
$config['stats_users'] = $statsUsers;
?>
<?php $pageTitle = ''; require __DIR__ . '/_chrome_top.php'; ?>
    <!-- ===== Main Content ===== -->
    <div class="forum-layout">
    <main class="forum-main">
      <div class="forum-container">
        <!-- Thread list filter/sort bar (sticky) -->
        <div class="thread-filter-bar" role="toolbar" aria-label="<?= e($lang['filter_sort_label'] ?? 'Sort and filter threads') ?>">
          <div class="sort-tabs" role="tablist" aria-label="<?= e($lang['sort_label'] ?? 'Sort threads') ?>">
            <?php
            $sortTabs = [
                'latest'      => $lang['sort_latest']      ?? 'Latest',
                'top'         => $lang['sort_top']         ?? 'Top',
                'new'         => $lang['sort_new']         ?? 'New',
                'unanswered'  => $lang['sort_unanswered']  ?? 'Unanswered',
            ];
            foreach ($sortTabs as $key => $label):
                $active = ($sort === $key) ? ' active' : '';
            ?>
              <a href="<?= e('/?sort=' . e($key) . ($catParam ? '&amp;cat=' . e($catParam) : '')) ?>"
                 class="sort-tab<?= $active ?>"
                 role="tab"
                 aria-selected="<?= $active ? 'true' : 'false' ?>"
                 aria-controls="thread-list">
                <?= e($label) ?>
              </a>
            <?php endforeach; ?>
          </div>
          <div class="category-filter">
            <label for="cat-select" class="sr-only"><?= e($lang['filter_category_label'] ?? 'Filter by category') ?></label>
            <select id="cat-select" class="form-control category-dropdown">
              <?php foreach ($catOptions as $opt):
                  $sel = ($catParam == $opt['id']) ? ' selected' : '';
              ?>
                <option value="<?= e($opt['id']) ?>"<?= $sel ?>>
                  <?= e($opt['name'] ?? '') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <!-- Thread list - dense rows -->
        <section class="thread-list" aria-label="<?= e($lang['nav_threads'] ?? 'Threads') ?>" id="thread-list">
          <?php if (empty($threads)): ?>
            <div class="empty-state" style="text-align:center;">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--text-faint)" stroke-width="1.5" style="margin:0 auto var(--space-4)" aria-hidden="true">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
              </svg>
              <?php $homeUser = AuthManager::is_authenticated() ? AuthManager::get_current_user() : null; $homeIsAdmin = $homeUser && (($homeUser->role ?? '') === 'admin' || !empty($homeUser->is_admin)); ?>
              <?php if ($homeIsAdmin && empty($categories)): ?>
                <h2 style="font-family:var(--font-display);font-weight:600;font-size:var(--text-xl);margin:0 0 var(--space-2)"><?= e($lang['home_empty_nocat_title'] ?? '') ?></h2>
                <p style="font-size:var(--text-sm);color:var(--text-muted);margin:0 0 var(--space-4)"><?= e($lang['home_empty_nocat_text'] ?? '') ?></p>
                <a href="/admin/categories" class="btn btn-primary"><?= e($lang['home_empty_nocat_btn'] ?? '') ?></a>
              <?php elseif ($homeUser): ?>
                <h2 style="font-family:var(--font-display);font-weight:600;font-size:var(--text-xl);margin:0 0 var(--space-2)"><?= e($lang['home_empty_title'] ?? '') ?></h2>
                <p style="font-size:var(--text-sm);color:var(--text-muted);margin:0 0 var(--space-4)"><?= e($lang['home_empty_member_text'] ?? '') ?></p>
                <a href="/new" class="btn btn-primary"><?= e($lang['home_empty_member_btn'] ?? '') ?></a>
              <?php else: ?>
                <h2 style="font-family:var(--font-display);font-weight:600;font-size:var(--text-xl);margin:0 0 var(--space-2)"><?= e($lang['home_empty_title'] ?? '') ?></h2>
                <p style="font-size:var(--text-sm);color:var(--text-muted);margin:0 0 var(--space-4)"><?= e($lang['home_empty_guest_text'] ?? '') ?></p>
                <a href="/login" class="btn btn-primary"><?= e($lang['home_empty_guest_btn'] ?? '') ?></a>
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
                  <div class="thread-meta">
                    <span class="thread-meta-item">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                      <?= e($thread['author'] ?? '') ?>
                    </span>
                    <span class="thread-meta-item">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                      <?= e($thread['reply_count'] ?? 0) ?>
                    </span>
                    <span class="thread-meta-item">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                      <?= e($thread['views'] ?? 0) ?>
                    </span>
                    <span class="thread-meta-item">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                      <?= e($thread['last_activity'] ?? '') ?>
                    </span>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </section>
      </div>
    </main>

    <aside class="forum-sidebar">
      <!-- Categories -->
      <section class="sidebar-section" aria-labelledby="categories-heading">
        <h3 id="categories-heading"><?= e($lang['nav_categories'] ?? 'Categories') ?></h3>
        <ul style="list-style:none; padding: 0 var(--space-4); margin: 0;">
          <?php if (!empty($categories)): ?>
            <?php foreach ($categories as $category):
                $cid = $category['id'] ?? '';
                $cname = $category['name'] ?? '';
                $ccolor = $category['color'] ?? '';
                $count = $category['thread_count'] ?? 0;
            ?>
              <li>
                <div class="category-item">
                  <span class="category-dot" style="background:<?= e($ccolor) ?>"></span>
                  <a href="<?= e('/?sort=' . e($sort) . '&amp;cat=' . e($cid)) ?>" style="text-decoration:none;color:inherit;flex:1;min-width:0">
                    <span class="category-name"><?= e($cname) ?></span>
                  </a>
                  <span class="category-count"><?= e($count) ?></span>
                </div>
              </li>
            <?php endforeach; ?>
          <?php else: ?>
            <li style="padding:var(--space-4);text-align:center;font-size:var(--text-sm);color:var(--text-muted);"><?= e($lang['home_empty_nocat_text'] ?? '') ?></li>
          <?php endif; ?>
        </ul>
      </section>

      <!-- Forum statistics -->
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
        <ul style="list-style:none; padding: 0 var(--space-4); margin: 0;">
          <?php if (!empty($threads)): ?>
            <?php $latestThreads = array_slice($threads, 0, 5); ?>
            <?php foreach ($latestThreads as $index => $thread): ?>
              <li style="border-top:<?= $index === 0 ? 'none' : 'var(--border-width) solid var(--border)' ?>; padding:<?= $index === 0 ? '0' : 'var(--space-2)' ?> 0;">
                <div class="latest-item">
                  <a href="/t/<?= e($thread['id'] ?? '') ?>"><?= e($thread['title'] ?? '') ?></a>
                  <span style="font-size:var(--text-xs);color:var(--text-muted);"><?= e($thread['relative_time'] ?? '') ?></span>
                </div>
              </li>
            <?php endforeach; ?>
          <?php else: ?>
            <li style="padding:var(--space-4);text-align:center;font-size:var(--text-sm);color:var(--text-muted);"><?= e($lang['msg_info'] ?? 'No new threads yet.') ?></li>
          <?php endif; ?>
        </ul>
      </section>
    </aside>
    </div>

<?php require __DIR__ . '/_chrome_bottom.php'; ?>
