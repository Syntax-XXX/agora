<?php
namespace Moothold\Core;

final class PostApproval
{
    private static function config(): array
    {
        $path = __DIR__ . '/../../storage/app.config.json';
        return is_file($path) ? (json_decode((string)file_get_contents($path), true) ?: []) : [];
    }

    /**
     * Check if a user needs post approval based on config settings.
     * @param object $user User object with role and post_count properties.
     * @return bool True if post approval is required for this user.
     */
    public static function needed($user): bool
    {
        $cfg = self::config();
        $n = (int)($cfg['first_post_approval'] ?? 0);
        return $n > 0 && 
               !in_array($user->role, ['admin', 'moderator']) && 
               (int)($user->post_count ?? 0) < $n;
    }

    /**
     * Hold a post for approval by updating its status and content.
     * @param int $postId ID of the post to hold.
     * @return void
     */
    public static function hold(int $postId): void
    {
        $post = \Moothold\Core\Database::getInstance()->select('posts', [], ['id' => $postId]);
        if (empty($post)) { return; }
        
        $row = $post[0];
        \Moothold\Core\Database::getInstance()->update(
            'posts',
            [
                'approval' => 'pending',
                'pending_html' => $row['body_html'],
                'pending_content' => $row['content'],
                'body_html' => '<p><em>This post is waiting for moderator approval.</em></p>',
                'content' => '[Waiting for approval]'
            ],
            ['id' => $postId]
        );
        if (!empty($row['is_op'])) {
            $db = \Moothold\Core\Database::getInstance();
            $thr = $db->select('threads', [], ['id' => $row['thread_id']])[0] ?? null;
            if ($thr) {
                $db->update('posts', ['pending_thread_content' => (string)($thr['content'] ?? '')], ['id' => $postId]);
                $db->update('threads', ['content' => ''], ['id' => $row['thread_id']]);
            }
        }
    }

    /**
     * Get all posts that are currently pending approval.
     * @return array List of pending posts.
     */
    public static function pending(): array
    {
        return \Moothold\Core\Database::getInstance()->select('posts', [], ['approval' => 'pending']);
    }

    /**
     * Approve a post by restoring its original content and removing pending fields.
     * @param int $postId ID of the post to approve.
     * @return bool True if approval was successful, false otherwise.
     */
    public static function approve(int $postId): bool
    {
        $post = \Moothold\Core\Database::getInstance()->select('posts', [], ['id' => $postId, 'approval' => 'pending']);
        if (empty($post)) { return false; }
        
        $row = $post[0];
        \Moothold\Core\Database::getInstance()->update(
            'posts',
            [
                'body_html' => $row['pending_html'],
                'content' => $row['pending_content'],
                'approval' => 'approved',
                'pending_html' => '',
                'pending_content' => ''
            ],
            ['id' => $postId]
        );
        if (!empty($row['is_op'])) {
            \Moothold\Core\Database::getInstance()->update('threads', ['content' => (string)($row['pending_thread_content'] ?? $row['pending_content'])], ['id' => $row['thread_id']]);
        }
        if (empty($row['is_op'])) { require_once __DIR__ . '/Notifier.php'; \Moothold\Core\Notifier::onReply($row); }
        return true;
    }

    /**
     * Reject a post and optionally delete related thread or post.
     * @param int $postId ID of the post to reject.
     * @return bool True if rejection was successful, false otherwise.
     */
    public static function reject(int $postId): bool
    {
        $post = \Moothold\Core\Database::getInstance()->select('posts', [], ['id' => $postId, 'approval' => 'pending']);
        if (empty($post)) { return false; }
        
        $row = $post[0];
        $threadId = $row['thread_id'];
        
        if (!empty($row['is_op'])) {
            \Moothold\Core\Database::getInstance()->deleteWhere('posts', ['thread_id' => $threadId]);
            \Moothold\Core\Database::getInstance()->deleteWhere('threads', ['id' => $threadId]);
        } else {
            \Moothold\Core\Database::getInstance()->deleteWhere('posts', ['id' => $postId]);
            $trow = \Moothold\Core\Database::getInstance()->select('threads', [], ['id' => $threadId])[0] ?? [];
            $currentCount = (int)($trow['reply_count'] ?? 0);
            $newCount = max(0, $currentCount - 1);
            \Moothold\Core\Database::getInstance()->update('threads', ['reply_count' => $newCount], ['id' => $threadId]);
        }
        return true;
    }
}