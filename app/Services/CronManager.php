<?php

namespace Moothold\Services;

class CronManager
{
    private array $tasks = [];
    private string $storageDir = __DIR__ . '/../../storage';
    private string $lockFile;

    public function __construct()
    {
        $this->lockFile = $this->storageDir . '/cron_tasks.json';
        $this->loadTasks();
    }

    private function loadTasks(): void
    {
        if (file_exists($this->lockFile)) {
            $data = json_decode(file_get_contents($this->lockFile), true);
            if (is_array($data) && isset($data['tasks'])) {
                $this->tasks = $data['tasks'];
            }
        }
    }

    private function saveTasks(): void
    {
        $data = [
            'tasks' => $this->tasks,
        ];
        file_put_contents($this->lockFile, json_encode($data, JSON_PRETTY_PRINT));
    }

    private function loadFullData(): array
    {
        if (file_exists($this->lockFile)) {
            $data = json_decode(file_get_contents($this->lockFile), true);
            if (is_array($data)) {
                return $data;
            }
        }
        return ['tasks' => [], 'last_pseudo_cron' => 0];
    }

    private function saveFullData(array $data): void
    {
        file_put_contents($this->lockFile, json_encode($data, JSON_PRETTY_PRINT));
    }

    private function getFrequencySeconds(string $frequency): int
    {
        return match ($frequency) {
            'every_5min' => 300,
            'every_15min' => 900,
            'hourly' => 3600,
            'daily' => 86400,
            'weekly' => 604800,
            default => 3600,
        };
    }

    /**
     * Schedule a new task.
     */
    public function schedule(string $name, string $callback, string $frequency = 'hourly'): void
    {
        $this->tasks[$name] = [
            'name' => $name,
            'callback' => $callback,
            'frequency' => $frequency,
            'last_run' => null,
        ];
        $this->saveTasks();
    }

    /**
     * Execute a callback via static call or forward_static_call.
     */
    private function executeCallback(string $callback): mixed
    {
        if (str_contains($callback, '::')) {
            return forward_static_call($callback);
        }
        return call_user_func($callback);
    }

    /**
     * Run a specific task or all due tasks.
     */
    public function run(?string $name = null): array
    {
        $results = [];

        if ($name !== null) {
            if (isset($this->tasks[$name])) {
                $task = $this->tasks[$name];
                try {
                    $result = $this->executeCallback($task['callback']);
                    $this->tasks[$name]['last_run'] = time();
                    $this->saveTasks();
                    $results[$name] = ['status' => 'success', 'result' => $result];
                } catch (\Throwable $e) {
                    $results[$name] = ['status' => 'error', 'message' => $e->getMessage()];
                }
            } else {
                $results[$name] = ['status' => 'error', 'message' => 'Task not found'];
            }
        } else {
            $now = time();
            foreach ($this->tasks as $taskName => &$task) {
                $frequency = $this->getFrequencySeconds($task['frequency']);
                $lastRun = $task['last_run'] ?? 0;

                if ($now - $lastRun >= $frequency) {
                    try {
                        $result = $this->executeCallback($task['callback']);
                        $task['last_run'] = $now;
                        $this->saveTasks();
                        $results[$taskName] = ['status' => 'success', 'result' => $result];
                    } catch (\Throwable $e) {
                        $results[$taskName] = ['status' => 'error', 'message' => $e->getMessage()];
                    }
                }
            }
        }

        return $results;
    }

    /**
     * Run pseudo-cron: check if enough time has passed since last pseudo-cron run.
     */
    public function pseudoCron(): array
    {
        $data = $this->loadFullData();
        $lastPseudoCron = $data['last_pseudo_cron'] ?? 0;
        $now = time();

        if ($now - $lastPseudoCron < 3600) {
            return [];
        }

        $results = $this->run();

        $data['last_pseudo_cron'] = $now;
        $this->saveFullData($data);

        return $results;
    }

    /**
     * List all scheduled tasks.
     */
    public function listTasks(): array
    {
        if (!file_exists($this->lockFile)) {
            return [];
        }

        $data = json_decode(file_get_contents($this->lockFile), true);
        if (!is_array($data) || !isset($data['tasks'])) {
            return [];
        }

        return $data['tasks'];
    }
}
