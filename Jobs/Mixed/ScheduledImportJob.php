<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\Mixed;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Mixed Example 1: Scheduled import with queue processing.
 * Cron triggers the import, queue processes individual items.
 * Demonstrates cron + queue combination pattern.
 */
#[Schedule('30min')]
#[Queue('imports')]
#[Timeout(120)]
class ScheduledImportJob extends BaseJob
{
    private const OPTION_KEY = 'wp_queue_demo_scheduled_import';

    public function handle(): void
    {
        $items = $this->fetchItemsToImport();

        if (empty($items)) {
            error_log("WP-Queue Demo [Mixed]: No items to import");
            $this->unscheduleJob();
            return;
        }

        // Dispatch individual import jobs to queue
        foreach ($items as $item) {
            \WPQueue\WPQueue::dispatch(new ImportItemJob($item));
        }

        error_log("WP-Queue Demo [Mixed]: Dispatched " . count($items) . " import jobs to queue");

        // Unschedule after dispatching
        $this->unscheduleJob();
    }

    private function fetchItemsToImport(): array
    {
        // Simulate fetching items from external source
        return [
            ['id' => 1, 'name' => 'Product A', 'price' => 99.99],
            ['id' => 2, 'name' => 'Product B', 'price' => 149.50],
            ['id' => 3, 'name' => 'Product C', 'price' => 75.00],
        ];
    }

    private function unscheduleJob(): void
    {
        $hookName = 'wp_queue_job_' . static::class;
        $timestamp = wp_next_scheduled($hookName);

        if ($timestamp) {
            wp_unschedule_event($timestamp, $hookName);
            error_log("WP-Queue Demo [Mixed]: Scheduled import job unscheduled");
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
 * Queue job for importing individual item.
 */
#[Queue('imports')]
class ImportItemJob extends BaseJob
{
    public function __construct(private array $item)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        // Simulate import processing
        $logPath = WP_CONTENT_DIR . '/import-log.txt';
        $content = sprintf(
            "[%s] Imported: %s (ID: %d, Price: %.2f)\n",
            date('Y-m-d H:i:s'),
            $this->item['name'],
            $this->item['id'],
            $this->item['price']
        );
        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);

        error_log("WP-Queue Demo [Mixed]: Imported item {$this->item['name']}");
    }
}
