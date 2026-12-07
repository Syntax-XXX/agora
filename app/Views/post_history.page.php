<?php
/** Edit history of a post. Vars: $post, $edits (newest first), $lang, $pageTitle. */
$theme = $_COOKIE['moothold_theme'] ?? 'light';
require __DIR__ . '/_chrome_top.php';
?>
<style>
.post-history-text{white-space:pre-wrap;word-break:break-word;font-family:inherit;margin:0}
.post-history-block{border:1px solid var(--border);border-radius:var(--radius-panel);padding:var(--space-4);margin:var(--space-4) 0;background:var(--surface)}
.post-history-block h2{font-size:var(--text-sm,0.875rem);color:var(--text-muted);margin:0 0 var(--space-2);font-family:inherit;font-weight:600}

</style>
<main class="forum-main"><div class="page-narrow">
  <h1>Edit history</h1>
  <p><a href="/t/<?= (int)($post['thread_id'] ?? 0) ?>">← Back to thread</a></p>
  <section class="post-history-block"><h2>Current version<?= !empty($post['edited_at']) ? ' · edited ' . e($post['edited_at']) : '' ?></h2>
    <pre class="post-history-text"><?= e((string)($post['content'] ?? '')) ?></pre></section>
  <?php if (empty($edits)): ?>
    <p>This post has not been edited.</p>
  <?php else: foreach ($edits as $edit): ?>
    <section class="post-history-block"><h2>Version replaced on <?= e((string)($edit['edited_at'] ?? '')) ?></h2>
      <pre class="post-history-text"><?= e((string)($edit['content'] ?? '')) ?></pre></section>
  <?php endforeach; endif; ?>
</div></main>
<?php require __DIR__ . '/_chrome_bottom.php'; ?>
