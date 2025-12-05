<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\CronOnly;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Cron Example 3: Hourly health check.
 * Monitors system health and auto-unschedules after completion.
 * Demonstrates monitoring pattern with cron.
 */
#[Schedule('hourly')]
#[Queue('monitoring')]
#[Timeout(30)]
class HourlyHealthCheckJob extends BaseJob
{
    private const OPTION_KEY = 'wp_queue_demo_health_check_scheduled';

    public function handle(): void
    {
        $healthStatus = $this->checkHealth();
        $this->logHealthStatus($healthStatus);

        if ($healthStatus['issues_found'] > 0) {
            $this->sendAlert($healthStatus);
        }

        error_log("WP-Queue Demo [Cron]: Health check completed - {$healthStatus['issues_found']} issues found");

        // Unschedule after completion
        $this->unscheduleJob();
    }

    private function checkHealth(): array
    {
        $issues = [];

        // Check disk space (simulated)
        $diskFree = disk_free_space(ABSPATH);
        $diskTotal = disk_total_space(ABSPATH);
        $diskUsagePercent = $diskTotal > 0 ? (1 - $diskFree / $diskTotal) * 100 : 0;

        if ($diskUsagePercent > 90) {
            $issues[] = 'Disk usage above 90%';
        }

        // Check memory (simulated)
        $memoryLimit = ini_get('memory_limit');
        $memoryUsage = memory_get_usage(true);

        // Check database connection
        global $wpdb;
        $dbConnected = $wpdb->check_connection(false);
        if (!$dbConnected) {
            $issues[] = 'Database connection failed';
        }

        return [
            'timestamp' => date('Y-m-d H:i:s'),
            'disk_usage_percent' => round($diskUsagePercent, 2),
            'memory_usage_mb' => round($memoryUsage / 1024 / 1024, 2),
            'memory_limit' => $memoryLimit,
            'db_connected' => $dbConnected,
            'issues' => $issues,
            'issues_found' => count($issues),
            'status' => empty($issues) ? 'healthy' : 'warning',
        ];
    }

    private function logHealthStatus(array $status): void
    {
        $logPath = WP_CONTENT_DIR . '/health-check.log';
        $content = json_encode($status, JSON_PRETTY_PRINT) . "\n\n";
        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);
    }

    private function sendAlert(array $status): void
    {
        $adminEmail = get_option('admin_email');
        $subject = 'Health Check Alert - Issues Found';
        $body = "Health Check Alert\n\n" . json_encode($status, JSON_PRETTY_PRINT);

        wp_mail($adminEmail, $subject, $body);
    }

    private function unscheduleJob(): void
    {
        $hookName = 'wp_queue_job_' . static::class;
        $timestamp = wp_next_scheduled($hookName);

        if ($timestamp) {
            wp_unschedule_event($timestamp, $hookName);
            error_log("WP-Queue Demo [Cron]: Health check job unscheduled");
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
