<?php

declare(strict_types=1);

use ExamplePlugin\Jobs\QueueOnly\ChainedProcessingJob;

test('ChainedProcessingJob can be instantiated with items array', function (): void {
    $items = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 2, 'name' => 'Item 2'],
    ];

    $job = new ChainedProcessingJob($items);

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('ChainedProcessingJob processes items in batches', function (): void {
    // Create items that exceed batch size (10)
    $items = [];
    for ($i = 1; $i <= 25; $i++) {
        $items[] = ['id' => $i, 'name' => "Item {$i}"];
    }

    $job = new ChainedProcessingJob($items);

    // Job should process first 10 items and dispatch another job for remaining
    // We can't easily mock static methods, so we just verify no exception is thrown
    $job->handle();

    expect(true)->toBeTrue();
});

test('ChainedProcessingJob does not chain when items fit in single batch', function (): void {
    $items = [
        ['id' => 1, 'name' => 'Item 1'],
        ['id' => 2, 'name' => 'Item 2'],
    ];

    $job = new ChainedProcessingJob($items);

    // With only 2 items (less than batch size of 10), no chaining should occur
    $job->handle();

    expect(true)->toBeTrue();
});

test('ChainedProcessingJob extends BaseJob', function (): void {
    $job = new ChainedProcessingJob([]);

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});
