<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Profile - Forum</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Profile: <?= e($user->username) ?></h1>
            <div class="profile-info">
                <p><strong>Email:</strong> <?= e($user->email) ?></p>
                <p><strong>Role:</strong> <?= e($user->role) ?></p>
                <p><strong>Status:</strong> <?= e($user->status) ?></p>
                <p><strong>Joined:</strong> <?= e($user->created_at) ?></p>
                <p><strong>Posts:</strong> <?= e($user->post_count) ?></p>
                <?php if (!empty($user->bio)): ?>
                    <p><strong>Bio:</strong> <?= e($user->bio) ?></p>
                <?php endif; ?>
            </div>
            <h2>Threads by <?= e($user->username) ?></h2>
            <?php if (empty($threads)): ?>
                <p>No threads yet.</p>
            <?php else: ?>
                <ul class="thread-list">
                    <?php foreach ($threads as $t): ?>
                        <li><a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a href="/" class="btn btn-secondary">Back to Forum</a>
        </div>
    </div>
</body>
</html>
