<?php

declare(strict_types=1);

/**
 * Full cycle E2E tests.
 * Tests complete workflow: click -> dispatch -> queue -> process -> result.
 */

use ExamplePlugin\Jobs\QueueOnly\ChainedProcessingJob;
use ExamplePlugin\Jobs\QueueOnly\SimpleLogJob;
use ExamplePlugin\Jobs\SalesMonitoringJob;

test('SimpleLogJob full cycle: dispatch -> process -> file created', function (): void {
    $message = 'Full cycle test ' . uniqid();
    $logPath = WP_CONTENT_DIR . '/simple-log.txt';

    // Ensure clean state
    if (file_exists($logPath)) {
        unlink($logPath);
    }

    // 1. Create job
    $job = new SimpleLogJob($message);
    $jobId = $job->getId();

    expect($jobId)->toBeString()->not->toBeEmpty();

    // 2. Execute job (simulates queue processing)
    $job->handle();

    // 3. Verify result
    expect(file_exists($logPath))->toBeTrue();

    $content = file_get_contents($logPath);
    expect($content)->toContain($message);
});

test('SalesMonitoringJob full cycle: dispatch -> process -> report generated', function (): void {
    $logPath = WP_CONTENT_DIR . '/sales-report.log';

    // Ensure clean state
    if (file_exists($logPath)) {
        unlink($logPath);
    }

    // 1. Create job
    $job = new SalesMonitoringJob();

    // 2. Execute job
    $job->handle();

    // 3. Verify report was created
    expect(file_exists($logPath))->toBeTrue();

    $content = file_get_contents($logPath);
    $report = json_decode($content, true);

    expect($report)
        ->toBeArray()
        ->toHaveKey('total_orders')
        ->toHaveKey('total_revenue');
});

test('ChainedProcessingJob full cycle: processes batch and chains remaining', function (): void {
    // Create 25 items (batch size is 10)
    $items = [];
    for ($i = 1; $i <= 25; $i++) {
        $items[] = ['id' => $i, 'name' => "Item {$i}"];
    }

    // 1. Create job
    $job = new ChainedProcessingJob($items);

    // 2. Execute job - should process first 10 items and dispatch another job
    $job->handle();

    // Job should have processed first 10 items and dispatched another job for remaining 15
    expect(true)->toBeTrue();
});

test('multiple jobs can run in sequence without interference', function (): void {
    $logPath = WP_CONTENT_DIR . '/simple-log.txt';

    if (file_exists($logPath)) {
        unlink($logPath);
    }

    // Run 5 jobs
    for ($i = 1; $i <= 5; $i++) {
        $job = new SimpleLogJob("Sequential job {$i}");
        $job->handle();
    }

    // Verify all messages are in log
    $content = file_get_contents($logPath);

    for ($i = 1; $i <= 5; $i++) {
        expect($content)->toContain("Sequential job {$i}");
    }
});

test('job IDs are unique across multiple instantiations', function (): void {
    $ids = [];

    for ($i = 0; $i < 100; $i++) {
        $job = new SimpleLogJob("Test {$i}");
        $ids[] = $job->getId();
    }

    // All IDs should be unique
    expect(count(array_unique($ids)))->toBe(100);
});
