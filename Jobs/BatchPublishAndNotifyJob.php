<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Retries;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Example 3: Complex batch processing by cron.
 * Publishes multiple posts, sends emails, and creates a report in log file.
 * Emails are sent with retry if address doesn't exist.
 */
#[Schedule('daily')]
#[Queue('publications')]
#[Retries(3)]
#[Timeout(120)]
class BatchPublishAndNotifyJob extends BaseJob
{
    public function __construct(private array $posts = [], private array $emails = [])
    {
        parent::__construct();
    }

    public function handle(): void
    {
        // Generate test data if not provided (for cron execution)
        $posts = $this->posts ?: [
            [
                'title' => 'Scheduled Post 1',
                'content' => 'This post was published automatically by WP-Queue cron job.',
            ],
            [
                'title' => 'Scheduled Post 2',
                'content' => 'Another post published by the daily cron job.',
            ],
        ];

        $emails = $this->emails ?: ['admin@example.com'];

        $report = [];
        $report['timestamp'] = date('Y-m-d H:i:s');
        $report['posts_published'] = 0;
        $report['emails_sent'] = 0;
        $report['emails_failed'] = 0;
        $report['errors'] = [];

        // 1. Publish posts
        foreach ($posts as $postData) {
            $postId = wp_insert_post([
                'post_title' => $postData['title'] ?? 'Untitled Post',
                'post_content' => $postData['content'] ?? 'No content',
                'post_status' => 'publish',
                'post_type' => 'post',
            ]);

            if (! is_wp_error($postId)) {
                $report['posts_published']++;
                error_log("WP-Queue Demo: Published post ID {$postId}: {$postData['title']}");
            } else {
                $report['errors'][] = "Failed to publish post: " . $postId->get_error_message();
            }
        }

        // 2. Send emails with retry for non-existing addresses
        foreach ($emails as $email) {
            $subject = 'New posts published';
            $body = "We published {$report['posts_published']} new posts automatically. Check them out!";

            if (wp_mail($email, $subject, $body)) {
                $report['emails_sent']++;
            } else {
                $report['emails_failed']++;
                $report['errors'][] = "Failed to send email to: {$email}";
                // For retry, throw exception if email not sent
                throw new \RuntimeException("Email delivery failed for: {$email}");
            }
        }

        // 3. Write report to log file
        $logPath = WP_CONTENT_DIR . '/batch-report.log';
        $reportContent = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";
        file_put_contents($logPath, $reportContent, FILE_APPEND | LOCK_EX);

        error_log("WP-Queue Demo: Batch processing complete. Report saved to {$logPath}");
    }
}
