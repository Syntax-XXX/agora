<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
use Moothold\Core\Auth\AuthManager;

AuthManager::require_admin();
$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
?>
<?php $pageTitle='Logs'; $adminActive='logs'; $adminSubtitle='System activity and events'; require __DIR__.'/_admin_top.php'; ?>

<form method="GET" class="admin-section" action="/admin/logs">
  <div class="setting-row">
    <label class="setting-label" for="level">Level</label>
    <div class="setting-control">
      <select name="level" id="level" class="form-select">
        <option value="">All Levels</option>
        <option value="debug" <?= (isset($_GET['level']) && $_GET['level'] === 'debug') ? 'selected' : '' ?>>Debug</option>
        <option value="info" <?= (isset($_GET['level']) && $_GET['level'] === 'info') ? 'selected' : '' ?>>Info</option>
        <option value="warning" <?= (isset($_GET['level']) && $_GET['level'] === 'warning') ? 'selected' : '' ?>>Warning</option>
        <option value="error" <?= (isset($_GET['level']) && $_GET['level'] === 'error') ? 'selected' : '' ?>>Error</option>
      </select>
    </div>
  </div>
  <div class="setting-row">
    <label class="setting-label" for="channel">Channel</label>
    <div class="setting-control">
      <select name="channel" id="channel" class="form-select">
        <option value="">All Channels</option>
        <option value="system">System</option>
        <option value="application">Application</option>
        <option value="security">Security</option>
      </select>
    </div>
  </div>
  <div class="admin-actions">
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="/admin/logs" class="btn btn-secondary">Clear</a>
  </div>
</form>

<table class="admin-table-wrapper">
  <table class="admin-table">
    <thead>
      <tr>
        <th>Time</th>
        <th>Level</th>
        <th>Channel</th>
        <th>Message</th>
        <th>Context</th>
      </tr>
    </thead>
    <tbody>
      <!-- Log rows will be populated by PHP -->
      <?php foreach ($logs as $log): ?>
        <?php
        // Map log levels to badge classes per DESIGN.md
        $level_badge = match(strtolower($log['level'])) {
          'debug' => 'muted',
          'info' => 'accent',
          'warning' => 'highlight',
          'error', 'critical' => 'danger',
          default => 'muted'
        };
        ?>
        <tr>
          <td class="log-time"><span class="log-timestamp" style="font-family: var(--font-mono);"><?= e($log['timestamp']) ?></span></td>
          <td>
            <span class="badge badge-<?= e($level_badge) ?>">
              <?= e(ucfirst($log['level'])) ?>
            </span>
          </td>
          <td class="log-channel"><?= e($log['channel']) ?></td>
          <td class="log-message"><?= e($log['message']) ?></td>
          <td class="log-context"><span class="log-context" style="font-family: var(--font-mono);"><?= e($log['context']) ?></span></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</table>

<!-- Pagination -->
<div class="pagination">
  <?= $pagination ?? '' ?>
</div>

<script>
// Log table row click handler
document.addEventListener('DOMContentLoaded', function() {
  // Initialize search
  document.querySelector('#level')?.focus();
});
</script>

<?php require __DIR__.'/_admin_bottom.php'; ?>