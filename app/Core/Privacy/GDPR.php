<?php

namespace Moothold\Core\Privacy;

use Moothold\Core\Database;

class GDPR
{
    public function downloadMyData(int $userId): array
    {
        $user = Database::query('SELECT * FROM users WHERE id = ?', [$userId]);

        if (!$user) {
            return ['ok' => false, 'message' => 'User not found'];
        }

        $posts = Database::query('SELECT id, thread_id, body, created_at, updated_at FROM posts WHERE user_id = ?', [$userId]);
        $threads = Database::query('SELECT id, title, body, category_id, created_at, updated_at FROM threads WHERE user_id = ?', [$userId]);

        $json = json_encode(['user' => $user, 'posts' => $posts, 'threads' => $threads], JSON_PRETTY_PRINT);

        return ['ok' => true, 'json' => $json];
    }

    public function deleteAccount(int $userId): array
    {
        $user = Database::query('SELECT * FROM users WHERE id = ?', [$userId]);

        if (!$user) {
            return ['ok' => false, 'message' => 'User not found'];
        }

        Database::deleteWhere('posts', ['user_id' => $userId]);
        Database::deleteWhere('threads', ['user_id' => $userId]);
        Database::deleteWhere('users', ['id' => $userId]);

        return ['ok' => true, 'message' => 'Account deleted'];
    }
}
