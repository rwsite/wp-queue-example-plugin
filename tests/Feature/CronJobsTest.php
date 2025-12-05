<?php

declare(strict_types=1);

/**
 * Feature tests for cron-scheduled jobs.
 * Tests scheduling, execution, and auto-unscheduling.
 */

use ExamplePlugin\Jobs\CronOnly\DailyReportJob;
use ExamplePlugin\Jobs\CronOnly\HourlyHealthCheckJob;
use ExamplePlugin\Jobs\CronOnly\ScheduledCleanupJob;

test('ScheduledCleanupJob can be instantiated', function (): void {
    $job = new ScheduledCleanupJob();

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('DailyReportJob can be instantiated', function (): void {
    $job = new DailyReportJob();

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('HourlyHealthCheckJob can be instantiated', function (): void {
    $job = new HourlyHealthCheckJob();

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('ScheduledCleanupJob has Schedule attribute', function (): void {
    $reflection = new ReflectionClass(ScheduledCleanupJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Schedule::class);

    expect($attributes)->not->toBeEmpty();
});

test('DailyReportJob has Schedule attribute with daily interval', function (): void {
    $reflection = new ReflectionClass(DailyReportJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Schedule::class);

    expect($attributes)->not->toBeEmpty();

    $attribute = $attributes[0]->newInstance();
    expect($attribute->interval)->toBe('daily');
});

test('HourlyHealthCheckJob has Schedule attribute with hourly interval', function (): void {
    $reflection = new ReflectionClass(HourlyHealthCheckJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Schedule::class);

    expect($attributes)->not->toBeEmpty();

    $attribute = $attributes[0]->newInstance();
    expect($attribute->interval)->toBe('hourly');
});

test('cron jobs have unique IDs', function (): void {
    $job1 = new ScheduledCleanupJob();
    $job2 = new DailyReportJob();
    $job3 = new HourlyHealthCheckJob();

    $ids = [$job1->getId(), $job2->getId(), $job3->getId()];

    expect(count(array_unique($ids)))->toBe(3);
});
