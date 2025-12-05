<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

uses()
    ->beforeEach(function (): void {
        \Brain\Monkey\setUp();
    })
    ->afterEach(function (): void {
        \Brain\Monkey\tearDown();
        // Cleanup test files
        $testFiles = [
            WP_CONTENT_DIR . '/simple-log.txt',
            WP_CONTENT_DIR . '/sales-report.log',
            WP_CONTENT_DIR . '/queue-activity.log',
            WP_CONTENT_DIR . '/daily-report.log',
            WP_CONTENT_DIR . '/health-check.log',
            WP_CONTENT_DIR . '/cleanup.log',
            WP_CONTENT_DIR . '/import.log',
            WP_CONTENT_DIR . '/sync.log',
            WP_CONTENT_DIR . '/batch-processor.log',
        ];
        foreach ($testFiles as $file) {
            if (file_exists($file)) {
                @unlink($file);
            }
        }
    })
    ->in('Unit', 'Feature');

/*
|--------------------------------------------------------------------------
| Helper Functions
|--------------------------------------------------------------------------
*/

/**
 * Mock WordPress option.
 */
function fakeWpOption(string $key, mixed $value): void
{
    \Brain\Monkey\Functions\expect('get_option')
        ->with($key, \Mockery::any())
        ->andReturn($value);
}

/**
 * Mock WordPress transient.
 */
function fakeWpTransient(string $key, mixed $value): void
{
    \Brain\Monkey\Functions\expect('get_transient')
        ->with($key)
        ->andReturn($value);
}

/**
 * Get test log file path.
 */
function getTestLogPath(string $name): string
{
    return WP_CONTENT_DIR . '/' . $name;
}

/**
 * Read test log file contents.
 */
function readTestLog(string $name): string
{
    $path = getTestLogPath($name);
    return file_exists($path) ? file_get_contents($path) : '';
}

/**
 * Assert log file contains string.
 */
function assertLogContains(string $logName, string $expected): void
{
    $content = readTestLog($logName);
    expect($content)->toContain($expected);
}

/**
 * Assert log file exists.
 */
function assertLogExists(string $logName): void
{
    $path = getTestLogPath($logName);
    expect(file_exists($path))->toBeTrue("Log file {$logName} should exist");
}

/**
 * Create a mock job for testing.
 */
function createMockJob(string $class, array $args = []): object
{
    return new $class(...$args);
}
