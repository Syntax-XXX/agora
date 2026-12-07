<?php
/**
 * Moothold Install — Default Seed
 *
 * Creates default database records after installation.
 * Idempotent: does nothing if the records already exist.
 */

namespace Moothold\Install;

final class Seed {
    public static function defaults(string $projectRoot): void {
        require_once $projectRoot . '/app/Core/Database.php';

        $db = \Moothold\Core\Database::getInstance();

        // Idempotent check: if a category named 'General' already exists, do nothing
        $existing = $db->select('categories', [], ['name' => 'General']);
        if (!empty($existing)) {
            return;
        }

        $db->insert('categories', [
            'name'        => 'General',
            'slug'        => 'general',
            'description' => 'General discussion',
            'color'       => '#1F6F5C',
        ]);
    }
}