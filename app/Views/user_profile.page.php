<?php $pageTitle = $user->username; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="profile-head"><div class="profile-avatar" aria-hidden="true"><?= e(strtoupper(mb_substr($user->username, 0, 1))) ?></div><h1><?= e($user->username) ?></h1></div>
<div class="panel">
<dl class="profile-facts">
<dt>Role</dt><dd><?= e($user->role) ?></dd>
<dt>Joined</dt><dd><?= e(substr((string)$user->created_at, 0, 10)) ?></dd>
<dt>Posts</dt><dd><?= e($user->post_count) ?></dd>
<?php if (!empty($user->bio)): ?><dt>Bio</dt><dd><?= e($user->bio) ?></dd><?php endif; ?>
</dl>
<h2>Threads by <?= e($user->username) ?></h2>
<?php if (empty($threads)): ?><p class="form-hint">No threads yet.</p><?php else: ?>
<ul class="row-list">
<?php foreach ($threads as $t): ?><li><a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a></li><?php endforeach; ?>
</ul><?php endif; ?>
</div>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
