<?php
/**
 * Admin Email Templates Page
 */
$lang = $lang ?? moothold_lang();
$viewSlots = $viewSlots ?? [];
$success = $success ?? '';
$error = $error ?? '';
$templates = $templates ?? \Moothold\Core\MailTemplates::all();
?>
<!DOCTYPE html>
<html lang="<?= $lang['html_lang'] ?? 'en' ?>" data-theme="<?= htmlspecialchars($theme ?? 'system') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <title><?= e($lang['admin_email_templates'] ?? 'Email Templates') ?> — <?= e($lang['admin_title'] ?? 'Administration') ?></title>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= asset('css/forum.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="/" class="site-brand" aria-label="<?= e($lang['site_name'] ?? 'Moothold') ?>">
                <span class="site-title"><?= e($lang['site_name'] ?? 'Moothold') ?></span>
            </a>
            <nav class="main-nav" aria-label="Main navigation">
                <a href="/admin"><?= e($lang['admin_dashboard'] ?? 'Dashboard') ?></a>
                <a href="/admin/users"><?= e($lang['admin_users_list'] ?? 'Users') ?></a>
                <a href="/admin/threads"><?= e($lang['admin_threads_list'] ?? 'Threads') ?></a>
                <a href="/admin/categories"><?= e($lang['admin_manage_threads'] ?? 'Categories') ?></a>
                <a href="/admin/settings"><?= e($lang['admin_forum_settings'] ?? 'Settings') ?></a>
                <a href="/admin/appearance"><?= e($lang['admin_theme'] ?? 'Appearance') ?></a>
                <a href="/admin/invites"><?= e($lang['admin_invites'] ?? 'Invites') ?></a>
                <a href="/admin/jobs"><?= e($lang['admin_jobs'] ?? 'Jobs & Email') ?></a>
                <a href="/admin/email" class="active"><?= e($lang['admin_email'] ?? 'Email Templates') ?></a>
                <a href="/admin/legal"><?= e($lang['admin_legal'] ?? 'Legal') ?></a>
                <a href="/admin/extensions"><?= e($lang['admin_extensions'] ?? 'Extensions') ?></a>
                <a href="/admin/logs"><?= e($lang['admin_logs'] ?? 'Logs') ?></a>
                <a href="/admin/backups"><?= e($lang['admin_backups'] ?? 'Backups') ?></a>
                <a href="/logout" class="btn btn-ghost"><?= e($lang['nav_logout'] ?? 'Logout') ?></a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="admin-page">
                <div class="admin-header">
                    <h1><?= e($lang['admin_email_templates'] ?? 'Email Templates') ?></h1>
                    <p class="admin-subtitle"><?= e($lang['admin_email_hint'] ?? 'Customize the emails sent by the forum. Use {site}, {user}, {link}, {message} as placeholders. SMTP settings are configured in <a href="/admin/settings">Forum Settings</a>.') ?></p>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success" role="alert"><?= e($success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="/admin/email">
                    <?= csrf_field() ?>
                    
                    <?php foreach (['reset', 'verify', 'notification'] as $name): 
                        $t = $templates[$name] ?? ['subject' => '', 'body' => ''];
                        $label = ucfirst($name);
                    ?>
                        <fieldset class="admin-fieldset">
                            <legend><?= e($label) ?> Email</legend>
                            
                            <div class="form-group">
                                <label for="subject_<?= $name ?>"><?= e($lang['admin_email_subject'] ?? 'Subject') ?></label>
                                <input type="text" id="subject_<?= $name ?>" name="subject_<?= $name ?>" class="form-input" value="<?= e($t['subject'] ?? '') ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="body_<?= $name ?>"><?= e($lang['admin_email_body'] ?? 'Body') ?></label>
                                <textarea id="body_<?= $name ?>" name="body_<?= $name ?>" class="form-textarea" rows="8" required><?= e($t['body'] ?? '') ?></textarea>
                                <div class="form-hint">
                                    <?= e($lang['admin_email_placeholders'] ?? 'Placeholders:') ?>
                                    <code>{site}</code>, <code>{user}</code>, <code>{link}</code>
                                    <?php if ($name === 'notification'): ?>, <code>{message}</code><?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" name="save_<?= $name ?>" value="1" class="btn btn-primary">
                                    <?= e($lang['admin_save'] ?? 'Save') ?>
                                </button>
                                <button type="submit" name="reset_<?= $name ?>" value="1" class="btn btn-secondary" onclick="return confirm('<?= e($lang['admin_email_reset_confirm'] ?? 'Reset this template to default?') ?>')">
                                    <?= e($lang['admin_email_reset'] ?? 'Reset to Default') ?>
                                </button>
                            </div>
                        </fieldset>
                    <?php endforeach; ?>
                </form>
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
