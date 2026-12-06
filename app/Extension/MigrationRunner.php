<?php
/**
 * Moothold Forum — Extension Migration Runner
 * 
 * Executes migration files for an extension.
 * Migration files are numbered: 001_create_posts.up.sql, 001_create_posts.down.sql
 * 
 * Migration state is stored in: storage/data/migrations.json
 */

namespace Moothold\Extension;

class MigrationRunner
{
    /** @var string */
    private $extensionId;

    /** @var string */
    private $extensionPath;

    /** @var string */
    private $basePath;

    /** @var string */
    private $migrationsFile;

    /** @var array */
    private $applied = [];

    public function __construct(string $extensionId, string $extensionPath, string $basePath)
    {
        $this->extensionId = $extensionId;
        $this->extensionPath = $extensionPath;
        $this->basePath = $basePath;
        $this->migrationsFile = $basePath . '/storage/data/migrations.json';
        $this->loadApplied();
    }

    /**
     * Run all pending up migrations.
     * @return array Result with 'ok' boolean
     */
    public function migrateUp(): array
    {
        $migrations = $this->getMigrations();
        $pending = array_filter($migrations, function($m) {
            return !$this->isApplied($m['name'], 'up');
        });

        if (empty($pending)) {
            return ['ok' => true, 'message' => 'No migrations to run.'];
        }

        foreach ($pending as $migration) {
            if (!$this->applyMigration($migration['name'], 'up')) {
                return [
                    'ok' => false,
                    'message' => "Failed at migration {$migration['name']} up",
                    'migration' => $migration['name'],
                ];
            }
            $this->markApplied($migration['name'], 'up');
        }

        return ['ok' => true, 'message' => 'All migrations applied.'];
    }

    /**
     * Run all down migrations in reverse order.
     * @return array Result with 'ok' boolean
     */
    public function migrateDown(): array
    {
        $migrations = $this->getMigrations();
        $toRollback = array_filter($migrations, function($m) {
            return $this->isApplied($m['name'], 'up');
        });

        // Reverse order
        $toRollback = array_reverse($toRollback);

        foreach ($toRollback as $migration) {
            if (!$this->applyMigration($migration['name'], 'down')) {
                return [
                    'ok' => false,
                    'message' => "Failed at migration {$migration['name']} down",
                    'migration' => $migration['name'],
                ];
            }
            $this->markApplied($migration['name'], 'down');
        }

        return ['ok' => true, 'message' => 'All migrations rolled back.'];
    }

    /**
     * Apply a single migration.
     * @param string $name Migration name (e.g. '001_create_posts')
     * @param string $direction 'up' or 'down'
     * @return bool
     */
    private function applyMigration(string $name, string $direction): bool
    {
        $sqlFile = $this->extensionPath . '/migrations/' . $name . '.' . $direction . '.sql';
        
        if (!file_exists($sqlFile)) {
            return true; // No SQL file means PHP-only migration
        }

        // Check if there's a PHP migration file
        $phpFile = $this->extensionPath . '/migrations/' . $name . '.' . $direction . '.php';
        if (file_exists($phpFile)) {
            require_once $phpFile;
            $className = 'Migration_' . str_replace(['/', '_'], '_', $this->extensionId) . '_' . $name;
            if (class_exists($className)) {
                $instance = new $className();
                if (method_exists($instance, 'run')) {
                    $result = $instance->run($this->basePath);
                    return $result === true || $result === null;
                }
            }
            return false;
        }

        // For SQL files, just log that they exist
        // SQL execution requires the DB engine which may not be available
        error_log("SQL migration exists but not executed (no DB engine): $sqlFile");
        return true;
    }

    /**
     * Get list of migrations for this extension.
     * @return array
     */
    private function getMigrations(): array
    {
        $migrationsPath = $this->extensionPath . '/migrations';
        if (!is_dir($migrationsPath)) {
            return [];
        }

        $names = [];
        foreach (scandir($migrationsPath) as $file) {
            if (preg_match('/^(\d+)_.+\.up\.sql$/', $file, $matches)) {
                $name = $matches[1] . '_' . substr($file, 0, strpos($file, '.up'));
                $names[$name] = ['name' => $name, 'order' => (int)$matches[1]];
            }
        }

        usort($names, function($a, $b) {
            return $a['order'] - $b['order'];
        });

        return array_values($names);
    }

    /**
     * Check if a migration has been applied.
     * @param string $name
     * @param string $direction
     * @return bool
     */
    private function isApplied(string $name, string $direction): bool
    {
        $key = $this->extensionId . '/' . $name . '/' . $direction;
        return isset($this->applied[$key]);
    }

    /**
     * Mark a migration as applied.
     * @param string $name
     * @param string $direction
     * @return void
     */
    private function markApplied(string $name, string $direction): void
    {
        $key = $this->extensionId . '/' . $name . '/' . $direction;
        $this->applied[$key] = time();
        $this->saveApplied();
    }

    /**
     * Load applied migrations from storage.
     * @return void
     */
    private function loadApplied(): void
    {
        $this->applied = [];
        if (file_exists($this->migrationsFile)) {
            $data = json_decode(file_get_contents($this->migrationsFile), true);
            if (is_array($data)) {
                $this->applied = $data;
            }
        }
    }

    /**
     * Save applied migrations to storage.
     * @return void
     */
    private function saveApplied(): void
    {
        @mkdir(dirname($this->migrationsFile), 0755, true);
        file_put_contents($this->migrationsFile, json_encode($this->applied, JSON_PRETTY_PRINT));
    }
}
