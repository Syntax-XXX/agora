<?php
/**
 * Moothold Forum — Installation Wizard (Multi-step)
 *
 * Handles the full 7-step setup wizard:
 * 1. Token verification
 * 2. Basic info (forum name, email)
 * 3. Database configuration
 * 4. Admin account creation + flavor selection
 * 5. Installation progress
 * 6. Completion
 */

require_once __DIR__ . '/../../app/Core/helpers.php';

$lang = function_exists('moothold_lang') ? moothold_lang() : (require __DIR__ . '/../../app/Lang/en.php');

// ─── Check if already installed ───────────────────────────────────────
if (file_exists(__DIR__ . '/../../storage/installed.lock')) {
    http_response_code(404);
    echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body><h1>404</h1><p>Forum is already installed.</p></body></html>';
    exit;
}

// ─── Determine current step ──────────────────────────────────────────
$step = isset($_GET['_step']) ? $_GET['_step'] : 'token';

// ─── Handle POST ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf($_POST['csrf_token'])) {
        http_response_code(419);
        exit('<!DOCTYPE html><html><head><title>419 CSRF</title></head><body><h1>419 CSRF Token Expired</h1></body></html>');
    }

    // Step 1: Validate setup token
    if ($step === 'token') {
        $provided = trim($_POST['setup_token'] ?? '');
        $tokenFile = dirname(__DIR__) . '/../../storage/setup-token.txt';
        $expected = file_exists($tokenFile) ? trim(file_get_contents($tokenFile)) : '';
        if ($provided === $expected && $expected !== '') {
            header('Location: /install/?_step=basics');
            exit;
        }
        flash('wizard_error', 'The setup token is incorrect. Please try again.');
    }

    // Step 2: Basic info
    if ($step === 'basics') {
        $siteName = trim($_POST['site_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($siteName === '') {
            flash('wizard_error', 'Please enter a forum name.');
        } else {
            session('wizard_site_name', $siteName);
            session('wizard_email', $email);
            header('Location: /install/?_step=database');
            exit;
        }
    }

    // Step 3: Database configuration
    if ($step === 'database') {
        $dbHost = trim($_POST['db_host'] ?? 'localhost');
        $dbPort = trim($_POST['db_port'] ?? '3306');
        $dbName = trim($_POST['db_name'] ?? 'moothold');
        $dbUser = trim($_POST['db_user'] ?? 'root');
        $dbPass = trim($_POST['db_pass'] ?? '');
        session('wizard_db_host', $dbHost);
        session('wizard_db_port', $dbPort);
        session('wizard_db_name', $dbName);
        session('wizard_db_user', $dbUser);
        session('wizard_db_pass', $dbPass);
        header('Location: /install/?_step=admin');
        exit;
    }

    // Step 4: Admin + flavor
    if ($step === 'admin') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        $flavor = trim($_POST['flavor'] ?? 'community');

        $errors = [];
        if (strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (empty($errors)) {
            $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            session('wizard_username', $username);
            session('wizard_email', $email);
            session('wizard_password_hash', $passwordHash);
            session('wizard_flavor', $flavor);
            header('Location: /install/?_step=finish');
            exit;
        }
        flash('wizard_error', implode(' ', $errors));
    }

    // Step 5: Finish — actually install
    if ($step === 'finish') {
        $storageRoot = dirname(__DIR__) . '/../../storage/';
        $dataDir = $storageRoot . 'data/';
        mkdir($dataDir, 0755, true);
        mkdir($storageRoot . 'cache/', 0755, true);

        // Write forum configuration
        $config = [
            'name' => session('wizard_site_name', 'Moothold Forum'),
            'email' => session('wizard_email', ''),
            'mail_transport' => 'none',
            'db_host' => session('wizard_db_host', 'localhost'),
            'db_port' => session('wizard_db_port', '3306'),
            'db_name' => session('wizard_db_name', 'moothold'),
            'db_user' => session('wizard_db_user', 'root'),
            'db_pass' => session('wizard_db_pass', ''),
            'admin_username' => session('wizard_username', 'admin'),
            'admin_email' => session('wizard_email', ''),
            'admin_password_hash' => session('wizard_password_hash', ''),
            'flavor' => session('wizard_flavor', 'community'),
        ];
        file_put_contents($storageRoot . 'forum_config.json', json_encode($config, JSON_PRETTY_PRINT));

        // Write users
        file_put_contents($dataDir . 'users.json', json_encode([], JSON_PRETTY_PRINT));

        // Write default thread
        $threadId = 1;
        $posts = [
            [
                'id' => 1,
                'thread_id' => $threadId,
                'user_id' => 1,
                'body' => "Welcome to **".htmlspecialchars($config['name'], ENT_QUOTES).'**!

This is your first thread. You can edit or delete it from the admin area.

Enjoy your forum!',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
        ];
        file_put_contents($dataDir . 'posts.json', json_encode($posts, JSON_PRETTY_PRINT));
        file_put_contents($dataDir . 'threads.json', json_encode([
            [
                'id' => $threadId,
                'title' => 'Welcome to the forum!',
                'user_id' => 1,
                'category_id' => 1,
                'reply_count' => 1,
                'last_post_at' => date('Y-m-d H:i:s'),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
        ], JSON_PRETTY_PRINT));

        // Write category
        file_put_contents($dataDir . 'categories.json', json_encode([
            ['id' => 1, 'name' => 'General', 'description' => 'General discussion'],
        ], JSON_PRETTY_PRINT));

        // Create the admin user
        $adminUser = [
            'id' => 1,
            'username' => $config['admin_username'],
            'email' => $config['admin_email'],
            'password_hash' => $config['admin_password_hash'],
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'last_login_at' => null,
            'post_count' => 1,
            'login_attempts' => 0,
            'remember_token' => null,
            'avatar_url' => null,
            'bio' => null,
        ];
        file_put_contents($dataDir . 'users.json', json_encode([$adminUser], JSON_PRETTY_PRINT));

        // Lock installation
        touch($storageRoot . 'installed.lock');

        // Remove setup token
        $tokenFile = dirname(__DIR__) . '/../../storage/setup-token.txt';
        if (file_exists($tokenFile)) {
            @unlink($tokenFile);
        }

        header('Location: /');
        exit;
    }
}

// ─── Render the wizard page ──────────────────────────────────────────
$stepLabel = function($s) {
    $map = [
        'token'  => 'Verify',
        'basics' => 'Basics',
        'database' => 'Database',
        'admin'  => 'Admin',
        'flavor' => 'Flavor',
        'finish' => 'Install',
        'complete' => 'Done',
    ];
    return $map[$s] ?? $s;
};

$steps = ['token', 'basics', 'database', 'admin', 'flavor', 'finish', 'complete'];

$stepIndex = array_search($step, $steps);
$errorMsg = flash('wizard_error');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup — <?= e($stepLabel($step)) ?> | Moothold Forum</title>
    <link rel="stylesheet" href="/assets/css/moothold_design.css">
    <link rel="stylesheet" href="/assets/css/forum.css">
    <link rel="stylesheet" href="/assets/css/install.css">
</head>
<body class="install-page">
    <div class="install-container">
        <div class="install-card">
            <div class="install-header">
                <h1>Moothold Forum Setup</h1>
                <p class="install-subtitle">Set up your forum in just a few steps.</p>
                <div class="install-progress">
                    <?php foreach ($steps as $i => $s):
                        $idx = $i + 1;
                        $cls = 'install-step';
                        if ($s === $step) $cls .= ' active';
                        elseif ($idx < $stepIndex + 1) $cls .= ' complete';
                    ?>
                    <div class="<?= $cls ?>">
                        <div class="install-step-circle"><?= $idx ?></div>
                        <div class="install-step-label"><?= e($stepLabel($s)) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="install-body">
                <?php if ($errorMsg): ?>
                    <div class="alert alert-danger"><?= e($errorMsg) ?></div>
                <?php endif; ?>

                <?php if ($step === 'token'): ?>
                    <h2>Verify Installation</h2>
                    <p>To begin setup, please find your setup token file:</p>
                    <div class="install-warning">
                        <strong>Setup token</strong>
                        Find the file <code>setup-token.txt</code> in your storage/ directory.
                    </div>
                    <form method="POST" action="/install/">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="setup_token">Setup Token</label>
                            <input type="password" id="setup_token" name="setup_token"
                                   class="form-input" required
                                   placeholder="Enter the token from setup-token.txt">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">Verify & Continue →</button>
                    </form>

                <?php elseif ($step === 'basics'): ?>
                    <h2>Basic Information</h2>
                    <form method="POST" action="/install/?_step=basics">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="site_name">Forum Name <span class="required">*</span></label>
                            <input type="text" id="site_name" name="site_name"
                                   class="form-input" required
                                   value="<?= e(session('wizard_site_name', '')) ?>"
                                   placeholder="My Awesome Forum">
                        </div>
                        <div class="form-group">
                            <label for="email">Admin Email</label>
                            <input type="email" id="email" name="email"
                                   class="form-input"
                                   value="<?= e(session('wizard_email', '')) ?>"
                                   placeholder="admin@example.com">
                        </div>
                        <div class="form-group">
                            <label for="mail_transport">Mail Transport</label>
                            <select id="mail_transport" name="mail_transport" class="form-select">
                                <option value="none" selected>None (for setup)</option>
                                <option value="smtp">SMTP</option>
                                <option value="log">Log</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">Continue →</button>
                    </form>

                <?php elseif ($step === 'database'): ?>
                    <h2>Database Configuration</h2>
                    <form method="POST" action="/install/?_step=database">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="db_host">Host</label>
                            <input type="text" id="db_host" name="db_host"
                                   class="form-input" value="<?= e(session('wizard_db_host', 'localhost')) ?>">
                        </div>
                        <div class="form-group">
                            <label for="db_port">Port</label>
                            <input type="text" id="db_port" name="db_port"
                                   class="form-input" value="<?= e(session('wizard_db_port', '3306')) ?>">
                        </div>
                        <div class="form-group">
                            <label for="db_name">Database Name</label>
                            <input type="text" id="db_name" name="db_name"
                                   class="form-input" value="<?= e(session('wizard_db_name', 'moothold')) ?>">
                        </div>
                        <div class="form-group">
                            <label for="db_user">Username</label>
                            <input type="text" id="db_user" name="db_user"
                                   class="form-input" value="<?= e(session('wizard_db_user', 'root')) ?>">
                        </div>
                        <div class="form-group">
                            <label for="db_pass">Password</label>
                            <input type="password" id="db_pass" name="db_pass"
                                   class="form-input" value="<?= e(session('wizard_db_pass', '')) ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">Continue →</button>
                    </form>

                <?php elseif ($step === 'admin'): ?>
                    <h2>Create Admin Account</h2>
                    <form method="POST" action="/install/?_step=admin">
                        <?= csrf_field() ?>
                        <div class="form-group">
                            <label for="username">Username <span class="required">*</span></label>
                            <input type="text" id="username" name="username"
                                   class="form-input" required minlength="3" maxlength="50"
                                   value="<?= e(session('wizard_username', '')) ?>"
                                   pattern="[a-zA-Z0-9_]+">
                        </div>
                        <div class="form-group">
                            <label for="admin_email">Email</label>
                            <input type="email" id="admin_email" name="email"
                                   class="form-input"
                                   value="<?= e(session('wizard_email', '')) ?>">
                        </div>
                        <div class="form-group">
                            <label for="password">Password <span class="required">*</span></label>
                            <input type="password" id="password" name="password"
                                   class="form-input" required minlength="8">
                        </div>
                        <div class="form-group">
                            <label for="password_confirm">Confirm Password <span class="required">*</span></label>
                            <input type="password" id="password_confirm" name="password_confirm"
                                   class="form-input" required minlength="8">
                        </div>
                        <div class="form-group">
                            <label for="flavor">Flavor <span class="required">*</span></label>
                            <select id="flavor" name="flavor" class="form-select">
                                <option value="bare">Bare (minimal)</option>
                                <option value="community" selected>Community (recommended)</option>
                                <option value="full">Full (all features)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">Install Forum →</button>
                    </form>

                <?php elseif ($step === 'finish'): ?>
                    <h2>Installing Moothold Forum</h2>
                    <p>Your forum is being set up. This may take a moment...</p>
                    <form method="POST" action="/install/?_step=finish">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-primary btn-lg" id="install-btn">
                            Continue to Install
                        </button>
                    </form>

                <?php elseif ($step === 'complete'): ?>
                    <div class="install-success">
                        <div class="install-success-icon">✓</div>
                        <h2>Installation Complete!</h2>
                        <p>Your forum is ready.</p>
                        <a href="/" class="btn btn-primary btn-lg">Go to Forum</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="install-footer">
            <p>Powered by <a href="https://github.com/moothold/moothold-forum" target="_blank">Moothold Forum</a></p>
        </div>
    </div>
</body>
</html>
