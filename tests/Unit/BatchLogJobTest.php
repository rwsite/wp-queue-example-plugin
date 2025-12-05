<?php

declare(strict_types=1);

use ExamplePlugin\Jobs\BatchLogJob;

beforeEach(function (): void {
    $logPath = WP_CONTENT_DIR . '/batch-log.txt';
    if (file_exists($logPath)) {
        unlink($logPath);
    }
});

test('BatchLogJob can be instantiated with messages array', function (): void {
    $messages = ['Message 1', 'Message 2'];
    $job = new BatchLogJob($messages);

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('BatchLogJob writes all messages to log file', function (): void {
    $messages = [
        'First batch message',
        'Second batch message',
        'Third batch message',
    ];

    $job = new BatchLogJob($messages);
    $job->handle();

    $logPath = WP_CONTENT_DIR . '/batch-log.txt';
    expect(file_exists($logPath))->toBeTrue();

    $content = file_get_contents($logPath);
    foreach ($messages as $message) {
        expect($content)->toContain($message);
    }
});

test('BatchLogJob handles empty messages array', function (): void {
    $job = new BatchLogJob([]);
    $job->handle();

    // Should not throw exception
    expect(true)->toBeTrue();
});

test('BatchLogJob extends BaseJob', function (): void {
    $job = new BatchLogJob([]);

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});
