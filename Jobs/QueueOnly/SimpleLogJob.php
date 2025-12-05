<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\QueueOnly;

use WPQueue\Jobs\Job as BaseJob;

/**
 * Queue Example 1: Simple logging job.
 * Demonstrates basic queue job without scheduling.
 * Job is dispatched manually and processed once.
 */
class SimpleLogJob extends BaseJob
{
    public function __construct(private string $message)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $logPath = WP_CONTENT_DIR . '/simple-log.txt';
        $timestamp = date('Y-m-d H:i:s');

        $content = "[{$timestamp}] {$this->message}\n";
        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);

        error_log("WP-Queue Demo [Queue]: Simple log job completed - {$this->message}");
    }
}
