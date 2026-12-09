<?php
// Shared admin chrome. Set $adminActive ('dashboard','threads','users','categories','settings','extensions','logs','backups'),
// $pageTitle, optional $adminSubtitle before including. Close with _admin_bottom.php.
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
if (!(in_array($adminActive ?? '', ['reports', 'approvals'], true) && user_can('moderate_posts'))) { 
    \Moothold\Core\Auth\AuthManager::require_admin(); 
}
$viewSlots = $viewSlots ?? [];
$viewSlots['head'] = ($viewSlots['head'] ?? '') . '<link rel="stylesheet" href="/assets/css/admin.css">';
$adminActive = $adminActive ?? '';
$adminNav = [
  'dashboard'  => ['/admin', 'Dashboard', '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'],
  'threads'    => ['/admin/threads', 'Threads', '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
  'categories' => ['/admin/categories', 'Categories', '<path d="M3 3h7v7H3z"/><path d="M14 3h7v7h-7z"/><path d="M3 14h7v7H3z"/><path d="M14 14h7v7h-7z"/>'],
  'users'      => ['/admin/users', 'Users', '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'],
  'appearance' => ['/admin/appearance', 'Appearance', '<circle cx="12" cy="12" r="9"/><path d="M12 3v18"/><path d="M12 8a4 4 0 0 1 0 8"/>'],
  'settings'   => ['/admin/settings', 'Settings', '<circle cx="12" cy="12" r="3"/><path d="M12 1v4M12 19v4M1 12h4M19 12h4"/>'],
  'invites'    => ['/admin/invites', 'Invites', '<path d="M4 4h16v16H4z"/><polyline points="4 7 12 13 20 7"/>'],
  'jobs'       => ['/admin/jobs', 'Jobs and email', '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/>'],
  'email'      => ['/admin/email', 'Email Templates', '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><polyline points="22,6 12,13 2,6"/>'],
  'extensions' => ['/admin/extensions', 'Extensions', '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>'],
  'legal'      => ['/admin/legal', 'Legal pages', '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>'],
  'logs'       => ['/admin/logs', 'Logs', '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>'],
  'updates'    => ['/admin/updates', 'Updates', '<path d="M21 12a9 9 0 1 1-3-6.7"/><polyline points="21 3 21 9 15 9"/>'],
  'backups'    => ['/admin/backups', 'Backups', '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>'],
  'reports'    => ['/admin/reports', 'Reports', '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>'],
  'approvals'  => ['/admin/approvals', 'Approvals', '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>'],
  'groups'     => ['/admin/groups', 'Groups', '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
  'permissions' => ['/admin/permissions', 'Permissions', '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>'],
  'navigation' => ['/admin/navigation', 'Navigation', '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>'],
  'setup'      => ['/admin/setup', 'Setup', '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>'],
];
$adminGroups = [
  'Overview' => ['dashboard'],
  'Community' => ['users', 'groups', 'permissions', 'invites'],
  'Content' => ['threads', 'categories', 'approvals', 'reports'],
  'Look' => ['appearance', 'navigation', 'legal'],
  'System' => ['settings', 'email', 'jobs', 'extensions', 'updates', 'backups', 'logs', 'setup'],
];
require __DIR__ . '/_chrome_top.php';
?>
<div class="admin-layout">
  <aside class="admin-sidebar" aria-label="Admin">
    <details class="admin-menu" open>
      <summary class="admin-menu-toggle">Admin menu</summary>
      <nav class="admin-nav">
        <ul>
          <?php foreach ($adminGroups as $group => $keys): ?>
            <li class="admin-nav-label" role="presentation"><?= e($group) ?></li>
            <?php foreach ($adminNav as $key => $entry): ?>
              <?php if (in_array($key, $keys)): ?>
                <li><a href="<?= e($entry[0]) ?>" class="<?= $key === $adminActive ? 'active' : '' ?>"<?= $key === $adminActive ? ' aria-current="page"' : '' ?>>
                  <svg viewBox="0 0 24 24" aria-hidden="true"><?= $entry[2] ?></svg><span><?= e($entry[1]) ?></span></a></li>
              <?php endif; ?>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </ul>
      </nav>
    </details>
    <form method="POST" action="/logout" style="margin-top: 16px; padding: 0 16px;">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <button type="submit" class="btn btn-secondary" style="width: 100%;">
        <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        <span><?= e($lang['nav_logout'] ?? 'Logout') ?></span>
      </button>
    </form>
    <script>
      var menu = document.querySelector('details.admin-menu');
      if (window.matchMedia('(max-width: 767px)').matches) {
        menu.removeAttribute('open');
      }
      // Close sidebar on link click on mobile
      menu.querySelectorAll('a').forEach(function(a) {
        a.addEventListener('click', function() {
          if (window.matchMedia('(max-width: 767px)').matches) {
            menu.removeAttribute('open');
          }
        });
      });
    </script>
  </aside>
  <main class="admin-main" id="main">
    <div class="admin-page-header">
      <h1><?= e(preg_replace('/ · .*$/', '', $pageTitle ?? 'Admin')) ?></h1>
      <?php if (!empty($adminSubtitle)): ?><p><?= e($adminSubtitle) ?></p><?php endif; ?>
    </div>
