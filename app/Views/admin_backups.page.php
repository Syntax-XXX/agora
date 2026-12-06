<?php
/**
 * Moothold Forum — Admin Backups Page
 * 
 * Administrators-only panel for:
 * - Creating new backups
 * - Listing existing backups
 * - Downloading, restoring, deleting backups
 */


require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Moothold\Core\Auth\AuthManager;

// Require admin access
AuthManager::require_admin();

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';

$pageTitle = 'Backups';
$adminActive = 'backups';
$adminSubtitle = 'Create, download and restore backups.';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$redirect = '/admin/backups';

switch ($action) {
    case 'create_backup':
        // Create backup via AJAX
        $redirect = '/admin/backups?status=created';
        break;

    case 'download':
        $filename = $_POST['filename'] ?? '';
        if ($filename) {
            $bs = new \Moothold\Services\BackupService();
            $result = $bs->download($filename);
            if ($result['ok']) {
                // Force download
                header('Content-Description: File Transfer');
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . e($filename) . '"');
                header('Content-Length: ' . strlen($result['data']));
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                echo base64_decode($result['data']);
                exit;
            }
        }
        $redirect = '/admin/backups?status=error';
        break;

    case 'restore':
        $filename = $_POST['filename'] ?? '';
        if ($filename) {
            $bs = new \Moothold\Services\BackupService();
            $result = $bs->restore($filename);
            if ($result['ok']) {
                $redirect = '/admin/backups?status=restored';
            } else {
                $redirect = '/admin/backups?status=error';
            }
        } else {
            $redirect = '/admin/backups?status=error';
        }
        break;

    case 'delete':
        $filename = $_POST['filename'] ?? '';
        if ($filename) {
            $bs = new \Moothold\Services\BackupService();
            $result = $bs->delete($filename);
            if ($result['ok']) {
                $redirect = '/admin/backups?status=deleted';
            } else {
                $redirect = '/admin/backups?status=error';
            }
        } else {
            $redirect = '/admin/backups?status=error';
        }
        break;
}
?>
<?php $pageTitle='Backups'; $adminActive='backups'; $adminSubtitle='Create, download and restore backups.'; require __DIR__.'/_admin_top.php'; ?>

    <section class="admin-section">
      <div class="admin-section-header">
        <h2>Existing Backups</h2>
      </div>
      <div class="admin-table-wrapper">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Filename</th>
              <th>Size</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $bs = new \Moothold\Services\BackupService();
            $backups = $bs->listBackups();
            if (empty($backups)): ?>
              <tr>
                <td colspan="4" style="padding: var(--space-6); color: var(--text-muted);">No backups found</td>
              </tr>
            <?php else: ?>
              <?php foreach ($backups as $backup): ?>
                <tr>
                  <td><?= e($backup['filename']) ?></td>
                  <td><?= e($backup['size']) ?></td>
                  <td><?= e($backup['created']) ?></td>
                  <td>
                    <div class="admin-actions">
                      <form method="POST" action="/admin/backups" class="admin-action-form" style="display:inline;">
                        <input type="hidden" name="action" value="download">
                        <input type="hidden" name="filename" value="<?= e($backup['filename']) ?>">
                        <button type="submit" class="admin-action-btn btn btn-secondary">
                          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 9h-4a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2zm-2 4h2a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2v-4a2 2 0 0 1 2-2zM5 3h14v2H5V3zm0 4h14v2H5V7zm0 4h14v2H5v-2z"/></svg>
                          Download
                        </button>
                      </form>
                      <form method="POST" action="/admin/backups" class="admin-action-form" style="display:inline;" onsubmit="return confirm('Are you sure you want to restore \'<?= e($backup['filename']) ?>\'?');">
                        <input type="hidden" name="action" value="restore">
                        <input type="hidden" name="filename" value="<?= e($backup['filename']) ?>">
                        <button type="submit" class="admin-action-btn btn btn-primary">
                          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 14h18v2H3v-2zm0 4h12v2H3v-2zm0 4h16v2H3v-2z"/></svg>
                          Restore
                        </button>
                      </form>
                      <form method="POST" action="/admin/backups" class="admin-action-form" style="display:inline;" onclick="return confirm('Are you sure you want to delete \'<?= e($backup['filename']) ?>\'?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="filename" value="<?= e($backup['filename']) ?>">
                        <button type="submit" class="admin-action-btn btn btn-danger">
                          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 19a2 2 0 0 1-2-2H4a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2h-2z"/><path d="M9 5h6v2H9V5zm3 4h2v2h-2V9z"/></svg>
                          Delete
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="admin-section">
      <div class="admin-section-header">
        <h2>Create New Backup</h2>
      </div>
      <form method="POST" action="/admin/backups" class="admin-form" enctype="multipart/form-data">
        <input type="hidden" name="action" value="create_backup">
        <div class="setting-row">
          <label class="setting-label" for="backup_name">Backup name</label>
          <div class="setting-control">
            <input class="form-input" type="text" name="backup_name" id="backup_name" required>
          </div>
        </div>
        <div class="setting-row">
          <label class="setting-label" for="backup_include">Include</label>
          <div class="setting-control">
            <select class="form-select" name="backup_include" id="backup_include">
              <option value="database">Database</option>
              <option value="files">Files</option>
              <option value="both">Both</option>
            </select>
          </div>
        </div>
        <div class="admin-actions">
          <button type="submit" class="btn btn-primary">Create Backup</button>
          <button type="button" class="btn btn-secondary" onclick="window.location.href='/admin/backups'">Cancel</button>
        </div>
      </form>
    </section>
<?php require __DIR__.'/_admin_bottom.php'; ?>