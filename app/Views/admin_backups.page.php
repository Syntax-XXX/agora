<?php
/**
 * Agora Forum — Admin Backups Page
 * 
 * Administrators-only panel for:
 * - Creating new backups
 * - Listing existing backups
 * - Downloading, restoring, deleting backups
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
$redirect = '/admin/backups';

switch ($action) {
    case 'create_backup':
        // Create backup via AJAX
        $redirect = '/admin/backups?status=created';
        break;

    case 'download':
        $filename = $_POST['filename'] ?? '';
        if ($filename) {
            $bs = new \Agora\Services\BackupService();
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
            $bs = new \Agora\Services\BackupService();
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
            $filePath = __DIR__ . '/../../app/Services/../../storage/backups/' . $filename;
            if (file_exists($filePath)) {
                unlink($filePath);
            }
        }
        $redirect = '/admin/backups';
        break;
}
?><!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Backups</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
    <script src="/assets/js/admin_interactions.js" defer></script>
</head>
<body class="admin-page">

    <!-- Admin Layout -->
    <div class="admin-layout">

        <!-- Admin Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <a href="/" class="logo">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v8l6 4L12 21V5l-6 4V3z"/><circle cx="12" cy="12" r="10"/></svg>
                    <span>Agora</span>
                </a>
            </div>

            <nav class="admin-nav">
                <ul>
                    <li>
                        <a href="/admin/threads" class="<?= $_GET['page'] ?? '' === 'threads' ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-4z"/></svg>
                            <span>Threads</span>
                        </a>
                    </li>
                    <li>
                        <a href="/admin/users" class="<?= $_GET['page'] ?? '' === 'users' ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1l4 28a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2L27 5l-4-28z"/></svg>
                            <span>Users</span>
                        </a>
                    </li>
                    <li>
                        <a href="/admin/categories" class="<?= $_GET['page'] ?? '' === 'categories' ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v8l6 4L12 21V5l-6 4V3z"/><circle cx="12" cy="12" r="10"/></svg>
                            <span>Categories</span>
                        </a>
                    </li>
                    <li>
                        <a href="/admin/settings" class="<?= $_GET['page'] ?? '' === 'settings' ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            <span>Settings</span>
                        </a>
                    </li>
                    <li>
                        <a href="/admin/logs" class="<?= $_GET['page'] ?? '' === 'logs' ? 'active' : '' ?>">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-4z"/></svg>
                            <span>Logs</span>
                        </a>
                    </li>
                    <li>
                        <a href="/admin/backups" class="active">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            <span>Backups</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar-footer">
                <div class="admin-user-info">
                    <span class="admin-user">Admin</span>
                </div>
            </div>
        </aside>

        <!-- Admin Content -->
        <main class="admin-content">

            <!-- Page Header -->
            <header class="admin-page-header">
                <h1>Backups</h1>
                <p>Manage data backups for the forum</p>
            </header>

            <!-- Create Backup Section -->
            <section class="admin-section">
                <h2>Create Backup</h2>
                <div class="backup-create">
                    <button id="createBackupBtn" class="btn btn-primary">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" id="createBackupSpinner" style="display:none;"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2v4l10 6L2 12z" stroke-opacity="0.75"/></svg>
                        <span>Create Backup</span>
                    </button>
                    <div id="backupStatus" class="backup-status"></div>
                </div>
            </section>

            <!-- Existing Backups Section -->
            <section class="admin-section">
                <h2>Existing Backups</h2>
                <?php
                $backupService = new \Agora\Services\BackupService();
                $backups = $backupService->listBackups();
                ?>
                <div class="backups-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Size</th>
                                <th>Type</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($backups)): ?>
                                <tr>
                                    <td colspan="4" class="empty-state">
                                        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity: 0.5;"><path d="M3 12a9 9 0 1 0 9-9A9.75 9.75 0 0 0 3 12Zm4.5-5.25a4.5 4.5 0 1 1 0 9 4.5 4.5 0 0 1 0-9Z"/></svg>
                                        <p>No backups found</p>
                                        <p>Create your first backup above</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($backups as $backup): ?>
                                    <tr>
                                        <td><?= e($backup['date']) ?></td>
                                        <td><?= format_size(e($backup['size'])) ?></td>
                                        <td>Full</td>
                                        <td>
                                            <div class="actions-dropdown">
                                                <button class="action-btn" onclick="event.stopPropagation(); showBackupActions(<?= $backup['name'] ?>)">
                                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                                </button>
                                                <div class="actions-menu" id="actions-menu-<?= $backup['name'] ?>">
                                                    <button class="action-item" onclick="event.stopPropagation(); restoreBackup(<? json_encode($backup['name']) ?>)">Restore</button>
                                                    <button class="action-item" onclick="event.stopPropagation(); downloadBackup(<? json_encode($backup['name']) ?>)">Download</button>
                                                    <button class="action-item dangerous" onclick="event.stopPropagation(); deleteBackup(<? json_encode($backup['name']) ?>)">Delete</button>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteConfirmModal" class="modal">
        <div class="modal-content">
            <h3>Delete Backup</h3>
            <p>Are you sure you want to delete this backup? This action cannot be undone.</p>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="hideDeleteConfirm()">Cancel</button>
                <button class="btn btn-danger" id="confirmDeleteBtn">Delete</button>
            </div>
        </div>
    </div>

    <script>
    // Backup creation with progress indicator
    document.getElementById('createBackupBtn').addEventListener('click', function() {
        const btn = this;
        const spinner = document.getElementById('createBackupSpinner');
        const statusDiv = document.getElementById('backupStatus');
        
        // Show spinner, hide text
        spinner.style.display = 'block';
        btn.querySelector('span').style.display = 'none';
        btn.disabled = true;
        statusDiv.innerHTML = '<p>Creating backup...</p>';
        
        fetch('/admin/backups?action=create_backup', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            spinner.style.display = 'none';
            btn.querySelector('span').style.display = 'inline';
            btn.disabled = false;
            
            if (data.ok) {
                statusDiv.innerHTML = '<p class="success">Backup created successfully!</p>';
                // Redirect after short delay
                setTimeout(() => {
                    window.location.href = '/admin/backups';
                }, 1500);
            } else {
                statusDiv.innerHTML = '<p class="error">Error: ' + (data.message || 'Unknown error') + '</p>';
            }
        })
        .catch(error => {
            spinner.style.display = 'none';
            btn.querySelector('span').style.display = 'inline';
            btn.disabled = false;
            statusDiv.innerHTML = '<p class="error">Error creating backup</p>';
        });
    });

    // Format size helper
    function format_size(bytes) {
        if (bytes === 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    // Download backup
    function downloadBackup(filename) {
        fetch('/admin/backups?action=download&filename=' + encodeURIComponent(filename), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.ok && data.data) {
                const link = document.createElement('a');
                link.href = 'data:application/zip;base64,' + data.data;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                alert('Error: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            alert('Error downloading backup');
        });
    }

    // Restore backup with confirmation
    function restoreBackup(filename) {
        if (confirm('Are you sure you want to restore this backup? This will replace current data.')) {
            fetch('/admin/backups?action=restore', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'filename=' + encodeURIComponent(filename)
            })
            .then(response => response.json())
            .then(data => {
                if (data.ok) {
                    alert('Backup restored successfully!');
                    window.location.href = '/admin/backups';
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Error restoring backup');
            });
        }
    }

    // Delete backup with confirmation
    function deleteBackup(filename) {
        // Show confirmation modal
        const modal = document.getElementById('deleteConfirmModal');
        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        
        // Set the filename to delete
        confirmDeleteBtn.onclick = function() {
            fetch('/admin/backups?action=delete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: 'filename=' + encodeURIComponent(filename)
            })
            .then(response => response.json())
            .then(data => {
                hideDeleteConfirm();
                if (data.ok) {
                    alert('Backup deleted successfully!');
                    window.location.href = '/admin/backups';
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                hideDeleteConfirm();
                alert('Error deleting backup');
            });
        };
        
        modal.style.display = 'block';
    }

    function hideDeleteConfirm() {
        const modal = document.getElementById('deleteConfirmModal');
        modal.style.display = 'none';
    }

    // Close modal on outside click
    window.addEventListener('click', function(e) {
        const modal = document.getElementById('deleteConfirmModal');
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
    </script>
</body>
</html>