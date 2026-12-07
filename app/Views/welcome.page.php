<?php
/** Welcome page. Vars: $user (user object), $steps (array of steps: ['title','text','href','done']). */
$pageTitle = 'Welcome';
require __DIR__ . '/_chrome_top.php';
?>
<style>
.welcome-step{display:flex;gap:var(--space-3);justify-content:space-between;align-items:center;padding:var(--space-3) var(--space-4);border:1px solid var(--border);border-radius:var(--radius-panel);background:var(--surface);margin-bottom:var(--space-2)}
.welcome-step .step-title{font-size:var(--text-lg,.9375rem);color:var(--text-primary)}</style>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
  <h1>Welcome, <span class="text-highlight"><?= e($user->username) ?></span>!</h1>
  <p class="text-muted">A few quick steps to make yourself at home.</p>
  <ol>
  <?php foreach ($steps as $step): ?>
    <li class="welcome-step">
      <span class="step-number <?= $step['done'] ? 'text-muted' : 'text-primary' ?>"><?php if ($step['done']): ?>
        <span class="icon-check">✓</span>
      <?php else: ?>
        <span class="step-number">&nbsp;<?php echo (int)($step['title'] ?? 0) ?></span>
      <?php endif; ?></span>
      <div class="step-content">
        <h3 class="step-title"><?= e($step['title']) ?></h3>
        <p><?= e($step['text']) ?></p>
      </div>
      <?php if ($step['done']): ?>
        <span class="text-muted">Done</span>
      <?php else: ?>
        <a href="<?= e($step['href']) ?>" class="btn btn-sm">Open</a>
      <?php endif; ?>
    </li>
  <?php endforeach; ?>
  </ol>
  <p><a href="/" class="btn btn-outline">Skip, go to the forum</a></p>
</main></div>
<?php require __DIR__ . '/_chrome_bottom.php'; ?>