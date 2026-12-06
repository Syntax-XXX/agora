<?php
/**
 * Moothold Forum — Register Page
 * Uses DESIGN.md §7 pattern: centered card 400px max, two-column register screen on desktop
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

// Flash messages
$flash = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$errors = $flash['errors'] ?? [];
$old = $flash['old'] ?? [];

// Redirect if already logged in
if (AuthManager::is_authenticated()) {
    header('Location: /');
    exit;
}
?>
<!DOCTYPE html>
<html lang="de" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($lang['register_title'] ?? 'Create Account') ?> — <?= e($forumName) ?></title>
    <script src="/assets/js/theme.js"></script>
    <link rel="stylesheet" href="/assets/css/moothold_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <script src="/assets/js/forum_interactions.js" defer></script>
    <meta name="color-scheme" content="light dark">
    <!-- View slot: head -->
    <?= $viewSlots['head'] ?? '' ?>
</head>
<body class="auth-page">

    <!-- ===== Top Bar (56px sticky) ===== -->
    <header class="forum-header">
      <a href="/" class="forum-logo" aria-label="<?= e($forumName) ?>">
        <svg class="forum-logo-icon" viewBox="0 0 24 24" aria-hidden="true">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
        <span class="forum-logo-text"><?= e($forumName) ?></span>
      </a>

      <nav class="forum-nav" aria-label="Main navigation">
        <a href="/threads">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <span><?= e($lang['nav_threads'] ?? 'Threads') ?></span>
        </a>
        <a href="/latest">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <span><?= e($lang['nav_latest'] ?? 'Latest') ?></span>
        </a>
      </nav>

      <form class="forum-search" action="/search" method="get" role="search">
        <input type="search" name="q" class="forum-search-input" placeholder="<?= e($lang['nav_search'] ?? 'Search…') ?>" aria-label="<?= e($lang['nav_search'] ?? 'Search') ?>">
        <svg class="forum-search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      </form>

      <div class="forum-header-actions">
        <button type="button" class="forum-bell-btn" data-theme-toggle aria-label="Toggle dark mode">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>
        <a href="/login" class="btn btn-secondary btn-sm"><?= e($lang['nav_login'] ?? 'Login') ?></a>
      </div>
    </header>

    <!-- ===== Main Content ===== -->
    <main class="auth-main">
      <div class="auth-wrapper">
        <!-- Left branding column (desktop only) -->
        <div class="auth-branding" aria-hidden="true">
          <div class="auth-branding-content">
            <svg class="auth-logo" viewBox="0 0 24 24" aria-hidden="true">
              <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
            <h1><?= e($forumName) ?></h1>
            <p><?= e($lang['register_branding_tagline'] ?? 'Join thousands of members in meaningful discussions.') ?></p>
            <ul class="auth-features">
              <li><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><?= e($lang['register_feature_1'] ?? 'Create and join threads') ?></li>
              <li><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><?= e($lang['register_feature_2'] ?? 'Follow topics you care about') ?></li>
              <li><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><?= e($lang['register_feature_3'] ?? 'Get notified on replies') ?></li>
              <li><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><?= e($lang['register_feature_4'] ?? 'Customize your profile') ?></li>
            </ul>
          </div>
        </div>

        <!-- Right form card -->
        <div class="auth-card">
          <div class="auth-card-header">
            <h2><?= e($lang['register_title'] ?? 'Create your account') ?></h2>
            <p><?= e($lang['register_subtitle'] ?? 'Start participating in seconds') ?></p>
          </div>

          <?php if (!empty($flash['error'])): ?>
            <div class="alert alert-error" role="alert">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
              <span><?= e($flash['error']) ?></span>
            </div>
          <?php endif; ?>

          <?php if (!empty($flash['success'])): ?>
            <div class="alert alert-success" role="alert">
              <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
              <span><?= e($flash['success']) ?></span>
            </div>
          <?php endif; ?>

          <form method="POST" action="/register" class="auth-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['moothold_csrf_token'] ?? '') ?>">
            <input type="hidden" name="redirect" value="<?= e($_GET['redirect'] ?? '/') ?>">
            <div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <?php foreach (['required','csrf','system','code','question'] as $__k): if (!empty($errors[$__k])): ?>
              <div class="alert alert-error" role="alert"><span><?= e($errors[$__k]) ?></span></div>
            <?php endif; endforeach; ?>
            <?php if (($regMode ?? 'public') === 'invite'): ?>
            <div class="form-group"><label for="invite_code">Invite code</label>
              <input type="text" id="invite_code" name="invite_code" class="form-input" value="<?= e($_GET['invite'] ?? ($old['invite_code'] ?? '')) ?>" autocomplete="off" required></div>
            <?php endif; ?>
            <?php if (!empty($regQuestion)): ?>
            <div class="form-group"><label for="signup_reply"><?= e($regQuestion) ?></label>
              <input type="text" id="signup_reply" name="signup_reply" class="form-input" autocomplete="off" required></div>
            <?php endif; ?>

            <div class="form-group">
              <label for="username"><?= e($lang['register_username'] ?? 'Username') ?></label>
              <div class="form-input-wrapper">
                <svg class="form-input-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <input type="text" id="username" name="username" class="form-input" value="<?= e($old['username'] ?? '') ?>" autocomplete="username" required aria-describedby="usernameError" minlength="3" maxlength="30" pattern="[a-zA-Z0-9_-]+">
              </div>
              <?php if (!empty($errors['username'])): ?>
                <p class="form-error" id="usernameError"><?= e($errors['username']) ?></p>
              <?php else: ?>
                <p class="form-hint" id="usernameHint"><?= e($lang['register_username_hint'] ?? '3-30 characters, letters, numbers, underscore, hyphen') ?></p>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="email"><?= e($lang['register_email'] ?? 'Email') ?></label>
              <div class="form-input-wrapper">
                <svg class="form-input-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                <input type="email" id="email" name="email" class="form-input" value="<?= e($old['email'] ?? '') ?>" autocomplete="email" required aria-describedby="emailError">
              </div>
              <?php if (!empty($errors['email'])): ?>
                <p class="form-error" id="emailError"><?= e($errors['email']) ?></p>
              <?php else: ?>
                <p class="form-hint" id="emailHint"><?= e($lang['register_email_hint'] ?? 'We\'ll never share your email') ?></p>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="password"><?= e($lang['register_password'] ?? 'Password') ?></label>
              <div class="form-input-wrapper">
                <svg class="form-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input type="password" id="password" name="password" class="form-input" autocomplete="new-password" required aria-describedby="passwordError" minlength="8">
                <button type="button" class="form-input-toggle" aria-label="Toggle password visibility">
                  <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
              <?php if (!empty($errors['password'])): ?>
                <p class="form-error" id="passwordError"><?= e($errors['password']) ?></p>
              <?php else: ?>
                <p class="form-hint" id="passwordHint"><?= e($lang['register_password_hint'] ?? 'At least 8 characters') ?></p>
              <?php endif; ?>
              <div class="password-strength" id="passwordStrength" aria-live="polite" style="display:none">
                <div class="strength-bar"><div class="strength-fill"></div></div>
                <span class="strength-text"></span>
              </div>
            </div>

            <div class="form-group">
              <label for="password_confirm"><?= e($lang['register_password_confirm'] ?? 'Confirm Password') ?></label>
              <div class="form-input-wrapper">
                <svg class="form-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input type="password" id="password_confirm" name="password_confirm" class="form-input" autocomplete="new-password" required aria-describedby="confirmError">
              </div>
              <?php if (!empty($errors['password_confirm'])): ?>
                <p class="form-error" id="confirmError"><?= e($errors['password_confirm']) ?></p>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label class="form-checkbox">
                <input type="checkbox" name="terms" value="1" required aria-describedby="termsError">
                <span class="checkbox-custom"><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg></span>
                <?= e($lang['register_terms_1'] ?? 'I agree to the') ?> <a href="/legal/rules"><?= e($lang['register_terms_2'] ?? 'Terms of Service') ?></a> <?= e($lang['register_terms_3'] ?? 'and') ?> <a href="/legal/privacy"><?= e($lang['register_terms_4'] ?? 'Privacy Policy') ?></a>
              </label>
              <?php if (!empty($errors['terms'])): ?>
                <p class="form-error" id="termsError"><?= e($errors['terms']) ?></p>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label class="form-checkbox">
                <input type="checkbox" name="newsletter" value="1" <?= !empty($old['newsletter']) ? 'checked' : '' ?>>
                <span class="checkbox-custom"><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg></span>
                <?= e($lang['register_newsletter'] ?? 'Send me updates and announcements (optional)') ?>
              </label>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 8v6"/><path d="M19 11h6"/></svg>
              <span><?= e($lang['register_button'] ?? 'Create account') ?></span>
            </button>
          </form>

          <div class="auth-divider"><span><?= e($lang['register_or'] ?? 'or') ?></span></div>

          <div class="auth-oidc">
            <?php
            $oidcFile = __DIR__ . '/../../storage/app.config.json';
            $oidcConfig = [];
            if (file_exists($oidcFile)) { $oidcConfig = json_decode(file_get_contents($oidcFile), true) ?: []; }
            $providers = $oidcConfig['oidc_providers'] ?? [];
            if (!empty($providers)):
            ?>
              <?php foreach ($providers as $provider): ?>
                <a href="/auth/oidc/<?= e($provider['slug'] ?? '') ?>" class="btn btn-secondary btn-block oidc-btn">
                  <?php if (!empty($provider['icon'])): ?>
                    <img src="<?= e($provider['icon']) ?>" alt="" class="oidc-icon">
                  <?php else: ?>
                    <svg class="oidc-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
                  <?php endif; ?>
                  <span><?= e($provider['name'] ?? '') ?></span>
                </a>
              <?php endforeach; ?>
            <?php else: ?>
              <p style="font-size:var(--text-sm);color:var(--text-muted);text-align:center;margin:0;">
                <?= e($lang['register_no_oidc'] ?? 'No external providers configured') ?>
              </p>
            <?php endif; ?>
          </div>

          <p class="auth-footer"><?= e($lang['register_has_account'] ?? 'Already have an account?') ?> <a href="/login"><?= e($lang['register_login'] ?? 'Sign in') ?></a></p>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <footer class="forum-footer">
      <div class="footer-inner">
        <div class="footer-links">
          <a href="/legal/imprint"><?= e($lang['footer_imprint'] ?? 'Imprint') ?></a>
          <a href="/legal/privacy"><?= e($lang['footer_privacy'] ?? 'Privacy') ?></a>
          <a href="/legal/rules"><?= e($lang['footer_rules'] ?? 'Rules') ?></a>
        </div>
        <p class="footer-copy"><?= e($lang['footer_powered'] ?? 'Powered by') ?> <?= e($forumName) ?> · v1.0.0</p>
      </div>
    </footer>

    <!-- Theme toggle script -->
    <script>
      (function() { var theme = localStorage.getItem('moothold_theme') || 'light'; document.documentElement.setAttribute('data-theme', theme); })();
    </script>

    <!-- Password toggle & strength -->
    <script>
      document.querySelectorAll('.form-input-toggle').forEach(function(btn) {
        btn.addEventListener('click', function() {
          var wrapper = this.closest('.form-input-wrapper');
          var input = wrapper.querySelector('.form-input');
          var isPassword = input.type === 'password';
          input.type = isPassword ? 'text' : 'password';
          wrapper.classList.toggle('password-visible', isPassword);
        });
      });

      // Password strength meter
      var pwd = document.getElementById('password');
      var strength = document.getElementById('passwordStrength');
      if (pwd && strength) {
        pwd.addEventListener('input', function() {
          var val = this.value;
          if (!val) { strength.style.display = 'none'; return; }
          strength.style.display = 'block';
          var score = 0;
          if (val.length >= 8) score++;
          if (/[A-Z]/.test(val)) score++;
          if (/[a-z]/.test(val)) score++;
          if (/[0-9]/.test(val)) score++;
          if (/[^A-Za-z0-9]/.test(val)) score++;
          var fill = strength.querySelector('.strength-fill');
          var text = strength.querySelector('.strength-text');
          var labels = ['Very weak', 'Weak', 'Fair', 'Good', 'Strong'];
          var colors = ['var(--danger)', 'var(--danger)', 'var(--warning)', 'var(--accent)', 'var(--success)'];
          fill.style.width = (score * 20) + '%';
          fill.style.background = colors[score - 1] || colors[0];
          text.textContent = labels[score - 1] || labels[0];
          text.style.color = colors[score - 1] || colors[0];
        });
      }

      // Confirm password match
      var pwdConfirm = document.getElementById('password_confirm');
      if (pwd && pwdConfirm) {
        pwdConfirm.addEventListener('input', function() {
          if (this.value !== pwd.value) {
            this.setCustomValidity('Passwords do not match');
          } else {
            this.setCustomValidity('');
          }
        });
      }
    </script>

    <!-- View slot: post.footer -->
    <!-- View slot: profile.tabs -->
    <!-- View slot: settings.tabs -->
    <!-- View slot: admin.menu -->
    <!-- View slot: admin.dashboard.widgets -->
</body>
</html>