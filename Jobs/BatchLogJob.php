<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs;

use WPQueue\Jobs\Job as BaseJob;

/**
 * Example 1: Batch data processing.
 * Processes an array of messages and writes them to a log file.
 * Demonstrates processing of array data in a single job.
 */
class BatchLogJob extends BaseJob
{
    public function __construct(private array $messages)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $logPath = WP_CONTENT_DIR . '/batch-log.txt';
        $timestamp = date('Y-m-d H:i:s');

        $content = "=== Batch Log Entry at {$timestamp} ===\n";
        foreach ($this->messages as $message) {
            $content .= "[{$timestamp}] " . (string) $message . "\n";
        }
        $content .= "=== End Entry ===\n\n";

        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);
        error_log("WP-Queue Demo: Logged " . count($this->messages) . " messages to {$logPath}");
    }
}
