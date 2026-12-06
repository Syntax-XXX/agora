<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imprint - Forum</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Imprint</h1>
            <p><strong>Forum Name:</strong> <?= e($lang['forum_name'] ?? 'Agora Forum') ?></p>
            <p><strong>Operator:</strong> Forum Administrator</p>
            <p><strong>Contact:</strong> admin@example.com</p>
            <p>According to § 5 TMG (German Telemedia Act).</p>
        </div>
        <a href="/" class="btn btn-secondary">Back to Forum</a>
    </div>
</body>
</html>
