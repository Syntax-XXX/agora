<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Forum</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>My Settings</h1>
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST" action="/settings">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" rows="3"
                              placeholder="Tell us about yourself"></textarea>
                </div>
                <div class="form-group">
                    <label for="avatar_url">Avatar URL</label>
                    <input type="text" id="avatar_url" name="avatar_url"
                           placeholder="https://example.com/avatar.png">
                </div>
                <div class="form-group">
                    <label for="new_password">New Password (leave blank to keep current)</label>
                    <input type="password" id="new_password" name="new_password"
                           placeholder="Enter new password">
                </div>
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </form>
            <a href="/" class="btn btn-secondary">Back to Forum</a>
        </div>
    </div>
</body>
</html>
