<?php

declare(strict_types=1);

use ExamplePlugin\Jobs\SalesMonitoringJob;

beforeEach(function (): void {
    $logPath = WP_CONTENT_DIR . '/sales-report.log';
    if (file_exists($logPath)) {
        unlink($logPath);
    }
});

test('SalesMonitoringJob creates sales report log', function (): void {
    $job = new SalesMonitoringJob();
    $job->handle();

    $logPath = WP_CONTENT_DIR . '/sales-report.log';
    expect(file_exists($logPath))->toBeTrue();
});

test('SalesMonitoringJob report contains required fields', function (): void {
    $logPath = WP_CONTENT_DIR . '/sales-report.log';
    if (file_exists($logPath)) {
        unlink($logPath);
    }

    $job = new SalesMonitoringJob();
    $job->handle();

    $content = file_get_contents($logPath);
    $report = json_decode($content, true);

    expect($report)
        ->toHaveKey('period')
        ->toHaveKey('timestamp')
        ->toHaveKey('total_orders')
        ->toHaveKey('total_revenue')
        ->toHaveKey('avg_order_value')
        ->toHaveKey('top_products');
});

test('SalesMonitoringJob calculates correct totals', function (): void {
    $logPath = WP_CONTENT_DIR . '/sales-report.log';
    if (file_exists($logPath)) {
        unlink($logPath);
    }

    $job = new SalesMonitoringJob();
    $job->handle();

    $content = file_get_contents($logPath);
    $report = json_decode($content, true);

    // Based on mock data: 99.99 + 149.50 + 75.00 = 324.49
    expect($report['total_orders'])->toBe(3);
    expect($report['total_revenue'])->toBe(324.49);
});

test('SalesMonitoringJob has Schedule attribute', function (): void {
    $reflection = new ReflectionClass(SalesMonitoringJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Schedule::class);

    expect($attributes)->not->toBeEmpty();

    $attribute = $attributes[0]->newInstance();
    expect($attribute->interval)->toBe('hourly');
});

test('SalesMonitoringJob has Queue attribute', function (): void {
    $reflection = new ReflectionClass(SalesMonitoringJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Queue::class);

    expect($attributes)->not->toBeEmpty();
});

test('SalesMonitoringJob has Timeout attribute', function (): void {
    $reflection = new ReflectionClass(SalesMonitoringJob::class);
    $attributes = $reflection->getAttributes(\WPQueue\Attributes\Timeout::class);

    expect($attributes)->not->toBeEmpty();
});
