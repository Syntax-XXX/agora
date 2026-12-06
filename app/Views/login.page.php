<?php
/**
 * Moothold Forum — Login Page
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/User.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');

// If already logged in, redirect to home
if (\Moothold\Core\Auth\AuthManager::is_authenticated()) {
    $redirect = $_SESSION['moothold_redirect_after_login'] ?? '/';
    header('Location: ' . $redirect);
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        $error = $lang['error_csrf'] ?? 'Invalid CSRF token. Please try again.';
    } else {
        $identifier = trim($_POST['username'] ?? '');
        $password   = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $error = $lang['auth_login_error'] ?? 'Please enter your username and password.';
        } else {
            $user = \Moothold\Core\Auth\AuthManager::attempt($identifier, $password);
            if ($user !== null) {
                header('Location: /');
                exit;
            }
            $error = $lang['auth_login_error'] ?? 'Invalid username or password.';
        }
    }
}

$theme = $_COOKIE['moothold_theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= e($lang['forum_name'] ?? 'Moothold') ?></title>
    <link rel="stylesheet" href="/assets/css/moothold_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <style>
        .login-container { max-width: 400px; margin: 80px auto; }
        .login-card { padding: 2rem; border-radius: 12px; }
        .login-title { text-align: center; margin-bottom: 1.5rem; }
    </style>
</head>
<body class="login-page">

    <div class="container login-container">
        <div class="card login-card">
            <h1 class="login-title"><?= e($lang['auth_login_title'] ?? 'Login to Moothold') ?></h1>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="/login">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="username"><?= e($lang['auth_username'] ?? 'Username') ?></label>
                    <input type="text" id="username" name="username" class="form-control" required autofocus>
                </div>

                <div class="form-group">
                    <label for="password"><?= e($lang['auth_password'] ?? 'Password') ?></label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-block">
                        <?= e($lang['auth_login'] ?? 'Login') ?>
                    </button>
                </div>
            </form>

            <?php if (!empty($oidcProviders)): ?>
                <div class="sso-divider">
                    <span><?= e($lang['auth_or'] ?? 'or') ?></span>
                </div>
                <div class="sso-buttons">
                    <?php foreach ($oidcProviders as $slug => $provider): ?>
                        <a href="/auth/oidc/<?= e($slug) ?>" class="btn btn-secondary btn-block sso-btn">
                            <?= e($provider['name'] ?? $slug) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p style="text-align:center; margin-top:1rem;">
                <a href="/"><?= e($lang['nav_home'] ?? '← Back to Forum') ?></a>
            </p>
        </div>
    </div>

</body>
</html>
