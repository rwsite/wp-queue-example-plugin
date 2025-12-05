<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Retries;
use WPQueue\Attributes\Schedule;
use WPQueue\Attributes\Timeout;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Example 2: Batch processing by cron with retry.
 * Sends multiple emails on schedule.
 * Uses attributes to configure schedule, queue, retries, and timeout.
 */
#[Schedule('10min')]
#[Queue('emails')]
#[Retries(5)]
#[Timeout(60)]
class BatchEmailJob extends BaseJob
{
    public function __construct(private array $emails = [], private string $subject = '', private string $body = '')
    {
        parent::__construct();
    }

    public function handle(): void
    {
        // Generate test data if not provided (for cron execution)
        $adminEmail = (string) get_option('admin_email');
        $defaultEmails = $adminEmail !== '' ? [$adminEmail, 'user@example.com'] : ['admin@example.com', 'user@example.com'];
        $emails = $this->emails ?: $defaultEmails;

        $defaultSubject = $adminEmail !== ''
            ? sprintf('WP-Queue Scheduled Email Test (admin: %s)', $adminEmail)
            : 'WP-Queue Scheduled Email Test';

        $defaultBody = $adminEmail !== ''
            ? sprintf('This is a scheduled email sent automatically by WP-Queue every 10 minutes to admin %s.', $adminEmail)
            : 'This is a scheduled email sent automatically by WP-Queue every 10 minutes.';

        $subject = $this->subject ?: $defaultSubject;
        $body = $this->body ?: $defaultBody;

        $sent = 0;
        $failed = 0;
        $errors = [];

        foreach ($emails as $email) {
            if (wp_mail($email, $subject, $body)) {
                $sent++;
            } else {
                $failed++;
                $errors[] = $email;
            }
        }

        $log = sprintf(
            "WP-Queue Demo: Sent %d emails, failed %d. Total: %d emails. Errors: %s",
            $sent,
            $failed,
            count($emails),
            implode(', ', $errors)
        );

        error_log($log);

        // If there are errors, throw exception for retry
        if ($failed > 0) {
            throw new \RuntimeException("Failed to send {$failed} emails: " . implode(', ', $errors));
        }
    }
}
