<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Thread - Forum</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Create New Thread</h1>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST" action="/new">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat['id'] ?? '') ?>"><?= e($cat['name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="title">Title</label>
                    <input type="text" id="title" name="title" required
                           placeholder="Enter thread title">
                </div>
                <div class="form-group">
                    <label for="content">Content</label>
                    <textarea id="content" name="content" rows="10" required
                              placeholder="Write your post..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Create Thread</button>
            </form>
            <a href="/" class="btn btn-secondary">Back to Forum</a>
        </div>
    </div>
</body>
</html>
