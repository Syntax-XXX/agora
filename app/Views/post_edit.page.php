<?php
/**
 * Moothold Forum — Edit Post Page
 *
 * Handles editing an existing post in a thread.
 * Uses same chrome and styling as forum pages.
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
require_once __DIR__ . '/../../app/Core/Database.php';

// Load language
$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';

// Ensure user is logged in
\Moothold\Core\Auth\AuthManager::require_login();

// Get post and thread data
$post = $post ?? [];
$threadId = (int)($post['thread_id'] ?? 0);
$error = $error ?? '';
$pageTitle = $pageTitle ?? 'Edit post';

// Ensure post exists
if (empty($post['id'])) {
    header('Location: /');
    exit;
}

// Load config for forum name
$configFile = __DIR__ . '/../../storage/app.config.json';
$config = [];
if (file_exists($configFile)) {
    $config = json_decode(file_get_contents($configFile), true) ?: [];
}
$forumName = $config['forum_name'] ?? $config['site_name'] ?? 'Moothold Forum';

// Use shared chrome
$pageTitle = $pageTitle ?? 'Edit post';

// Start output with shared header
require __DIR__ . '/_chrome_top.php';
?>

<main class="forum-main"><div class="page-narrow">
  <h1>Edit post</h1>
  <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
  <form method="POST" action="/post/<?= (int)$post['id'] ?>/edit" class="post-edit-form">
    <?= csrf_field() ?>
    <label for="content" class="post-edit-label">Post (Markdown)</label>
    <textarea id="content" name="content" rows="12" class="post-edit-text" required maxlength="20000"><?= e($post['content']) ?></textarea>
    <div class="post-edit-actions">
      <button type="submit" class="btn btn-primary">Save changes</button>
      <a href="/t/<?= (int)$threadId ?>" class="btn">Cancel</a>
      <a href="/post/<?= (int)$post['id'] ?>/history" class="post-edit-history">View edit history</a>
    </div>
  </form>
</div></main>

<?php require __DIR__ . '/_chrome_bottom.php'; ?>
