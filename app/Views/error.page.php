<?php
// Generic error page. Expects $errCode, $errTitle, $errMessage.
$pageTitle = ($errCode ?? 500) . ' ' . ($errTitle ?? 'Error');
require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="empty-state"><h2><?= e((string)($errCode ?? 500)) ?> · <?= e($errTitle ?? 'Error') ?></h2><p><?= e($errMessage ?? '') ?></p><p><a href="/" class="btn btn-primary">Back to the forum</a></p></div>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
