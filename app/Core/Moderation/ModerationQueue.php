<?php
/**
 * Moderation Queue — Post and User reporting system.
 *
 * Provides methods for reporting posts/users, listing reports,
 * and dismissing or resolving them.
 */

namespace Moothold\Core\Moderation;

use Moothold\Core\Database;

class ModerationQueue
{
    private static bool $tableInitialized = false;

    private static function init(): void
    {
        if (self::$tableInitialized) {
            return;
        }

        $db = Database::getInstance();

        // Ensure the moderation_reports table file exists
        $dataDir = __DIR__ . '/../../../storage/data/';
        $path = $dataDir . 'moderation_reports.json';
        if (!file_exists($path)) {
            file_put_contents($path, json_encode([], JSON_PRETTY_PRINT));
        }

        self::$tableInitialized = true;
    }

    /**
     * Report a post.
     *
     * @param int    $userId  The reporter's user ID.
     * @param int    $postId  The post ID being reported.
     * @param string $reason  The reason for the report.
     * @return array          ['ok' => true] or ['ok' => false, 'message' => '...']
     */
    public function reportPost(int $userId, int $postId, string $reason): array
    {
        self::init();

        $data = [
            'type'        => 'post',
            'target_id'   => $postId,
            'reporter_id' => $userId,
            'reason'      => $reason,
            'status'      => 'pending',
        ];

        try {
            $db = Database::getInstance();
            $db->insert('moderation_reports', $data);
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Report a user.
     *
     * @param int    $userId   The reporter's user ID.
     * @param int    $targetId The user ID being reported.
     * @param string $reason   The reason for the report.
     * @return array           ['ok' => true] or ['ok' => false, 'message' => '...']
     */
    public function reportUser(int $userId, int $targetId, string $reason): array
    {
        self::init();

        $data = [
            'type'        => 'user',
            'target_id'   => $targetId,
            'reporter_id' => $userId,
            'reason'      => $reason,
            'status'      => 'pending',
        ];

        try {
            $db = Database::getInstance();
            $db->insert('moderation_reports', $data);
            return ['ok' => true];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * List reports, optionally filtered by status.
     *
     * @param string|null $status  Filter by status (e.g. 'pending', 'dismissed', 'resolved').
     * @return array               Array of report rows.
     */
    public function listReports(?string $status = null): array
    {
        self::init();

        $db = Database::getInstance();

        if ($status !== null) {
            $reports = $db->select('moderation_reports', [], ['status' => $status]);
        } else {
            $reports = $db->select('moderation_reports');
        }

        // Order by created_at DESC
        usort($reports, function (array $a, array $b): int {
            $dateA = $a['created_at'] ?? '0000-00-00 00:00:00';
            $dateB = $b['created_at'] ?? '0000-00-00 00:00:00';
            return strcmp($dateB, $dateA);
        });

        return $reports;
    }

    /**
     * Dismiss a report.
     *
     * @param int $reportId   The report ID.
     * @param int $resolvedBy The user ID who resolved it.
     * @return array          ['ok' => true]
     */
    public function dismissReport(int $reportId, int $resolvedBy): array
    {
        self::init();

        $db = Database::getInstance();
        $db->update('moderation_reports', [
            'status'      => 'dismissed',
            'resolved_by' => $resolvedBy,
            'resolved_at' => date('Y-m-d H:i:s'),
        ], ['id' => $reportId]);

        return ['ok' => true];
    }

    /**
     * Resolve a report.
     *
     * @param int $reportId   The report ID.
     * @param int $resolvedBy The user ID who resolved it.
     * @return array          ['ok' => true]
     */
    public function resolveReport(int $reportId, int $resolvedBy): array
    {
        self::init();

        $db = Database::getInstance();
        $db->update('moderation_reports', [
            'status'      => 'resolved',
            'resolved_by' => $resolvedBy,
            'resolved_at' => date('Y-m-d H:i:s'),
        ], ['id' => $reportId]);

        return ['ok' => true];
    }
}
