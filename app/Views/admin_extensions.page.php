<?php
/**
 * Agora Forum — Extensions Management Page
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

use Agora\Core\Auth\AuthManager;
use Agora\Extension\ExtensionManager;

// Require admin access
AuthManager::require_admin();

$lang = require __DIR__ . '/../../app/Lang/en.php';
$theme = $_COOKIE['agora_theme'] ?? 'light';
$manager = new ExtensionManager(__DIR__ . '/..');
$extensions = $manager->listExtensions();
$inSafeMode = $manager->isSafeMode();

?>
<!DOCTYPE html>
<html lang="de" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Extensions | <?= e($lang['forum_name'] ?? 'Agora') ?> Admin</title>
    <link rel="stylesheet" href="/assets/css/agora_design.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body class="admin-page">

    <!-- Admin sidebar -->
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <a href="/" class="logo">
                <span class="logo-text"><?= e($lang['forum_name'] ?? 'Agora') ?></span>
                <span class="logo-badge">Admin</span>
            </a>
        </div>
        <nav class="sidebar-nav">
            <a href="/admin" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Dashboard
            </a>
            <a href="/admin/extensions" class="nav-link active">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                Extensions
            </a>
            <div class="sidebar-divider"></div>
            <a href="/" class="nav-link">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                View Forum
            </a>
            <form method="POST" action="/logout" class="logout-form">
                <button type="submit" name="action" value="logout" class="nav-link logout">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    Logout
                </button>
            </form>
        </nav>
    </aside>

    <!-- Admin content -->
    <main class="admin-main">
        <div class="admin-container">
            <div class="admin-header">
                <h1>
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                    Extensions
                </h1>
                <div class="admin-user">
                    Logged in as: <strong><?= e(AuthManager::get_current_user()?->username ?? 'Unknown') ?></strong>
                </div>
            </div>

            <!-- Safe mode banner -->
            <?php if ($inSafeMode): ?>
            <div class="alert alert-warning">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <strong>Safe Mode is ON</strong> — disabled extensions cannot be enabled until safe mode is turned off.
                <form method="POST" action="/api/extensions/safe-mode" style="display:inline;">
                    <input type="hidden" name="action" value="off">
                    <button type="submit" class="btn btn-sm">Turn off Safe Mode</button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Extensions table -->
            <div class="admin-section">
                <h2>Installed Extensions (<?= count($extensions) ?>)</h2>

                <?php if (empty($extensions)): ?>
                <div class="alert alert-info">No extensions installed. Upload a .zip extension package to get started.</div>
                <?php else: ?>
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
                                <span class="ext-id"><?= e($ext['id']) ?></span>
                            </td>
                            <td><?= e($ext['version']) ?></td>
                            <td>
                                <?php if ($ext['safe_mode_disabled']): ?>
                                <span class="badge badge-warning">Disabled (Safe Mode)</span>
                                <?php elseif ($ext['enabled']): ?>
                                <span class="badge badge-success">Enabled</span>
                                <?php else: ?>
                                <span class="badge badge-danger">Disabled</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions">
                                <?php if (!$ext['enabled'] && !$ext['safe_mode_disabled']): ?>
                                <form method="POST" action="/api/extensions/enable" style="display:inline;">
                                    <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
                                    <button type="submit" class="btn btn-sm btn-primary">Enable</button>
                                </form>
                                <?php elseif ($ext['enabled'] && !$inSafeMode): ?>
                                <form method="POST" action="/api/extensions/disable" style="display:inline;">
                                    <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
                                    <button type="submit" class="btn btn-sm btn-warning">Disable</button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" action="/api/extensions/uninstall" style="display:inline;" onsubmit="return confirm('Uninstall <?= e($ext['id']) ?>? This cannot be undone.');">
                                    <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Uninstall</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </main>

</body>
</html>
