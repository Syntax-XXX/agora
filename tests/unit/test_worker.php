<?php
/**
 * Unit tests for Worker — background job processor with handler registry.
 *
 * Usage: php tests/unit/test_worker.php
 */

require_once __DIR__ . '/../../app/Core/JobQueue.php';
require_once __DIR__ . '/../../app/Core/Worker.php';

use Moothold\Core\JobQueue;
use Moothold\Core\Worker;

class WorkerTest {
    private $tmpDir;
    private $queue;
    private $worker;
    private $handlerResults = [];

    public function setUp(): void {
        $this->tmpDir = sys_get_temp_dir() . '/moothold-wrk-test-' . uniqid();
        mkdir($this->tmpDir . '/storage/queue', 0755, true);
        $this->queue = new JobQueue($this->tmpDir);
        $this->worker = new Worker($this->queue);
        $this->handlerResults = [];
    }

    public function tearDown(): void {
        if (is_dir($this->tmpDir)) {
            self::rrmdir($this->tmpDir);
        }
    }

    // ── handler registration ──
    public function testRegisterAndRunHandler() {
        $this->worker->registerHandler('test_job', function(array $payload) {
            return ['processed' => true, 'input' => $payload];
        });

        $jobId = $this->queue->enqueue('test_job', ['x' => 1]);
        $job = $this->queue->claim('worker-1');
        $result = $this->worker->runHandler($job);
        $this->assertEquals(['processed' => true, 'input' => ['x' => 1]], $result);
    }

    public function testUnknownHandlerThrows() {
        $jobId = $this->queue->enqueue('unknown_job', []);
        $job = $this->queue->claim('worker-1');
        $this->assertThrows(function() use ($job) {
            $this->worker->runHandler($job);
        }, 'Unknown job handler');
    }

    // ── runOnce ──
    public function testRunOnceProcessesJob() {
        $called = false;
        $this->worker->registerHandler('echo', function(array $payload) use (&$called) {
            $called = true;
            return ['ok' => true];
        });

        $this->queue->enqueue('echo', []);
        $result = $this->worker->runOnce('worker-1');
        $this->assertTrue($called, 'handler should have been called');
        $this->assertEquals('success', $result['status']);
    }

    public function testRunOnceNoJob() {
        $result = $this->worker->runOnce('worker-1');
        $this->assertEquals('no_job', $result['status']);
    }

    public function testRunOnceFailedHandlerMarksJobFailed() {
        $this->worker->registerHandler('boom', function(array $payload) {
            throw new \RuntimeException('boom');
        });

        $jobId = $this->queue->enqueue('boom', [], max_attempts: 1);
        $result = $this->worker->runOnce('worker-1');
        $this->assertEquals('error', $result['status']);

        $job = $this->queue->getJob($jobId);
        $this->assertEquals('failed', $job['status']);
        $this->assertStringContainsString('boom', $job['error']);
    }

    public function testRunOnceFailedHandlerRetriesUnderMaxAttempts() {
        $attempts = 0;
        $this->worker->registerHandler('flaky', function(array $payload) use (&$attempts) {
            $attempts++;
            if ($attempts < 3) {
                throw new \RuntimeException('not yet');
            }
            return ['ok' => true];
        });

        $jobId = $this->queue->enqueue('flaky', [], max_attempts: 5);
        
        // First run: claim (attempts=1), handler fails, fail (attempts=2) -> retried
        $r1 = $this->worker->runOnce('worker-1');
        $this->assertEquals('error', $r1['status']);

        // Second run: claim (attempts=3), handler fails, fail (attempts=4) -> retried
        $r2 = $this->worker->runOnce('worker-1');
        $this->assertEquals('error', $r2['status']);

        // Third run: claim (attempts=5), handler succeeds -> completed
        $r3 = $this->worker->runOnce('worker-1');
        $this->assertEquals('success', $r3['status']);

        $job = $this->queue->getJob($jobId);
        $this->assertEquals('completed', $job['status']);
        // claim() increments once per run, fail() increments once per failure:
        // 3 claims + 2 fails = 5
        $this->assertEquals(5, $job['attempts']);
    }

    // ── runLoop (limited iterations) ──
    public function testRunLoopProcessesMultipleJobs() {
        $count = 0;
        $this->worker->registerHandler('count', function(array $payload) use (&$count) {
            $count++;
            return ['n' => $count];
        });

        $this->queue->enqueue('count', []);
        $this->queue->enqueue('count', []);
        $this->queue->enqueue('count', []);

        $results = $this->worker->runLoop('worker-1', maxIterations: 3);
        $this->assertCount(3, $results);
        foreach ($results as $r) {
            $this->assertEquals('success', $r['status']);
        }
        $this->assertEquals(3, $count);
    }

    public function testRunLoopStopsWhenNoMoreJobs() {
        $this->worker->registerHandler('x', function(array $payload) {
            return ['ok' => true];
        });
        $this->queue->enqueue('x', []);
        $results = $this->worker->runLoop('worker-1', maxIterations: 10);
        $this->assertCount(2, $results);
        $this->assertEquals('success', $results[0]['status']);
        $this->assertEquals('no_job', $results[1]['status']);
    }

    // ── built-in handlers ──
    public function testSendEmailHandler() {
        // send_email handler is built-in
        $jobId = $this->queue->enqueue('send_email', [
            'to' => 'user@example.org',
            'subject' => 'Welcome',
            'body' => 'Hello!',
        ]);
        $result = $this->worker->runOnce('worker-1');
        $this->assertEquals('success', $result['status']);

        $job = $this->queue->getJob($jobId);
        $this->assertEquals('completed', $job['status']);
    }

    public function testCleanupSessionsHandler() {
        $result = $this->worker->runOnce('worker-1');
        $this->assertEquals('no_job', $result['status']);

        $this->queue->enqueue('cleanup_sessions', []);
        $result = $this->worker->runOnce('worker-1');
        $this->assertEquals('success', $result['status']);
    }

    // ── helpers ──
    private function assertEquals($expected, $actual, $msg = '') {
        if ($expected !== $actual) {
            echo "FAIL: $msg (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n";
            exit(1);
        }
    }

    private function assertTrue($val, $msg = '') {
        if ($val !== true) {
            echo "FAIL: $msg (expected true)\n";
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

    private function assertStringContainsString($needle, $haystack, $msg = '') {
        if (!is_string($haystack) || strpos($haystack, $needle) === false) {
            echo "FAIL: $msg (expected '$needle' in '$haystack')\n";
            exit(1);
        }
    }

    private function assertThrows($callable, $msg = '') {
        try {
            $callable();
            echo "FAIL: $msg (expected exception, none thrown)\n";
            exit(1);
        } catch (\Throwable $e) {
            // expected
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
$test = new WorkerTest();
$methods = get_class_methods(WorkerTest::class);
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
echo "\nWorkerTest: $passed passed, $failed failed\n";
exit($failed > 0 ? 1 : 0);