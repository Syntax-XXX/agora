<?php
/**
 * Moothold Forum — Database Connection Manager
 * 
 * Manages connections to the GBDB storage backend.
 * Provides a clean interface for data operations.
 * 
 * Uses JSON files in storage/data/ as the default
 * storage backend. Supports SQL fallback via PDO.
 */

namespace Moothold\Core;

class Database {
    private static ?self $instance = null;
    private string $driver = 'json'; // json, sql
    private ?array $pdo = null;

    /**
     * Get singleton instance.
     * @return self
     */
    public static function getInstance(): self {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor.
     */
    private function __construct() {
        $configFile = __DIR__ . '/../../storage/config/forum_config.json';
        if (file_exists($configFile)) {
            $config = json_decode(file_get_contents($configFile), true) ?? [];
            $this->driver = $config['database']['driver'] ?? 'json';
        }
    }

    /**
     * Get the current driver.
     * @return string
     */
    public function getDriver(): string {
        return $this->driver;
    }

    // ─── JSON Storage Methods ──────────────────────────────────────────

    /**
     * Read records from a JSON file.
     * @param string $table Table name (filename without .json)
     * @param array $filter Filter conditions
     * @param array $where WHERE conditions
     * @return array
     */
    public function select(string $table, array $filter = [], array $where = []): array {
        $path = $this->getTablePath($table);
        if (!file_exists($path)) return [];

        $data = json_decode(file_get_contents($path), true) ?? [];
        if (!is_array($data)) return [];

        // Apply WHERE filters
        foreach ($where as $key => $value) {
            $data = array_values(array_filter($data, function($row) use ($key, $value) {
                return ($row[$key] ?? null) == $value;
            }));
        }

        // Apply column selection
        if (!empty($filter)) {
            $result = [];
            foreach ($data as $row) {
                $selected = [];
                foreach ($filter as $col) {
                    if (isset($row[$col])) {
                        $selected[$col] = $row[$col];
                    }
                }
                $selected['_source'] = $row;
                $result[] = $selected;
            }
            return $result;
        }

        return $data;
    }

    /**
     * Insert a record.
     * @param string $table
     * @param array $data
     * @return array|false
     */
    public function insert(string $table, array $data) {
        $path = $this->getTablePath($table);
        $records = file_exists($path) ? json_decode(file_get_contents($path), true) ?? [] : [];
        if (!is_array($records)) $records = [];

        $data['id'] = $records ? max(array_column($records, 'id')) + 1 : 1;
        $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
        $data['updated_at'] = $data['updated_at'] ?? date('Y-m-d H:i:s');

        $records[] = $data;
        file_put_contents($path, json_encode($records, JSON_PRETTY_PRINT));

        return $data;
    }

    /**
     * Update records matching WHERE conditions.
     * @param string $table
     * @param array $data Fields to update
     * @param array $where WHERE conditions
     * @return int Number of updated rows
     */
    public function update(string $table, array $data, array $where = []): int {
        $path = $this->getTablePath($table);
        if (!file_exists($path)) return 0;

        $records = json_decode(file_get_contents($path), true) ?? [];
        if (!is_array($records)) return 0;

        $affected = 0;
        foreach ($records as $i => $row) {
            $match = true;
            foreach ($where as $key => $value) {
                if (($row[$key] ?? null) != $value) {
                    $match = false;
                    break;
                }
            }

            if ($match) {
                $records[$i] = array_merge($row, $data);
                $records[$i]['updated_at'] = date('Y-m-d H:i:s');
                $affected++;
            }
        }

        if ($affected > 0) {
            file_put_contents($path, json_encode($records, JSON_PRETTY_PRINT));
        }

        return $affected;
    }

    /**
     * Delete records matching WHERE conditions.
     * @param string $table
     * @param array $where WHERE conditions
     * @return int Number of deleted rows
     */
    public function deleteWhere(string $table, array $where = []): int {
        $path = $this->getTablePath($table);
        if (!file_exists($path)) return 0;

        $records = json_decode(file_get_contents($path), true) ?? [];
        if (!is_array($records)) return 0;

        $originalCount = count($records);
        $records = array_filter($records, function($row) use ($where) {
            // keep the row unless ALL conditions match (AND semantics)
            foreach ($where as $key => $value) {
                if (($row[$key] ?? null) != $value) { return true; }
            }
            return $where === [];
        });

        $deleted = $originalCount - count($records);
        if ($deleted > 0) {
            file_put_contents($path, json_encode(array_values($records), JSON_PRETTY_PRINT));
        }

        return $deleted;
    }

    /**
     * Get the full path to a table file.
     * @param string $table
     * @return string
     */
    private function getTablePath(string $table): string {
        return __DIR__ . '/../../storage/data/' . $table . '.json';
    }

    // ─── Thread-Specific Methods ───────────────────────────────────────

    /**
     * Get all threads, optionally filtered by category, sorted, and paged.
     * @param string $categoryId Filter by category ID (empty string for all)
     * @param int $limit Result limit (default 20)
     * @param int $offset Result offset (default 0)
     * @param string $sort Sort mode: 'latest' (default), 'top', 'new', 'unanswered'
     * @return array
     */
    public function getThreads(string $categoryId = '', int $limit = 20, int $offset = 0, string $sort = 'latest'): array {
        $allThreads = $this->select('threads');
        
        // Apply category filter
        if ($categoryId !== '') {
            $allThreads = array_values(array_filter($allThreads, function($t) use ($categoryId) {
                return ($t['category_id'] ?? '') == $categoryId;
            }));
        }

        // Apply unanswered filter
        if ($sort === 'unanswered') {
            $allThreads = array_values(array_filter($allThreads, function($t) {
                return (int)($t['reply_count'] ?? 0) === 0;
            }));
        }

        // Sort: sticky first, then by selected criterion
        usort($allThreads, function($a, $b) use ($sort) {
            $stickyA = $a['is_sticky'] ? 1 : 0;
            $stickyB = $b['is_sticky'] ? 1 : 0;
            if ($stickyA !== $stickyB) return $stickyB - $stickyA;

            switch ($sort) {
                case 'top':
                    $repliesA = (int)($a['reply_count'] ?? 0);
                    $repliesB = (int)($b['reply_count'] ?? 0);
                    if ($repliesA !== $repliesB) return $repliesB - $repliesA;
                    $viewsA = (int)($a['views'] ?? 0);
                    $viewsB = (int)($b['views'] ?? 0);
                    return $viewsB - $viewsA;
                case 'new':
                    return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
                case 'latest':
                default:
                    return strtotime($b['updated_at'] ?? $b['created_at'] ?? '0') - strtotime($a['updated_at'] ?? $a['created_at'] ?? '0');
            }
        });

        return array_slice($allThreads, $offset, $limit);
    }

    /**
     * Get a single thread by ID.
     * @param int $threadId
     * @return array|null
     */
    public function getThread(int $threadId): ?array {
        $threads = $this->select('threads', [], ['id' => $threadId]);
        return $threads[0] ?? null;
    }

    /**
     * Get posts for a thread.
     * @param int $threadId
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public function getPosts(int $threadId, int $limit = 50, int $offset = 0): array {
        $allPosts = $this->select('posts', [], ['thread_id' => $threadId]);
        
        usort($allPosts, function($a, $b) {
            return strtotime($a['created_at'] ?? '0') - strtotime($b['created_at'] ?? '0');
        });

        return array_slice($allPosts, $offset, $limit);
    }

    /**
     * Increment thread view count.
     * @param int $threadId
     */
    public function incrementViews(int $threadId): void {
        $thread = $this->getThread($threadId);
        if (!$thread) return;

        $views = (int)($thread['views'] ?? 0) + 1;
        $this->update('threads', ['views' => $views], ['id' => $threadId]);
    }

    /**
     * Get forum statistics.
     * @return array
     */
    public function getStats(): array {
        $threads = $this->select('threads');
        $posts = $this->select('posts');
        $users = \Moothold\Core\Auth\User::all();

        $totalThreads = count($threads);
        $openThreads = count(array_filter($threads, fn($t) => !($t['is_locked'] ?? false)));
        $lockedThreads = count(array_filter($threads, fn($t) => ($t['is_locked'] ?? false)));
        $stickyThreads = count(array_filter($threads, fn($t) => ($t['is_sticky'] ?? false)));
        $totalPosts = count($posts);
        $totalUsers = count($users);
        $pendingUsers = count(array_filter($users, fn($u) => ($u->status ?? 'pending') === 'pending'));

        return [
            'total_threads'  => $totalThreads,
            'open_threads'   => $openThreads,
            'locked_threads'   => $lockedThreads,
            'sticky_threads'   => $stickyThreads,
            'total_posts'    => $totalPosts,
            'total_users'    => $totalUsers,
            'pending_users'    => $pendingUsers,
        ];
    }
}
