<?php
/**
 * Moothold Forum — Login Page
 * Uses DESIGN.md §7 pattern: centered card 400px max, two-column login screen on desktop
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

// Load OIDC providers for SSO buttons
$oidcProviders = $oidcProviders ?? [];
$oidcConfigFile = __DIR__ . '/../../storage/config/oidc_providers.json';
if (empty($oidcProviders) && file_exists($oidcConfigFile)) {
    $oidcProviders = json_decode(file_get_contents($oidcConfigFile), true) ?: [];
}

// Determine if sso_only mode is active (at least one provider has sso_only=true)
$isSsoOnly = false;
foreach ($oidcProviders as $provider) {
    if (!empty($provider['sso_only'])) {
        $isSsoOnly = true;
        break;
    }
}

// Check if local override is requested
$hasLocalOverride = isset($_GET['local']) && $_GET['local'] == '1';
$showLocalForm = $hasLocalOverride || !$isSsoOnly;
?>
<!DOCTYPE html>
<html lang="<?= e($__c['language'] ?? 'en') ?>" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($lang['login_title'] ?? 'Login') ?> — <?= e($forumName) ?></title>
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
        <a href="/register" class="btn btn-primary btn-sm"><?= e($lang['nav_register'] ?? 'Register') ?></a>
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
            <p><?= e($lang['login_branding_tagline'] ?? 'Join the conversation. Share ideas. Build community.') ?></p>
            <ul class="auth-features">
              <li><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><?= e($lang['login_feature_1'] ?? 'Threaded discussions') ?></li>
              <li><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><?= e($lang['login_feature_2'] ?? 'Markdown formatting') ?></li>
              <li><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><?= e($lang['login_feature_3'] ?? 'Light and dark mode') ?></li>
              <li><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg><?= e($lang['login_feature_4'] ?? 'Custom categories') ?></li>
            </ul>
          </div>
        </div>

        <!-- Right form card -->
        <div class="auth-card">
          <div class="auth-card-header">
            <h2><?= e($lang['login_title'] ?? 'Welcome back') ?></h2>
            <p><?= e($lang['login_subtitle'] ?? 'Sign in to your account') ?></p>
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

          <?php if ($showLocalForm): ?>
          <form method="POST" action="/login" class="auth-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['moothold_csrf_token'] ?? '') ?>">
            <input type="hidden" name="next" value="<?= e($_GET['next'] ?? $_POST['next'] ?? '') ?>">
            <div class="form-group">
              <label for="username"><?= e($lang['login_username'] ?? 'Username') ?></label>
              <div class="form-input-wrapper">
                <svg class="form-input-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <input type="text" id="username" name="username" class="form-input" value="<?= e($old['username'] ?? '') ?>" autocomplete="username" required aria-describedby="usernameError">
              </div>
              <?php if (!empty($errors['username'])): ?>
                <p class="form-error" id="usernameError"><?= e($errors['username']) ?></p>
              <?php endif; ?>
            </div>

            <div class="form-group">
              <label for="password"><?= e($lang['login_password'] ?? 'Password') ?></label>
              <div class="form-input-wrapper">
                <svg class="form-input-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <input type="password" id="password" name="password" class="form-input" autocomplete="current-password" required aria-describedby="passwordError">
                <button type="button" class="form-input-toggle" aria-label="Toggle password visibility">
                  <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                </button>
              </div>
              <?php if (!empty($errors['password'])): ?>
                <p class="form-error" id="passwordError"><?= e($errors['password']) ?></p>
              <?php endif; ?>
            </div>

            <div class="form-group form-row">
              <label class="form-checkbox">
                <input type="checkbox" name="remember" value="1">
                <span class="checkbox-custom"><svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg></span>
                <?= e($lang['login_remember'] ?? 'Remember me') ?>
              </label>
              <a href="/forgot" class="form-link"><?= e($lang['login_forgot'] ?? 'Forgot password?') ?></a>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
              <span><?= e($lang['login_button'] ?? 'Sign in') ?></span>
            </button>
          </form>
          <?php endif; ?>

          <?php if (!empty($oidcProviders)): ?>
          <div class="auth-divider"><span><?= e($lang['login_or'] ?? 'or') ?></span></div>
          <div class="auth-oidc">
            <?php foreach ($oidcProviders as $provider): ?>
              <a href="/auth/oidc/<?= e($provider['slug'] ?? '') ?>" class="btn btn-secondary btn-block oidc-btn">
                <?php if (!empty($provider['icon'])): ?>
                  <img src="<?= e($provider['icon']) ?>" alt="" class="oidc-icon">
                <?php else: ?>
                  <svg class="oidc-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/></svg>
                <?php endif; ?>
                <span><?= e($provider['name'] ?? ('Sign in with ' . ($provider['slug'] ?? ''))) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <?php if ($isSsoOnly && !$hasLocalOverride): ?>
          <p style="text-align:center;margin-top:12px;"><a href="/login?local=1" style="font-size:var(--text-sm);color:var(--text-muted);text-decoration:none;"><?= e($lang['login_admin_signin'] ?? 'Administrator sign-in') ?></a></p>
          <?php endif; ?>

          <p class="auth-footer"><?= e($lang['login_no_account'] ?? "Don't have an account?") ?> <a href="/register"><?= e($lang['login_signup'] ?? 'Sign up') ?></a></p>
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
        <p class="footer-copy"><?= e($lang['footer_powered'] ?? 'Powered by') ?> <a href="https://github.com/syntax-xxx/moothold-forum" rel="noopener">Moothold</a> · v<?= e(is_file(__DIR__ . '/../../VERSION') ? trim((string)file_get_contents(__DIR__ . '/../../VERSION')) : 'dev') ?></p>
      </div>
    </footer>

    <!-- Theme toggle script -->
    <script>
      (function() { var theme = localStorage.getItem('moothold_theme') || 'light'; document.documentElement.setAttribute('data-theme', theme); })();
    </script>

    <!-- Password toggle -->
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
    </script>

    <!-- View slot: post.footer -->
    <!-- View slot: profile.tabs -->
    <!-- View slot: settings.tabs -->
    <!-- View slot: admin.menu -->
    <!-- View slot: admin.dashboard.widgets -->
</body>
</html>
