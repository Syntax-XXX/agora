<?php
/**
 * Audit Log for Moderation
 * 
 * Records and retrieves audit entries for moderation actions.
 * Uses the JSON-based Database storage.
 */

namespace Moothold\Core\Moderation;

use Moothold\Core\Database;

class AuditLog {
    private static bool $tableInitialized = false;

    /**
     * Ensure the audit_log table (JSON file) exists.
     * Equivalent to CREATE TABLE IF NOT EXISTS.
     */
    private static function ensureTable(): void {
        if (self::$tableInitialized) {
            return;
        }

        $db = Database::getInstance();
        $tablePath = __DIR__ . '/../../../storage/data/audit_log.json';

        if (!file_exists($tablePath)) {
            file_put_contents($tablePath, json_encode([], JSON_PRETTY_PRINT));
        }

        self::$tableInitialized = true;
    }

    /**
     * Log an action to the audit log.
     *
     * @param string $action  The action being logged
     * @param string $actor   The username of the actor
     * @param string $details Additional details
     * @return int|array      Insert ID on success, ['ok'=>false, 'message'=>...] on failure
     */
    public static function log(string $action, string $actor, string $details = ''): int|array {
        self::ensureTable();

        try {
            $db = Database::getInstance();
            $data = [
                'action'         => $action,
                'actor_username' => $actor,
                'details'        => $details,
                'ip_address'     => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                'created_at'     => date('Y-m-d H:i:s'),
            ];

            $result = $db->insert('audit_log', $data);

            if (isset($result['id'])) {
                return $result['id'];
            }

            return false;
        } catch (\Exception $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Get audit log entries.
     *
     * @param int $limit Maximum number of entries to return
     * @return array      Array of audit log rows sorted by created_at DESC
     */
    public static function getEntries(int $limit = 100): array {
        self::ensureTable();

        $db = Database::getInstance();
        $entries = $db->select('audit_log', [], []);

        // Sort by created_at DESC
        usort($entries, function ($a, $b) {
            return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
        });

        return array_slice($entries, 0, $limit);
    }
}
