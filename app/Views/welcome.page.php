<?php
/** Welcome page. Vars: $user (user object), $steps (array of steps: ['title','text','href','done']). */
$pageTitle = 'Welcome';
require __DIR__ . '/_chrome_top.php';
?>
<style>
.welcome-step {
  display: grid;
  grid-template-columns: 28px 1fr auto;
  align-items: center;
  gap: var(--space-4);
  padding: var(--space-3) var(--space-4);
  border: 1px solid var(--border);
  border-radius: var(--radius-panel);
  background: var(--surface);
  margin-bottom: var(--space-2);
}

.welcome-step .step-badge {
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--border);
  border-radius: 50%;
  font-size: 0.875rem;
  font-weight: normal;
  color: var(--text-primary);
}

.welcome-step .step-badge.done {
  background: var(--accent-soft);
  color: var(--accent);
}

.welcome-step .step-title {
  font-size: var(--text-lg, 0.9375rem);
  font-weight: 600;
  margin: 0;
}

.welcome-step p {
  margin: 2px 0 0;
  color: var(--text-muted);
}

ol {
  list-style: none;
  margin: 0;
  padding: 0;
}

h1 {
  font-family: var(--font-display, 'Fraunces', serif);
  margin: 0 0 var(--space-2);
}

p.text-muted {
  margin: 0 0 var(--space-5);
  color: var(--text-muted);
}

a.link-muted {
  display: inline-block;
  margin-top: var(--space-5);
  color: var(--text-muted);
}
</style>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
  <h1>Welcome, <span class="text-highlight"><?= e($user->username) ?></span>!</h1>
  <p class="text-muted">A few quick steps to make yourself at home.</p>
  <ol>
  <?php $i = 0; foreach ($steps as $idx => $step): $i = $idx + 1; ?>
    <li class="welcome-step">
      <span class="step-badge <?= $step['done'] ? 'done' : '' ?>">
        <?php if ($step['done']): ?>
          <span class="icon-check">✓</span>
        <?php else: ?>
          <?= e($i) ?>
        <?php endif; ?>
      </span>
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
  <p><a href="/" class="link-muted">Skip, go to the forum</a></p>
</main></div>
<?php require __DIR__ . '/_chrome_bottom.php'; ?>