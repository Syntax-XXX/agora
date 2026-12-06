<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Settings</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <a href="/">← Forum</a>
            <a href="/admin/threads">Thread Management</a>
            <a href="/admin/users">Users</a>
            <a href="/admin/categories">Categories</a>
            <a href="/admin/settings" class="active">Settings</a>
            <a href="/admin/logs">Logs</a>
            <a href="/admin/backups">Backups</a>
        </aside>
        <main class="admin-content">
            <h1>Forum Settings</h1>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <div class="card">
                <form method="POST" action="/admin/settings">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="forum_name">Forum Name</label>
                        <input type="text" id="forum_name" name="forum_name"
                               value="<?= e($config['forum_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="site_name">Site Name</label>
                        <input type="text" id="site_name" name="site_name"
                               value="<?= e($config['site_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="registration_mode">Registration Mode</label>
                        <select id="registration_mode" name="registration_mode">
                            <option value="public" <?= ($config['registration_mode'] ?? 'public') === 'public' ? 'selected' : '' ?>>Public</option>
                            <option value="invite" <?= ($config['registration_mode'] ?? 'public') === 'invite' ? 'selected' : '' ?>>Invite Only</option>
                            <option value="closed" <?= ($config['registration_mode'] ?? 'public') === 'closed' ? 'selected' : '' ?>>Closed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="maintenance_mode"
                                   <?= ($config['maintenance_mode'] ?? false) ? 'checked' : '' ?>>
                            Maintenance Mode
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="max_threads_per_page">Threads Per Page</label>
                        <input type="number" id="max_threads_per_page" name="max_threads_per_page"
                               value="<?= $config['max_threads_per_page'] ?? 20 ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
