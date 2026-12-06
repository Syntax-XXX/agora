<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Latest Threads - Forum</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="container">
        <h1>Latest Threads</h1>
        <ul class="thread-list">
            <?php foreach ($threads as $t): ?>
                <li class="thread-item">
                    <a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a>
                    <span class="thread-meta">by <?= e($t['author'] ?? 'Unknown') ?> · <?= e($t['category'] ?? '') ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <a href="/" class="btn btn-secondary">Back to Forum</a>
    </div>
</body>
</html>
