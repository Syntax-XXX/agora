<?php
/**
 * Moothold Forum — Thread Post Page (New Thread / Reply)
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

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';

// Require login to post
\Moothold\Core\Auth\AuthManager::require_login();

$user = \Moothold\Core\Auth\AuthManager::get_current_user();
$currentUser = $user;

$db = \Moothold\Core\Database::getInstance();

$error = $error ?? '';
$success = '';
$isReply = false;
$threadId = (int)($_GET['thread_id'] ?? $_POST['thread_id'] ?? 0);
$categoryOptions = [];
$threadTitle = '';
$postContent = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($routeHandledPost)) {
    // CSRF check
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        $error = $lang['error_csrf'] ?? 'Invalid CSRF token.';
    }
    // Rate limiting
    elseif (\Moothold\Security\RateLimiter::check('post_' . session_id(), 30, 60) === true) {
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
                $sanitizedTitle = \Moothold\Core\MarkdownRenderer::sanitize_title($title);
                $sanitizedContent = \Moothold\Core\MarkdownRenderer::sanitize_post($content);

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
                    $sanitizedContent = \Moothold\Core\MarkdownRenderer::sanitize_post($content);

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
// If $categories is already set by the route (array of rows with 'id' and 'name'),
// build $categoryOptions from it; otherwise fall back to the JSON file.
if (empty($categoryOptions)) {
    if (isset($categories) && is_array($categories)) {
        foreach ($categories as $cat) {
            $categoryOptions[] = [
                'id'   => $cat['id'] ?? '',
                'name' => $cat['name'] ?? '',
            ];
        }
    } else {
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
    }
}

?>
<?php $pageTitle = $isReply ? 'Reply' : 'New thread'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
    <!-- Main content -->
    <div class="forum-container">
        <div class="thread-container" data-thread-id="<?= $threadId ?>">
            <div class="thread-header">
                <nav class="forum-breadcrumb" aria-label="Breadcrumb">
                    <a href="/"><?= e($lang['breadcrumb_home'] ?? 'Home') ?></a>
                    <span class="forum-breadcrumb-separator">/</span>
                    <?php if ($isReply): ?>
                        <a href="/thread/<?= $threadId ?>"><?= e($lang['breadcrumb_threads'] ?? 'Threads') ?></a>
                        <span class="forum-breadcrumb-separator">/</span>
                    <?php else: ?>
                        <a href="/"><?= e($lang['breadcrumb_threads'] ?? 'Threads') ?></a>
                        <span class="forum-breadcrumb-separator">/</span>
                    <?php endif; ?>
                    <a class="forum-breadcrumb-current" href="#"><?= e($lang['breadcrumb_new_thread'] ?? 'New thread') ?></a>
                </nav>

                <?php if (!$isReply): ?>
                    <h1 class="thread-title"><?= e($lang['breadcrumb_new_thread'] ?? 'New thread') ?></h1>
                <?php else: ?>
                    <h1 class="thread-title">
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
                            <label for="title"><?= e($lang['post_new_thread_title_label'] ?? 'Title') ?></label>
                            <input type="text" id="title" name="title" 
                                   class="form-control" required
                                   placeholder="<?= e('Thread title') ?>">
                        </div>

                        <div class="form-group">
                            <label for="category_id"><?= e($lang['post_category_label'] ?? 'Category') ?></label>
                            <?php if (empty($categoryOptions)): ?>
                                <p class="form-text text-muted">No category exists yet. An admin must create one first.</p>
                            <?php else: ?>
                                <select id="category_id" name="category_id" class="form-control" required>
                                    <?php $first = true; foreach ($categoryOptions as $cat): ?>
                                        <?php $sel = $first ? ' selected' : ''; $first = false; ?>
                                        <option value="<?= e($cat['id']) ?>"><?= e($cat['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="replyContent"><?= e($lang['post_content'] ?? 'Content') ?></label>
                        
                                <div class="markdown-toolbar md-toolbar" aria-label="Markdown formatting">
          <button type="button" class="md-btn" data-md="bold" title="<?= e($lang['md_bold'] ?? 'Bold') ?>"><strong>B</strong></button>
          <button type="button" class="md-btn" data-md="italic" title="<?= e($lang['md_italic'] ?? 'Italic') ?>"><em>I</em></button>
          <button type="button" class="md-btn" data-md="strikethrough" title="<?= e($lang['md_strikethrough'] ?? 'Strikethrough') ?>"><s>S</s></button>
          <button type="button" class="md-btn" data-md="quote" title="<?= e($lang['md_quote'] ?? 'Quote') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V16c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s1 .755 1 1.5z"/><path d="M14 3.23v5.8c2.117.674 3.5 2.22 3.5 4.47 0 2.702-2.103 4.5-4.5 4.5s-4.5-1.798-4.5-4.5c0-2.25 1.383-3.796 3.5-4.47V3.23h1z"/></svg>
          </button>
          <button type="button" class="md-btn" data-md="code" title="<?= e($lang['md_code'] ?? 'Code') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
          </button>
          <button type="button" class="md-btn" data-md="link" title="<?= e($lang['md_link'] ?? 'Link') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
          </button>
          <button type="button" class="md-btn" data-md="list" title="<?= e($lang['md_list'] ?? 'List') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
          </button>
          <button type="button" class="md-btn" data-md="image" title="<?= e($lang['md_image'] ?? 'Image') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
          </button>
          <button type="button" class="md-preview-btn"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Preview</button>
        </div>

                        <textarea id="replyContent" name="content" class="form-control" rows="12"
                                  placeholder="<?= e($isReply ? $lang['thread_reply_placeholder'] ?? 'Write your reply here... (supports Markdown)' : $lang['post_content_placeholder'] ?? 'Write your post... (supports Markdown)') ?>"
                                  required><?= e($_POST['content'] ?? '') ?></textarea>
                        <div class="form-text">
                            Supports Markdown. Use **bold**, *italic*, `code`, # headings, - lists.
                        </div>

                        <!-- Preview area -->
                        <div id="previewContent" class="preview-content" style="display:none;"></div>
                    </div>

                    <?php if (!$isReply) { foreach (moothold_event('thread.form', []) as $__h) { if (is_string($__h)) echo $__h; } } ?>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-lg" <?= empty($categoryOptions) && !$isReply ? 'disabled' : '' ?>>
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

</main></div>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
