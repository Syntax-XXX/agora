<?php
/**
 * Reset Password Page
 */
$lang = $lang ?? moothold_lang();
$viewSlots = $viewSlots ?? [];
$error = $error ?? '';
$success = $success ?? '';
$token = $token ?? '';
?>
<!DOCTYPE html>
<html lang="<?= $lang['html_lang'] ?? 'en' ?>" data-theme="<?= htmlspecialchars($theme ?? 'system') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e($lang['auth_reset_password'] ?? 'Reset Password') ?> — <?= e($lang['site_name'] ?? 'Moothold') ?></title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="/" class="site-brand" aria-label="<?= e($lang['site_name'] ?? 'Moothold') ?>">
                <span class="site-title"><?= e($lang['site_name'] ?? 'Moothold') ?></span>
            </a>
            <nav class="main-nav" aria-label="Main navigation">
                <a href="/login"><?= e($lang['nav_login'] ?? 'Login') ?></a>
                <a href="/register"><?= e($lang['nav_register'] ?? 'Register') ?></a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="auth-card">
                <div class="auth-header">
                    <h1><?= e($lang['auth_reset_password'] ?? 'Reset Password') ?></h1>
                    <p class="auth-subtitle"><?= e($lang['auth_reset_subtitle'] ?? 'Enter your new password below.') ?></p>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert">
                        <?= e($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error" role="alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="/reset/<?= e($token) ?>" class="auth-form">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="password"><?= e($lang['auth_new_password'] ?? 'New Password') ?></label>
                        <input type="password" id="password" name="password" class="form-input" autocomplete="new-password" required aria-required="true" minlength="8">
                        <div class="form-hint"><?= e($lang['auth_password_min'] ?? 'At least 8 characters') ?></div>
                    </div>
                    <div class="form-group">
                        <label for="password_confirm"><?= e($lang['auth_password_confirm'] ?? 'Confirm Password') ?></label>
                        <input type="password" id="password_confirm" name="password_confirm" class="form-input" autocomplete="new-password" required aria-required="true">
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?= e($lang['auth_submit_reset'] ?? 'Reset Password') ?></button>
                </form>

                <div class="auth-footer">
                    <p><a href="/login"><?= e($lang['auth_back_to_login'] ?? 'Back to login') ?></a></p>
                </div>
            </div>
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> <?= e($lang['site_name'] ?? 'Moothold') ?></p>
        </div>
    </footer>
</body>
</html>
