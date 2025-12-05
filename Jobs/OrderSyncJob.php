<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Retries;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Example 6: Order synchronization with external delivery service (e-commerce).
 * Gets order statuses from API and updates local database.
 * Demonstrates work with external APIs and error handling.
 */
#[Schedule('15min')]
#[Queue('sync')]
#[Retries(3)]
#[Timeout(30)]
class OrderSyncJob extends BaseJob
{
    public function handle(): void
    {
        // Get orders pending synchronization
        $pendingOrders = $this->getPendingOrders();

        foreach ($pendingOrders as $orderId) {
            try {
                // Fetch status from delivery API
                $status = $this->fetchOrderStatusFromAPI($orderId);

                // Update status in WooCommerce
                $this->updateOrderStatus($orderId, $status);

                error_log("WP-Queue Demo: Order {$orderId} synced, status: {$status}");
            } catch (\Exception $e) {
                error_log("WP-Queue Demo: Failed to sync order {$orderId}: " . $e->getMessage());

                // On API error - retry the job
                if (str_contains($e->getMessage(), 'API unavailable')) {
                    throw $e; // Retry
                }

                // For other errors - skip the order
                continue;
            }
        }

        error_log('WP-Queue Demo: Order sync completed for ' . count($pendingOrders) . ' orders');
    }

    private function getPendingOrders(): array
    {
        // Simulate orders pending sync
        return [1001, 1002, 1003];
    }

    private function fetchOrderStatusFromAPI(int $orderId): string
    {
        // Simulate API request (in real world - wp_remote_get/post)
        $statuses = ['shipped', 'delivered', 'in_transit', 'error'];

        // Simulate random API error
        if (rand(1, 10) === 1) {
            throw new \RuntimeException('API unavailable');
        }

        return $statuses[array_rand($statuses)];
    }

    private function updateOrderStatus(int $orderId, string $status): void
    {
        // Simulate order status update in WooCommerce
        update_option("order_{$orderId}_status", $status);
    }
}
