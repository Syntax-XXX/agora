<?php
/**
 * Agora Forum — Admin Panel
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

use Agora\Core\Auth\AuthManager;

// Require admin access
AuthManager::require_admin();

$lang = require __DIR__ . '/../../app/Lang/en.php';
$theme = $_COOKIE['agora_theme'] ?? 'light';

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
<!-- Admin content -->
<div class="admin-section admin-section--dashboard">

  <!-- Stats cards -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon stat-icon-primary">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      </div>
      <div class="stat-info">
        <span class="stat-value"><?= e($stats['total_threads'] ?? '0') ?></span>
        <span class="stat-label"><?= e($lang['admin_total_threads'] ?? 'Total Threads') ?></span>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon stat-icon-success">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      </div>
      <div class="stat-info">
        <span class="stat-value"><?= e($stats['total_users'] ?? '0') ?></span>
        <span class="stat-label"><?= e($lang['admin_total_users'] ?? 'Total Users') ?></span>
      </div>
    </div>
  </div>

  <!-- View slot: admin.dashboard.widgets -->

  <!-- Admin actions -->
  <div class="admin-actions">
    <button class="admin-action-btn" name="action" value="backup">Create Backup</button>
    <button class="admin-action-btn danger" name="action" value="reset_settings">Reset Settings</button>
  </div>
</div>

<?php require __DIR__.'/_admin_bottom.php'; ?>