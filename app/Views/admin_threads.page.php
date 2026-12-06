<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Thread Management</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <a href="/">← Forum</a>
            <a href="/admin/threads" class="active">Thread Management</a>
            <a href="/admin/users">Users</a>
            <a href="/admin/categories">Categories</a>
            <a href="/admin/settings">Settings</a>
            <a href="/admin/logs">Logs</a>
            <a href="/admin/backups">Backups</a>
        </aside>
        <main class="admin-content">
            <h1>Thread Management</h1>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Replies</th>
                        <th>Views</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($threads as $t): ?>
                        <tr>
                            <td><?= e($t['id'] ?? '') ?></td>
                            <td><a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a></td>
                            <td><?= e($t['author_name'] ?? 'Unknown') ?></td>
                            <td><?= e($t['category_name'] ?? '') ?></td>
                            <td><?= e($t['reply_count'] ?? 0) ?></td>
                            <td><?= e($t['views'] ?? 0) ?></td>
                            <td><?= e($t['created_at'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </main>
    </div>
</body>
</html>
