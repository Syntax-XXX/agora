<?php
/**
 * Moothold Forum — Installer Admin Account Page
 * 
 * Second page of the setup wizard.
 * Creates the admin user account.
 */

require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
require_once __DIR__ . '/../../app/Core/Auth/User.php';

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');

// Check if already installed
$installed = file_exists(__DIR__ . '/../../storage/config/installed');
if ($installed) {
    header('Location: /');
    exit;
}

$theme = $_COOKIE['moothold_theme'] ?? 'light';

$error = '';
$success = false;

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        $error = $lang['error_csrf'] ?? 'Invalid CSRF token.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        // Validation
        if (strlen($username) < 3 || strlen($username) > 50) {
            $error = $lang['error_min_length'] ?? 'Username must be 3-50 characters.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error = 'Username can only contain letters, numbers, and underscores.';
        } elseif (strlen($password) < 8) {
            $error = $lang['error_min_length'] ?? 'Password must be at least 8 characters.';
        } elseif ($password !== $password_confirm) {
            $error = 'Passwords do not match.';
        } elseif ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = $lang['error_email'] ?? 'Please enter a valid email.';
        } else {
            // Create admin user
            $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

            $adminData = [
                'username' => $username,
                'email' => $email,
                'password_hash' => $passwordHash,
                'role' => 'admin',
                'status' => 'active',
                'email_verified_at' => $email ? date('Y-m-d H:i:s') : null,
                'created_at' => date('Y-m-d H:i:s'),
                'post_count' => 0,
            ];

            // Save user
            $user = new \Moothold\Core\Auth\User($adminData);
            $user->save();

            // Mark as installed
            $configDir = __DIR__ . '/../../storage/config/';
            mkdir($configDir, 0755, true);
            file_put_contents($configDir . 'installed', date('Y-m-d H:i:s'));

            $success = true;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="<?= e($__c['language'] ?? 'en') ?>" data-theme="<?= e($theme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup — Admin Account | <?= e($lang['forum_name'] ?? 'Moothold') ?></title>
    <link rel="stylesheet" href="/assets/css/moothold_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <link rel="stylesheet" href="/assets/css/install.css">
</head>
<body class="install-page">

    <div class="install-container">
        <div class="install-card">
            <div class="install-header">
                <h1><?= e($lang['install_step_admin'] ?? 'Admin Account') ?></h1>
                <p class="install-subtitle"><?= e($lang['install_welcome_desc'] ?? 'Create the administrator account for your forum.') ?></p>
            </div>

            <div class="install-steps">
                <div class="step completed">
                    <span class="step-number">✓</span>
                    <span class="step-label">Welcome</span>
                </div>
                <div class="step active">
                    <span class="step-number">2</span>
                    <span class="step-label">Admin</span>
                </div>
                <div class="step">
                    <span class="step-number">3</span>
                    <span class="step-label">Complete</span>
                </div>
            </div>

            <div class="install-body">
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?= e($lang['auth_register_success'] ?? 'Admin account created successfully!') ?>
                        <br>
                        <a href="/" class="btn btn-primary"><?= e($lang['nav_home'] ?? 'Go to Forum') ?></a>
                    </div>
                <?php else: ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>

                        <div class="form-group">
                            <label for="username"><?= e($lang['auth_username'] ?? 'Username') ?></label>
                            <input type="text" id="username" name="username" 
                                   value="<?= e($_POST['username'] ?? 'admin') ?>" 
                                   class="form-control" required minlength="3" maxlength="50"
                                   pattern="[a-zA-Z0-9_]+">
                            <small class="form-text">Letters, numbers, and underscores only.</small>
                        </div>

                        <div class="form-group">
                            <label for="email"><?= e($lang['auth_email'] ?? 'Email') ?></label>
                            <input type="email" id="email" name="email" 
                                   value="<?= e($_POST['email'] ?? '') ?>" 
                                   class="form-control">
                            <small class="form-text">Optional but recommended for password recovery.</small>
                        </div>

                        <div class="form-group">
                            <label for="password"><?= e($lang['auth_password'] ?? 'Password') ?></label>
                            <input type="password" id="password" name="password" 
                                   class="form-control" required minlength="8">
                            <small class="form-text">At least 8 characters.</small>
                        </div>

                        <div class="form-group">
                            <label for="password_confirm"><?= e($lang['auth_password_confirm'] ?? 'Confirm Password') ?></label>
                            <input type="password" id="password_confirm" name="password_confirm" 
                                   class="form-control" required minlength="8">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <?= e($lang['install_finish'] ?? 'Finish Installation') ?> →
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="install-footer">
            <p>Powered by <a href="https://github.com/syntax-xxx/moothold-forum" rel="noopener">Moothold</a></p>
        </div>
    </div>

</body>
</html>
