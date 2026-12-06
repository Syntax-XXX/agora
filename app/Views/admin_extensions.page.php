<?php
/**
 * Moothold Forum — Extensions Management Page
 * 
 * Lists all installed extensions with their status
 * and provides enable/disable/uninstall actions.
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
require_once __DIR__ . '/../../app/Extension/ExtensionInterface.php';
require_once __DIR__ . '/../../app/Extension/Api.php';
require_once __DIR__ . '/../../app/Extension/ExtensionManager.php';
require_once __DIR__ . '/../../app/Extension/MigrationRunner.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Extension\ExtensionManager;

// Require admin access
AuthManager::require_admin();

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';
$manager = new ExtensionManager(__DIR__ . '/..');
$extensions = $manager->listExtensions();
$inSafeMode = $manager->isSafeMode();

$pageTitle = 'Extensions';
$adminActive = 'extensions';
$adminSubtitle = 'Install, enable and update extensions.';
?>
<?php $pageTitle='Extensions'; $adminActive='extensions'; $adminSubtitle='Install, enable and update extensions.'; require __DIR__.'/_admin_top.php'; ?>

<div class="admin-section">

    <?php if (!empty($extensions)): ?>
    <div class="admin-table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Version</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($extensions as $ext): ?>
                <tr>
                    <td>
                        <strong><?= e($ext['name']) ?></strong>
                        <br><span class="text-muted small"><?= e($ext['id']) ?></span>
                    </td>
                    <td><?= e($ext['version'] ?? 'unknown') ?></td>
                    <td>
                        <?php if ($ext['safe_mode_disabled']): ?>
                        <span class="badge badge-danger">Safe mode disabled</span>
                        <?php elseif ($ext['enabled']): ?>
                        <span class="badge badge-success">Enabled</span>
                        <?php else: ?>
                        <span class="badge badge-danger">Disabled</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if (!$ext['enabled'] && !$ext['safe_mode_disabled']): ?>
                        <form method="POST" action="/api/extensions/enable" class="admin-action-btn form-input">
                            <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
                            <button type="submit">Enable</button>
                        </form>
                        <?php elseif ($ext['enabled'] && !$inSafeMode): ?>
                        <form method="POST" action="/api/extensions/disable" class="admin-action-btn form-input">
                            <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
                            <button type="submit">Disable</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" action="/api/extensions/uninstall" class="admin-action-btn form-input" onsubmit="return confirm('Uninstall <?= e($ext['id']) ?>? This cannot be undone.');">
                            <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
                            <button type="submit">Uninstall</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Scripts placed before bottom require -->
<script>
// Extension management scripts
document.addEventListener('DOMContentLoaded', function() {
    // Disable buttons during safe mode
    const disabledBtns = document.querySelectorAll('.admin-action-btn:disable');
    disabledBtns.forEach(btn => btn.setAttribute('aria-disabled', 'true'));
});
</script>

<?php require __DIR__.'/_admin_bottom.php'; ?>