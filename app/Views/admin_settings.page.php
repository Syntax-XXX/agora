<?php $pageTitle='Settings'; $adminActive='settings'; $adminSubtitle='General forum settings'; require __DIR__.'/_admin_top.php'; ?>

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
<?php require __DIR__.'/_admin_bottom.php'; ?>
