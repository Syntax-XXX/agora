<?php

namespace Agora\Core;

/**
 * Agora Forum — Background job worker.
 *
 * Claims jobs from a JobQueue and executes them via registered handlers.
 * Supports built-in handlers (send_email, cleanup_sessions, digest_notifications)
 * and custom handlers registered via registerHandler().
 */
class Worker
{
    private JobQueue $queue;
    private array $handlers = [];

    public function __construct(JobQueue $queue)
    {
        $this->queue = $queue;
        $this->registerBuiltInHandlers();
    }

    /**
     * Register a custom handler for a job type.
     *
     * @param string   $type    Job type identifier
     * @param callable $handler Callable receiving (array $payload) and returning array result
     */
    public function registerHandler(string $type, callable $handler): void
    {
        $this->handlers[$type] = $handler;
    }

    /**
     * Execute the handler for a claimed job.
     *
     * @param array $job Job data from JobQueue::claim()
     * @return array Handler result on success
     * @throws \Throwable If the handler is unknown or throws
     */
    public function runHandler(array $job): array
    {
        $type = $job['type'] ?? '';
        if (!isset($this->handlers[$type])) {
            throw new \RuntimeException('Unknown job handler: ' . $type);
        }

        $handler = $this->handlers[$type];
        $payload = $job['payload'] ?? [];

        return $handler($payload);
    }

    /**
     * Claim and process a single job from the queue.
     *
     * @param string $workerId Unique worker identifier
     * @param string $queue    Queue name to claim from
     * @return array ['status' => 'success'|'error'|'no_job', ...]
     */
    public function runOnce(string $workerId, string $queue = 'default'): array
    {
        $job = $this->queue->claim($workerId, $queue);
        if ($job === null) {
            return ['status' => 'no_job'];
        }

        $jobId = $job['id'];

        try {
            $result = $this->runHandler($job);
            $this->queue->complete($jobId, $workerId, $result);
            return [
                'status' => 'success',
                'job_id' => $jobId,
                'result' => $result,
            ];
        } catch (\Throwable $e) {
            $this->queue->fail($jobId, $workerId, $e->getMessage());
            return [
                'status' => 'error',
                'job_id' => $jobId,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Process multiple jobs in a loop.
     *
     * @param string $workerId      Unique worker identifier
     * @param string $queue         Queue name to claim from
     * @param int    $maxIterations Maximum number of jobs to process (0 = unlimited)
     * @param int    $interval      Seconds to sleep between iterations when no jobs
     * @return array List of per-job results
     */
    public function runLoop(
        string $workerId,
        string $queue = 'default',
        int $maxIterations = 0,
        int $interval = 1
    ): array {
        $results = [];
        $iterations = 0;

        while ($maxIterations === 0 || $iterations < $maxIterations) {
            $result = $this->runOnce($workerId, $queue);
            $results[] = $result;
            $iterations++;

            if ($result['status'] === 'no_job') {
                break;
            }

            if ($interval > 0) {
                usleep($interval * 1000000);
            }
        }

        return $results;
    }

    /**
     * Register built-in job handlers.
     */
    private function registerBuiltInHandlers(): void
    {
        $this->handlers['send_email'] = function (array $payload): array {
            $to = $payload['to'] ?? '';
            $subject = $payload['subject'] ?? '';
            $body = $payload['body'] ?? '';

            // Log email to storage/mail/ for local delivery
            $mailDir = dirname(dirname(__DIR__)) . '/storage/mail';
            @mkdir($mailDir, 0755, true);
            $mailFile = $mailDir . '/' . uniqid('mail_', true) . '.json';
            file_put_contents($mailFile, json_encode([
                'to' => $to,
                'subject' => $subject,
                'body' => $body,
                'sent_at' => time(),
            ], JSON_PRETTY_PRINT));

            return ['sent' => true, 'to' => $to, 'subject' => $subject];
        };

        $this->handlers['cleanup_sessions'] = function (array $payload): array {
            $sessionDir = dirname(dirname(__DIR__)) . '/storage/sessions';
            if (!is_dir($sessionDir)) {
                return ['cleaned' => 0];
            }

            $maxAge = $payload['max_age'] ?? 86400;
            $cutoff = time() - $maxAge;
            $removed = 0;

            $files = glob($sessionDir . '/*');
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < $cutoff) {
                    @unlink($file);
                    $removed++;
                }
            }

            return ['cleaned' => $removed];
        };

        $this->handlers['digest_notifications'] = function (array $payload): array {
            // Placeholder: digest notifications would aggregate unread notifications
            // and send them as a summary email. Implemented as a no-op for now.
            return ['digested' => true, 'count' => 0];
        };
    }
}