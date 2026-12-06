<?php
/**
 * Agora Forum — Thread Post Page (New Thread / Reply)
 * 
 * Handles:
 * - Creating new threads
 * - Replying to existing threads
 * - Post preview (Markdown)
 * - Post validation
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
require_once __DIR__ . '/../../app/Core/MarkdownRenderer.php';
require_once __DIR__ . '/../../app/Core/Database.php';
require_once __DIR__ . '/../../app/Security/RateLimiter.php';

$lang = require __DIR__ . '/../../app/Lang/en.php';
$theme = $_COOKIE['agora_theme'] ?? 'light';

// Require login to post
\Agora\Core\Auth\AuthManager::require_login();

$user = \Agora\Core\Auth\AuthManager::get_current_user();
$currentUser = $user;

$db = \Agora\Core\Database::getInstance();

$error = '';
$success = '';
$isReply = false;
$threadId = (int)($_GET['thread_id'] ?? $_POST['thread_id'] ?? 0);
$categoryOptions = [];
$threadTitle = '';
$postContent = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        $error = $lang['error_csrf'] ?? 'Invalid CSRF token.';
    }
    // Rate limiting
    elseif (!RateLimiter::check('post_' . session_id(), 30, 60)) {
        $error = $lang['error_rate_limit'] ?? 'Too many posts. Please wait.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'new_thread') {
            // Create new thread
            $category_id = $_POST['category_id'] ?? '';
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');

            if (strlen($title) < 3) {
                $error = $lang['error_min_length'] ?? 'Title must be at least 3 characters.';
            } elseif (strlen($content) < 5) {
                $error = $lang['error_min_length'] ?? 'Post must be at least 5 characters.';
            } else {
                // Sanitize
                $sanitizedTitle = \Agora\Core\MarkdownRenderer::sanitize_title($title);
                $sanitizedContent = \Agora\Core\MarkdownRenderer::sanitize_post($content);

                // Insert thread
                $threadData = [
                    'title' => $sanitizedTitle,
                    'content' => $sanitizedContent,
                    'category_id' => $category_id,
                    'user_id' => $currentUser->id ?? 0,
                    'username' => $currentUser->username,
                    'is_sticky' => false,
                    'is_locked' => false,
                    'views' => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ];

                $thread = $db->insert('threads', $threadData);
                $threadId = $thread['id'];

                // Insert initial post
                $post = $db->insert('posts', [
                    'thread_id' => $threadId,
                    'user_id' => $currentUser->id ?? 0,
                    'username' => $currentUser->username,
                    'content' => $sanitizedContent,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);

                // Increment user post count
                if ($currentUser) {
                    $currentUser->incrementPosts()->save();
                }

                $success = 'Thread created successfully!';
                redirect('/thread/' . $threadId);
            }
        }

        if ($action === 'reply') {
            // Reply to existing thread
            $thread = $db->getThread($threadId);
            if (!$thread) {
                $error = 'Thread not found.';
            } elseif ($thread['is_locked']) {
                $error = 'This thread is locked.';
            } else {
                $content = trim($_POST['content'] ?? '');

                if (strlen($content) < 1) {
                    $error = $lang['error_required'] ?? 'Post content is required.';
                } else {
                    // Sanitize
                    $sanitizedContent = \Agora\Core\MarkdownRenderer::sanitize_post($content);

                    // Insert post
                    $post = $db->insert('posts', [
                        'thread_id' => $threadId,
                        'user_id' => $currentUser->id ?? 0,
                        'username' => $currentUser->username,
                        'content' => $sanitizedContent,
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);

                    // Update thread
                    $db->update('threads', ['updated_at' => date('Y-m-d H:i:s')], ['id' => $threadId]);

                    // Increment user post count
                    if ($currentUser) {
                        $currentUser->incrementPosts()->save();
                    }

                    $success = 'Reply posted successfully!';
                    $isReply = true;
                }
            }
        }
    }
}

// Load thread info for reply
$thread = null;
if ($threadId) {
    $thread = $db->getThread($threadId);
}

// Get categories
$categoriesFile = __DIR__ . '/../../storage/data/categories.json';
if (file_exists($categoriesFile)) {
    $categories = json_decode(file_get_contents($categoriesFile), true) ?? [];
    foreach ($categories as $cat) {
        $categoryOptions[] = [
            'id'   => $cat['id'] ?? '',
            'name' => $cat['name'] ?? '',
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="de" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $isReply ? 'Reply — ' : 'New Thread — ' ?>
        <?= e($lang['forum_name'] ?? 'Agora') ?>
    </title>
    <link rel="stylesheet" href="/assets/css/agora_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <script src="/assets/js/forum_interactions.js" defer></script>
</head>
<body>

    <?php /* helpers.php already included above */ ?>

    <!-- Navigation -->
    <nav class="forum-nav">
        <div class="forum-nav-inner">
            <a href="/" class="nav-brand"><?= e($lang['forum_name'] ?? 'Agora') ?></a>
            <div class="nav-links">
                <a href="/" class="nav-link"><?= e($lang['nav_home'] ?? 'Home') ?></a>
                <a href="/threads" class="nav-link"><?= e($lang['nav_threads'] ?? 'Threads') ?></a>
            </div>
            <div class="nav-user">
                <span class="nav-username"><?= e($user->username ?? 'Unknown') ?></span>
                <a href="/logout" class="nav-logout"><?= e($lang['nav_logout'] ?? 'Logout') ?></a>
            </div>
        </div>
    </nav>

    <!-- Main content -->
    <div class="forum-container">
        <div class="thread-container" data-thread-id="<?= $threadId ?>">
            <div class="thread-header">
                <div class="breadcrumb">
                    <a href="/"><?= e($lang['nav_home'] ?? 'Home') ?></a>
                    <?php if ($thread): ?>
                        <a href="/thread/<?= $threadId ?>"><?= e($lang['nav_threads'] ?? 'Threads') ?></a>
                    <?php endif; ?>
                    <span class="breadcrumb-current">
                        <?= $isReply ? e($lang['thread_reply_to'] ?? 'Reply') : e($lang['post_new'] ?? 'New Post') ?>
                    </span>
                </div>

                <?php if (!$isReply): ?>
                    <h1><?= e($lang['post_new'] ?? 'Create a New Thread') ?></h1>
                <?php else: ?>
                    <h1>
                        <?= e($lang['thread_reply_to'] ?? 'Reply to') ?>:
                        <span class="thread-title-text"><?= $thread ? e($thread['title'] ?? '') : '' ?></span>
                    </h1>
                <?php endif; ?>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <!-- Post form -->
            <div class="post-form-card">
                <form method="POST" id="replyForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="<?= $isReply ? 'reply' : 'new_thread' ?>">
                    <?php if ($isReply): ?>
                        <input type="hidden" name="thread_id" value="<?= $threadId ?>">
                    <?php endif; ?>

                    <?php if (!$isReply): ?>
                        <div class="form-group">
                            <label for="title"><?= e($lang['thread_title'] ?? 'Thread Title') ?></label>
                            <input type="text" id="title" name="title" 
                                   class="form-control" required
                                   placeholder="<?= e($lang['post_new'] ?? 'Thread title...') ?>">
                        </div>

                        <div class="form-group">
                            <label for="category_id"><?= e($lang['nav_categories'] ?? 'Category') ?></label>
                            <select id="category_id" name="category_id" class="form-control">
                                <option value="">— Select a category —</option>
                                <?php foreach ($categoryOptions as $cat): ?>
                                    <option value="<?= e($cat['id']) ?>"><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="replyContent"><?= e($lang['post_content'] ?? 'Content') ?></label>
                        <div class="md-toolbar">
                            <button type="button" class="md-btn" data-md="bold" title="Bold"><strong>B</strong></button>
                            <button type="button" class="md-btn" data-md="italic" title="Italic"><em>I</em></button>
                            <button type="button" class="md-btn" data-md="strikethrough" title="Strikethrough"><s>S</s></button>
                            <button type="button" class="md-btn" data-md="code" title="Code">&lt;/&gt;</button>
                            <button type="button" class="md-btn" data-md="quote" title="Quote">❝</button>
                            <button type="button" class="md-btn" data-md="link" title="Link">🔗</button>
                            <button type="button" class="md-btn" data-md="list" title="List">☰</button>
                            <button type="button" class="md-preview-btn">👁 Preview</button>
                        </div>
                        <textarea id="replyContent" name="content" class="form-control" rows="12"
                                  placeholder="<?= e($lang['thread_reply_placeholder'] ?? 'Write your reply here... (supports Markdown)') ?>"
                                  required><?= e($_POST['content'] ?? '') ?></textarea>
                        <div class="form-text">
                            Supports Markdown. Use **bold**, *italic*, `code`, # headings, - lists.
                        </div>

                        <!-- Preview area -->
                        <div id="previewContent" class="preview-content" style="display:none;"></div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <?= $isReply ? e($lang['thread_reply'] ?? 'Post Reply') : e($lang['post_submit'] ?? 'Submit Thread') ?>
                        </button>
                        <a href="<?= $isReply ? '/thread/' . $threadId : '/' ?>" class="btn btn-secondary">
                            <?= e($lang['post_cancel'] ?? 'Cancel') ?>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="forum-footer">
        <div class="forum-footer-inner">
            <p>
                <?= e($lang['footer_powered'] ?? 'Powered by ') ?>
                <a href="https://github.com/your-org/agora-forum">Agora Forum</a>
            </p>
            <p class="footer-copyright">
                <?= e(sprintf($lang['footer_copyright'] ?? '© %s %s', 'Agora Forum', date('Y'))) ?>
            </p>
        </div>
    </footer>

</body>
</html>
