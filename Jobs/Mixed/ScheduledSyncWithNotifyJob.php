<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\Mixed;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Retries;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Mixed Example 2: Scheduled sync with notification queue.
 * Cron triggers sync, queue handles notifications.
 * Demonstrates separation of concerns pattern.
 */
#[Schedule('15min')]
#[Queue('sync')]
#[Retries(3)]
#[Timeout(60)]
class ScheduledSyncWithNotifyJob extends BaseJob
{
    private const OPTION_KEY = 'wp_queue_demo_sync_notify';

    public function handle(): void
    {
        $syncResult = $this->performSync();

        // Dispatch notification jobs based on sync results
        if ($syncResult['updated'] > 0) {
            \WPQueue\WPQueue::dispatch(new SyncNotificationJob(
                'sync_completed',
                "Sync completed: {$syncResult['updated']} items updated"
            ));
        }

        if ($syncResult['errors'] > 0) {
            \WPQueue\WPQueue::dispatch(new SyncNotificationJob(
                'sync_errors',
                "Sync had errors: {$syncResult['errors']} items failed"
            ));
        }

        error_log("WP-Queue Demo [Mixed]: Sync completed - {$syncResult['updated']} updated, {$syncResult['errors']} errors");

        // Unschedule after completion
        $this->unscheduleJob();
    }

    private function performSync(): array
    {
        // Simulate sync operation
        $updated = rand(5, 20);
        $errors = rand(0, 3);

        $logPath = WP_CONTENT_DIR . '/sync-log.txt';
        $content = sprintf(
            "[%s] Sync: %d updated, %d errors\n",
            date('Y-m-d H:i:s'),
            $updated,
            $errors
        );
        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);

        return [
            'updated' => $updated,
            'errors' => $errors,
            'timestamp' => date('Y-m-d H:i:s'),
        ];
    }

    private function unscheduleJob(): void
    {
        $hookName = 'wp_queue_job_' . static::class;
        $timestamp = wp_next_scheduled($hookName);

        if ($timestamp) {
            wp_unschedule_event($timestamp, $hookName);
            error_log("WP-Queue Demo [Mixed]: Sync job unscheduled");
        }

        delete_option(self::OPTION_KEY);
    }

    public static function isScheduled(): bool
    {
        return (bool) get_option(self::OPTION_KEY, false);
    }

    public static function markScheduled(): void
    {
        update_option(self::OPTION_KEY, time());
    }
}

/**
 * Queue job for sending sync notifications.
 */
#[Queue('notifications')]
#[Retries(2)]
class SyncNotificationJob extends BaseJob
{
    public function __construct(
        private string $type,
        private string $message
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $adminEmail = get_option('admin_email');
        $subject = match ($this->type) {
            'sync_completed' => 'Sync Completed Successfully',
            'sync_errors' => 'Sync Completed with Errors',
            default => 'Sync Notification',
        };

        wp_mail($adminEmail, $subject, $this->message);

        error_log("WP-Queue Demo [Mixed]: Notification sent - {$this->type}");
    }
}
