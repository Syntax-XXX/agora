<?php
namespace Moothold\Core;

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Mailer.php';

/** In-site notification centre (M15): reply notifications, watch/mute per thread, per-type preferences. */
class Notifier
{
    public const TYPES = [
        'reply' => 'Replies to threads I started or watch',
        'mention' => 'Mentions of me (@username)',
        'quote' => 'Quotes of my posts',
        'moderation' => 'Moderation actions on my posts',
    ];

    private static function db(): Database { return Database::getInstance(); }

    public static function prefs(int $userId): array
    {
        $prefs = [];
        foreach (self::TYPES as $t => $_) { $prefs[$t] = ['web' => true, 'email' => false]; }
        foreach (self::db()->select('notification_prefs', [], ['user_id' => $userId]) as $row) {
            $t = (string)($row['type'] ?? '');
            if (isset(self::TYPES[$t])) { $prefs[$t] = ['web' => !empty($row['web']), 'email' => !empty($row['email'])]; }
        }
        return $prefs;
    }

    public static function setPrefs(int $userId, array $post): void
    {
        $db = self::db();
        $db->deleteWhere('notification_prefs', ['user_id' => $userId]);
        foreach (self::TYPES as $t => $_) {
            $db->insert('notification_prefs', [
                'user_id' => $userId, 'type' => $t,
                'web' => isset($post['web'][$t]) && $post['web'][$t] !== '' && $post['web'][$t] !== '0',
                'email' => isset($post['email'][$t]) && $post['email'][$t] !== '' && $post['email'][$t] !== '0',
            ]);
        }
    }

    public static function watchState(int $userId, int $threadId): string
    {
        $rows = self::db()->select('thread_watch', [], ['user_id' => $userId, 'thread_id' => $threadId]);
        $s = (string)($rows[0]['state'] ?? 'normal');
        return in_array($s, ['watch', 'mute'], true) ? $s : 'normal';
    }

    public static function setWatch(int $userId, int $threadId, string $state): bool
    {
        if (!in_array($state, ['watch', 'mute', 'normal'], true) || $threadId <= 0) { return false; }
        $db = self::db();
        $db->deleteWhere('thread_watch', ['user_id' => $userId, 'thread_id' => $threadId]);
        if ($state !== 'normal') { $db->insert('thread_watch', ['user_id' => $userId, 'thread_id' => $threadId, 'state' => $state]); }
        return true;
    }

    public static function notify(int $userId, string $type, int $actorId, int $threadId, int $postId, string $message): bool
    {
        if (!isset(self::TYPES[$type]) || $userId <= 0 || $userId === $actorId) { return false; }
        if (self::watchState($userId, $threadId) === 'mute') { return false; }
        $pref = self::prefs($userId)[$type];
        if (!empty($pref['email'])) { self::emailUser($userId, $message, $threadId); }
        if (empty($pref['web'])) { return false; }
        self::db()->insert('notifications', [
            'user_id' => $userId, 'type' => $type, 'actor_id' => $actorId, 'thread_id' => $threadId, 'post_id' => $postId,
            'message' => mb_substr(strip_tags($message), 0, 200), 'is_read' => false, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    private static function emailUser(int $userId, string $message, int $threadId): void
    {
        $u = self::db()->select('users', [], ['id' => $userId]);
        $to = (string)($u[0]['email'] ?? '');
        if ($to === '') { return; }
        $msg = trim(strip_tags($message));
        Mailer::queue($to, mb_substr($msg, 0, 100), $msg . "\n\n" . Mailer::baseUrl() . '/t/' . $threadId . "\n");
    }

    /** Notifies the thread author and every watcher (once each). Returns the number of notifications stored. */
    public static function onReply(array $post): int
    {
        $db = self::db();
        $tid = (int)($post['thread_id'] ?? 0);
        $actor = (int)($post['user_id'] ?? 0);
        $threads = $db->select('threads', [], ['id' => $tid]);
        if (!$threads) { return 0; }
        $title = (string)($threads[0]['title'] ?? '');
        $targets = [(int)($threads[0]['user_id'] ?? 0) => true];
        foreach ($db->select('thread_watch', [], ['thread_id' => $tid, 'state' => 'watch']) as $w) { $targets[(int)$w['user_id']] = true; }
        $msg = (string)($post['username'] ?? 'Someone') . ' replied in "' . $title . '"';
        $n = 0;
        foreach (array_keys($targets) as $uid) {
            if (self::notify($uid, 'reply', $actor, $tid, (int)($post['id'] ?? 0), $msg)) { $n++; }
        }
        return $n;
    }

    public static function unreadCount(int $userId): int
    {
        return count(self::db()->select('notifications', [], ['user_id' => $userId, 'is_read' => false]));
    }

    public static function recent(int $userId, int $limit = 50): array
    {
        $rows = self::db()->select('notifications', [], ['user_id' => $userId]);
        usort($rows, fn($a, $b) => [$b['created_at'] ?? '', $b['id'] ?? 0] <=> [$a['created_at'] ?? '', $a['id'] ?? 0]);
        return array_slice($rows, 0, $limit);
    }

    public static function markAllRead(int $userId): void
    {
        self::db()->update('notifications', ['is_read' => true], ['user_id' => $userId]);
    }

    public static function markRead(int $userId, int $notificationId): void
    {
        self::db()->update('notifications', ['is_read' => true], ['id' => $notificationId, 'user_id' => $userId]);
    }
}
