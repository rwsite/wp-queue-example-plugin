<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\CronOnly;

use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Cron Example 1: Scheduled cleanup.
 * Runs once and removes itself from cron after completion.
 * Demonstrates one-time scheduled task pattern.
 */
#[Schedule('5min')]
#[Timeout(30)]
class ScheduledCleanupJob extends BaseJob
{
    private const OPTION_KEY = 'wp_queue_demo_cleanup_scheduled';

    public function handle(): void
    {
        $timestamp = date('Y-m-d H:i:s');

        // Simulate cleanup work
        $cleanedItems = $this->performCleanup();

        error_log("WP-Queue Demo [Cron]: Cleanup completed at {$timestamp} - removed {$cleanedItems} items");

        // Mark as completed and unschedule
        $this->unscheduleJob();
    }

    private function performCleanup(): int
    {
        // Simulate cleanup of temporary files/data
        $items = rand(5, 20);

        // Log cleanup details
        $logPath = WP_CONTENT_DIR . '/cleanup-log.txt';
        $content = sprintf(
            "[%s] Cleanup job executed - %d items removed\n",
            date('Y-m-d H:i:s'),
            $items
        );
        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);

        return $items;
    }

    /**
     * Unschedule this job from WP-Cron after execution.
     */
    private function unscheduleJob(): void
    {
        $hookName = 'wp_queue_job_' . static::class;
        $timestamp = wp_next_scheduled($hookName);

        if ($timestamp) {
            wp_unschedule_event($timestamp, $hookName);
            error_log("WP-Queue Demo [Cron]: Job unscheduled - {$hookName}");
        }

        // Clear the scheduled flag
        delete_option(self::OPTION_KEY);
    }

    /**
     * Check if job is currently scheduled.
     */
    public static function isScheduled(): bool
    {
        return (bool) get_option(self::OPTION_KEY, false);
    }

    /**
     * Mark job as scheduled.
     */
    public static function markScheduled(): void
    {
        update_option(self::OPTION_KEY, time());
    }
}
