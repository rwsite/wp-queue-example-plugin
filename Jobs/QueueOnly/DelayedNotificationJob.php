<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs\QueueOnly;

use WPQueue\Attributes\Queue;
use WPQueue\Attributes\Retries;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Queue Example 2: Delayed notification with retry.
 * Demonstrates delayed dispatch and retry mechanism.
 * Job is dispatched with delay and retries on failure.
 */
#[Queue('notifications')]
#[Retries(3)]
class DelayedNotificationJob extends BaseJob
{
    public function __construct(
        private string $email,
        private string $subject,
        private string $message
    ) {
        parent::__construct();
    }

    public function handle(): void
    {
        $result = wp_mail($this->email, $this->subject, $this->message);

        if (!$result) {
            throw new \RuntimeException("Failed to send notification to {$this->email}");
        }

        error_log("WP-Queue Demo [Queue]: Notification sent to {$this->email}");
    }
}
