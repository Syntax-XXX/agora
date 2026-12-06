<?php
/**
 * Moothold Forum — Forum Home Page
 * Displays the main forum home page with thread lists, categories, navigation.
 * Uses DESIGN.md §4 layout: 56px top bar, dense thread list rows, mobile bottom tabs.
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
$rawThreads = $db->getThreads();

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

// Load categories for sidebar
$categories = [];
try { $categories = $db->select('categories'); } catch (\Exception $e) { $categories = []; }
try {
    $catCounts = [];
    foreach ($db->select('threads') as $rawT) { $cid = $rawT['category_id'] ?? null; if ($cid !== null) { $catCounts[$cid] = ($catCounts[$cid] ?? 0) + 1; } }
    foreach ($categories as $ci => $cRow) { $categories[$ci]['thread_count'] = $catCounts[$cRow['id'] ?? null] ?? 0; }
} catch (\Exception $e) {}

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
        <!-- Thread list - dense rows -->
        <section class="thread-list" aria-label="<?= e($lang['nav_threads'] ?? 'Threads') ?>">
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

<?php require __DIR__ . '/_chrome_bottom.php'; ?>