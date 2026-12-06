<?php
/**
 * Moothold Forum — Admin Panel
 * 
 * Administrators-only panel for:
 * - Thread moderation (pin/unpin, lock/unlock, delete)
 * - User management (list, suspend, promote, delete)
 * - Settings (forum name, theme, maintenance mode)
 * - Extension management
 * - Logs and backups
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Moothold\Core\Auth\AuthManager;

// Require admin access
AuthManager::require_admin();

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';

// Handle actions
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$redirect = '';

switch ($action) {
    case 'pin_thread':
    case 'unpin_thread':
    case 'lock_thread':
    case 'unlock_thread':
    case 'delete_thread':
        // Thread moderation actions
        $redirect = '/admin';
        break;

    case 'suspend_user':
    case 'unsuspend_user':
    case 'promote_user':
    case 'delete_user':
        // User management actions
        $redirect = '/admin/users';
        break;

    case 'update_settings':
        // Update forum settings
        $redirect = '/admin';
        break;

    case 'backup':
        // Create backup
        $redirect = '/admin';
        break;
}
?>
<?php $pageTitle='Dashboard'; $adminActive='dashboard'; $adminSubtitle='Overview of your forum'; require __DIR__.'/_admin_top.php'; ?>
<?php
$__db = \Moothold\Core\Database::getInstance();
$__cfg = (function () { $f = __DIR__ . '/../../storage/app.config.json'; return is_file($f) ? (json_decode(file_get_contents($f), true) ?: []) : []; })();
$__threads = []; $__cats = [];
try { $__threads = $__db->getThreads(); } catch (\Throwable $e) {}
try { $__cats = $__db->select('categories'); } catch (\Throwable $e) {}
$__name = trim((string)($__cfg['forum_name'] ?? ''));
$__checks = [
  ['Forum name set', $__name !== '' && !in_array(strtolower($__name), ['moothold', 'moothold forum'], true), '/admin/settings', 'Set name'],
  ['First category created', count($__cats) > 0, '/admin/categories', 'Create category'],
  ['Legal pages filled in', !empty($__cfg['legal_imprint']), '/admin/legal', 'Edit'],
  ['First thread posted', count($__threads) > 0, '/new', 'Start thread'],
];
$__done = count(array_filter($__checks, fn($c) => $c[1]));
usort($__threads, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
$__recent = array_slice($__threads, 0, 5);
?>
<div class="admin-section admin-section--dashboard">
  <div class="stats-grid">
    <div class="stat-card"><div class="stat-info"><span class="stat-value"><?= e($stats['total_threads'] ?? '0') ?></span><span class="stat-label">Threads</span></div></div>
    <div class="stat-card"><div class="stat-info"><span class="stat-value"><?= e($stats['total_users'] ?? '0') ?></span><span class="stat-label">Users</span></div></div>
    <div class="stat-card"><div class="stat-info"><span class="stat-value"><?= count($__cats) ?></span><span class="stat-label">Categories</span></div></div>
  </div>

  <div class="dash-grid">
    <section class="dash-card">
      <h3>Getting started <span class="dash-count"><?= $__done ?>/<?= count($__checks) ?></span></h3>
      <ul class="checklist">
        <?php foreach ($__checks as [$label, $ok, $href, $cta]): ?>
          <li class="<?= $ok ? 'done' : '' ?>">
            <span class="check-mark" aria-hidden="true"><?= $ok ? '&#10003;' : '' ?></span>
            <span class="check-label"><?= e($label) ?></span>
            <?php if (!$ok): ?><a class="btn btn-secondary btn-sm" href="<?= e($href) ?>"><?= e($cta) ?></a><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="dash-card">
      <h3>Recent activity</h3>
      <?php if (!$__recent): ?>
        <p class="dash-empty">No threads yet. Activity appears here once your members start posting.</p>
      <?php else: ?>
        <ul class="activity">
          <?php foreach ($__recent as $t): ?>
            <li><a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a><span><?= e(substr((string)($t['created_at'] ?? ''), 0, 16)) ?></span></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>
  </div>
  <!-- View slot: admin.dashboard.widgets -->
</div>
<?php require __DIR__.'/_admin_bottom.php'; ?>
