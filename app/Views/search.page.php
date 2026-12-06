<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search - Forum</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="container">
        <h1>Search</h1>
        <form method="GET" action="/search" class="search-form">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search threads...">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <?php if ($q): ?>
            <?php if (empty($threads)): ?>
                <p>No threads found for "<?= e($q) ?>"</p>
            <?php else: ?>
                <ul class="thread-list">
                    <?php foreach ($threads as $t): ?>
                        <li class="thread-item">
                            <a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
        <a href="/" class="btn btn-secondary">Back to Forum</a>
    </div>
</body>
</html>
