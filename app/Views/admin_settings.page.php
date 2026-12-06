<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Settings | Agora Forum</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Admin Sidebar -->
        <aside class="admin-sidebar">
            <div class="admin-sidebar-brand">
                <a href="/" class="forum-logo" aria-label="Agora Forum">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 3v8l6 4L12 15l-6-4 6-4z"/></svg>
                    <span>Agora</span>
                </a>
            </div>
            <nav class="admin-nav" aria-label="Main navigation">
                <ul role="menu">
                    <li>
                        <a href="/admin" class="<?= !isset($_GET['page']) || $_GET['page'] !== 'settings' ? '' : 'active' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 9l9 6 9-6v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2z"/><line x1="12" y1="3" x2="12" y2="21"/><path d="M19 21V5a2 2 0 0 0-2-2H7a2 2 0 0 0-2 2v16"/></svg>
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <a href="/admin/threads" class="<?= isset($_GET['page']) && $_GET['page'] === 'threads' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            Threads
                        </a>
                    </li>
                    <li>
                        <a href="/admin/users" class="<?= isset($_GET['page']) && $_GET['page'] === 'users' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            Users
                        </a>
                    </li>
                    <li>
                        <a href="/admin/categories" class="<?= isset($_GET['page']) && $_GET['page'] === 'categories' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                            Categories
                        </a>
                    </li>
                    <li>
                        <a href="/admin/settings" class="<?= isset($_GET['page']) && $_GET['page'] === 'settings' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            Settings
                        </a>
                    </li>
                    <li>
                        <a href="/admin/logs" class="<?= isset($_GET['page']) && $_GET['page'] === 'logs' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
                            Logs
                        </a>
                    </li>
                    <li>
                        <a href="/admin/backups" class="<?= isset($_GET['page']) && $_GET['page'] === 'backups' ? 'active' : '' ?>"
                           aria-current="page">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                            Backups
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>

        <!-- Admin Main Content -->
        <main class="admin-content">
            <div class="admin-page-header">
                <h1>Forum Settings</h1>
            </div>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= e($success) ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <!-- General Section -->
            <div class="admin-settings-section">
                <h3>General</h3>
                <p>Basic forum configuration options.</p>
                <form method="POST" action="/admin/settings">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="forum_name">Forum Name</label>
                        <input type="text" id="forum_name" name="forum_name"
                               value="<?= e($config['forum_name'] ?? '') ?>" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="site_name">Site Name</label>
                        <input type="text" id="site_name" name="site_name"
                               value="<?= e($config['site_name'] ?? '') ?>" class="form-input">
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="maintenance_mode"
                                   <?= ($config['maintenance_mode'] ?? false) ? 'checked' : '' ?> class="form-input">
                            Maintenance Mode
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="max_threads_per_page">Threads Per Page</label>
                        <input type="number" id="max_threads_per_page" name="max_threads_per_page"
                               value="<?= $config['max_threads_per_page'] ?? 20 ?>" class="form-input">
                    </div>
                    <button type="submit" name="section" value="general"
                            class="btn btn-primary">Save General</button>
                </form>
            </div>

            <!-- Appearance Section -->
            <div class="admin-settings-section">
                <h3>Appearance</h3>
                <p>Theme and visual configuration options.</p>
                <form method="POST" action="/admin/settings">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="theme">Theme</label>
                        <select id="theme" name="theme" class="form-select">
                            <option value="light" <?= ($config['theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>Light</option>
                            <option value="dark" <?= ($config['theme'] ?? 'light') === 'dark' ? 'selected' : '' ?>>Dark</option>
                            <option value="system" <?= ($config['theme'] ?? 'light') === 'system' ? 'selected' : '' ?>>System</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="logo">Logo URL</label>
                        <input type="text" id="logo" name="logo"
                               value="<?= e($config['logo'] ?? '') ?>" class="form-input"
                               placeholder="https://example.com/logo.png">
                    </div>
                    <div class="form-group">
                        <label for="color_scheme">Color Scheme</label>
                        <select id="color_scheme" name="color_scheme" class="form-select">
                            <option value="default" <?= ($config['color_scheme'] ?? 'default') === 'default' ? 'selected' : '' ?>>Default</option>
                            <option value="agora-green" <?= ($config['color_scheme'] ?? 'default') === 'agora-green' ? 'selected' : '' ?>>Agora Green</option>
                            <option value="agora-blue" <?= ($config['color_scheme'] ?? 'default') === 'agora-blue' ? 'selected' : '' ?>>Agora Blue</option>
                        </select>
                    </div>
                    <button type="submit" name="section" value="appearance"
                            class="btn btn-primary">Save Appearance</button>
                </form>
            </div>

            <!-- Registration Section -->
            <div class="admin-settings-section">
                <h3>Registration</h3>
                <p>Control how users can register for the forum.</p>
                <form method="POST" action="/admin/settings">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="registration_mode">Registration Mode</label>
                        <select id="registration_mode" name="registration_mode" class="form-select">
                            <option value="public" <?= ($config['registration_mode'] ?? 'public') === 'public' ? 'selected' : '' ?>>Public</option>
                            <option value="invite" <?= ($config['registration_mode'] ?? 'public') === 'invite' ? 'selected' : '' ?>>Invite Only</option>
                            <option value="closed" <?= ($config['registration_mode'] ?? 'public') === 'closed' ? 'selected' : '' ?>>Closed</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="require_activation"
                                   <?= ($config['require_activation'] ?? false) ? 'checked' : '' ?> class="form-input">
                            Require Email Activation
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="captcha_enabled">CAPTCHA Enabled</label>
                        <select id="captcha_enabled" name="captcha_enabled" class="form-select">
                            <option value="yes" <?= ($config['captcha_enabled'] ?? 'no') === 'yes' ? 'selected' : '' ?>>Yes</option>
                            <option value="no" <?= ($config['captcha_enabled'] ?? 'no') === 'no' ? 'selected' : '' ?>>No</option>
                        </select>
                    </div>
                    <button type="submit" name="section" value="registration"
                            class="btn btn-primary">Save Registration</button>
                </form>
            </div>

            <!-- Posting Section -->
            <div class="admin-settings-section">
                <h3>Posting</h3>
                <p>Configure posting rules and limitations.</p>
                <form method="POST" action="/admin/settings">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="max_posts_per_day">Max Posts Per Day</label>
                        <input type="number" id="max_posts_per_day" name="max_posts_per_day"
                               value="<?= $config['max_posts_per_day'] ?? 0 ?>" class="form-input"
                               placeholder="0 for unlimited">
                    </div>
                    <div class="form-group">
                        <label for="min_time_between_posts">Min Time Between Posts (minutes)</label>
                        <input type="number" id="min_time_between_posts" name="min_time_between_posts"
                               value="<?= $config['min_time_between_posts'] ?? 0 ?>" class="form-input"
                               placeholder="0 for unlimited">
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="enable_post_editing"
                                   <?= ($config['enable_post_editing'] ?? true) ? 'checked' : '' ?> class="form-input">
                            Allow Post Editing
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="edit_time_limit">Edit Time Limit (minutes)</label>
                        <input type="number" id="edit_time_limit" name="edit_time_limit"
                               value="<?= $config['edit_time_limit'] ?? 60 ?>" class="form-input">
                    </div>
                    <button type="submit" name="section" value="posting"
                            class="btn btn-primary">Save Posting</button>
                </form>
            </div>

            <!-- Email Section -->
            <div class="admin-settings-section">
                <h3>Email</h3>
                <p>Configure email settings for notifications and registration.</p>
                <form method="POST" action="/admin/settings">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="smtp_host">SMTP Host</label>
                        <input type="text" id="smtp_host" name="smtp_host"
                               value="<?= e($config['smtp_host'] ?? '') ?>" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="smtp_port">SMTP Port</label>
                        <input type="number" id="smtp_port" name="smtp_port"
                               value="<?= $config['smtp_port'] ?? 587 ?>" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="smtp_username">SMTP Username</label>
                        <input type="text" id="smtp_username" name="smtp_username"
                               value="<?= e($config['smtp_username'] ?? '') ?>" class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="smtp_password">SMTP Password</label>
                        <input type="password" id="smtp_password" name="smtp_password"
                               class="form-input">
                    </div>
                    <div class="form-group">
                        <label for="from_email">From Email</label>
                        <input type="email" id="from_email" name="from_email"
                               value="<?= e($config['from_email'] ?? '') ?>" class="form-input">
                    </div>
                    <button type="submit" name="section" value="email"
                            class="btn btn-primary">Save Email</button>
                </form>
            </div>

            <!-- Advanced Section -->
            <div class="admin-settings-section">
                <h3>Advanced</h3>
                <p>Advanced configuration options for power users.</p>
                <form method="POST" action="/admin/settings">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="session_lifetime">Session Lifetime (minutes)</label>
                        <input type="number" id="session_lifetime" name="session_lifetime"
                               value="<?= $config['session_lifetime'] ?? 43200 ?>" class="form-input">
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="debug_mode"
                                   <?= ($config['debug_mode'] ?? false) ? 'checked' : '' ?> class="form-input">
                            Debug Mode
                        </label>
                    </div>
                    <div class="form-group">
                        <label for="cache_ttl">Cache TTL (seconds)</label>
                        <input type="number" id="cache_ttl" name="cache_ttl"
                               value="<?= $config['cache_ttl'] ?? 300 ?>" class="form-input">
                    </div>
                    <button type="submit" name="section" value="advanced"
                            class="btn btn-primary">Save Advanced</button>
                </form>
            </div>

            <!-- Single Save Bar -->
            <div style="margin-top: var(--space-6); padding-top: var(--space-6); border-top: 1px solid var(--border);">
                <button type="submit" name="section" value="all"
                        class="btn btn-primary" style="width: 100%; padding: var(--space-2);">
                    Save All Changes
                </button>
            </div>
        </main>
    </div>
</body>
</html>