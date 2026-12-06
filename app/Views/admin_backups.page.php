<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Backups</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <a href="/">← Forum</a>
            <a href="/admin/threads">Thread Management</a>
            <a href="/admin/users">Users</a>
            <a href="/admin/categories">Categories</a>
            <a href="/admin/settings">Settings</a>
            <a href="/admin/logs">Logs</a>
            <a href="/admin/backups" class="active">Backups</a>
        </aside>
        <main class="admin-content">
            <h1>Backups</h1>
            <div class="card">
                <p>Data backups are stored in <code>storage/backups/</code>.</p>
            </div>
        </main>
    </div>
</body>
</html>
