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

$unreadCount = isset($thread['unread_count']) ? (int)$thread['unread_count'] : 0; // TODO: real tracking
$totalPosts = count($posts);
$hasManyPosts = $totalPosts > 10;
$currentPostNumber = $posts[0]['number'] ?? 1;
?>
<?php $pageTitle = $thread['title'] ?? 'Thread'; require __DIR__ . "/_chrome_top.php"; ?>
<div class="forum-layout">
    <main class="thread-main">
    <?php $__fl = $_SESSION['flash'] ?? []; foreach ($__fl as $__k => $__v) { $__f = $__f ?? []; $__f[$__k] = $__v; } ?>
    <?php if (!empty($__f)): ?>
      <div class="flash-banner">
        <?php foreach ($__f as $__k => $__v): ?>
          <p><?= e($__v) ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <!-- Thread header with unread jump -->
    <header class="thread-header">
      <h1 class="thread-title"><?= e($thread['title'] ?? 'Thread') ?></h1>
      <div class="thread-meta">
        <span class="thread-author"><?= e($thread['started_by'] ?? 'Anonymous') ?></span>
        <span class="thread-time"><?= e($thread['started_at'] ?? '') ?></span>
        <?php if ($unreadCount > 0): ?>
          <a href="#unread" class="unread-jump">
            <?= e($lang['thread_jump_to_unread'] ?? 'Jump to first unread') ?>
            <span class="unread-count"><?= e($unreadCount) ?></span>
          </a>
        <?php endif; ?>
      </div>
    </header>

    <!-- Thread blocks (polls, etc.) -->
    <?php if (!empty($threadBlocks)): ?>
      <section class="thread-blocks" aria-label="Thread blocks">
        <?php foreach ($threadBlocks as $blockHtml): ?>
          <?= $blockHtml ?>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <!-- Sticky right timeline for desktop ( > 10 posts) -->
    <?php if ($hasManyPosts): ?>
      <aside class="sticky-timeline" aria-label="Thread timeline">
        <div class="timeline-header"><?= e($lang['thread_timeline'] ?? 'Thread') ?> (post <?= e($currentPostNumber) ?>/<?= e($totalPosts) ?>)</div>
        <div class="timeline-list">
          <?php foreach ($posts as $post): ?>
            <div class="timeline-item<?= $post['number'] === $post['number'] && isset($post['is_current']) && $post['is_current'] ? ' current' : '' ?>" data-post-number="<?= e($post['number']) ?>">
              <span class="post-dot"></span>
              <span class="post-number"><?= e($post['number']) ?></span>
              <span class="post-info">
                <strong><?= e($post['author_name'] ?? 'Anonymous') ?></strong>
                <span class="post-time"><?= e($post['relative_time'] ?? '') ?></span>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      </aside>
    <?php endif; ?>

    <!-- Post list -->
    <section class="thread-posts">
      <?php foreach ($posts as $post): ?>
        <article class="post-row" id="post-<?= e($post['number'] ?? '') ?>" data-post-id="<?= e($post['id'] ?? '') ?>">
          <div class="post-author-col">
            <img class="post-avatar" src="<?= e($post['avatar_url'] ?? '/assets/img/avatar.png') ?>" alt="<?= e($post['author_name'] ?? 'Author') ?>' loading="lazy">
            <span class="post-author"><?= e($post['author_name'] ?? 'Anonymous') ?></span>
            <span class="post-relative-time"><?= e($post['relative_time'] ?? '') ?></span>
          </div>
          <div class="post-content">
            <?= $post['body_html'] ?? nl2br(e($post['content'] ?? '')) ?>
            <?php if (AuthManager::is_authenticated() && !($thread['locked'] ?? false)): ?>
              <footer class="post-actions" aria-label="Post actions">
                <button class="post-action-btn" data-action="reply" data-post-id="<?= e($post['id'] ?? '') ?>" aria-label="Reply to this post">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                  <span class="btn-label"><?= e($lang['thread_reply'] ?? 'Reply') ?></span>
                </button>
                <?php
                $__me = AuthManager::get_current_user();
                if ($__me && ((string)($post['user_id'] ?? '') === (string)$__me->id || in_array($__me->role ?? '', ['admin', 'moderator'], true))):
                ?>
                  <a class="post-action-btn" href="/post/<?= (int)($post['id'] ?? 0) ?>/edit"><?= e($lang['thread_edit'] ?? 'Edit') ?></a>
                <?php endif; ?>
                <button class="post-action-btn" data-action="quote" data-post-id="<?= e($post['id'] ?? '') ?>" aria-label="Quote this post">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V16c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-.755-1-1-1.5z"/><path d="M14 3.23v5.8c2.117.674 3.5 2.22 3.5 4.47 0 2.702-2.103 4.5-4.5 4.5s-4.5-1.798-4.5-4.5c0-2.25 1.383-3.796 3.5-4.47V3.23h1z"/></svg>
                  <span class="btn-label"><?= e($lang['thread_quote'] ?? 'Quote') ?></span>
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
                </details><?php endif; ?>
                <!-- New: bookmark and share actions -->
                <?php if (AuthManager::is_authenticated()): ?>
                  <button class="post-action-btn bookmark" aria-label="Bookmark this post">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6.25a5.75 5.75 0 1 0 0 11.5 5.75 5.75 0 0 0 0-11.5zM12 4a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>
                    <span class="btn-label">Bookmark</span>
                  </button>
                  <button class="post-action-btn share" aria-label="Share this post">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.77 16.89l-3.18 2.12a.73.73 0 0 1-1.05-.32l-2.35-1.75a.73.73 0 0 1 .32-1.06l1.78-3.18a.73.73 0 0 1 .76.14l3.17.08a.73.73 0 0 1 1.05.33l2.23 1.75a.73.73 0 0 1-.32 1.06l-1.81 3.25z"/><path d="M8.8 18.1a.73.73 0 0 1-.76-.14l-2.24-1.75a.73.73 0 0 1 .32-1.06l1.79-3.18a.73.73 0 0 1 .76.14l3.18.08a.73.73 0 0 1 1.05.33l2.24 1.75a.73.73 0 0 1-.32 1.06L8.8 18.1zM9 19c-1.1 0-2-.9-2-2v-5h2v5zm4 0c-1.1 0-2-.9-2-2v-5h2v5zm4.36-3.07l-1.66 1.48a.73.73 0 1 1-1.1-.65l1.94-1.1a.73.73 0 0 1 .65 1.1l-1.66 1.48z"/><path d="M21 7h-5.5a.73.73 0 0 0-.37.35L15 9.58V17a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.1l.03-.1A.73.73 0 0 1 21 7z"/></svg>
                    <span class="btn-label">Share</span>
                  </button>
                <?php endif; ?>
              </footer>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </section>

    <!-- Quote-float button (appears on text selection) -->
    <blockquote class="quote-selection" id="quoteSelection" role="dialog" aria-modal="false" aria-label="Quoted text">
      <span class="quoted-text"></span>
      <button class="close-quote" aria-label="Close"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.34 5.08l1.42 1.42.03.03A7.02 7.02 0 0 1 15 8c0 2.76-2.24 5-5 5s-5-2.24-5 5 .58.18.85.25l1.85 1.85 1.42-1.42-.03-.03a7.02 7.02 0 0 1-.03-.02C3.34 13.34.9 9.5 1.5 6.5.5 4.5 1.77 2.5 4.5 1.77l1.86-1.86-.03-.03zm-7.08 7.11l-1.42 1.42.03.03a7.02 7.02 0 0 1 0 14.14l1.42 1.42.03.03A7.02 7.02 0 0 1 9 16c0-2.76 2.24-5 5-5s5 2.24 5-5 .58-.18.85-.25l1.85-1.85-1.42-1.42-.03-.03zM9 5c1.1 0 2 .9 2 2v3h2V5H9zm2.6 5.73l1.66 1.48a.73.73 0 1 1-.65 1.1l-1.94-1.1a.73.73 0 0 1-.65-1.1l1.66-1.48z"/></svg></button>
    </blockquote>

    <!-- Sticky Reply FAB -->
    <button class="reply-fab" id="replyFAB" aria-label="Reply to thread" title="Reply to thread">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <span class="fab-label"><?= e($lang['thread_reply'] ?? 'Reply') ?></span>
    </button>

    <!-- Reply form / composer bottom drawer -->
    <?php if (AuthManager::is_authenticated() && !($thread['locked'] ?? false) && user_can('reply')): ?>
      <div class="reply-form-wrapper" id="replyFormWrapper">
        <h3><?= e($lang['thread_reply'] ?? 'Reply') ?></h3>
        <form id="replyForm" class="reply-form" data-draft-key="thread-<?= (int)($thread['id'] ?? 0) ?>" method="POST" action="/t/<?= e($thread['id'] ?? '') ?>/reply">
          <?= csrf_field() ?>
          <div class="markdown-toolbar" aria-label="Markdown formatting">
            <button type="button" class="md-btn" data-md="bold" title="<?= e($lang['md_bold'] ?? 'Bold') ?>"><strong>B</strong></button>
            <button type="button" class="md-btn" data-md="italic" title="<?= e($lang['md_italic'] ?? 'Italic') ?>"><em>I</em></button>
            <button type="button" class="md-btn" data-md="quote" title="<?= e($lang['md_quote'] ?? 'Quote') ?>"><strong>Q</strong></button>
            <button type="button" class="md-btn" data-md="code" title="<?= e($lang['md_code'] ?? 'Code') ?>"><code>C</code></button>
            <button type="button" class="md-btn" data-md="list" title="<?= e($lang['md_list'] ?? 'List') ?>"><strong>L</strong></button>
            <button type="button" class="md-btn" data-md="link" title="<?= e($lang['md_link'] ?? 'Link') ?>"><a>LINK</a></button>
          </div>
          <textarea name="content" id="replyText" rows="4" class="post-edit-text" placeholder="<?= e($lang['thread_type_reply'] ?? 'Type a reply...') ?>" maxlength="10000" required></textarea>
          <div class="post-edit-actions">
            <button type="submit" class="primary" id="submitReply"><?= e($lang['thread_reply'] ?? 'Reply') ?></button>
            <button type="button" class="secondary" onclick="hideReplyForm()"><?= e($lang['thread_cancel'] ?? 'Cancel') ?></button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </main>
</div>

<script>
// Quote-on-Selection logic
function handleSelection() {
  const selection = window.getSelection();
  if (!selection || selection.toString().trim().length === 0) {
    hideQuoteFloat();
    return;
  }
  
  const range = selection.getRangeAt(0);
  const rect = range.getBoundingClientRect();
  
  const quoteBtn = document.querySelector('.quote-float-btn');
  if (!quoteBtn) {
    const btn = document.createElement('button');
    btn.className = 'quote-float-btn';
    btn.innerHTML = '<svg class="svg-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V16c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-.755 1 1 1.5z"/><path d="M14 3.23v5.8c2.117.674 3.5 2.22 3.5 4.47 0 2.702-2.103 4.5-4.5 4.5s-4.5-1.798-4.5-4.5c0-2.25 1.383-3.796 3.5-4.47V3.23h1z"/></svg><span class="btn-label">Quote</span></button';
    document.body.appendChild(btn);
    quoteBtn = btn;
  }
  
  // Position near selection
  quoteBtn.style.left = (rect.left + window.scrollX) + 'px';
  quoteBtn.style.top = (rect.top + window.scrollY + 20) + 'px';
  quoteBtn.classList.add('visible');
}

function hideQuoteFloat() {
  const quoteBtn = document.querySelector('.quote-float-btn');
  if (quoteBtn) {
    quoteBtn.classList.remove('visible');
  }
}

// Close quote selection dialog
document.addEventListener('click', function(e) {
  if (e.target.closest('.close-quote') || e.target.closest('#quoteSelection')) {
    hideQuoteFloat();
    document.querySelector('#quoteSelection .quoted-text').textContent = '';
  }
});

// Listen for text selection
let selectionTimeout;
document.addEventListener('selectionchange', function(e) {
  clearTimeout(selectionTimeout);
  selectionTimeout = setTimeout(handleSelection, 100);
});

// Initial hide
handleSelection();
</script>

<script>
/* Sticky Reply FAB logic */
document.addEventListener('DOMContentLoaded', function() {
  const replyFAB = document.getElementById('replyFAB');
  const replyFormWrapper = document.getElementById('replyFormWrapper');
  const threadPosts = document.querySelector('.thread-posts');
  
  if (!replyFAB || !threadPosts) return;
  
  // Show FAB when scrolling up from bottom, hide when at bottom
  let lastScrollY = window.scrollY;
  const maxScroll = threadPosts.scrollHeight - window.innerHeight;
  
  function updateFABVisibility() {
    const isAtBottom = window.scrollY >= maxScroll - 100;
    if (isAtBottom) {
      replyFAB.classList.remove('visible');
      replyFAB.classList.add('hidden');
    } else {
      replyFAB.classList.add('visible');
      replyFAB.classList.remove('hidden');
    }
  }
  
  // Initial check
  updateFABVisibility();
  
  // Update on scroll
  window.addEventListener('scroll', updateFABVisibility, { passive: true });
  
  // Click to focus composer
  replyFAB.addEventListener('click', function(e) {
    e.preventDefault();
    window.scrollTo({
      top: replyFormWrapper.offsetTop - 80,
      behavior: prefersReducedMotion() ? 'auto' : 'smooth'
    });
    // Focus the textarea
    const textarea = document.getElementById('replyText');
    if (textarea) textarea.focus();
  });
});
</script>

<script>
/* Timeline jump-to logic */
document.addEventListener('DOMContentLoaded', function() {
  const timelineItems = document.querySelectorAll('.timeline-item');
  
  if (timelineItems.length === 0) return;
  
  timelineItems.forEach(item => {
    item.addEventListener('click', function() {
      const postNumber = parseInt(this.getAttribute('data-post-number'), 10);
      if (postNumber > 0) {
        // Find the post row and scroll into view
        const postRow = document.querySelector(`#post-${postNumber}`);
        if (postRow) {
          postRow.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }
    });
  });
  
  // Highlight current post
  const currentPostNumber = <?= json_encode($currentPostNumber) ?>;
  timelineItems.forEach(item => {
    const postNum = parseInt(item.getAttribute('data-post-number'), 10);
    if (postNum === currentPostNumber) {
      item.classList.add('current');
    }
  });
});
</script>

<script>
// Jump to first unread handler
document.addEventListener('DOMContentLoaded', function() {
  const unreadJump = document.querySelector('.unread-jump');
  if (!unreadJump) return;
  
  unreadJump.addEventListener('click', function(e) {
    e.preventDefault();
    // TODO: Implement actual unread tracking navigation
    // For now, scroll to the last post as placeholder
    const threadPosts = document.querySelector('.thread-posts');
    if (threadPosts) {
      threadPosts.scrollTo({ top: threadPosts.scrollHeight, behavior: 'smooth' });
    }
  });
});
</script>