<?php
/**
 * Moothold Forum — Thread Page
 * Displays a single thread with its posts and reply form.
 * Uses DESIGN.md §4: thread title in Fraunces, post list with avatar 40px left column,
 * quiet action row on hover, composer as bottom drawer.
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

use Moothold\Core\Auth\AuthManager;

// Load language
$langFile = __DIR__ . '/../../app/Lang/en.php';
$lang = [];
if (function_exists("moothold_lang")) { $lang = moothold_lang(); } elseif (file_exists($langFile)) { $lang = require $langFile; }

// Load config for forum name
$configFile = __DIR__ . '/../../storage/app.config.json';
$config = [];
if (file_exists($configFile)) { $config = json_decode(file_get_contents($configFile), true) ?: []; }
$forumName = $config['forum_name'] ?? $config['site_name'] ?? $lang['forum_name'] ?? 'Moothold Forum';

// Get theme
$theme = $_COOKIE['moothold_theme'] ?? 'light';
if ($theme === 'system') { $theme = 'light'; }

// $thread and $thread['posts'] are passed from controller
$thread = $thread ?? [];
$posts = $thread['posts'] ?? [];

// Compute relative times for posts
$postNo = 0;
foreach ($posts as &$post) {
    $post['number'] = ++$postNo;
    $createdAt = $post['created_at'] ?? '';
    $timeDiff = strtotime($createdAt);
    if ($timeDiff) {
        $diff = time() - $timeDiff;
        if ($diff < 60) $post['relative_time'] = 'Just now';
        elseif ($diff < 3600) $post['relative_time'] = floor($diff / 60) . 'm ago';
        elseif ($diff < 86400) $post['relative_time'] = floor($diff / 3600) . 'h ago';
        else $post['relative_time'] = floor($diff / 86400) . 'd ago';
    } else {
        $post['relative_time'] = 'Just now';
    }
}
unset($post);

$unreadCount = 0; // TODO
?>
<?php $pageTitle = $thread['title'] ?? 'Thread'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout">
    <main class="thread-main">
    <?php $__fl = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); foreach (['success', 'error'] as $__k): if (!empty($__fl[$__k])): ?>
      <div class="alert alert-<?= $__k ?>" role="status"><span><?= e((string)$__fl[$__k]) ?></span></div>
    <?php endif; endforeach; ?>
      <div class="forum-container thread-container">
        <!-- Breadcrumb -->
        <nav class="forum-breadcrumb" aria-label="Breadcrumb">
          <a href="/"><?= e($lang['breadcrumb_home'] ?? 'Home') ?></a>
          <span class="forum-breadcrumb-separator" aria-hidden="true">/</span>
          <a href="/threads"><?= e($lang['breadcrumb_threads'] ?? 'Threads') ?></a>
          <span class="forum-breadcrumb-separator" aria-hidden="true">/</span>
          <span class="forum-breadcrumb-current"><?= e($thread['title'] ?? '') ?></span>
        </nav>

        <!-- Thread header -->
        <div class="thread-header">
          <h1 class="thread-title"><?= e($thread['title'] ?? '') ?></h1>
          <div class="thread-meta">
            <span class="thread-author">
              <a href="/u/<?= e($thread['author_id'] ?? '') ?>"><?= e($thread['author'] ?? '') ?></a>
            </span>
            <span class="thread-time"><?= e($thread['relative_time'] ?? $thread['created_at'] ?? '') ?></span>
            <div class="thread-badges">
              <?php if ($thread['pinned'] ?? false): ?>
                <span class="thread-badge pinned">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2L12 12 22 2"/></svg>
                  <?= e($lang['thread_pinned'] ?? 'Pinned') ?>
                </span>
              <?php endif; ?>
              <?php if ($thread['locked'] ?? false): ?>
                <span class="thread-badge locked">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                  <?= e($lang['thread_locked'] ?? 'Locked') ?>
                </span>
              <?php endif; ?>
              <?php if ($thread['solved'] ?? false): ?>
                <span class="thread-badge solved">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                  <?= e($lang['thread_solved'] ?? 'Solved') ?>
                </span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Posts -->
        <div id="newRepliesBanner" class="new-replies-banner" hidden data-thread-id="<?= (int)($thread['id'] ?? 0) ?>" data-last-post-id="<?= (int)max(array_merge([0], array_map(fn($p) => (int)($p['id'] ?? 0), $posts))) ?>"></div>
        <div class="thread-posts" role="feed" aria-label="Replies">
          <?php foreach ($posts as $post): ?>
            <article class="post-row" id="post-<?= e($post['number'] ?? '') ?>" data-post-id="<?= e($post['id'] ?? '') ?>">
              <aside class="post-author-col" aria-label="Author">
                <div class="post-avatar">
                  <?php if (!empty($post['avatar_url'])): ?>
                    <img src="<?= e($post['avatar_url']) ?>" alt="">
                  <?php else: ?>
                    <?= e(mb_substr($post['author'] ?? 'U', 0, 1)) ?>
                  <?php endif; ?>
                </div>
                <a href="/u/<?= e($post['author_id'] ?? '') ?>" class="post-author-name"><?= e($post['author'] ?? '') ?></a>
                <?php if (!empty($post['username']) && $post['username'] !== ($post['author'] ?? '')): ?>
                  <span class="post-author-handle">@<?= e($post['username']) ?></span>
                <?php endif; ?>
                <span class="post-author-role <?= e(strtolower($post['role'] ?? 'member')) ?>">
                  <?= e(ucfirst($post['role'] ?? 'member')) ?>
                </span>
                <span class="post-post-number"><a href="#post-<?= e($post['number'] ?? '') ?>" aria-label="<?= e($lang['thread_permalink'] ?? 'Permalink to post') ?> <?= e($post['number'] ?? '') ?>">#<?= e($post['number'] ?? '') ?></a></span>
              </aside>

              <div class="post-content-col">
                <header class="post-header-row">
                  <time class="post-time" datetime="<?= e($post['created_at'] ?? '') ?>"><?= e($post['relative_time'] ?? '') ?></time>
                  <?php if (!empty($post['edited_at'])): ?><a class="post-edited" href="/post/<?= (int)($post['id'] ?? 0) ?>/history" title="<?= e($post['edited_at']) ?>">edited</a><?php endif; ?>
                  <div class="post-badges">
                    <?php if ($post['edited'] ?? false): ?>
                      <span class="thread-badge" style="background:var(--surface-2);color:var(--text-muted);border:var(--border-width) solid var(--border)">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/></svg>
                        <?= e($lang['thread_edited'] ?? 'Edited') ?>
                      </span>
                    <?php endif; ?>
                  </div>
                </header>

                <div class="post-body">
                  <?= ($post['body_html'] ?? '') ?>
                </div>

                <?php if ($post['edited'] ?? false): ?>
                  <div class="post-edited">
                    <?= e($lang['thread_edited'] ?? 'Edited') ?> <?= e($post['edited_at'] ?? '') ?>
                  </div>
                <?php endif; ?>

                <!-- Reaction buttons -->
                <div class="reaction-btns" data-post-id="<?= e($post['id'] ?? '') ?>" id="reactions-<?= e($post['id'] ?? '') ?>">
                  <button class="reaction-btn" data-type="like" aria-label="Like">
                    <span class="reaction-emoji">👍</span>
                    <span class="reaction-count"><?= e($post['reaction_count'] ?? 0) ?></span>
                  </button>
                  <button class="reaction-btn" data-type="love" aria-label="Love">
                    <span class="reaction-emoji">❤️</span>
                    <span class="reaction-count"><?= e($post['reaction_count'] ?? 0) ?></span>
                  </button>
                  <button class="reaction-btn" data-type="haha" aria-label="Haha">
                    <span class="reaction-emoji">😄</span>
                    <span class="reaction-count"><?= e($post['reaction_count'] ?? 0) ?></span>
                  </button>
                  <button class="reaction-btn" data-type="wow" aria-label="Wow">
                    <span class="reaction-emoji">😮</span>
                    <span class="reaction-count"><?= e($post['reaction_count'] ?? 0) ?></span>
                  </button>
                  <button class="reaction-btn" data-type="sad" aria-label="Sad">
                    <span class="reaction-emoji">😢</span>
                    <span class="reaction-count"><?= e($post['reaction_count'] ?? 0) ?></span>
                  </button>
                  <button class="reaction-btn" data-type="thanks" aria-label="Thanks">
                    <span class="reaction-emoji">🙏</span>
                    <span class="reaction-count"><?= e($post['reaction_count'] ?? 0) ?></span>
                  </button>
                </div>

                <?php if (AuthManager::is_authenticated() && !($thread['locked'] ?? false)): ?>
                  <footer class="post-actions" aria-label="Post actions">
                    <button class="post-action-btn" data-action="reply" data-post-id="<?= e($post['id'] ?? '') ?>" aria-label="Reply to this post">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                      <?= e($lang['thread_reply'] ?? 'Reply') ?>
                    </button>
                    <?php $__me = AuthManager::get_current_user(); if ($__me && ((string)($post['user_id'] ?? '') === (string)$__me->id || in_array($__me->role ?? '', ['admin', 'moderator'], true))): ?><a class="post-action-btn" href="/post/<?= (int)($post['id'] ?? 0) ?>/edit"><?= e($lang['thread_edit'] ?? 'Edit') ?></a><?php endif; ?>
                    <button class="post-action-btn" data-action="quote" data-post-id="<?= e($post['id'] ?? '') ?>" aria-label="Quote this post">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V16c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s1 .755 1 1.5z"/><path d="M14 3.23v5.8c2.117.674 3.5 2.22 3.5 4.47 0 2.702-2.103 4.5-4.5 4.5s-4.5-1.798-4.5-4.5c0-2.25 1.383-3.796 3.5-4.47V3.23h1z"/></svg>
                      <?= e($lang['thread_quote'] ?? 'Quote') ?>
                    </button>
                    <?php if (user_can('report')): ?><details class="post-report">
                      <summary class="post-action-btn">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
                        <?= e($lang["thread_report"] ?? "Report") ?>
                      </summary>
                      <form class="post-report-form" method="post" action="/post/<?= (int)($post["id"] ?? 0) ?>/report">
                        <?= csrf_field() ?>
                        <label class="sr-only" for="report-reason-<?= e($post["id"] ?? "") ?>">Reason</label>
                        <input type="text" name="reason" id="report-reason-<?= e($post["id"] ?? "") ?>" minlength="3" maxlength="500" required placeholder="Why are you reporting this post?">
                        <button type="submit" class="btn btn-sm">Send report</button>
                      </form>
                    </details><?php endif; ?>                  </footer>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>

        <?php if (AuthManager::is_authenticated()): require_once __DIR__ . '/../Core/Notifier.php'; $__ws = \Moothold\Core\Notifier::watchState((int)AuthManager::get_current_user()->id, (int)($thread['id'] ?? 0)); ?>
        <form class="thread-watch-form" method="POST" action="/thread/<?= (int)($thread['id'] ?? 0) ?>/watch">
          <?= csrf_field() ?>
          <label for="watchState" class="sr-only">Notifications for this thread</label>
          <select id="watchState" name="state" onchange="this.form.submit()" class="thread-watch-select">
            <option value="normal"<?= $__ws === 'normal' ? ' selected' : '' ?>>Notify me: normal</option>
            <option value="watch"<?= $__ws === 'watch' ? ' selected' : '' ?>>Watching: notify on every reply</option>
            <option value="mute"<?= $__ws === 'mute' ? ' selected' : '' ?>>Muted: no notifications</option>
          </select><noscript><button type="submit">Set</button></noscript>
        </form>
        <?php endif; ?>
        <!-- Reply form / composer bottom drawer -->
        <?php if (AuthManager::is_authenticated() && !($thread['locked'] ?? false) && user_can('reply')): ?>
          <div class="reply-form-wrapper" id="replyFormWrapper">
            <h3><?= e($lang['thread_reply'] ?? 'Reply') ?></h3>
            <form id="replyForm" class="reply-form" data-draft-key="thread-<?= (int)($thread['id'] ?? 0) ?>" method="POST" action="/t/<?= e($thread['id'] ?? '') ?>/reply">
              <input type="hidden" name="csrf_token" value="<?= e($_SESSION['moothold_csrf_token'] ?? '') ?>">
              <div class="markdown-toolbar" aria-label="Markdown formatting">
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
              </div>
              <textarea name="content" id="replyContent" rows="8" placeholder="<?= e($lang['thread_reply_placeholder'] ?? 'Write your reply…') ?>" class="form-textarea" aria-label="Reply content"></textarea>
              <div class="form-actions">
                <div class="markdown-preview-toggle">
                  <button type="button" class="md-preview-btn" id="mdPreviewBtn">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    Preview
                  </button>
                  <div id="previewContent" class="markdown-preview" style="display:none" aria-live="polite"></div>
                </div>
                <div class="form-buttons">
                  <button type="submit" class="btn btn-primary" id="submitReply">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <?= e($lang['thread_reply'] ?? 'Reply') ?>
                  </button>
                </div>
              </div>
            </form>
          </div>
        <?php elseif ($thread['locked'] ?? false): ?>
          <div class="alert alert-warning">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <?= e($lang['thread_locked'] ?? 'This thread has been locked. No new replies can be posted.') ?>
          </div>
        <?php else: ?>
          <div class="alert alert-info">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <a href="/login"><?= e($lang['thread_login_reply'] ?? 'Login to reply') ?></a>
          </div>
        <?php endif; ?>
      </div>
    </main>
</div>
<style>.new-replies-banner{position:sticky;top:var(--space-3,12px);z-index:5;margin-bottom:var(--space-4);padding:var(--space-3) var(--space-4);border:1px solid var(--accent);border-radius:var(--radius-panel);background:var(--accent-soft);color:var(--text);cursor:pointer;text-align:center}.new-replies-banner[hidden]{display:none}.draft-status{font-size:var(--text-xs,.75rem);color:var(--text-muted)}</style>
<!-- Reactions extension CSS/JS -->
<link rel="stylesheet" href="/assets/css/reactions.css">
<script src="/assets/js/reactions.js" defer></script>
<script>document.addEventListener('DOMContentLoaded', function() { if (typeof initReactionButtons === 'function') initReactionButtons(); });</script>
<script src="/assets/js/composer_extras.js" defer></script>
<?php require __DIR__ . "/_chrome_bottom.php"; ?>
