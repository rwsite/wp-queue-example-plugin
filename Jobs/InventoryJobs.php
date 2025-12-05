<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Example 5: Inventory monitoring in e-commerce.
 * Checks stock levels every 2 hours and automatically reorders items.
 * Demonstrates custom intervals and queue pause.
 */
#[Schedule('2hourly')]
#[Queue('inventory')]
#[Timeout(60)]
class InventoryMonitoringJob extends BaseJob
{
    public function handle(): void
    {
        // Simulate inventory check (in real world - database query)
        $lowStockProducts = $this->getLowStockProducts();

        if (empty($lowStockProducts)) {
            error_log('WP-Queue Demo: Inventory check - all products in stock');
            return;
        }

        // Automatically reorder products from supplier
        foreach ($lowStockProducts as $product) {
            \WPQueue\WPQueue::dispatch(new AutoReorderJob($product));
        }

        // If supplier is offline (e.g., nighttime), pause the queue
        if ($this->isSupplierOffline()) {
            \WPQueue\WPQueue::pause('inventory');
            error_log('WP-Queue Demo: Inventory queue paused - supplier offline');
        }

        error_log('WP-Queue Demo: Inventory check completed, ' . count($lowStockProducts) . ' products reordered');
    }

    private function getLowStockProducts(): array
    {
        // Simulate products with low stock
        return [
            ['id' => 1, 'name' => 'Product A', 'stock' => 5],
            ['id' => 2, 'name' => 'Product B', 'stock' => 3],
        ];
    }

    private function isSupplierOffline(): bool
    {
        // Simulate: supplier offline from 22:00 to 6:00
        $hour = (int) date('H');
        return $hour >= 22 || $hour <= 6;
    }
}

/**
 * Automatically reorder product from supplier.
 */
class AutoReorderJob extends BaseJob
{
    public function __construct(private array $product)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        // Simulate reordering (in real world - supplier API call)
        error_log("WP-Queue Demo: Auto-reordered {$this->product['name']} (ID: {$this->product['id']})");

        // Simulate updating local inventory
        update_option("product_{$this->product['id']}_stock", 100);
    }
}
