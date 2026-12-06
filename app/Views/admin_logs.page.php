<?php
require_once __DIR__ . '/../../app/Core/helpers.php';
require_once __DIR__ . '/../../app/Core/Auth/AuthManager.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Logs</title>
    <link rel="stylesheet" href="/assets/css/forum.css">
</head>
<body>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <a href="/">← Forum</a>
            <a href="/admin/threads">Thread Management</a>
            <a href="/admin/users">Users</a>
            <a href="/admin/categories">Categories</a>
            <a href="/admin/settings">Settings</a>
            <a href="/admin/logs" class="active">Logs</a>
            <a href="/admin/backups">Backups</a>
        </aside>
        <main class="admin-content">
            <div class="admin-page-header">
                <h1>System Logs</h1>
                <p class="text-muted">Monitor system activity and events</p>
            </div>

            <!-- Log filter form -->
            <form method="GET" class="filter-row" action="/admin/logs">
                <div class="filter-group">
                    <label for="level" class="filter-label">Level</label>
                    <select name="level" id="level" class="filter-select">
                        <option value="">All Levels</option>
                        <option value="debug" <?= (isset($_GET['level']) && $_GET['level'] === 'debug') ? 'selected' : '' ?>>Debug</option>
                        <option value="info" <?= (isset($_GET['level']) && $_GET['level'] === 'info') ? 'selected' : '' ?>>Info</option>
                        <option value="warning" <?= (isset($_GET['level']) && $_GET['level'] === 'warning') ? 'selected' : '' ?>>Warning</option>
                        <option value="error" <?= (isset($_GET['level']) && $_GET['level'] === 'error') ? 'selected' : '' ?>>Error</option>
                        <option value="critical" <?= (isset($_GET['level']) && $_GET['level'] === 'critical') ? 'selected' : '' ?>>Critical</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="channel" class="filter-label">Channel</label>
                    <input type="text" name="channel" id="channel" class="filter-input" placeholder="All channels" value="<?= htmlspecialchars($_GET['channel'] ?? '') ?>">
                </div>
                <div class="filter-group">
                    <label for="date_from" class="filter-label">From</label>
                    <input type="date" name="date_from" id="date_from" class="filter-input" value="<?= htmlspecialchars($_GET['date_from'] ?? '') ?>">
                </div>
                <div class="filter-group">
                    <label for="date_to" class="filter-label">To</label>
                    <input type="date" name="date_to" id="date_to" class="filter-input" value="<?= htmlspecialchars($_GET['date_to'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-small btn-primary">Apply Filters</button>
                <a href="/admin/logs" class="btn btn-small">Reset</a>
            </form>

            <!-- Logs table -->
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Level</th>
                            <th>Channel</th>
                            <th>Message</th>
                            <th>Context</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Log rows will be populated by PHP -->
                        <?php foreach ($logs as $log): ?>
                            <?php
                            // Map log levels to badge classes per DESIGN.md
                            $level_badge = match(strtolower($log['level'])) {
                                'debug' => 'muted',
                                'info' => 'accent',
                                'warning' => 'highlight',
                                'error', 'critical' => 'danger',
                                default => 'muted'
                            };
                            ?>
                            <tr>
                                <td class="log-time"><span class="log-timestamp" style="font-family: var(--font-mono);"><?= e($log['timestamp']) ?></span></td>
                                <td>
                                    <span class="badge badge-<?= e($level_badge) ?>">
                                        <?= e(ucfirst($log['level'])) ?>
                                    </span>
                                </td>
                                <td class="log-channel"><?= e($log['channel']) ?></td>
                                <td class="log-message"><?= e($log['message']) ?></td>
                                <td class="log-context"><span class="log-context" style="font-family: var(--font-mono);"><?= e($log['context']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="pagination">
                <?= $pagination ?? '' ?>
            </div>
        </main>
    </div>
</body>
</html>