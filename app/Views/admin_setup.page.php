<?php
/**
 * Moothold Forum — Admin Setup Wizard (Stage 3)
 *
 * Runs after the install wizard (Stage 2).
 * This page lets the admin choose flavor, extensions, configure look/structure/security/legal, then apply.
 *
 * C9: GET /admin/setup (admin, signed in) answers 200 with a POST form (CSRF)
 *     that has a field 'flavor' offering 'bare' (works offline).
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

$pageTitle = 'Setup Wizard';
$adminActive = 'setup';
$adminSubtitle = 'Configure your forum: flavor, extensions, look, and security.';

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';

$wizardData = $_SESSION['setup_wizard'] ?? [];
$currentStep = (int)($_SESSION['setup_wizard']['step'] ?? 1);

// Total steps in the setup wizard
$totalSteps = 7;
$stepLabels = [
    1 => 'Flavor',
    2 => 'Extensions',
    3 => 'Look',
    4 => 'Structure',
    5 => 'Security',
    6 => 'Legal',
    7 => 'Review & Apply',
];

// If setup is complete, show completion message
if (!empty($_SESSION['setup_complete'])) {
    $currentStep = $totalSteps;
    $currentStepLabel = 'Complete';
    $progress = 100;
} else {
    $currentStepLabel = $stepLabels[$currentStep] ?? 'Flavor';
    $progress = round(($currentStep / $totalSteps) * 100);
}

// Pre-filled data from install
$flavor = $wizardData['flavor'] ?? 'bare';
$siteName = $wizardData['site_name'] ?? '';
$baseUrl = $wizardData['base_url'] ?? '';
$language = $wizardData['language'] ?? 'en';
$timezone = $wizardData['timezone'] ?? 'UTC';
$mailTransport = $wizardData['mail_transport'] ?? 'none';
$adminTheme = $wizardData['theme'] ?? 'default';
$accentColor = $wizardData['accent_color'] ?? '#2563eb';

$flashError = $_SESSION['flash']['error'] ?? null;
$flashSuccess = $_SESSION['flash']['success'] ?? null;
unset($_SESSION['flash']);

require __DIR__ . '/_admin_top.php';
?>
<?php if (!empty($flashError)): ?>
  <div class="alert alert-danger"><?= e($flashError) ?></div>
<?php endif; ?>
<?php if (!empty($flashSuccess)): ?>
  <div class="alert alert-success"><?= e($flashSuccess) ?></div>
<?php endif; ?>

<div class="card" style="max-width: 800px;">
  <div class="card-body">

    <!-- Progress -->
    <div style="margin-bottom: 24px;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
        <strong>Setup Wizard</strong>
        <small>Step <?= $currentStep ?> of <?= $totalSteps ?></small>
      </div>
      <div style="background: var(--border); border-radius: 6px; height: 8px; overflow: hidden;">
        <div style="background: var(--accent); height: 100%; width: <?= $progress ?>%; transition: width 0.3s;"></div>
      </div>
      <small style="color: var(--text-muted);"><?= e($currentStepLabel) ?></small>
    </div>

    <?php if (!empty($_SESSION['setup_complete'])): ?>
      <?php
      // Show install errors once (consume after showing)
      $installErrors = $_SESSION['install_errors'] ?? null;
      $_SESSION['install_errors'] = null;
      ?>
      <div class="alert alert-success" style="margin-top: 16px;">
        <strong>Setup Complete!</strong> Your forum has been configured.
        <a href="/admin" class="btn btn-primary" style="margin-left: 12px;">Go to Dashboard</a>
      </div>
      <?php if (!empty($installErrors)): ?>
      <div class="alert alert-warning" style="margin-top: 16px;">
        <strong>Extension install notes:</strong>
        <ul style="margin: 8px 0 0 0; padding-left: 20px;">
        <?php foreach ($installErrors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
    <?php else: ?>

      <!-- Step 1: Flavor Choice -->
      <?php if ($currentStep === 1): ?>
        <h2 style="margin-bottom: 16px;">What kind of community?</h2>
        <p style="color: var(--text-muted); margin-bottom: 24px;">Select the flavor that best fits your needs. You can change this later.</p>

        <form method="POST" action="/admin/setup">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="1">
          <input type="hidden" name="wizard_step_1" value="1">

          <fieldset class="form-group flavor-fieldset">
            <legend class="sr-only">Flavor</legend>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 16px; margin-bottom: 16px;">
              <?php
              $flavors = [
                  'bare' => [
                      'name' => 'Bare',
                      'desc' => 'Minimal core forum only. Works completely offline, no internet needed.',
                      'extensions' => [],
                  ],
                  'community' => [
                      'name' => 'Community',
                      'desc' => 'Full-featured community forum with social features.',
                      'extensions' => ['reactions', 'mentions', 'polls', 'badges', 'trust_levels', 'tags', 'bookmarks', 'advanced_search', 'link_previews', 'rss_seo', 'anti_spam', 'drafts'],
                  ],
                  'support' => [
                      'name' => 'Support / Q&A',
                      'desc' => 'Support and Q&A forum with solved answers and voting.',
                      'extensions' => ['solved_answers', 'post_voting', 'tags', 'advanced_search', 'wiki_posts', 'anti_spam'],
                  ],
                  'intranet' => [
                      'name' => 'Company / Intranet',
                      'desc' => 'Private company forum with SSO and access control.',
                      'extensions' => ['oidc_sso', 'two_factor', 'private_categories', 'groups', 'announcements', 'api_webhooks'],
                  ],
              ];
              foreach ($flavors as $id => $f):
              ?>
              <label style="display: flex; flex-direction: column; padding: 20px; background: var(--surface); border: 2px solid var(--border); border-radius: 10px; cursor: pointer; transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;">
                <input type="radio" name="flavor" value="<?= e($id) ?>" <?= $flavor === $id ? 'checked' : '' ?> style="width: 18px; height: 18px; margin-bottom: 12px; accent-color: var(--accent);">
                <strong style="font-size: 16px; margin-bottom: 4px;"><?= e($f['name']) ?></strong>
                <span style="font-size: 13px; color: var(--text-muted); margin-bottom: 12px;"><?= e($f['desc']) ?></span>
                <small style="color: var(--text-faint);">
                  <?php if (empty($f['extensions'])): ?>
                    No extensions
                  <?php else: ?>
                    Includes: <?= count($f['extensions']) ?> extensions
                  <?php endif; ?>
                </small>
              </label>
              <?php endforeach; ?>
            </div>
            <small class="form-text">The <em>Bare</em> flavor works completely offline.</small>
          </fieldset>

          <style>
          /* Flavor fieldset: remove browser default border/padding, keep selected state visible */
          .flavor-fieldset { border: none; padding: 0; margin: 0; }
          .form-group > input[name="flavor"]:checked + label,
          .form-group > label:has(input[name="flavor"]:checked) {
            border-color: var(--accent) !important;
            box-shadow: 0 0 0 2px var(--accent-bg, rgba(37, 99, 235, 0.15)) !important;
            background: var(--accent-bg, rgba(37, 99, 235, 0.05)) !important;
          }
          </style>

          <div style="margin-top: 24px; padding: 16px; background: var(--bg-tertiary); border-radius: 8px;">
            <h4 style="margin-bottom: 12px;">What's included?</h4>
            <div id="flavor-preview" style="font-size: 14px; line-height: 1.8;">
              <?php if ($flavor === 'bare'): ?>
                <strong>Bare:</strong> Core forum only. No extra features.
              <?php else: ?>
                <strong><?= e($flavor) ?>:</strong> Pre-selected by install wizard.
              <?php endif; ?>
            </div>
          </div>

          <div style="margin-top: 24px; display: flex; gap: 12px;">
            <button type="submit" class="btn btn-primary">Continue →</button>
            <button type="submit" name="skip_1" value="1" class="btn btn-secondary">Skip for now</button>
          </div>
        </form>

      <?php elseif ($currentStep === 2): ?>
        <!-- Step 2: Extensions -->
        <h2 style="margin-bottom: 16px;">Extensions</h2>
        <p style="color: var(--text-muted); margin-bottom: 24px;">Select extensions to enable. Extensions for your chosen flavor are pre-selected.</p>

        <form method="POST" action="/admin/setup">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="2">
          <input type="hidden" name="wizard_step_2" value="2">
          <input type="hidden" name="flavor" value="<?= e($flavor) ?>">

          <div style="display: grid; gap: 12px; margin-bottom: 24px;">
            <?php
            // Fetch available extensions from the signed registry
            $forumRoot = dirname(__DIR__, 2); // app/Views -> forum root
            $available = [];
            $flavorExtensions = [];
            $registryError = null;
            
            try {
                require_once $forumRoot . '/app/Extension/Registry.php';
                $registry = new \Moothold\Extension\Registry($forumRoot);
                $indexResult = $registry->fetchIndex();
                if (isset($indexResult['error'])) {
                    $registryError = $indexResult['error'];
                } else {
                    // Transform registry packages (indexed array) to associative array keyed by package ID
                    $rawPackages = $indexResult['packages'] ?? [];
                    foreach ($rawPackages as $pkg) {
                        if (isset($pkg['id'])) {
                            $available[$pkg['id']] = $pkg;
                        }
                    }
                    
                    // Transform registry flavors (indexed array) to find extensions for selected flavor
                    $rawFlavors = $indexResult['flavors'] ?? [];
                    foreach ($rawFlavors as $fl) {
                        if (isset($fl['id']) && strpos($fl['id'], 'flavor-' . $flavor) !== false) {
                            // Extract extension dependencies from flavor's requires
                            $requires = $fl['requires'] ?? [];
                            foreach ($requires as $reqId => $reqVersion) {
                                if (strpos($reqId, 'moothold/') === 0 && $reqId !== 'moothold') {
                                    $flavorExtensions[] = $reqId;
                                }
                            }
                            break;
                        }
                    }
                }
            } catch (\Throwable $e) {
                $registryError = $e->getMessage();
            }

            // Default enabled extensions by flavor (fallback if registry fails)
            $defaultEnabled = [
                'bare' => [],
                'community' => ['moothold/reactions', 'moothold/mentions', 'moothold/polls', 'moothold/badges', 'moothold/trustlevels', 'moothold/tags', 'moothold/bookmarks', 'moothold/search', 'moothold/rss', 'moothold/link-preview', 'moothold/anti-spam', 'moothold/drafts'],
                'support' => ['moothold/solved', 'moothold/voting', 'moothold/tags', 'moothold/search', 'moothold/wiki', 'moothold/anti-spam'],
                'intranet' => ['moothold/oidc', 'moothold/2fa', 'moothold/groups', 'moothold/announcements', 'moothold/webhooks', 'moothold/api'],
            ];
            $enabled = $flavorExtensions ?: ($defaultEnabled[$flavor] ?? []);
            ?>
            
            <?php if (!empty($registryError)): ?>
              <div style="padding: 16px; background: var(--bg-warn); border: 1px solid var(--border-warn); border-radius: 8px; color: var(--text-warn);">
                <strong>Registry unavailable:</strong> <?= e($registryError) ?>. Using fallback extension list.
              </div>
            <?php endif; ?>
            
            <?php if (empty($available) && empty($registryError)): ?>
              <p style="color: var(--text-muted); text-align: center; padding: 24px;">Loading extensions from registry…</p>
            <?php elseif (empty($available)): ?>
              <!-- Fallback to hardcoded list if registry failed -->
              <?php
              $fallbackExtensions = [
                  'moothold/reactions' => ['name' => 'Reactions', 'description' => 'Like and react to posts'],
                  'moothold/mentions' => ['name' => 'Mentions', 'description' => 'Notify users with @mentions'],
                  'moothold/polls' => ['name' => 'Polls', 'description' => 'Create polls in threads'],
                  'moothold/badges' => ['name' => 'Badges', 'description' => 'Award badges to users'],
                  'moothold/trustlevels' => ['name' => 'Trust Levels', 'description' => 'Progressive user trust system'],
                  'moothold/tags' => ['name' => 'Tags', 'description' => 'Tag threads for organization'],
                  'moothold/bookmarks' => ['name' => 'Bookmarks', 'description' => 'Bookmark threads to read later'],
                  'moothold/search' => ['name' => 'Advanced Search', 'description' => 'Full-text search with filters'],
                  'moothold/rss' => ['name' => 'RSS/SEO', 'description' => 'RSS feeds and SEO enhancements'],
                  'moothold/link-preview' => ['name' => 'Link Previews', 'description' => 'Rich previews for shared links'],
                  'moothold/anti-spam' => ['name' => 'Anti-Spam', 'description' => 'Spam protection for posts'],
                  'moothold/drafts' => ['name' => 'Drafts', 'description' => 'Auto-save draft posts'],
                  'moothold/solved' => ['name' => 'Solved Answers', 'description' => 'Mark answers as solved'],
                  'moothold/voting' => ['name' => 'Post Voting', 'description' => 'Up/down vote on posts'],
                  'moothold/wiki' => ['name' => 'Wiki Posts', 'description' => 'Collaborative wiki-style posts'],
                  'moothold/oidc' => ['name' => 'OIDC SSO', 'description' => 'OpenID Connect single sign-on'],
                  'moothold/2fa' => ['name' => 'Two-Factor Auth', 'description' => 'TOTP two-factor authentication'],
                  'moothold/groups' => ['name' => 'Groups', 'description' => 'User groups and permissions'],
                  'moothold/announcements' => ['name' => 'Announcements', 'description' => 'Global announcement banners'],
                  'moothold/webhooks' => ['name' => 'Webhooks', 'description' => 'Outgoing webhook notifications'],
                  'moothold/api' => ['name' => 'API Access', 'description' => 'REST API for integrations'],
              ];
              $available = $fallbackExtensions;
              ?>
            <?php endif; ?>
            
            <?php foreach ($available as $extId => $ext): ?>
              <?php $isEnabled = in_array($extId, $enabled); ?>
              <?php
              // Handle both registry format (id, download_url, sha256) and fallback format (name, description)
              // Registry packages may have name as string or array (i18n)
              $extName = $extId;
              $extDesc = '';
              if (is_array($ext)) {
                  if (isset($ext['name'])) {
                      $extName = is_array($ext['name']) ? (array_values($ext['name'])[0] ?? $extId) : $ext['name'];
                  }
                  if (isset($ext['description'])) {
                      $extDesc = is_array($ext['description']) ? (array_values($ext['description'])[0] ?? '') : $ext['description'];
                  }
              }
              ?>
              <label style="display: flex; align-items: center; gap: 12px; padding: 12px; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; cursor: pointer;">
                <input type="checkbox" name="extensions[]" value="<?= e($extId) ?>" <?= $isEnabled ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                <div style="flex: 1;">
                  <div style="font-weight: 600; font-size: 14px;"><?= e($extName) ?></div>
                  <div style="font-size: 12px; color: var(--text-muted);"><?= e($extDesc) ?></div>
                </div>
                <?php if ($isEnabled && !empty($flavorExtensions) && in_array($extId, $flavorExtensions)): ?>
                  <span style="font-size: 11px; background: var(--accent); color: var(--accent-text); padding: 2px 8px; border-radius: 12px;">Flavor default</span>
                <?php endif; ?>
              </label>
            <?php endforeach; ?>
            
            <?php if (empty($available)): ?>
              <p style="color: var(--text-muted); text-align: center; padding: 24px;">No extensions found in registry.</p>
            <?php endif; ?>
          </div>

          <div style="display: flex; gap: 12px;">
            <button type="submit" class="btn btn-primary">Continue →</button>
            <button type="submit" name="skip_2" value="1" class="btn btn-secondary">Skip for now</button>
            <a href="/admin/setup?step=1" class="btn btn-ghost">← Back</a>
          </div>
        </form>

      <?php elseif ($currentStep === 3): ?>
        <!-- Step 3: Look -->
        <h2 style="margin-bottom: 16px;">Look &amp; Feel</h2>
        <p style="color: var(--text-muted); margin-bottom: 24px;">Customize the appearance of your forum.</p>

        <form method="POST" action="/admin/setup">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="3">
          <input type="hidden" name="wizard_step_3" value="3">
          <input type="hidden" name="flavor" value="<?= e($flavor) ?>">

          <div class="form-group">
            <label for="theme">Default theme</label>
            <select id="theme" name="theme" class="form-control">
              <option value="system" <?= $adminTheme === 'system' ? 'selected' : '' ?>>System</option>
              <option value="light" <?= $adminTheme === 'light' ? 'selected' : '' ?>>Light</option>
              <option value="dark" <?= $adminTheme === 'dark' ? 'selected' : '' ?>>Dark</option>
            </select>
          </div>

          <div class="form-group">
            <label for="accent_color">Accent color</label>
            <input type="color" id="accent_color" name="accent_color" value="<?= e($accentColor) ?>" class="form-control" style="height: 44px; padding: 4px;">
            <small class="form-text">Used for links, buttons, and highlights.</small>
          </div>

          <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" class="btn btn-primary">Continue →</button>
            <button type="submit" name="skip_3" value="1" class="btn btn-secondary">Skip for now</button>
            <a href="/admin/setup?step=2" class="btn btn-ghost">← Back</a>
          </div>
        </form>

      <?php elseif ($currentStep === 4): ?>
        <!-- Step 4: Structure -->
        <h2 style="margin-bottom: 16px;">Structure</h2>
        <p style="color: var(--text-muted); margin-bottom: 24px;">Configure categories and forum structure.</p>

        <form method="POST" action="/admin/setup">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="4">
          <input type="hidden" name="wizard_step_4" value="4">
          <input type="hidden" name="flavor" value="<?= e($flavor) ?>">

          <div class="form-group">
            <label for="create_default_categories">Create default categories</label>
            <label class="switch-line">
              <input type="checkbox" id="create_default_categories" name="create_default_categories" checked>
              <span>Create "General" and "Announcements" categories automatically</span>
            </label>
          </div>

          <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" class="btn btn-primary">Continue →</button>
            <button type="submit" name="skip_4" value="1" class="btn btn-secondary">Skip for now</button>
            <a href="/admin/setup?step=3" class="btn btn-ghost">← Back</a>
          </div>
        </form>

      <?php elseif ($currentStep === 5): ?>
        <!-- Step 5: Security -->
        <h2 style="margin-bottom: 16px;">Security</h2>
        <p style="color: var(--text-muted); margin-bottom: 24px;">Configure security settings.</p>

        <form method="POST" action="/admin/setup">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="5">
          <input type="hidden" name="wizard_step_5" value="5">
          <input type="hidden" name="flavor" value="<?= e($flavor) ?>">

          <div class="form-group">
            <label for="require_activation">Email activation</label>
            <label class="switch-line">
              <input type="checkbox" id="require_activation" name="require_activation">
              <span>Require email verification for new registrations</span>
            </label>
          </div>

          <div class="form-group">
            <label for="captcha_enabled">CAPTCHA</label>
            <select id="captcha_enabled" name="captcha_enabled" class="form-control">
              <option value="no">Off</option>
              <option value="yes">On (hCaptcha)</option>
            </select>
            <small class="form-text">Requires hCaptcha site key and secret in Settings → Email.</small>
          </div>

          <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" class="btn btn-primary">Continue →</button>
            <button type="submit" name="skip_5" value="1" class="btn btn-secondary">Skip for now</button>
            <a href="/admin/setup?step=4" class="btn btn-ghost">← Back</a>
          </div>
        </form>

      <?php elseif ($currentStep === 6): ?>
        <!-- Step 6: Legal -->
        <h2 style="margin-bottom: 16px;">Legal Pages</h2>
        <p style="color: var(--text-muted); margin-bottom: 24px;">Add required legal content. You can edit these later in Settings → Legal.</p>

        <form method="POST" action="/admin/setup">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="6">
          <input type="hidden" name="wizard_step_6" value="6">
          <input type="hidden" name="flavor" value="<?= e($flavor) ?>">

          <div class="form-group">
            <label for="privacy_policy">Privacy Policy</label>
            <textarea id="privacy_policy" name="privacy_policy" rows="6" class="form-control" placeholder="Your privacy policy..."><?= e($wizardData['privacy_policy'] ?? '') ?></textarea>
          </div>

          <div class="form-group">
            <label for="terms_of_service">Terms of Service</label>
            <textarea id="terms_of_service" name="terms_of_service" rows="6" class="form-control" placeholder="Your terms of service..."><?= e($wizardData['terms_of_service'] ?? '') ?></textarea>
          </div>

          <div style="display: flex; gap: 12px; margin-top: 24px;">
            <button type="submit" class="btn btn-primary">Continue →</button>
            <button type="submit" name="skip_6" value="1" class="btn btn-secondary">Skip for now</button>
            <a href="/admin/setup?step=5" class="btn btn-ghost">← Back</a>
          </div>
        </form>

      <?php elseif ($currentStep === 7): ?>
        <!-- Step 7: Review & Apply -->
        <h2 style="margin-bottom: 16px;">Review &amp; Apply</h2>
        <p style="color: var(--text-muted); margin-bottom: 24px;">Confirm your settings and apply the configuration.</p>

        <div style="margin-bottom: 24px; padding: 16px; background: var(--bg-tertiary); border-radius: 8px;">
          <table style="width: 100%; border-collapse: collapse;">
            <tr><td style="padding: 8px; border-bottom: 1px solid var(--border);"><strong>Flavor</strong></td><td style="padding: 8px; border-bottom: 1px solid var(--border);"><?= e($flavor) ?></td></tr>
            <tr><td style="padding: 8px; border-bottom: 1px solid var(--border);"><strong>Site Name</strong></td><td style="padding: 8px; border-bottom: 1px solid var(--border);"><?= e($siteName ?: '—') ?></td></tr>
            <tr><td style="padding: 8px; border-bottom: 1px solid var(--border);"><strong>Base URL</strong></td><td style="padding: 8px; border-bottom: 1px solid var(--border);"><?= e($baseUrl ?: '—') ?></td></tr>
            <tr><td style="padding: 8px; border-bottom: 1px solid var(--border);"><strong>Language</strong></td><td style="padding: 8px; border-bottom: 1px solid var(--border);"><?= e($language) ?></td></tr>
            <tr><td style="padding: 8px; border-bottom: 1px solid var(--border);"><strong>Timezone</strong></td><td style="padding: 8px; border-bottom: 1px solid var(--border);"><?= e($timezone) ?></td></tr>
            <tr><td style="padding: 8px; border-bottom: 1px solid var(--border);"><strong>Theme</strong></td><td style="padding: 8px; border-bottom: 1px solid var(--border);"><?= e($adminTheme) ?></td></tr>
            <tr><td style="padding: 8px; border-bottom: 1px solid var(--border);"><strong>Accent Color</strong></td><td style="padding: 8px; border-bottom: 1px solid var(--border);">
              <span style="display: inline-block; width: 20px; height: 20px; border-radius: 4px; background: <?= e($accentColor) ?>; border: 1px solid var(--border);"></span>
            </td></tr>
          </table>
        </div>

        <form method="POST" action="/admin/setup">
          <?= csrf_field() ?>
          <input type="hidden" name="step" value="7">
          <input type="hidden" name="wizard_step_7" value="7">
          <button type="submit" class="btn btn-primary">✓ Finish Setup</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>

  </div>
</div>

<!-- Flavor preview script -->
<script>
(function() {
    var flavors = {
        'bare': '<strong>Bare:</strong> Core forum only. No extra features. Works completely offline.',
        'community': '<strong>Community:</strong> Reactions, mentions, polls, badges, trust levels, tags, bookmarks, advanced search, link previews, RSS/SEO, anti-spam, drafts.',
        'support': '<strong>Support / Q&A:</strong> Solved answers, post voting, tags, advanced search, wiki posts, anti-spam.',
        'intranet': '<strong>Company / Intranet:</strong> OIDC SSO, 2FA, private categories, groups, announcements, API/webhooks.'
    };

    var radios = document.querySelectorAll('input[name="flavor"][type="radio"]');
    var preview = document.getElementById('flavor-preview');
    if (radios.length && preview) {
        radios.forEach(function(radio) {
            radio.addEventListener('change', function() {
                preview.innerHTML = flavors[this.value] || flavors['bare'];
            });
        });
    }
})();
</script>

<?php require __DIR__ . '/_admin_bottom.php'; ?>