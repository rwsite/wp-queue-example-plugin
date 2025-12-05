<?php

declare(strict_types=1);

/**
 * Feature tests for mixed jobs (Cron + Queue).
 * Tests jobs that are scheduled via cron and dispatch queue jobs.
 */

use ExamplePlugin\Jobs\Mixed\ScheduledBatchProcessorJob;
use ExamplePlugin\Jobs\Mixed\ScheduledImportJob;
use ExamplePlugin\Jobs\Mixed\ScheduledSyncWithNotifyJob;

test('ScheduledImportJob can be instantiated', function (): void {
    $job = new ScheduledImportJob();

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('ScheduledSyncWithNotifyJob can be instantiated', function (): void {
    $job = new ScheduledSyncWithNotifyJob();

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('ScheduledBatchProcessorJob can be instantiated', function (): void {
    $job = new ScheduledBatchProcessorJob();

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('ScheduledImportJob has Schedule attribute', function (): void {
    $reflection = new ReflectionClass(ScheduledImportJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Schedule::class);

    expect($attributes)->not->toBeEmpty();
});

test('ScheduledSyncWithNotifyJob has Schedule attribute', function (): void {
    $reflection = new ReflectionClass(ScheduledSyncWithNotifyJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Schedule::class);

    expect($attributes)->not->toBeEmpty();
});

test('ScheduledBatchProcessorJob has Schedule attribute', function (): void {
    $reflection = new ReflectionClass(ScheduledBatchProcessorJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Schedule::class);

    expect($attributes)->not->toBeEmpty();
});

test('mixed jobs have Queue attribute', function (): void {
    $classes = [
        ScheduledImportJob::class,
        ScheduledSyncWithNotifyJob::class,
        ScheduledBatchProcessorJob::class,
    ];

    foreach ($classes as $class) {
        $reflection = new ReflectionClass($class);
        $attributes = $reflection->getAttributes(\WPQueue\Attributes\Queue::class);

        expect($attributes)->not->toBeEmpty("Class {$class} should have Queue attribute");
    }
});

test('mixed jobs have unique IDs', function (): void {
    $job1 = new ScheduledImportJob();
    $job2 = new ScheduledSyncWithNotifyJob();
    $job3 = new ScheduledBatchProcessorJob();

    $ids = [$job1->getId(), $job2->getId(), $job3->getId()];

    expect(count(array_unique($ids)))->toBe(3);
});
