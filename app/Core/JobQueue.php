<?php
/**
 * Moothold\Core\JobQueue — File-based background job queue using JSON storage.
 *
 * Jobs are stored as individual JSON files inside $basePath . '/storage/queue/'.
 */

namespace Moothold\Core;

class JobQueue
{
    private string $basePath;
    private string $queueDir;

    public function __construct(string $basePath)
    {
        $this->basePath = rtrim($basePath, '/');
        $this->queueDir = $this->basePath . '/storage/queue';

        if (!is_dir($this->queueDir)) {
            mkdir($this->queueDir, 0755, true);
        }
    }

    /**
     * Enqueue a new job.
     *
     * @param string  $type          Job type identifier.
     * @param array   $payload       Arbitrary payload data.
     * @param int     $run_at        Unix timestamp after which the job may run (0 = immediately).
     * @param int     $priority      Lower number = higher priority.
     * @param int     $max_attempts  How many times the job may be attempted.
     * @param string  $queue         Queue name for isolation.
     * @return string               Unique job ID.
     */
    public function enqueue(
        string $type,
        array  $payload,
        int    $run_at = 0,
        int    $priority = 0,
        int    $max_attempts = 3,
        string $queue = 'default'
    ): string {
        $jobId = uniqid('job_', true);
        $now = time();

        $job = [
            'id'           => $jobId,
            'type'         => $type,
            'payload'      => $payload,
            'status'       => 'queued',
            'priority'     => $priority,
            'run_at'       => $run_at,
            'max_attempts' => $max_attempts,
            'attempts'     => 0,
            'queue'        => $queue,
            'created_at'   => $now,
            'updated_at'   => $now,
        ];

        $this->saveJob($job);
        return $jobId;
    }

    /**
     * Claim the next available job for the given worker.
     *
     * @param string $workerId ID of the worker claiming the job.
     * @param string $queue    Queue name to claim from (default: 'default').
     * @return array|null      Job data or null if no jobs available.
     */
    public function claim(string $workerId, string $queue = 'default'): ?array
    {
        $jobs = $this->listJobs('queued', $queue);

        // Filter to jobs that are due (run_at <= now or run_at == 0)
        $now = time();
        $dueJobs = [];
        foreach ($jobs as $job) {
            if ($job['run_at'] === 0 || $job['run_at'] <= $now) {
                $dueJobs[] = $job;
            }
        }

        // Sort by priority (lower number = higher priority), then by created_at
        usort($dueJobs, function ($a, $b) {
            if ($a['priority'] !== $b['priority']) {
                return $a['priority'] <=> $b['priority'];
            }
            return $a['created_at'] <=> $b['created_at'];
        });

        if (empty($dueJobs)) {
            return null;
        }

        $job = array_shift($dueJobs);
        $jobId = $job['id'];

        // Mark as running
        $job['status'] = 'running';
        $job['locked_by'] = $workerId;
        $job['claimed_at'] = $now;
        $job['heartbeat_at'] = $now;
        $job['attempts'] = ($job['attempts'] ?? 0) + 1;
        $job['updated_at'] = $now;

        $this->saveJob($job);
        return $job;
    }

    /**
     * Mark a job as completed.
     *
     * @param string $jobId   Job ID to complete.
     * @param string $workerId Worker that is completing the job.
     * @param array  $result  Optional result data.
     * @return bool            True on success, false if workerId doesn't match.
     */
    public function complete(string $jobId, string $workerId, array $result = []): bool
    {
        $job = $this->getJob($jobId);
        if ($job === null) {
            return false;
        }

        if (!empty($job['locked_by']) && $job['locked_by'] !== $workerId) {
            return false;
        }

        $now = time();
        $job['status'] = 'completed';
        $job['completed_at'] = $now;
        $job['completed_by'] = $workerId;
        $job['result'] = $result + ($job['result'] ?? []);
        $job['updated_at'] = $now;
        unset($job['locked_by']);

        $this->saveJob($job);
        return true;
    }

    /**
     * Mark a job as failed. Increments attempt counter.
     *
     * @param string $jobId   Job ID to fail.
     * @param string $workerId Worker that is failing the job.
     * @param string $error   Error message.
     * @return bool            True on success, false if workerId doesn't match.
     */
    public function fail(string $jobId, string $workerId, string $error): bool
    {
        $job = $this->getJob($jobId);
        if ($job === null) {
            return false;
        }

        if (!empty($job['locked_by']) && $job['locked_by'] !== $workerId) {
            return false;
        }

        $now = time();
        $job['attempts'] = ($job['attempts'] ?? 0) + 1;
        $job['updated_at'] = $now;

        if ($job['attempts'] >= $job['max_attempts']) {
            $job['status'] = 'failed';
            $job['error'] = $error;
            $job['failed_at'] = $now;
        } else {
            // Retry: reset to queued
            $job['status'] = 'queued';
            $job['run_at'] = 0;
            unset($job['locked_by'], $job['error'], $job['failed_at']);
        }

        $this->saveJob($job);
        return true;
    }

    /**
     * Renew the heartbeat for a running job.
     *
     * @param string $jobId    Job ID.
     * @param string $workerId Worker that owns the lock.
     * @return bool            True on success, false if workerId doesn't match.
     */
    public function heartbeat(string $jobId, string $workerId): bool
    {
        $job = $this->getJob($jobId);
        if ($job === null) {
            return false;
        }

        if (!empty($job['locked_by']) && $job['locked_by'] !== $workerId) {
            return false;
        }

        $now = time();
        $job['heartbeat_at'] = $now;
        $job['updated_at'] = $now;

        $this->saveJob($job);
        return true;
    }

    /**
     * Retrieve a single job by its ID.
     *
     * @param string $jobId Job ID.
     * @return array|null   Job data or null if not found.
     */
    public function getJob(string $jobId): ?array
    {
        $file = $this->queueDir . '/' . $jobId . '.json';
        if (!is_file($file)) {
            return null;
        }

        $data = file_get_contents($file);
        if ($data === false) {
            return null;
        }

        $job = json_decode($data, true);
        if (!is_array($job)) {
            return null;
        }

        return $job;
    }

    /**
     * List jobs, optionally filtered by status and queue.
     *
     * @param string|null $status Filter by status (null = all).
     * @param string|null $queue  Filter by queue name (null = all).
     * @return array              Array of job data.
     */
    public function listJobs(?string $status = null, ?string $queue = null): array
    {
        $jobs = [];
        $files = glob($this->queueDir . '/*.json');

        foreach ($files as $file) {
            $data = file_get_contents($file);
            if ($data === false) {
                continue;
            }

            $job = json_decode($data, true);
            if (!is_array($job)) {
                continue;
            }

            if ($status !== null && ($job['status'] ?? '') !== $status) {
                continue;
            }

            if ($queue !== null && ($job['queue'] ?? '') !== $queue) {
                continue;
            }

            $jobs[] = $job;
        }

        return $jobs;
    }

    /**
     * Get statistics about all jobs.
     *
     * @return array Stats including total, queued, running, completed, failed counts.
     */
    public function getStats(): array
    {
        $stats = [
            'total'     => 0,
            'queued'    => 0,
            'running'   => 0,
            'completed' => 0,
            'failed'    => 0,
        ];

        $files = glob($this->queueDir . '/*.json');
        foreach ($files as $file) {
            $data = file_get_contents($file);
            if ($data === false) {
                continue;
            }

            $job = json_decode($data, true);
            if (!is_array($job)) {
                continue;
            }

            $stats['total']++;
            $status = $job['status'] ?? 'unknown';
            if (isset($stats[$status])) {
                $stats[$status]++;
            }
        }

        return $stats;
    }

    /**
     * Remove old completed or failed jobs.
     *
     * @param int $max_age Maximum age in seconds. Jobs older than this are removed.
     * @return int         Number of jobs removed.
     */
    public function cleanup(int $max_age = 604800): int
    {
        $now = time();
        $cutoff = $now - $max_age;
        $removed = 0;

        $files = glob($this->queueDir . '/*.json');
        foreach ($files as $file) {
            $data = file_get_contents($file);
            if ($data === false) {
                continue;
            }

            $job = json_decode($data, true);
            if (!is_array($job)) {
                continue;
            }

            $status = $job['status'] ?? '';
            if (!in_array($status, ['completed', 'failed'], true)) {
                continue;
            }

            $completedAt = $job['completed_at'] ?? ($job['updated_at'] ?? 0);
            if ($completedAt >= $cutoff) {
                continue;
            }

            unlink($file);
            $removed++;
        }

        return $removed;
    }

    /**
     * Persist a job to disk.
     *
     * @param array $job Job data.
     */
    public function saveJob(array $job): void
    {
        $jobId = $job['id'] ?? '';
        if (empty($jobId)) {
            return;
        }

        $file = $this->queueDir . '/' . $jobId . '.json';
        file_put_contents($file, json_encode($job, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }
}
