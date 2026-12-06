<?php
/**
 * Agora Forum — Admin Controller
 * 
 * Handles all administrative actions:
 * - Thread moderation (pin, unpin, lock, unlock, delete)
 * - User management (list, suspend, unsuspend, promote, delete)
 * - Forum settings (name, theme, maintenance mode)
 * - Extension management (list, enable, disable, update)
 * - Logs and backups
 * 
 * All actions require admin authentication.
 */

namespace Agora\Controllers;

use Agora\Core\Auth\AuthManager;
use Agora\Core\Auth\User;
use Agora\Core\Database;
use Agora\Core\MarkdownRenderer;

class AdminController {

    /**
     * Require admin access.
     * @return void
     * @throws \Exception
     */
    public static function requireAdmin(): void {
        if (!AuthManager::isAdmin()) {
            http_response_code(403);
            die('Access denied. Admin privileges required.');
        }
    }

    // ─── Thread Moderation ─────────────────────────────────────────────

    /**
     * Pin a thread (make it sticky).
     * @param int $threadId
     * @return array
     */
    public static function pinThread(int $threadId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $db->update('threads', ['is_sticky' => true], ['id' => $threadId]);
        return ['ok' => true, 'message' => 'Thread pinned.'];
    }

    /**
     * Unpin a thread.
     * @param int $threadId
     * @return array
     */
    public static function unpinThread(int $threadId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $db->update('threads', ['is_sticky' => false], ['id' => $threadId]);
        return ['ok' => true, 'message' => 'Thread unpinned.'];
    }

    /**
     * Lock a thread (prevent new replies).
     * @param int $threadId
     * @return array
     */
    public static function lockThread(int $threadId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $db->update('threads', ['is_locked' => true], ['id' => $threadId]);
        return ['ok' => true, 'message' => 'Thread locked.'];
    }

    /**
     * Unlock a thread.
     * @param int $threadId
     * @return array
     */
    public static function unlockThread(int $threadId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $db->update('threads', ['is_locked' => false], ['id' => $threadId]);
        return ['ok' => true, 'message' => 'Thread unlocked.'];
    }

    /**
     * Delete a thread and all its posts.
     * @param int $threadId
     * @return array
     */
    public static function deleteThread(int $threadId): array {
        self::requireAdmin();
        $db = Database::getInstance();

        // Delete posts
        $db->deleteWhere('posts', ['thread_id' => $threadId]);

        // Delete thread
        $db->deleteWhere('threads', ['id' => $threadId]);

        return ['ok' => true, 'message' => 'Thread deleted.'];
    }

    // ─── User Management ───────────────────────────────────────────────

    /**
     * List all users.
     * @return array
     */
    public static function listUsers(): array {
        self::requireAdmin();
        $users = User::all();
        return array_map(fn($u) => $u->toArray(), $users);
    }

    /**
     * Suspend a user.
     * @param int $userId
     * @return array
     */
    public static function suspendUser(int $userId): array {
        self::requireAdmin();
        $user = User::findUserById($userId);
        if (!$user) {
            return ['ok' => false, 'message' => 'User not found.'];
        }
        if ($user->role === 'admin') {
            return ['ok' => false, 'message' => 'Cannot suspend an admin.'];
        }
        $user->status = 'suspended';
        $user->save();
        return ['ok' => true, 'message' => 'User suspended.'];
    }

    /**
     * Unsuspend a user.
     * @param int $userId
     * @return array
     */
    public static function unsuspendUser(int $userId): array {
        self::requireAdmin();
        $user = User::findUserById($userId);
        if (!$user) {
            return ['ok' => false, 'message' => 'User not found.'];
        }
        $user->status = 'active';
        $user->save();
        return ['ok' => true, 'message' => 'User unsuspended.'];
    }

    /**
     * Promote a user to moderator.
     * @param int $userId
     * @return array
     */
    public static function promoteUser(int $userId): array {
        self::requireAdmin();
        $user = User::findUserById($userId);
        if (!$user) {
            return ['ok' => false, 'message' => 'User not found.'];
        }
        $user->role = 'moderator';
        $user->save();
        return ['ok' => true, 'message' => 'User promoted to moderator.'];
    }

    /**
     * Delete a user.
     * @param int $userId
     * @return array
     */
    public static function deleteUser(int $userId): array {
        self::requireAdmin();
        $user = User::findUserById($userId);
        if (!$user) {
            return ['ok' => false, 'message' => 'User not found.'];
        }
        if ($user->role === 'admin') {
            return ['ok' => false, 'message' => 'Cannot delete an admin.'];
        }
        $user->delete();
        return ['ok' => true, 'message' => 'User deleted.'];
    }

    // ─── Forum Settings ────────────────────────────────────────────────

    /**
     * Get current forum settings.
     * @return array
     */
    public static function getSettings(): array {
        self::requireAdmin();
        $configFile = __DIR__ . '/../../storage/config/forum_config.json';
        if (file_exists($configFile)) {
            $config = json_decode(file_get_contents($configFile), true) ?? [];
            return $config;
        }
        return [
            'forum_name' => 'Agora Forum',
            'theme' => 'light',
            'maintenance_mode' => false,
            'posts_per_page' => 20,
            'default_language' => 'en',
        ];
    }

    /**
     * Update forum settings.
     * @param array $data
     * @return array
     */
    public static function updateSettings(array $data): array {
        self::requireAdmin();
        $configFile = __DIR__ . '/../../storage/config/forum_config.json';
        $config = file_exists($configFile) ? json_decode(file_get_contents($configFile), true) ?? [] : [];

        $config['forum_name'] = $data['forum_name'] ?? $config['forum_name'] ?? 'Agora Forum';
        $config['theme'] = $data['theme'] ?? $config['theme'] ?? 'light';
        $config['maintenance_mode'] = isset($data['maintenance_mode']) ? (bool)$data['maintenance_mode'] : false;
        $config['posts_per_page'] = (int)($data['posts_per_page'] ?? $config['posts_per_page'] ?? 20);
        $config['default_language'] = $data['default_language'] ?? $config['default_language'] ?? 'en';

        file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));

        return ['ok' => true, 'message' => 'Settings updated.'];
    }

    // ─── Extension Management ──────────────────────────────────────────

    /**
     * List all installed extensions.
     * @return array
     */
    public static function listExtensions(): array {
        self::requireAdmin();
        $extensions = [];
        $extDir = __DIR__ . '/../../extensions';
        if (is_dir($extDir)) {
            foreach (scandir($extDir) as $ext) {
                if ($ext === '.' || $ext === '..') continue;
                $configFile = $extDir . '/' . $ext . '/extension.json';
                if (file_exists($configFile)) {
                    $config = json_decode(file_get_contents($configFile), true);
                    $extensions[$ext] = [
                        'name'     => $config['name'] ?? $ext,
                        'version'  => $config['version'] ?? '0.0.0',
                        'enabled'  => isset($config['enabled']) ? (bool)$config['enabled'] : true,
                        'path'     => $ext,
                    ];
                }
            }
        }
        return array_values($extensions);
    }

    /**
     * Enable an extension.
     * @param string $name
     * @return array
     */
    public static function enableExtension(string $name): array {
        self::requireAdmin();
        $configFile = __DIR__ . "/../../extensions/$name/extension.json";
        if (!file_exists($configFile)) {
            return ['ok' => false, 'message' => "Extension '$name' not found."];
        }
        $config = json_decode(file_get_contents($configFile), true);
        $config['enabled'] = true;
        file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));
        return ['ok' => true, 'message' => "Extension '$name' enabled."];
    }

    /**
     * Disable an extension.
     * @param string $name
     * @return array
     */
    public static function disableExtension(string $name): array {
        self::requireAdmin();
        $configFile = __DIR__ . "/../../extensions/$name/extension.json";
        if (!file_exists($configFile)) {
            return ['ok' => false, 'message' => "Extension '$name' not found."];
        }
        $config = json_decode(file_get_contents($configFile), true);
        $config['enabled'] = false;
        file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT));
        return ['ok' => true, 'message' => "Extension '$name' disabled."];
    }

    /**
     * Uninstall an extension.
     * @param string $name
     * @return array
     */
    public static function uninstallExtension(string $name): array {
        self::requireAdmin();
        $extDir = __DIR__ . "/../../extensions/$name";
        if (!is_dir($extDir)) {
            return ['ok' => false, 'message' => "Extension '$name' not found."];
        }
        // Remove extension directory
        self::rrmdir($extDir);
        return ['ok' => true, 'message' => "Extension '$name' uninstalled."];
    }

    /**
     * Recursively remove a directory.
     * @param string $dir
     * @return void
     */
    private static function rrmdir(string $dir): void {
        if (!is_dir($dir)) return;
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? self::rrmdir($path) : unlink($path);
        }
        rmdir($dir);
    }

    // ─── Logs and Backups ──────────────────────────────────────────────

    /**
     * Get forum logs.
     * @param int $lines
     * @return string
     */
    public static function getLogs(int $lines = 100): string {
        self::requireAdmin();
        $logFile = __DIR__ . '/../../storage/logs/forum.log';
        if (!file_exists($logFile)) return '';
        $logContent = file_get_contents($logFile);
        $logLines = explode("\n", $logContent);
        return implode("\n", array_slice($logLines, -$lines));
    }

    /**
     * Create a backup of forum data.
     * @return array
     */
    public static function createBackup(): array {
        self::requireAdmin();
        $backupDir = __DIR__ . '/../../storage/backups';
        mkdir($backupDir, 0755, true);

        $timestamp = date('Ymd_His');
        $backupFile = $backupDir . "/backup_$timestamp.tar.gz";

        // Create tarball of data and config
        exec("tar -czf '$backupFile' -C " . escapeshellarg(__DIR__ . '/../../') . " storage/data storage/config 2>/dev/null", $output, $return);

        if ($return !== 0) {
            return ['ok' => false, 'message' => 'Backup failed.'];
        }

        return ['ok' => true, 'message' => "Backup created: $backupFile"];
    }

    // ─── Moderation Tools ──────────────────────────────────────────────

    public static function moveThread(int $threadId, int $newCategoryId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $thread = $db->query('SELECT * FROM threads WHERE id = ?', [$threadId])[0] ?? null;
        if (!$thread) return ['ok' => false, 'message' => 'Thread not found.'];
        $db->update('threads', ['category_id' => $newCategoryId], ['id' => $threadId]);
        return ['ok' => true, 'message' => 'Thread moved.'];
    }

    public static function softDeleteThread(int $threadId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $db->update('threads', ['is_deleted' => 1], ['id' => $threadId]);
        $db->update('posts', ['is_deleted' => 1], ['thread_id' => $threadId]);
        return ['ok' => true, 'message' => 'Thread soft deleted.'];
    }

    public static function restoreThread(int $threadId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $db->update('threads', ['is_deleted' => 0], ['id' => $threadId]);
        $db->update('posts', ['is_deleted' => 0], ['thread_id' => $threadId]);
        return ['ok' => true, 'message' => 'Thread restored.'];
    }

    public static function banUser(int $userId): array {
        self::requireAdmin();
        $user = User::findUserById($userId);
        if (!$user) return ['ok' => false, 'message' => 'User not found.'];
        if ($user->role === 'admin') return ['ok' => false, 'message' => 'Cannot ban an admin.'];
        $user->status = 'banned';
        $user->save();
        return ['ok' => true, 'message' => 'User banned.'];
    }

    public static function editPost(int $postId, string $body): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $post = $db->query('SELECT * FROM posts WHERE id = ?', [$postId])[0] ?? null;
        if (!$post) return ['ok' => false, 'message' => 'Post not found.'];
        $db->update('posts', ['body' => $body], ['id' => $postId]);
        return ['ok' => true, 'message' => 'Post edited.'];
    }

    // ─── Moderation Queue ──────────────────────────────────────────────

    public static function listReports(?string $status = null): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $sql = 'SELECT * FROM moderation_reports';
        if ($status !== null) {
            $sql .= ' WHERE status = ' . $db->quote($status);
        }
        $sql .= ' ORDER BY created_at DESC';
        return $db->query($sql);
    }

    // ─── Audit Log ─────────────────────────────────────────────────────

    public static function getAuditLog(int $limit = 100): array {
        self::requireAdmin();
        $db = Database::getInstance();
        return $db->query('SELECT * FROM audit_log ORDER BY created_at DESC LIMIT ' . (int)$limit);
    }

    // ─── Backup Management ─────────────────────────────────────────────

    public static function listBackups(): array {
        self::requireAdmin();
        $backups = glob(__DIR__ . '/../../storage/backups/*.zip');
        $result = [];
        foreach ($backups as $file) {
            $result[] = [
                'name' => basename($file),
                'size' => filesize($file),
                'date' => date('Y-m-d H:i:s', filemtime($file)),
            ];
        }
        usort($result, fn($a, $b) => strtotime($b['date']) - strtotime($a['date']));
        return $result;
    }

    public static function downloadBackup(string $filename): array {
        self::requireAdmin();
        $path = __DIR__ . '/../../storage/backups/' . $filename;
        if (!file_exists($path)) return ['ok' => false, 'message' => 'Backup not found.'];
        return ['ok' => true, 'data' => base64_encode(file_get_contents($path)), 'mime' => 'application/zip'];
    }

    public static function restoreBackup(string $filename): array {
        self::requireAdmin();
        $path = __DIR__ . '/../../storage/backups/' . $filename;
        if (!file_exists($path)) return ['ok' => false, 'message' => 'Backup not found.'];
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) return ['ok' => false, 'message' => 'Cannot open backup.'];
        $base = __DIR__ . '/../../storage/';
        $zip->extractTo($base . 'data/');
        $zip->extractTo($base . 'config/');
        $zip->close();
        return ['ok' => true, 'message' => 'Restored successfully.'];
    }

    // ─── GDPR ──────────────────────────────────────────────────────────

    public static function downloadUserData(int $userId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $user = $db->query('SELECT * FROM users WHERE id = ?', [$userId])[0] ?? null;
        if (!$user) return ['ok' => false, 'message' => 'User not found.'];
        $posts = $db->query('SELECT id, thread_id, body, created_at, updated_at FROM posts WHERE user_id = ?', [$userId]);
        $threads = $db->query('SELECT id, title, body, category_id, created_at, updated_at FROM threads WHERE user_id = ?', [$userId]);
        $data = json_encode(['user' => $user, 'posts' => $posts, 'threads' => $threads], JSON_PRETTY_PRINT);
        return ['ok' => true, 'json' => $data];
    }

    public static function deleteUserAccount(int $userId): array {
        self::requireAdmin();
        $db = Database::getInstance();
        $db->deleteWhere('posts', ['user_id' => $userId]);
        $db->deleteWhere('threads', ['user_id' => $userId]);
        $db->deleteWhere('users', ['id' => $userId]);
        return ['ok' => true, 'message' => 'Account deleted.'];
    }
}
