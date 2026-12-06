<?php $pageTitle = 'Search'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
<div class="page-header"><h1>Search</h1></div>
<form method="get" action="/search" class="search-bar" role="search">
  <input type="search" name="q" class="form-input" value="<?= e($q) ?>" placeholder="Search threads…" aria-label="Search threads">
  <button type="submit" class="btn btn-primary">Search</button>
</form>
<?php if ($q !== '' && $q !== null): ?>
<?php if (empty($threads)): ?>
  <div class="empty-state"><h2>No results</h2><p>Nothing matched your search. Try other words.</p></div>
<?php else: ?>
<ul class="row-list">
<?php foreach ($threads as $t): ?>
  <li><a href="/t/<?= e($t['id'] ?? '') ?>"><?= e($t['title'] ?? '') ?></a>
  <span class="meta"><?= e($t['author'] ?? '') ?><?= !empty($t['category']) ? ' · ' . e($t['category']) : '' ?></span></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php endif; ?>
</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
