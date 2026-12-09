<?php
/**
 * Moothold Forum — Extensions Management Page
 *
 * Lists installed extensions and available ones from the registry.
 * Provides install, enable/disable, uninstall actions.
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
require_once __DIR__ . '/../../app/Extension/ExtensionInterface.php';
require_once __DIR__ . '/../../app/Extension/Api.php';
require_once __DIR__ . '/../../app/Extension/ExtensionManager.php';
require_once __DIR__ . '/../../app/Extension/MigrationRunner.php';

use Moothold\Core\Auth\AuthManager;
use Moothold\Extension\ExtensionManager;

// Require admin access
AuthManager::require_admin();

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';
$manager = new ExtensionManager(dirname(__DIR__, 2));
$extensions = $manager->listExtensions();
$inSafeMode = $manager->isSafeMode();

$pageTitle = 'Extensions';
$adminActive = 'extensions';
$adminSubtitle = 'Install, enable and update extensions.';

// Flash messages
$flash = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);

$installedIds = array_column($extensions, 'id');

// Get registry data from route (passed as $registry, $available, etc.)
$registryUrl = $registry ?? null;
$registryError = $registryError ?? null;
$available = $available ?? [];

// Filter available extensions by stability
$showPlaceholders = isset($_GET['show_placeholders']) && $_GET['show_placeholders'] === '1';
if (!$showPlaceholders) {
    $available = array_filter($available, function($pkg) {
        return ($pkg['stability'] ?? 'placeholder') !== 'placeholder';
    });
}

// Sort by stability: stable > beta > preview > placeholder
$stabilityOrder = ['stable' => 0, 'beta' => 1, 'preview' => 2, 'placeholder' => 3];
usort($available, function($a, $b) use ($stabilityOrder) {
    $sa = $stabilityOrder[$a['stability'] ?? 'placeholder'] ?? 3;
    $sb = $stabilityOrder[$b['stability'] ?? 'placeholder'] ?? 3;
    if ($sa !== $sb) return $sa - $sb;
    $n = function($p){ $v = $p['name'] ?? ($p['id'] ?? ''); return is_array($v) ? (string)($v['en'] ?? reset($v) ?: '') : (string)$v; };
    return strcmp($n($a), $n($b));
});
?>
<?php $pageTitle='Extensions'; $adminActive='extensions'; $adminSubtitle='Install, enable and update extensions.'; require __DIR__.'/_admin_top.php'; ?>

<!-- Flash messages -->
<?php if (!empty($flash)): ?>
<?php foreach ($flash as $type => $msg): ?>
<div class="alert alert-<?= e($type === 'success' ? 'success' : ($type === 'error' ? 'danger' : 'warning')) ?> admin-section" role="alert">
  <?= e((string)$msg) ?>
</div>
<?php endforeach; ?>
<?php endif; ?>

<!-- Installed Extensions -->
<div class="admin-section">
  <h2><?= e($lang['extensions_installed'] ?? 'Installed Extensions') ?></h2>

  <?php if (empty($extensions)): ?>
  <div class="card admin-empty-state">
    <svg class="empty-icon" viewBox="0 0 24 24" aria-hidden="true" width="48" height="48">
      <polygon points="12 2 2 7 12 12 22 7 12 2"/>
      <polyline points="2 17 12 22 22 17"/>
      <polyline points="2 12 12 17 22 12"/>
    </svg>
    <p class="empty-text"><?= e($lang['extensions_no_installed'] ?? 'No extensions installed yet.') ?></p>
    <p class="empty-hint"><?= e($lang['extensions_pick_registry'] ?? 'Pick some from the registry below.') ?></p>
  </div>
  <?php else: ?>
  <div class="admin-table-wrapper">
    <table class="admin-table">
      <thead>
        <tr>
          <th><?= e($lang['extensions_name'] ?? 'Name') ?></th>
          <th><?= e($lang['extensions_version'] ?? 'Version') ?></th>
          <th><?= e($lang['extensions_status'] ?? 'Status') ?></th>
          <th><?= e($lang['extensions_actions'] ?? 'Actions') ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($extensions as $ext): ?>
        <tr>
          <td style="max-width: 200px;">
            <strong style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block;"><?= e($ext['name']) ?></strong>
            <span class="text-muted small" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block;"><?= e($ext['id']) ?></span>
          </td>
          <td><?= e($ext['version'] ?? 'unknown') ?></td>
          <td>
            <?php if ($ext['safe_mode_disabled']): ?>
            <span class="badge badge-danger">Safe mode disabled</span>
            <?php elseif ($ext['enabled']): ?>
            <span class="badge badge-success">Enabled</span>
            <?php else: ?>
            <span class="badge badge-danger">Disabled</span>
            <?php endif; ?>
          </td>
          <td class="actions">
            <?php if (!$ext['enabled'] && !$ext['safe_mode_disabled']): ?>
            <form method="POST" action="/api/extensions/enable" class="admin-action-btn form-input">
              <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
              <button type="submit"><?= e($lang['extensions_enable'] ?? 'Enable') ?></button>
            </form>
            <?php elseif ($ext['enabled'] && !$inSafeMode): ?>
            <a href="/admin/extensions/settings?id=<?= urlencode($ext['id']) ?>" class="admin-action-btn"><?= e($lang['extensions_settings'] ?? 'Settings') ?></a>
            <form method="POST" action="/api/extensions/disable" class="admin-action-btn form-input">
              <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
              <button type="submit"><?= e($lang['extensions_disable'] ?? 'Disable') ?></button>
            </form>
            <?php endif; ?>
            <form method="POST" action="/api/extensions/uninstall" class="admin-action-btn form-input" onsubmit="return confirm('Uninstall <?= e($ext['id']) ?>? This cannot be undone.');">
              <input type="hidden" name="id" value="<?= e($ext['id']) ?>">
              <button type="submit"><?= e($lang['extensions_uninstall'] ?? 'Uninstall') ?></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<!-- Registry Section -->
<div class="admin-section">
  <h2><?= e($lang['extensions_registry'] ?? 'Available from the registry') ?></h2>

  <?php if (empty($available) && $registryError !== null): ?>
  <div class="card admin-registry-notice">
    <p class="registry-notice-text">
      <?= e($lang['extensions_registry_unreachable'] ?? 'Registry is currently unavailable') ?>.
    </p>
    <p class="registry-notice-detail">
      <?= e((string)$registryUrl) ?><br>
      <em><?= e((string)$registryError) ?></em>
    </p>
    <p class="registry-notice-hint">
      <?= e($lang['extensions_forum_works_without'] ?? 'The forum works without registry features.') ?>
    </p>
  </div>
  <?php elseif (empty($available)): ?>
  <div class="card admin-registry-notice">
    <p class="registry-notice-text">No extensions available in the registry right now.</p>
  </div>
  <?php else: ?>
  <div class="admin-registry-toolbar">
    <a href="/admin/extensions/assistant" class="btn btn-sm btn-outline">Setup assistant</a>
    <a href="<?= $showPlaceholders ? '?' : '?show_placeholders=1' ?>" class="btn btn-sm btn-outline">
      <?= $showPlaceholders ? (e($lang['extensions_hide_placeholders'] ?? 'Hide placeholders')) : (e($lang['extensions_show_placeholders'] ?? 'Show placeholders')) ?>
    </a>
  </div>
  <div class="registry-grid">
    <?php foreach ($available as $pkg): ?>
    <div class="card admin-extension-card">
      <div class="admin-card-header">
        <span class="admin-card-title">
          <?= e((is_array($pkg['name'] ?? null) ? ($pkg['name'][function_exists('moothold_lang_code') ? moothold_lang_code() : 'en'] ?? $pkg['name']['en'] ?? reset($pkg['name'])) : ($pkg['name'] ?? $pkg['id']))) ?>
        </span>
        <?php if (!empty($pkg['category'])): ?>
        <span class="badge badge-info"><?= e($pkg['category']) ?></span>
        <?php endif; ?>
        <?php if (!empty($pkg['stability']) && $pkg['stability'] !== 'stable'): ?>
        <span class="badge badge-stability badge-stability-<?= e($pkg['stability']) ?>">
          <?= e(ucfirst($pkg['stability'])) ?>
        </span>
        <?php endif; ?>
      </div>
      <?php if (!empty($pkg['version'])): ?>
      <span class="admin-card-version"><?= e($pkg['version']) ?></span>
      <?php endif; ?>
      <?php if (!empty($pkg['description'])): ?>
      <p class="admin-card-desc"><?= e(is_array($pkg['description']) ? ($pkg['description']['en'] ?? reset($pkg['description'])) : $pkg['description']) ?></p>
      <?php endif; ?>
      <div class="admin-card-footer">
        <?php if (in_array($pkg['id'], $installedIds, true)): ?>
        <button class="btn btn-sm" disabled><?= e($lang['extensions_installed'] ?? 'Installed') ?></button>
        <?php else: ?>
        <form method="POST" action="/admin/extensions/install">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="id" value="<?= e($pkg['id']) ?>">
          <button type="submit" class="btn btn-primary btn-sm"><?= e($lang['extensions_install'] ?? 'Install') ?></button>
        </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- Inline styles for registry grid -->
<style>
/* Registry grid */
.registry-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: var(--space-4);
}

.admin-extension-card {
  display: flex;
  flex-direction: column;
  padding: var(--space-4);
  transition: box-shadow 0.2s;
}

.admin-extension-card:hover {
  box-shadow: 0 2px 12px var(--card-shadow);
}

.admin-card-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: var(--space-2);
  margin-bottom: var(--space-2);
}

.admin-card-title {
  font-weight: 600;
  font-size: 1.05rem;
  color: var(--text-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.admin-card-version {
  color: var(--text-muted);
  font-size: 0.85rem;
  margin-bottom: var(--space-2);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.admin-card-desc {
  flex: 1;
  margin: 0 0 var(--space-3);
  color: var(--text-secondary);
  font-size: 0.92rem;
}

.admin-card-footer {
  display: flex;
  justify-content: flex-end;
  margin-top: auto;
}

.admin-card-footer .btn {
  min-width: 80px;
}

/* Empty state */
.admin-empty-state {
  text-align: center;
  padding: var(--space-8) var(--space-4);
  color: var(--text-muted);
}

.empty-icon {
  opacity: 0.4;
  margin-bottom: var(--space-3);
}

.empty-text {
  font-size: 1.1rem;
  font-weight: 500;
  margin: 0 0 var(--space-1);
  color: var(--text-primary);
}

.empty-hint {
  margin: 0;
  color: var(--text-muted);
}

/* Registry notice */
.admin-registry-notice {
  padding: var(--space-4);
  color: var(--text-muted);
}

.registry-notice-text {
  margin: 0 0 var(--space-2);
  font-weight: 500;
  color: var(--warning);
}

.registry-notice-detail {
  margin: 0 0 var(--space-2);
  font-size: 0.9rem;
}

.registry-notice-hint {
  margin: 0;
  font-size: 0.85rem;
  color: var(--text-muted);
}

/* Registry toolbar */
.admin-registry-toolbar {
  display: flex;
  justify-content: flex-end;
  margin-bottom: var(--space-3);
}

/* Stability badges */
.badge-stability {
  font-size: 0.7rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  padding: 0.15rem 0.5rem;
  border-radius: var(--radius-full);
}

.badge-stability-stable {
  background: var(--success);
  color: white;
}

.badge-stability-beta {
  background: var(--accent);
  color: white;
}

.badge-stability-preview {
  background: var(--warning);
  color: var(--text-on-warning, #000);
}

.badge-stability-placeholder {
  background: var(--text-muted);
  color: var(--text-on-muted, #fff);
}

[dir="rtl"] .admin-card-header {
  flex-direction: row-reverse;
}

/* Dark mode tweaks */
[data-theme="dark"] .admin-extension-card {
  background: var(--surface-elevated);
}

[data-theme="dark"] .admin-empty-state,
[data-theme="dark"] .admin-registry-notice {
  background: var(--surface-elevated);
}

/* Small screen */
@media (max-width: 600px) {
  .registry-grid {
    grid-template-columns: 1fr;
  }

  .admin-card-header {
    flex-direction: column;
    gap: var(--space-1);
  }
}
</style>

<!-- Scripts placed before bottom require -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Disable buttons during safe mode
    const disabledBtns = document.querySelectorAll('.admin-action-btn:disable');
    disabledBtns.forEach(btn => btn.setAttribute('aria-disabled', 'true'));
});
</script>

<?php require __DIR__.'/_admin_bottom.php'; ?>
