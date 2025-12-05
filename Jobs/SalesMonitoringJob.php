<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Example 8: Sales monitoring in e-commerce.
 * Analyzes sales for the last hour and sends alerts if needed.
 * Demonstrates logging and monitoring via events.
 */
#[Schedule('hourly')]
#[Queue('reports')]
#[Timeout(30)]
class SalesMonitoringJob extends BaseJob
{
    public function handle(): void
    {
        $salesData = $this->getRecentSales();

        // Analyze sales
        $totalRevenue = array_sum(array_column($salesData, 'amount'));
        $totalOrders = count($salesData);
        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        $report = [
            'period' => 'last_hour',
            'timestamp' => date('Y-m-d H:i:s'),
            'total_orders' => $totalOrders,
            'total_revenue' => $totalRevenue,
            'avg_order_value' => round($avgOrderValue, 2),
            'top_products' => $this->getTopProducts($salesData),
        ];

        // Save report to log file
        $this->logReport($report);

        // If sales are low - send alert (disabled in demo to prevent job chaining)
        // In production, uncomment to enable alerts:
        // if ($totalOrders < 5) {
        //     \WPQueue\WPQueue::dispatch(new SalesAlertJob('Low sales alert', $report));
        // }

        error_log('WP-Queue Demo: Sales monitoring completed');
    }

    private function getRecentSales(): array
    {
        // Simulate sales data for last hour
        return [
            ['order_id' => 1, 'amount' => 99.99, 'products' => ['Product A']],
            ['order_id' => 2, 'amount' => 149.50, 'products' => ['Product B', 'Product C']],
            ['order_id' => 3, 'amount' => 75.00, 'products' => ['Product A']],
        ];
    }

    private function getTopProducts(array $salesData): array
    {
        $products = [];
        foreach ($salesData as $sale) {
            foreach ($sale['products'] as $product) {
                $products[$product] = ($products[$product] ?? 0) + 1;
            }
        }
        arsort($products);
        return array_slice($products, 0, 3, true);
    }

    private function logReport(array $report): void
    {
        $logPath = WP_CONTENT_DIR . '/sales-report.log';
        $content = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);
    }
}

/**
 * Send alert about low sales.
 */
class SalesAlertJob extends BaseJob
{
    public function __construct(private string $subject, private array $report)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $adminEmail = get_option('admin_email');
        $body = "Sales Alert!\n\n" . json_encode($this->report, JSON_PRETTY_PRINT);

        wp_mail($adminEmail, $this->subject, $body);
        error_log("WP-Queue Demo: Sales alert sent to {$adminEmail}");
    }
}

// Event listeners for monitoring
add_action('wp_queue_job_processed', static function ($event): void {
    $logPath = WP_CONTENT_DIR . '/queue-activity.log';
    $entry = sprintf(
        "[%s] Job processed: %s (Queue: %s)\n",
        date('Y-m-d H:i:s'),
        get_class($event->job),
        $event->queue
    );
    file_put_contents($logPath, $entry, FILE_APPEND | LOCK_EX);
});

add_action('wp_queue_job_failed', static function ($event): void {
    $adminEmail = get_option('admin_email');
    wp_mail(
        $adminEmail,
        'WP-Queue Job Failed',
        "Job failed: " . get_class($event->job) . "\nQueue: {$event->queue}\nError: {$event->exception->getMessage()}"
    );
    error_log('WP-Queue Demo: Job failure alert sent');
});
