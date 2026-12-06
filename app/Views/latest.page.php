<?php $pageTitle = 'Latest'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="page-header"><h1>Latest threads</h1></div>
<?php if (empty($threads)): ?>
  <div class="empty-state"><h2>No threads yet</h2><p>Be the first to start a conversation.</p></div>
<?php else: ?>
<ul class="row-list">
<?php foreach ($threads as $t): ?>
  <li><a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a>
  <span class="meta"><?= e($t['author'] ?? '') ?><?= !empty($t['category']) ? ' · ' . e($t['category']) : '' ?></span></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
