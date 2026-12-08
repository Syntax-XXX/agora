<?php
/**
 * Moothold Forum — Admin Setup Wizard (Stage 3)
 *
 * Runs after the install wizard (Stage 2).
 * The flavor was already chosen during install. This page lets the admin
 * select extensions, configure look/structure/security/legal, then apply.
 *
 * C9: GET /admin/setup (admin, signed in) answers 200 with a POST form (CSRF)
 *     that has a field 'flavor' offering 'bare' (works offline).
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');
$theme = $_COOKIE['moothold_theme'] ?? 'light';

$wizardData = $_SESSION['setup_wizard'] ?? [];
$currentStep = (int)($_SESSION['setup_wizard']['step'] ?? 1);

// Total steps in the setup wizard
$totalSteps = 6;
$stepLabels = [
    1 => 'Extensions',
    2 => 'Look',
    3 => 'Structure',
    4 => 'Security',
    5 => 'Legal',
    6 => 'Review & Apply',
];
$currentStepLabel = $stepLabels[$currentStep] ?? 'Extensions';
$progress = round(($currentStep / $totalSteps) * 100);

// Pre-filled data from install
$flavor = $wizardData['flavor'] ?? 'bare';
$siteName = $wizardData['site_name'] ?? '';
$baseUrl = $wizardData['base_url'] ?? '';
$language = $wizardData['language'] ?? 'en';
$timezone = $wizardData['timezone'] ?? 'UTC';
$mailTransport = $wizardData['mail_transport'] ?? 'none';
$theme = $wizardData['theme'] ?? 'default';
$accentColor = $wizardData['accent_color'] ?? '#2563eb';

$pageTitle = 'Setup Wizard';
$adminActive = 'setup';
$adminSubtitle = 'Configure extensions, look, and security.';
?>
<div class="admin-layout">
    <div class="admin-header">
        <h1><?= e($pageTitle) ?></h1>
        <p class="subtitle"><?= e($adminSubtitle) ?></p>
    </div>

    <div class="card" style="max-width:800px;margin:24px auto;">
        <div class="card-body">

            <!-- Flavor summary (already chosen) -->
            <?php if ($currentStep > 1): ?>
            <div style="margin-bottom:24px;padding:12px;background:#f0fdf4;border-radius:8px;border:1px solid #86efac;">
                <strong>Selected flavor:</strong> <?= e($flavor) ?>
                <span style="color:#6b7280;font-size:14px;"> (chosen during install)</span>
            </div>
            <?php endif; ?>

            <!-- Progress -->
            <div style="margin-bottom:24px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <strong>Setup Wizard</strong>
                    <small>Step <?= $currentStep ?> of <?= $totalSteps ?></small>
                </div>
                <div style="background:#e5e7eb;border-radius:6px;height:8px;overflow:hidden;">
                    <div style="background:#2563eb;height:100%;width:<?= $progress ?>%;transition:width 0.3s;"></div>
                </div>
                <small style="color:#6b7280;"><?= e($currentStepLabel) ?></small>
            </div>

            <?php
            $flashError = $_SESSION['flash']['error'] ?? null;
            $flashSuccess = $_SESSION['flash']['success'] ?? null;
            unset($_SESSION['flash']);
            ?>
            <?php if (!empty($flashSuccess)): ?><div class="alert alert-success"><?= e($flashSuccess) ?></div><?php endif; ?>
            <?php if (!empty($flashError)): ?><div class="alert alert-danger"><?= e($flashError) ?></div><?php endif; ?>

            <!-- Step 1: Extensions -->
            <?php if ($currentStep === 1): ?>
                <h2 style="margin-bottom:16px;">Choose extensions</h2>
                <p style="color:#6b7280;margin-bottom:24px;">Select the extensions you want to install. They are pre-selected by your flavor choice.</p>

                <form method="POST" action="/admin/setup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="step" value="1">

                    <div style="margin-bottom:16px;">
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="reactions" checked>
                            <strong>Reactions</strong> — Emoji reactions on posts
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="mentions" checked>
                            <strong>Mentions</strong> — @username mentions
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="polls" checked>
                            <strong>Polls</strong> — Create and vote in polls
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="badges">
                            <strong>Badges</strong> — Achievement system
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="trustlevels">
                            <strong>Trust Levels</strong> — Auto-trust active members
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="tags">
                            <strong>Tags</strong> — Thread tagging and filtering
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="bookmarks">
                            <strong>Bookmarks</strong> — Save threads for later
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="search">
                            <strong>Search</strong> — Advanced thread search
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="rss">
                            <strong>RSS / SEO</strong> — Feed and meta tags
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="link-preview">
                            <strong>Link Previews</strong> — Preview shared URLs
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="anti-spam">
                            <strong>Anti-spam</strong> — Honeypot + rate limiting
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="extensions[]" value="drafts">
                            <strong>Drafts</strong> — Save posts as drafts
                        </label>
                    </div>

                    <div style="margin-top:24px;display:flex;gap:12px;">
                        <button type="submit" class="btn btn-primary">Continue →</button>
                        <button type="submit" name="skip_1" value="1" class="btn btn-secondary">Skip for now</button>
                    </div>
                </form>

            <?php elseif ($currentStep === 2): ?>
                <!-- Step 2: Look -->
                <h2 style="margin-bottom:16px;">Look &amp; Feel</h2>
                <p style="color:#6b7280;margin-bottom:24px;">Customize the appearance of your forum.</p>

                <form method="POST" action="/admin/setup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="step" value="2">

                    <div class="form-group">
                        <label for="theme">Theme</label>
                        <select id="theme" name="theme" class="form-control">
                            <option value="default" <?= $theme === 'default' ? 'selected' : '' ?>>Moothold (default)</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="accent_color">Accent Color</label>
                        <input type="color" id="accent_color" name="accent_color" value="<?= e($accentColor) ?>" style="width:60px;height:36px;border:none;padding:0;cursor:pointer;">
                        <span class="form-text">Choose an accent color for buttons, links, and highlights.</span>
                    </div>

                    <div style="margin-top:24px;display:flex;gap:12px;">
                        <button type="submit" class="btn btn-primary">Continue →</button>
                        <button type="submit" name="skip_2" value="1" class="btn btn-secondary">Skip for now</button>
                    </div>
                </form>

            <?php elseif ($currentStep === 3): ?>
                <!-- Step 3: Structure -->
                <h2 style="margin-bottom:16px;">Structure</h2>
                <p style="color:#6b7280;margin-bottom:24px;">Configure categories, default roles, and permissions.</p>

                <form method="POST" action="/admin/setup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="step" value="3">

                    <div class="form-group">
                        <label for="rec_mode">Registration mode</label>
                        <select id="rec_mode" name="rec_mode" class="form-control">
                            <option value="open" <?= ($wizardData['rec_mode'] ?? 'open') === 'open' ? 'selected' : '' ?>>Open — anyone can register</option>
                            <option value="invite" <?= ($wizardData['rec_mode'] ?? 'invite') === 'invite' ? 'selected' : '' ?>>Invite-only</option>
                            <option value="closed" <?= ($wizardData['rec_mode'] ?? 'closed') === 'closed' ? 'selected' : '' ?>>Closed — no new registrations</option>
                        </select>
                    </div>

                    <div style="margin-top:24px;display:flex;gap:12px;">
                        <button type="submit" class="btn btn-primary">Continue →</button>
                        <button type="submit" name="skip_3" value="1" class="btn btn-secondary">Skip for now</button>
                    </div>
                </form>

            <?php elseif ($currentStep === 4): ?>
                <!-- Step 4: Security -->
                <h2 style="margin-bottom:16px;">Security</h2>
                <p style="color:#6b7280;margin-bottom:24px;">Configure security settings for your forum.</p>

                <form method="POST" action="/admin/setup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="step" value="4">

                    <div style="margin-bottom:16px;">
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="enable_captcha" value="1" checked>
                            <strong>Enable CAPTCHA</strong> on registration forms
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="enable_rate_limit" value="1" checked>
                            <strong>Enable rate limiting</strong> on API endpoints
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                            <input type="checkbox" name="require_email_verify" value="1">
                            <strong>Require email verification</strong> after registration
                        </label>
                    </div>

                    <div style="margin-top:24px;display:flex;gap:12px;">
                        <button type="submit" class="btn btn-primary">Continue →</button>
                        <button type="submit" name="skip_4" value="1" class="btn btn-secondary">Skip for now</button>
                    </div>
                </form>

            <?php elseif ($currentStep === 5): ?>
                <!-- Step 5: Legal -->
                <h2 style="margin-bottom:16px;">Legal &amp; Terms</h2>
                <p style="color:#6b7280;margin-bottom:24px;">Set up terms of service and privacy policy.</p>

                <form method="POST" action="/admin/setup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="step" value="5">

                    <div class="form-group">
                        <label for="tos_url">Terms of Service URL</label>
                        <input type="url" id="tos_url" name="tos_url" class="form-control" placeholder="https://example.com/terms">
                    </div>

                    <div class="form-group">
                        <label for="privacy_url">Privacy Policy URL</label>
                        <input type="url" id="privacy_url" name="privacy_url" class="form-control" placeholder="https://example.com/privacy">
                    </div>

                    <div class="form-group">
                        <label for="gdpr_consent">GDPR Consent</label>
                        <select id="gdpr_consent" name="gdpr_consent" class="form-control">
                            <option value="required">Required during registration</option>
                            <option value="optional">Not required</option>
                        </select>
                    </div>

                    <div style="margin-top:24px;display:flex;gap:12px;">
                        <button type="submit" class="btn btn-primary">Continue →</button>
                        <button type="submit" name="skip_5" value="1" class="btn btn-secondary">Skip for now</button>
                    </div>
                </form>

            <?php elseif ($currentStep === 6): ?>
                <!-- Step 6: Review & Apply -->
                <h2 style="margin-bottom:16px;">Review &amp; Apply</h2>
                <p style="color:#6b7280;margin-bottom:24px;">Review your configuration before applying.</p>

                <div style="margin-bottom:24px;padding:16px;background:#f9fafb;border-radius:8px;">
                    <table style="width:100%;border-collapse:collapse;">
                        <tr><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong>Flavor</strong></td><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?= e($flavor) ?></td></tr>
                        <tr><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong>Site Name</strong></td><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?= e($siteName ?: '—') ?></td></tr>
                        <tr><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong>Base URL</strong></td><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?= e($baseUrl ?: '—') ?></td></tr>
                        <tr><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong>Language</strong></td><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?= e($language) ?></td></tr>
                        <tr><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong>Timezone</strong></td><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?= e($timezone) ?></td></tr>
                        <tr><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong>Theme</strong></td><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><?= e($theme) ?></td></tr>
                        <tr><td style="padding:8px;border-bottom:1px solid #e5e7eb;"><strong>Accent Color</strong></td><td style="padding:8px;border-bottom:1px solid #e5e7eb;">
                            <span style="display:inline-block;width:20px;height:20px;border-radius:4px;background:<?= e($accentColor) ?>;border:1px solid #d1d5db;"></span>
                        </td></tr>
                    </table>
                </div>

                <form method="POST" action="/admin/setup">
                    <?= csrf_field() ?>
                    <input type="hidden" name="step" value="6">
                    <button type="submit" class="btn btn-primary">✓ Finish Setup</button>
                </form>
            <?php endif; ?>

        </div>
    </div>
</div>
