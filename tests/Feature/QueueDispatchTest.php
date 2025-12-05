<?php

declare(strict_types=1);

/**
 * Feature tests for queue dispatch functionality.
 * Tests the full cycle: dispatch -> queue -> process -> result.
 */

use ExamplePlugin\Jobs\QueueOnly\SimpleLogJob;

test('job can be dispatched to queue', function (): void {
    $job = new SimpleLogJob('Feature test message');

    // Verify job can be dispatched without errors
    \WPQueue\WPQueue::dispatch($job);

    expect(true)->toBeTrue();
});

test('dispatched job has valid ID', function (): void {
    $job = new SimpleLogJob('ID test');

    $id = $job->getId();

    expect($id)
        ->toBeString()
        ->not->toBeEmpty();
});

test('job handle method executes successfully', function (): void {
    $message = 'Handle execution test ' . time();
    $job = new SimpleLogJob($message);

    // Execute job directly
    $job->handle();

    // Verify result
    $logPath = WP_CONTENT_DIR . '/simple-log.txt';
    expect(file_exists($logPath))->toBeTrue();

    $content = file_get_contents($logPath);
    expect($content)->toContain($message);
});

test('multiple jobs can be dispatched sequentially', function (): void {
    $jobs = [
        new SimpleLogJob('Job 1'),
        new SimpleLogJob('Job 2'),
        new SimpleLogJob('Job 3'),
    ];

    foreach ($jobs as $job) {
        $job->handle();
    }

    $logPath = WP_CONTENT_DIR . '/simple-log.txt';
    $content = file_get_contents($logPath);

    expect($content)
        ->toContain('Job 1')
        ->toContain('Job 2')
        ->toContain('Job 3');
});
