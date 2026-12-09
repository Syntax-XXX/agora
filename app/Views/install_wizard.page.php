<?php
/**
 * Moothold Forum — Setup Wizard View
 *
 * Single template rendering all 4 wizard steps.
 * Steps: 1=Token+Environment, 2=Basics, 3=Administrator, 4=Done
 */

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

$_ = $_WIZARD ?? [];
$step = (string)($_['step'] ?? '1');
$data = $_['data'] ?? [];
$error = $_['error'] ?? null;
$envCheck = $_['envCheck'] ?? [];
$hasBlocking = (bool)$_['hasBlocking'] ?? false;
$basePath = $_['basePath'] ?? '';

// Theme: server-side read of cookie to avoid flash on wizard pages
$wizardTheme = $_COOKIE['moothold_theme'] ?? 'system';
if ($wizardTheme === 'system') {
    $wizardTheme = 'light';
}

$totalSteps = 4;
$currentStep = (int)$step;
$progress = round(($currentStep / $totalSteps) * 100);

$stepLabels = [
    '1' => 'Token & Environment',
    '2' => 'Basics',
    '3' => 'Administrator',
    '4' => 'Done',
];
$stepNames = ['token_env', 'basics', 'administrator', 'done'];

?>
<!DOCTYPE html>
<html lang="en" data-theme="<?= e($wizardTheme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <script src="/assets/js/theme.js"></script>
    <title>Setup — <?= e($stepLabels[$step] ?? 'Step') ?> | <?= e($data['site_name'] ?? 'Moothold Forum') ?></title>
    <link rel="stylesheet" href="/assets/css/moothold_design.css">
    <link rel="stylesheet" href="/assets/css/install.css">
</head>
<body class="install-page">

<div class="install-container">
    <div class="install-card">

        <!-- Progress bar -->
        <div class="progress-bar-container">
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?= e((string)$progress) ?>%"></div>
            </div>
            <div class="progress-text">Step <?= e($step) ?> of <?= $totalSteps ?> - <?= e($stepLabels[$step] ?? '') ?></div>
            <ol class="progress-steps" aria-hidden="true"><?php foreach ($stepLabels as $n => $label): ?><li class="<?= (int)$n < $currentStep ? 'done' : ((int)$n === $currentStep ? 'current' : '') ?>"><?= e($label) ?></li><?php endforeach; ?></ol>
        </div>

        <!-- Step label -->
        <div class="install-header">
            <h1><?= e($stepLabels[$step] ?? 'Setup') ?></h1>
        </div>

        <!-- Error alert -->
        <?php if ($error): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
        <?php endif; ?>

        <?php if ($step === '1'): ?>
            <!-- ──────────── Step 1: Token + Environment ──────────── -->
            <div class="install-body">
                <p>
                    To begin the setup, enter the token found on the server at
                    <code><?= e($_['setupTokenFile'] ?? '') ?></code>. This file is created automatically on the first visit.
                </p>
                <div class="token-path-copy">
                    <pre><code id="token-path-code">cat <?= e($_['setupTokenFile'] ?? '') ?></code></pre>
                    <button type="button" class="copy-btn" data-copy="token-path-code">Copy</button>
                </div>
                
                <h2>Environment Check</h2>
                <p>Checking that your server meets the requirements.</p>
                <table class="requirements-table">
                    <thead>
                        <tr><th>Check</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($envCheck as $check): ?>
                        <tr class="req-row <?= e($check['status']) ?>">
                            <td><?= e($check['label']) ?></td>
                            <td>
                                <?php if ($check['status'] === 'pass'): ?>
                                    ✓
                                <?php elseif ($check['status'] === 'warn'): ?>
                                    ⚠
                                <?php else: ?>
                                    ✗
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <?php if ($hasBlocking): ?>
                <div class="alert error">
                    Your server does not meet the minimum requirements. Please resolve the issues above before continuing.
                </div>
                <?php else: ?>
                <form method="POST" action="/install/">
                    <div class="form-group">
                        <label for="setup_token">Setup Token</label>
                        <input type="text" id="setup_token" name="setup_token" required
                               value="<?= htmlspecialchars($_GET['token'] ?? '', ENT_QUOTES) ?>"
                               placeholder="Paste the token here">
                    </div>
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="step" value="1">
                    <input type="hidden" name="_env_checked" value="1">
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Continue →</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>

        <?php elseif ($step === '2'): ?>
            <!-- ──────────── Step 2: Basics ──────────── -->
            <div class="install-body">
                <h2>Forum Basics</h2>
                <form method="POST" action="/install/">
                    <div class="form-group">
                        <label for="site_name">Site Name</label>
                        <input type="text" id="site_name" name="site_name"
                               value="<?= e($data['site_name'] ?? 'Moothold Forum') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="base_url">Base URL</label>
                        <input type="url" id="base_url" name="base_url"
                               value="<?= e($data['base_url'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="language">Language</label>
                        <select id="language" name="language">
                            <option value="en" <?= ($data['language'] ?? 'en') === 'en' ? 'selected' : '' ?>>English</option>
                            <option value="de" <?= ($data['language'] ?? '') === 'de' ? 'selected' : '' ?>>Deutsch</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="timezone">Timezone</label>
                        <select id="timezone" name="timezone">
                            <option value="UTC" <?= ($data['timezone'] ?? 'UTC') === 'UTC' ? 'selected' : '' ?>>UTC</option>
                            <option value="Europe/Berlin" <?= ($data['timezone'] ?? '') === 'Europe/Berlin' ? 'selected' : '' ?>>Europe/Berlin</option>
                            <option value="America/New_York" <?= ($data['timezone'] ?? '') === 'America/New_York' ? 'selected' : '' ?>>America/New York</option>
                            <option value="America/Chicago" <?= ($data['timezone'] ?? '') === 'America/Chicago' ? 'selected' : '' ?>>America/Chicago</option>
                            <option value="America/Denver" <?= ($data['timezone'] ?? '') === 'America/Denver' ? 'selected' : '' ?>>America/Denver</option>
                            <option value="America/Los_Angeles" <?= ($data['timezone'] ?? '') === 'America/Los_Angeles' ? 'selected' : '' ?>>America/Los Angeles</option>
                            <option value="Asia/Tokyo" <?= ($data['timezone'] ?? '') === 'Asia/Tokyo' ? 'selected' : '' ?>>Asia/Tokyo</option>
                            <option value="Europe/London" <?= ($data['timezone'] ?? '') === 'Europe/London' ? 'selected' : '' ?>>Europe/London</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="mail_transport">Mail Transport</label>
                        <select id="mail_transport" name="mail_transport">
                            <option value="none" <?= ($data['mail_transport'] ?? 'none') === 'none' ? 'selected' : '' ?>>None</option>
                            <option value="smtp" <?= ($data['mail_transport'] ?? '') === 'smtp' ? 'selected' : '' ?>>SMTP</option>
                            <option value="mail" <?= ($data['mail_transport'] ?? '') === 'mail' ? 'selected' : '' ?>>Mail</option>
                        </select>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="step" value="2">
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Continue →</button>
                        <button type="submit" class="btn btn-secondary">← Back</button>
                    </div>
                </form>
            </div>

        <?php elseif ($step === '3'): ?>
            <!-- ──────────── Step 3: Administrator ──────────── -->
            <div class="install-body">
                <h2>Create Administrator Account</h2>
                <form method="POST" action="/install/">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username"
                               value="<?= e($data['username'] ?? '') ?>"
                               placeholder="admin" required>
                        <small>3+ characters: letters, digits, _, ., -</small>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email"
                               value="<?= e($data['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password"
                               minlength="10" required>
                        <small>At least 10 characters</small>
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">Confirm Password</label>
                        <input type="password" id="password_confirm" name="password_confirm"
                               minlength="10" required>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="step" value="3">
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Continue →</button>
                        <button type="submit" class="btn btn-secondary">← Back</button>
                    </div>
                </form>
            </div>

        <?php elseif ($step === '4'): ?>
            <!-- ──────────── Step 4: Done — Install ──────────── -->
            <div class="install-body">
                <h2>Ready to Install</h2>
                <p>All information has been collected. Click <strong>Install</strong> to create your forum.</p>
                <form method="POST" action="/install/">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="step" value="4">
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Install →</button>
                    </div>
                </form>
            </div>

        <?php endif; ?>

    </div>

    <div class="install-footer">
        <p>Powered by <a href="https://github.com/syntax-xxx/moothold-forum" rel="noopener">Moothold</a></p>
    </div>
</div>

<script>
(function() {
    var btns = document.querySelectorAll('.copy-btn[data-copy]');
    btns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var codeEl = document.getElementById(btn.getAttribute('data-copy'));
            if (!codeEl) return;
            var text = codeEl.textContent || codeEl.innerText;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function() {
                    btn.textContent = 'Copied!';
                    setTimeout(function() { btn.textContent = 'Copy'; }, 2000);
                }, function() {
                    fallbackCopy(text, btn);
                });
            } else {
                fallbackCopy(text, btn);
            }
        });
    });
    function fallbackCopy(text, btn) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); btn.textContent = 'Copied!'; setTimeout(function() { btn.textContent = 'Copy'; }, 2000); }
        catch(e) { btn.textContent = 'Failed'; }
        document.body.removeChild(ta);
    }
})();
</script>

</body>
</html>