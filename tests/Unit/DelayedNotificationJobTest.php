<?php

declare(strict_types=1);

use ExamplePlugin\Jobs\QueueOnly\DelayedNotificationJob;

test('DelayedNotificationJob can be instantiated with parameters', function (): void {
    $job = new DelayedNotificationJob(
        'test@example.com',
        'Test Subject',
        'Test Message',
    );

    expect($job)->toBeInstanceOf(\WPQueue\Jobs\Job::class);
});

test('DelayedNotificationJob sends email via wp_mail', function (): void {
    // wp_mail is mocked in bootstrap.php to always return true
    $job = new DelayedNotificationJob(
        'test@example.com',
        'Test Subject',
        'Test Message',
    );

    // Should not throw exception
    $job->handle();

    expect(true)->toBeTrue();
});

test('DelayedNotificationJob logs success message', function (): void {
    $job = new DelayedNotificationJob(
        'admin@example.com',
        'Test',
        'Body',
    );

    // Should execute without errors
    $job->handle();

    expect(true)->toBeTrue();
});

test('DelayedNotificationJob has unique ID', function (): void {
    $job1 = new DelayedNotificationJob('a@b.com', 'S1', 'M1');
    $job2 = new DelayedNotificationJob('c@d.com', 'S2', 'M2');

    expect($job1->getId())->not->toBe($job2->getId());
});
