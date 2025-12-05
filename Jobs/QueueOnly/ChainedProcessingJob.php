<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\QueueOnly;

use WPQueue\Attributes\Queue;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Queue Example 3: Chained processing.
 * Demonstrates job chaining - one job dispatches another.
 * No scheduling, pure queue-based workflow.
 */
#[Queue('processing')]
class ChainedProcessingJob extends BaseJob
{
    public function __construct(
        private array $items,
        private int $step = 1
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $processedCount = 0;
        $batchSize = 10;
        $batch = array_slice($this->items, 0, $batchSize);
        $remaining = array_slice($this->items, $batchSize);

        foreach ($batch as $item) {
            // Simulate processing
            error_log("WP-Queue Demo [Queue]: Processing item: " . json_encode($item));
            $processedCount++;
        }

        error_log("WP-Queue Demo [Queue]: Step {$this->step} completed - processed {$processedCount} items");

        // Chain next batch if items remain
        if (!empty($remaining)) {
            \WPQueue\WPQueue::dispatch(new self($remaining, $this->step + 1))
                ->delay(5); // 5 second delay between batches
        } else {
            error_log("WP-Queue Demo [Queue]: All items processed in {$this->step} steps");
        }
    }
}
