<?php
/**
 * Moothold Forum — Installer Welcome Page
 * 
 * First page of the setup wizard.
 * Shows welcome message and checks system requirements.
 */

require_once __DIR__ . '/../../app/Core/helpers.php';

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');

// Handle POST requests on the welcome page
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(419);
        echo '<!DOCTYPE html><html><head><title>419 CSRF</title></head>';
        echo '<body><h1>419 CSRF Token Expired</h1><p>Please go back.</p></body></html>';
        exit;
    }
    // Valid token: set setup token and redirect to admin step
    $token = bin2hex(random_bytes(32));
    $configDir = __DIR__ . '/../../storage/config/';
    mkdir($configDir, 0755, true);
    file_put_contents($configDir . 'setup_token.txt', $token);
    header('Location: /install/admin');
    exit;
}

// Check if already installed
if (file_exists(__DIR__ . '/../../storage/installed.lock')) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body><h1>404</h1><p>Forum is already installed.</p></body></html>';
    exit;
}

// Check setup token
$setupToken = '';
$tokenFile = __DIR__ . '/../../storage/config/setup_token.txt';
if (file_exists($tokenFile)) {
    $setupToken = trim(file_get_contents($tokenFile));
}

?>
<!DOCTYPE html>
<html lang="de" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup — Welcome | <?= e($lang['forum_name'] ?? 'Moothold') ?></title>
    <link rel="stylesheet" href="/assets/css/moothold_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <link rel="stylesheet" href="/assets/css/install.css">
</head>
<body class="install-page">

    <div class="install-container">
        <div class="install-card">
            <div class="install-header">
                <h1><?= e($lang['install_welcome_title'] ?? 'Welcome to Moothold') ?></h1>
                <p class="install-subtitle"><?= e($lang['install_welcome_desc'] ?? 'Setting up your forum — just a few quick steps.') ?></p>
            </div>

            <div class="install-steps">
                <div class="step active">
                    <span class="step-number">1</span>
                    <span class="step-label">Welcome</span>
                </div>
                <div class="step">
                    <span class="step-number">2</span>
                    <span class="step-label">Database</span>
                </div>
                <div class="step">
                    <span class="step-number">3</span>
                    <span class="step-label">Admin</span>
                </div>
                <div class="step">
                    <span class="step-number">4</span>
                    <span class="step-label">Complete</span>
                </div>
            </div>

            <div class="install-body">
                <h2>System Requirements</h2>
                <table class="requirements-table">
                    <thead>
                        <tr>
                            <th>Check</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // PHP version
                        $phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
                        ?>
                        <tr class="req-row <?= $phpOk ? 'pass' : 'fail' ?>">
                            <td>PHP <?= PHP_VERSION ?></td>
                            <td><?= $phpOk ? '✓' : '✗ (requires 8.1+)' ?></td>
                        </tr>
                        <?php
                        // Extensions
                        $exts = ['openssl', 'json', 'mbstring'];
                        foreach ($exts as $ext):
                            $has = extension_loaded($ext);
                        ?>
                        <tr class="req-row <?= $has ? 'pass' : 'fail' ?>">
                            <td><?= e($ext) ?> extension</td>
                            <td><?= $has ? '✓' : '✗' ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="req-row <?= is_writable(__DIR__ . '/../../storage') ? 'pass' : 'fail' ?>">
                            <td>Writable storage/</td>
                            <td><?= is_writable(__DIR__ . '/../../storage') ? '✓' : '✗' ?></td>
                        </tr>
                        <tr class="req-row <?= is_writable(__DIR__ . '/../../public/uploads') ? 'pass' : 'fail' ?>">
                            <td>Writable public/uploads/</td>
                            <td><?= is_writable(__DIR__ . '/../../public/uploads') ? '✓' : '✗' ?></td>
                        </tr>
                    </tbody>
                </table>

                <?php if ($phpOk): ?>
                    <p class="install-info">
                        <?= e($lang['install_ready'] ?? 'Everything looks good! Click below to continue.') ?>
                    </p>

                    <form method="POST" action="/setup/database">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <?= e($lang['install_continue'] ?? 'Continue') ?> →
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-danger">
                        <?= e($lang['install_error'] ?? 'Please install PHP 8.1+ and the required extensions before continuing.') ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="install-footer">
            <p>Powered by <a href="https://github.com/your-org/moothold-forum" target="_blank">Moothold Forum</a></p>
        </div>
    </div>

</body>
</html>
