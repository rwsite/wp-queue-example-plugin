<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\Mixed;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Mixed Example 3: Scheduled batch processor with queue workers.
 * Cron initiates batch, queue processes chunks in parallel.
 * Demonstrates scalable batch processing pattern.
 */
#[Schedule('hourly')]
#[Queue('batch')]
#[Timeout(300)]
class ScheduledBatchProcessorJob extends BaseJob
{
    private const OPTION_KEY = 'wp_queue_demo_batch_processor';
    private const CHUNK_SIZE = 50;

    public function handle(): void
    {
        $allItems = $this->getAllItemsToProcess();

        if (empty($allItems)) {
            error_log("WP-Queue Demo [Mixed]: No items to process in batch");
            $this->unscheduleJob();
            return;
        }

        // Split into chunks and dispatch to queue
        $chunks = array_chunk($allItems, self::CHUNK_SIZE);
        $batchId = uniqid('batch_');

        foreach ($chunks as $index => $chunk) {
            \WPQueue\WPQueue::dispatch(new BatchChunkJob($batchId, $index + 1, $chunk))
                ->delay($index * 2); // Stagger chunks by 2 seconds
        }

        // Dispatch completion tracker
        \WPQueue\WPQueue::dispatch(new BatchCompletionJob($batchId, count($chunks)))
            ->delay(count($chunks) * 2 + 10);

        error_log("WP-Queue Demo [Mixed]: Batch {$batchId} started with " . count($chunks) . " chunks");

        // Unschedule after dispatching
        $this->unscheduleJob();
    }

    private function getAllItemsToProcess(): array
    {
        // Simulate getting items to process
        $items = [];
        $count = rand(100, 200);

        for ($i = 1; $i <= $count; $i++) {
            $items[] = [
                'id' => $i,
                'data' => "Item data {$i}",
                'priority' => rand(1, 5),
            ];
        }

        return $items;
    }

    private function unscheduleJob(): void
    {
        $hookName = 'wp_queue_job_' . static::class;
        $timestamp = wp_next_scheduled($hookName);

        if ($timestamp) {
            wp_unschedule_event($timestamp, $hookName);
            error_log("WP-Queue Demo [Mixed]: Batch processor job unscheduled");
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
 * Queue job for processing a chunk of items.
 */
#[Queue('batch')]
class BatchChunkJob extends BaseJob
{
    public function __construct(
        private string $batchId,
        private int $chunkNumber,
        private array $items
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $processed = 0;

        foreach ($this->items as $item) {
            // Simulate processing
            usleep(10000); // 10ms per item
            $processed++;
        }

        // Track progress
        $progressKey = "batch_progress_{$this->batchId}";
        $progress = get_option($progressKey, []);
        $progress[$this->chunkNumber] = [
            'processed' => $processed,
            'completed_at' => date('Y-m-d H:i:s'),
        ];
        update_option($progressKey, $progress);

        error_log("WP-Queue Demo [Mixed]: Batch {$this->batchId} chunk {$this->chunkNumber} completed - {$processed} items");
    }
}

/**
 * Queue job for tracking batch completion.
 */
#[Queue('batch')]
class BatchCompletionJob extends BaseJob
{
    public function __construct(
        private string $batchId,
        private int $totalChunks
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $progressKey = "batch_progress_{$this->batchId}";
        $progress = get_option($progressKey, []);

        $completedChunks = count($progress);
        $totalProcessed = array_sum(array_column($progress, 'processed'));

        $logPath = WP_CONTENT_DIR . '/batch-completion.log';
        $content = sprintf(
            "[%s] Batch %s completed: %d/%d chunks, %d items processed\n",
            date('Y-m-d H:i:s'),
            $this->batchId,
            $completedChunks,
            $this->totalChunks,
            $totalProcessed
        );
        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);

        // Cleanup progress tracking
        delete_option($progressKey);

        error_log("WP-Queue Demo [Mixed]: Batch {$this->batchId} fully completed - {$totalProcessed} items total");
    }
}
