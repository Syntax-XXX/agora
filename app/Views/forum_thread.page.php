<?php
/**
 * Agora Forum — Thread Page
 * 
 * Displays a single thread with its posts and reply form.
 */


require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Agora\Core\Auth\AuthManager;

// Load language
$langFile = __DIR__ . '/../../app/Lang/en.php';
$lang = [];
if (file_exists($langFile)) {
    $lang = require $langFile;
}

$theme = $_COOKIE['agora_theme'] ?? 'light';

?>
<!DOCTYPE html>
<html lang="de" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($lang['thread_page_title'] ?? 'Thread') ?> — <?= e($lang['forum_name'] ?? 'Agora') ?></title>
    <link rel="stylesheet" href="/assets/css/agora_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <script src="/assets/js/forum_interactions.js" defer></script>
    <meta name="color-scheme" content="light dark">
    <!-- View slot: head -->
    <?= $viewSlots['head'] ?? '' ?>
</head>
<body class="thread-page">

    <!-- Sticky header -->
    <header class="forum-header">
        <div class="forum-container header-inner">
            <a href="/" class="logo">
                <svg class="logo-icon" width="32" height="32" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="14" stroke="var(--primary)" stroke-width="2"/>
                    <circle cx="16" cy="16" r="6" fill="var(--primary)"/>
                    <line x1="16" y1="2" x2="16" y2="8" stroke="var(--primary)" stroke-width="2"/>
                    <line x1="16" y1="24" x2="16" y2="30" stroke="var(--primary)" stroke-width="2"/>
                    <line x1="2" y1="16" x2="8" y2="16" stroke="var(--primary)" stroke-width="2"/>
                    <line x1="24" y1="16" x2="30" y2="16" stroke="var(--primary)" stroke-width="2"/>
                </svg>
                <span class="logo-text"><?= e($lang['forum_name'] ?? 'Agora') ?></span>
            </a>
            <nav class="header-nav">
                <a href="/threads" class="nav-link"><?= e($lang['nav_threads'] ?? 'Threads') ?></a>
                <a href="/latest" class="nav-link"><?= e($lang['nav_latest'] ?? 'Latest') ?></a>
                <?php if (AuthManager::is_authenticated()): ?>
                    <div class="user-menu">
                        <div class="notification-bell" id="notificationBell">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        </div>
                        <a href="/profile" class="avatar-btn">
                            <div class="avatar" style="background: var(--primary);"><?= strtoupper(mb_substr(AuthManager::get_current_user()->username ?? 'U', 0, 1)) ?></div>
                        </a>
                        <div class="dropdown-menu">
                            <a href="/profile"><?= e($lang['nav_profile'] ?? 'Profile') ?></a>
                            <a href="/settings"><?= e($lang['nav_settings'] ?? 'Settings') ?></a>
                            <?php if (AuthManager::is_admin()): ?>
                                <a href="/admin"><?= e($lang['nav_admin'] ?? 'Admin') ?></a>
                            <?php endif; ?>
                            <form method="POST" action="/logout">
                                <button type="submit" class="dropdown-item logout"><?= e($lang['nav_logout'] ?? 'Logout') ?></button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="/login" class="btn btn-primary"><?= e($lang['nav_login'] ?? 'Login') ?></a>
                    <a href="/register" class="btn btn-secondary"><?= e($lang['nav_register'] ?? 'Register') ?></a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- Thread content -->
    <main class="thread-main">
        <div class="forum-container thread-container">
            <!-- Breadcrumb -->
            <nav class="breadcrumb">
                <a href="/"><?= e($lang['breadcrumb_home'] ?? 'Home') ?></a>
                <span class="breadcrumb-sep">/</span>
                <a href="/threads"><?= e($lang['breadcrumb_threads'] ?? 'Threads') ?></a>
                <span class="breadcrumb-sep">/</span>
                <span class="breadcrumb-current"><?= e($thread['title'] ?? '') ?></span>
            </nav>

            <!-- Thread header -->
            <div class="thread-header">
                <h1 class="thread-title"><?= e($thread['title'] ?? '') ?></h1>
                <div class="thread-meta">
                    <span class="thread-author">
                        <a href="/profile/<?= e($thread['author_id'] ?? '') ?>"><?= e($thread['author'] ?? '') ?></a>
                    </span>
                    <span class="thread-time"><?= e($thread['created_at'] ?? '') ?></span>
                    <?php if ($thread['pinned'] ?? false): ?>
                        <span class="badge badge-warning">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L12 12 22 2"/></svg>
                            Pinned
                        </span>
                    <?php endif; ?>
                    <?php if ($thread['locked'] ?? false): ?>
                        <span class="badge badge-secondary">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            Locked
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Posts -->
            <div class="thread-posts">
                <?php foreach ($thread['posts'] ?? [] as $post): ?>
                    <article class="post-card" data-post-id="<?= e($post['id'] ?? '') ?>">
                        <div class="post-sidebar">
                            <div class="post-author">
                                <div class="avatar" style="background: var(--primary);"><?= e(mb_substr($post['author'] ?? 'U', 0, 1)) ?></div>
                                <div class="author-info">
                                    <a href="/profile/<?= e($post['author_id'] ?? '') ?>" class="author-name"><?= e($post['author'] ?? '') ?></a>
                                    <span class="author-badge"><?= e($post['role'] ?? 'member') ?></span>
                                </div>
                            </div>
                            <div class="post-stats">
                                <span class="post-number">#<?= e($post['number'] ?? '') ?></span>
                                <span class="post-time" data-relative-time="<?= e($post['created_at'] ?? '') ?>"><?= e($post['created_at'] ?? '') ?></span>
                            </div>
                        </div>
                        <div class="post-content">
                            <?= ($post['body_html'] ?? '') ?>
                            <?php if ($post['edited'] ?? false): ?>
                                <div class="post-edited">
                                    <?= e($lang['thread_edited'] ?? 'Edited') ?>
                                    <?php echo e($post['edited_at'] ?? ''); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="post-footer">
                            <?php if (AuthManager::is_authenticated()): ?>
                                <div class="post-actions">
                                    <button class="post-action-btn" data-action="reply" data-post-id="<?= e($post['id'] ?? '') ?>">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                        <?= e($lang['thread_reply'] ?? 'Reply') ?>
                                    </button>
                                    <button class="post-action-btn" data-action="quote" data-post-id="<?= e($post['id'] ?? '') ?>">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                                        <?= e($lang['thread_quote'] ?? 'Quote') ?>
                                    </button>
                                    <button class="post-action-btn" data-action="report" data-post-id="<?= e($post['id'] ?? '') ?>">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                                        <?= e($lang['thread_report'] ?? 'Report') ?>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Reply form -->
            <?php if (AuthManager::is_authenticated() && !($thread['locked'] ?? false)): ?>
                <div class="reply-form-wrapper">
                    <h3><?= e($lang['thread_reply'] ?? 'Reply') ?></h3>
                    <form id="replyForm" method="POST" action="/t/<?= e($thread['id'] ?? '') ?>/reply">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['agora_csrf_token'] ?? '') ?>">
                        <div class="markdown-toolbar">
                            <button type="button" class="md-btn" data-md="bold" title="Bold"><strong>B</strong></button>
                            <button type="button" class="md-btn" data-md="italic" title="Italic"><em>I</em></button>
                            <button type="button" class="md-btn" data-md="strikethrough" title="Strikethrough"><s>S</s></button>
                            <button type="button" class="md-btn" data-md="quote" title="Quote">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V16c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s1 .755 1 1.5z"/><path d="M14 3.23v5.8c2.117.674 3.5 2.22 3.5 4.47 0 2.702-2.103 4.5-4.5 4.5s-4.5-1.798-4.5-4.5c0-2.25 1.383-3.796 3.5-4.47V3.23h1z"/></svg>
                            </button>
                            <button type="button" class="md-btn" data-md="code" title="Code">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                            </button>
                            <button type="button" class="md-btn" data-md="link" title="Link">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                            </button>
                            <button type="button" class="md-btn" data-md="list" title="List">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                            </button>
                            <button type="button" class="md-btn" data-md="image" title="Image">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            </button>
                        </div>
                        <textarea name="content" id="replyContent" rows="8" placeholder="<?= e($lang['thread_reply_placeholder'] ?? 'Write your reply...') ?>" class="post-input"></textarea>
                        <div class="form-actions">
                            <div class="markdown-preview-toggle">
                                <button type="button" class="btn btn-secondary md-preview-btn">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    Preview
                                </button>
                                <div id="previewContent" class="markdown-preview" style="display:none"></div>
                            </div>
                            <div class="form-buttons">
                                <button type="submit" class="btn btn-primary" id="submitReply">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                    <?= e($lang['thread_reply'] ?? 'Reply') ?>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            <?php elseif ($thread['locked'] ?? false): ?>
                <div class="alert alert-warning">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <?= e($lang['thread_locked'] ?? 'This thread has been locked. No new replies can be posted.') ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <a href="/login"><?= e($lang['thread_login_reply'] ?? 'Login to reply') ?></a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="forum-footer">
        <div class="forum-container footer-inner">
            <div class="footer-links">
                <a href="/legal/imprint"><?= e($lang['footer_imprint'] ?? 'Imprint') ?></a>
                <a href="/legal/privacy"><?= e($lang['footer_privacy'] ?? 'Privacy') ?></a>
                <a href="/legal/rules"><?= e($lang['footer_rules'] ?? 'Rules') ?></a>
            </div>
            <p class="footer-copy"><?= e($lang['footer_powered'] ?? 'Powered by Agora Forum') ?> · v1.0.0</p>
        </div>
    </footer>

    <script>
        (function() {
            var theme = localStorage.getItem('agora_theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>

    <!-- View slot: post.footer -->
    <!-- View slot: profile.tabs -->
    <!-- View slot: settings.tabs -->
    <!-- View slot: admin.menu -->
    <!-- View slot: admin.dashboard.widgets -->
</body>
</html>
