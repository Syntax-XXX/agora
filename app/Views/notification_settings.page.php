<?php
/** Per-type notification preferences. Vars: $types (type => description), $prefs (type => [web,email]), $saved. */
$pageTitle = 'Notification settings';
require __DIR__ . '/_chrome_top.php';
?>
<div class="forum-layout"><main class="forum-main page-narrow" id="main">
  <h1>Notification settings</h1>
  <?php if (!empty($saved)): ?><div class="alert alert-success" role="status">Saved.</div><?php endif; ?>
  <form method="post" action="/settings/notifications">
    <?= csrf_field() ?>
    <div class="notif-prefs-wrap"><table class="notif-prefs">
      <thead><tr><th>What</th><th>On the site</th><th>By email</th></tr></thead>
      <tbody>
      <?php foreach ($types as $type => $desc): ?>
        <tr>
          <td><?= e($desc) ?></td>
          <td><input type="checkbox" name="web[<?= e($type) ?>]" value="1" aria-label="<?= e($desc) ?> on the site"<?= !empty($prefs[$type]['web']) ? ' checked' : '' ?>></td>
          <td><input type="checkbox" name="email[<?= e($type) ?>]" value="1" aria-label="<?= e($desc) ?> by email"<?= !empty($prefs[$type]['email']) ? ' checked' : '' ?>></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p><button type="submit" class="btn btn-primary">Save settings</button></p>
    <p class="muted">Email delivery needs mail to be configured by the forum owner.</p>
  </form>
</main></div>
<?php require __DIR__ . '/_chrome_bottom.php'; ?>
