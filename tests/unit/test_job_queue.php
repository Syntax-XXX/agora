<?php
/**
 * Unit tests for JobQueue — file-based background job queue.
 *
 * Usage: php tests/unit/test_job_queue.php
 */

require_once __DIR__ . '/../../app/Core/JobQueue.php';

use Moothold\Core\JobQueue;

class JobQueueTest {
    private $tmpDir;
    private $queue;

    public function setUp(): void {
        $this->tmpDir = sys_get_temp_dir() . '/moothold-jq-test-' . uniqid();
        mkdir($this->tmpDir . '/storage/queue', 0755, true);
        $this->queue = new JobQueue($this->tmpDir);
    }

    public function tearDown(): void {
        if (is_dir($this->tmpDir)) {
            self::rrmdir($this->tmpDir);
        }
    }

    // ── enqueue / claim ──
    public function testEnqueueAndClaim() {
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c', 'subject' => 'Hi']);
        $this->assertNotNull($id, 'enqueue should return a job id');
        $this->assertIsString($id, 'job id should be a string');

        $job = $this->queue->claim('worker-1');
        $this->assertNotNull($job, 'claim should return a job');
        $this->assertEquals('send_email', $job['type']);
        $this->assertEquals('a@b.c', $job['payload']['to']);
        $this->assertEquals('running', $job['status']);
        $this->assertEquals('worker-1', $job['locked_by']);
    }

    public function testClaimReturnsNullWhenEmpty() {
        $job = $this->queue->claim('worker-1');
        $this->assertNull($job, 'claim on empty queue should return null');
    }

    public function testClaimRespectsQueueName() {
        $this->queue->enqueue('send_email', ['to' => 'a@b.c'], queue: 'emails');
        $this->queue->enqueue('cleanup', [], queue: 'maintenance');

        $job = $this->queue->claim('worker-1', queue: 'emails');
        $this->assertNotNull($job);
        $this->assertEquals('emails', $job['queue']);

        $job = $this->queue->claim('worker-1', queue: 'maintenance');
        $this->assertNotNull($job);
        $this->assertEquals('maintenance', $job['queue']);

        $job = $this->queue->claim('worker-1', queue: 'emails');
        $this->assertNull($job, 'no more jobs in emails queue');
    }

    public function testClaimDoesNotReturnRunningJobs() {
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c']);
        $this->queue->claim('worker-1');

        $job = $this->queue->claim('worker-2');
        $this->assertNull($job, 'should not claim a running job');
    }

    // ── complete / fail ──
    public function testCompleteJob() {
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c']);
        $job = $this->queue->claim('worker-1');
        $this->queue->complete($id, 'worker-1', ['sent' => true]);

        $job = $this->queue->getJob($id);
        $this->assertEquals('completed', $job['status']);
        $this->assertEquals('worker-1', $job['completed_by']);
        $this->assertNotNull($job['completed_at']);
        $this->assertEquals(['sent' => true], $job['result']);
    }

    public function testFailJob() {
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c'], max_attempts: 1);
        $job = $this->queue->claim('worker-1');
        $this->queue->fail($id, 'worker-1', 'SMTP error');

        $job = $this->queue->getJob($id);
        $this->assertEquals('failed', $job['status']);
        $this->assertEquals('SMTP error', $job['error']);
        $this->assertNotNull($job['failed_at']);
    }

    public function testCompleteWithWrongWorkerId() {
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c']);
        $this->queue->claim('worker-1');
        $this->queue->complete($id, 'worker-2', ['sent' => true]);

        $job = $this->queue->getJob($id);
        $this->assertEquals('running', $job['status'], 'wrong worker should not complete');
    }

    public function testFailWithWrongWorkerId() {
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c']);
        $this->queue->claim('worker-1');
        $this->queue->fail($id, 'worker-2', 'error');

        $job = $this->queue->getJob($id);
        $this->assertEquals('running', $job['status'], 'wrong worker should not fail');
    }

    // ── heartbeat ──
    public function testHeartbeatRenewsLock() {
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c']);
        $this->queue->claim('worker-1');

        $job1 = $this->queue->getJob($id);
        $heartbeatAt1 = $job1['heartbeat_at'] ?? 0;

        sleep(1);
        $this->queue->heartbeat($id, 'worker-1');
        $job2 = $this->queue->getJob($id);
        $heartbeatAt2 = $job2['heartbeat_at'] ?? 0;

        $this->assertGreaterThan($heartbeatAt2, $heartbeatAt1, 'heartbeat_at should increase');
    }

    public function testHeartbeatWithWrongWorkerId() {
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c']);
        $this->queue->claim('worker-1');
        $result = $this->queue->heartbeat($id, 'worker-2');
        $this->assertFalse($result, 'heartbeat with wrong worker should return false');
    }

    // ── delay / scheduled ──
    public function testDelayedJobNotClaimableImmediately() {
        $future = time() + 3600;
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c'], run_at: $future);
        $job = $this->queue->claim('worker-1');
        $this->assertNull($job, 'delayed job should not be claimable yet');
    }

    public function testDelayedJobClaimableAfterRunAt() {
        $past = time() - 1;
        $id = $this->queue->enqueue('send_email', ['to' => 'a@b.c'], run_at: $past);
        $job = $this->queue->claim('worker-1');
        $this->assertNotNull($job, 'past-due job should be claimable');
    }

    // ── priority ──
    public function testHigherPriorityClaimedFirst() {
        $this->queue->enqueue('low', [], priority: 10);
        $this->queue->enqueue('high', [], priority: 1);

        $job1 = $this->queue->claim('worker-1');
        $this->assertEquals('high', $job1['type']);

        $job2 = $this->queue->claim('worker-1');
        $this->assertEquals('low', $job2['type']);
    }

    // ── max attempts / retry ──
    public function testFailedJobCanBeRetried() {
        $id = $this->queue->enqueue('flaky', [], max_attempts: 3);
        $this->queue->claim('worker-1');
        $this->queue->fail($id, 'worker-1', 'error 1');

        // After failing, job should be claimable again (attempts incremented)
        $job = $this->queue->getJob($id);
        $this->assertEquals(2, $job['attempts']);

        $job = $this->queue->claim('worker-1');
        $this->assertNotNull($job, 'failed job under max_attempts should be claimable');
    }

    public function testJobExhaustedAfterMaxAttempts() {
        $id = $this->queue->enqueue('flaky', [], max_attempts: 1);
        $this->queue->claim('worker-1');
        $this->queue->fail($id, 'worker-1', 'error 1');

        $job = $this->queue->getJob($id);
        $this->assertEquals('failed', $job['status'], 'job at max_attempts should stay failed');
    }

    // ── list / stats ──
    public function testListJobs() {
        $this->queue->enqueue('a', []);
        $this->queue->enqueue('b', []);
        $jobs = $this->queue->listJobs();
        $this->assertCount(2, $jobs);

        $this->queue->claim('worker-1');
        $jobs = $this->queue->listJobs('running');
        $this->assertCount(1, $jobs);
    }

    public function testStats() {
        $this->queue->enqueue('a', []);
        $id2 = $this->queue->enqueue('b', []);
        $this->queue->claim('worker-1');  // claims job 'a' -> running
        $this->queue->claim('worker-1');  // claims job 'b' -> running
        $this->queue->complete($id2, 'worker-1', []);  // completes job 'b'

        $stats = $this->queue->getStats();
        $this->assertEquals(2, $stats['total']);
        $this->assertEquals(0, $stats['queued']);
        $this->assertEquals(1, $stats['running']);
        $this->assertEquals(1, $stats['completed']);
    }

    // ── cleanup ──
    public function testCleanupRemovesOldJobs() {
        $id = $this->queue->enqueue('old', []);
        $this->queue->claim('worker-1');
        $this->queue->complete($id, 'worker-1', []);

        // Manually set completed_at to old time
        $job = $this->queue->getJob($id);
        $job['completed_at'] = time() - 86400 * 10;
        $this->queue->saveJob($job);

        $removed = $this->queue->cleanup(max_age: 86400 * 7);
        $this->assertGreaterThan($removed, 0, 'cleanup should remove old jobs');

        $this->assertNull($this->queue->getJob($id), 'old completed job should be removed');
    }

    // ── helpers ──
    private function assertNotNull($val, $msg = '') {
        if ($val === null) {
            echo "FAIL: $msg (expected not null)\n";
            exit(1);
        }
    }

    private function assertNull($val, $msg = '') {
        if ($val !== null) {
            echo "FAIL: $msg (expected null)\n";
            exit(1);
        }
    }

    private function assertIsString($val, $msg = '') {
        if (!is_string($val)) {
            echo "FAIL: $msg (expected string)\n";
            exit(1);
        }
    }

    private function assertEquals($expected, $actual, $msg = '') {
        if ($expected !== $actual) {
            echo "FAIL: $msg (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n";
            exit(1);
        }
    }

    private function assertCount($expected, $actual, $msg = '') {
        $count = is_array($actual) ? count($actual) : 0;
        if ($count !== $expected) {
            echo "FAIL: $msg (expected count $expected, got $count)\n";
            exit(1);
        }
    }

    private function assertFalse($val, $msg = '') {
        if ($val !== false) {
            echo "FAIL: $msg (expected false)\n";
            exit(1);
        }
    }

    private function assertGreaterThan($a, $b, $msg = '') {
        if (!($a > $b)) {
            echo "FAIL: $msg ($a not > $b)\n";
            exit(1);
        }
    }

    private static function rrmdir($dir) {
        if (!is_dir($dir)) return;
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? self::rrmdir($path) : unlink($path);
        }
        rmdir($dir);
    }
}

// Run tests
$test = new JobQueueTest();
$methods = get_class_methods(JobQueueTest::class);
$passed = 0;
$failed = 0;
foreach ($methods as $method) {
    if (str_starts_with($method, 'test')) {
        $test->setUp();
        try {
            $test->$method();
            echo "PASS: $method\n";
            $passed++;
        } catch (\Throwable $e) {
            echo "FAIL: $method — " . $e->getMessage() . "\n";
            $failed++;
        }
        $test->tearDown();
    }
}
echo "\nJobQueueTest: $passed passed, $failed failed\n";
exit($failed > 0 ? 1 : 0);