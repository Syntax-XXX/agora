<?php
/** Notification centre. Vars: $items (rows), $unread (int). */
$pageTitle = 'Notifications';
require __DIR__ . '/_chrome_top.php';
?>
<style>
.notif-list{list-style:none;margin:0;padding:0}
.notif-item{display:flex;gap:var(--space-3);justify-content:space-between;align-items:center;padding:var(--space-3) var(--space-4);border:1px solid var(--border);border-radius:var(--radius-panel);background:var(--surface);margin-bottom:var(--space-2)}
.notif-item.is-unread{border-left:3px solid var(--accent);background:var(--accent-soft)}
.notif-type{font-size:var(--text-xs,.75rem);text-transform:uppercase;letter-spacing:.04em;color:var(--text-muted)}
.notif-head{display:flex;flex-wrap:wrap;gap:var(--space-3);align-items:center;justify-content:space-between;margin-bottom:var(--space-4)}
.notif-head h1{margin:0}
.notif-main{display:flex;flex-direction:column;gap:2px;min-width:0}
.notif-time{color:var(--text-muted);font-size:var(--text-xs,.75rem)}
</style>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
  <div class="notif-head">
    <h1>Notifications</h1>
    <div>
      <?php if ($unread > 0): ?>
        <form method="post" action="/notifications/read" style="display:inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm">Mark all as read</button></form>
      <?php endif; ?>
      <a href="/settings/notifications" class="btn btn-sm">Notification settings</a>
    </div>
  </div>
  <?php if (!empty($items)): ?>
    <ul class="notif-list">
    <?php foreach ($items as $it): ?>
      <li class="notif-item<?= empty($it['is_read']) ? ' is-unread' : '' ?>">
        <div class="notif-main">
          <span class="notif-type"><?= e((string)($it['type'] ?? '')) ?></span>
          <a href="/t/<?= (int)($it['thread_id'] ?? 0) ?>"><?= e((string)($it['message'] ?? '')) ?></a>
          <span class="notif-time"><?= e((string)($it['created_at'] ?? '')) ?></span>
        </div>
        <?php if (empty($it['is_read'])): ?>
          <form method="post" action="/notifications/read"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($it['id'] ?? 0) ?>"><button type="submit" class="btn btn-sm">Mark read</button></form>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
    </ul>
  <?php else: ?>
    <div class="empty-state"><h2>Nothing new</h2><p>Replies to threads you started or watch will show up here.</p></div>
  <?php endif; ?>
</main></div>
<?php require __DIR__ . '/_chrome_bottom.php'; ?>
