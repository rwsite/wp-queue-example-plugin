<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs;

use WPQueue\Jobs\Job as BaseJob;

/**
 * Example 7: Importing large product catalog from CSV (e-commerce).
 * Processes file in chunks to avoid overloading the database.
 * Demonstrates pagination of large datasets.
 */
class ProductImportJob extends BaseJob
{
    private int $page;
    private int $perPage = 50; // Process 50 products per run

    public function __construct(private string $csvPath, $page = 1)
    {
        $this->page = $page;
        parent::__construct();
    }

    public function handle(): void
    {
        if (! file_exists($this->csvPath)) {
            throw new \RuntimeException("CSV file not found: {$this->csvPath}");
        }

        $lines = file($this->csvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $totalLines = count($lines) - 1; // Minus header

        $start = ($this->page - 1) * $this->perPage + 1; // +1 for header
        $end = min($start + $this->perPage, $totalLines + 1);

        $imported = 0;
        for ($i = $start; $i < $end; $i++) {
            if (! isset($lines[$i])) continue;

            $data = str_getcsv($lines[$i]);
            $this->importProduct($data);
            $imported++;
        }

        error_log("WP-Queue Demo: Imported page {$this->page}: {$imported} products");

        // If there's more data - dispatch next page with delay
        if ($end < $totalLines + 1) {
            \WPQueue\WPQueue::dispatch(new self($this->csvPath, $this->page + 1))
                ->delay(10); // 10 second delay between pages
        } else {
            error_log('WP-Queue Demo: Product import completed');
        }
    }

    private function importProduct(array $data): void
    {
        // Simulate creating WooCommerce product
        $productId = wp_insert_post([
            'post_title' => $data[0] ?? 'Unknown Product',
            'post_content' => $data[1] ?? '',
            'post_type' => 'product',
            'post_status' => 'publish',
        ]);

        if ($productId) {
            update_post_meta($productId, '_price', $data[2] ?? 0);
            update_post_meta($productId, '_stock', $data[3] ?? 0);
        }
    }
}
