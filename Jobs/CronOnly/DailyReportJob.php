<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\CronOnly;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Cron Example 2: Daily report generation.
 * Runs once daily and auto-unschedules after completion.
 * Demonstrates scheduled reporting pattern.
 */
#[Schedule('daily')]
#[Queue('reports')]
#[Timeout(60)]
class DailyReportJob extends BaseJob
{
    private const OPTION_KEY = 'wp_queue_demo_daily_report_scheduled';

    public function handle(): void
    {
        $report = $this->generateReport();
        $this->saveReport($report);
        $this->sendReportEmail($report);

        error_log("WP-Queue Demo [Cron]: Daily report generated and sent");

        // Unschedule after completion
        $this->unscheduleJob();
    }

    private function generateReport(): array
    {
        return [
            'date' => date('Y-m-d'),
            'generated_at' => date('Y-m-d H:i:s'),
            'total_posts' => wp_count_posts()->publish ?? 0,
            'total_users' => count_users()['total_users'] ?? 0,
            'total_comments' => wp_count_comments()->approved ?? 0,
            'site_health' => 'good',
        ];
    }

    private function saveReport(array $report): void
    {
        $logPath = WP_CONTENT_DIR . '/daily-reports.log';
        $content = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
        file_put_contents($logPath, $content, FILE_APPEND | LOCK_EX);
    }

    private function sendReportEmail(array $report): void
    {
        $adminEmail = get_option('admin_email');
        $subject = 'Daily Site Report - ' . $report['date'];
        $body = "Daily Report\n\n" . json_encode($report, JSON_PRETTY_PRINT);

        wp_mail($adminEmail, $subject, $body);
    }

    private function unscheduleJob(): void
    {
        $hookName = 'wp_queue_job_' . static::class;
        $timestamp = wp_next_scheduled($hookName);

        if ($timestamp) {
            wp_unschedule_event($timestamp, $hookName);
            error_log("WP-Queue Demo [Cron]: Daily report job unscheduled");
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
