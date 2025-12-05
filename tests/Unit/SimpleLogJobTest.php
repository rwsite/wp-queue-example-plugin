<?php

declare(strict_types=1);

use ExamplePlugin\Jobs\QueueOnly\SimpleLogJob;

beforeEach(function (): void {
    // Ensure log file doesn't exist before test
    $logPath = WP_CONTENT_DIR . '/simple-log.txt';
    if (file_exists($logPath)) {
        unlink($logPath);
    }
});

test('SimpleLogJob creates log file with message', function (): void {
    $message = 'Test message ' . time();
    $job = new SimpleLogJob($message);

    $job->handle();

    $logPath = WP_CONTENT_DIR . '/simple-log.txt';
    expect(file_exists($logPath))->toBeTrue();

    $content = file_get_contents($logPath);
    expect($content)->toContain($message);
});

test('SimpleLogJob appends to existing log file', function (): void {
    $logPath = WP_CONTENT_DIR . '/simple-log.txt';

    // First job
    $job1 = new SimpleLogJob('First message');
    $job1->handle();

    // Second job
    $job2 = new SimpleLogJob('Second message');
    $job2->handle();

    $content = file_get_contents($logPath);
    expect($content)
        ->toContain('First message')
        ->toContain('Second message');
});

test('SimpleLogJob includes timestamp in log entry', function (): void {
    $job = new SimpleLogJob('Timestamp test');
    $job->handle();

    $logPath = WP_CONTENT_DIR . '/simple-log.txt';
    $content = file_get_contents($logPath);

    // Check for date format YYYY-MM-DD
    expect($content)->toMatch('/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]/');
});

test('SimpleLogJob extends BaseJob', function (): void {
    $job = new SimpleLogJob('Test');

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('SimpleLogJob has unique ID', function (): void {
    $job1 = new SimpleLogJob('Test 1');
    $job2 = new SimpleLogJob('Test 2');

    expect($job1->getId())->not->toBe($job2->getId());
});
