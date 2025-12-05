<?php

declare(strict_types=1);

namespace ExamplePlugin\Jobs;

use WPQueue\Attributes\UniqueJob;
use WPQueue\Jobs\Job as BaseJob;

/**
 * Example 4: Job chain for user registration (blog).
 * Demonstrates unique jobs and chains.
 * Creates profile, sends welcome email, and adds to newsletter.
 */
class UserRegistrationChainJob extends BaseJob
{
    public function __construct(private array $userData)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        // 1. Create user
        $userId = wp_insert_user([
            'user_login' => $this->userData['login'],
            'user_email' => $this->userData['email'],
            'user_pass' => $this->userData['password'],
            'display_name' => $this->userData['name'],
            'role' => 'subscriber',
        ]);

        if (is_wp_error($userId)) {
            throw new \RuntimeException('Failed to create user: ' . $userId->get_error_message());
        }

        error_log("WP-Queue Demo: User {$userId} created");

        // 2. Send welcome email (in chain)
        \WPQueue\WPQueue::dispatch(new SendWelcomeEmailJob($this->userData['email'], $this->userData['name']));

        // 3. Add to newsletter (in chain)
        \WPQueue\WPQueue::dispatch(new SubscribeToNewsletterJob($this->userData['email']));

        error_log("WP-Queue Demo: User registration chain completed for {$this->userData['email']}");
    }
}

/**
 * Send welcome email (unique job).
 */
#[UniqueJob('send-welcome-email')]
class SendWelcomeEmailJob extends BaseJob
{
    public function __construct(private string $email, private string $name)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        wp_mail(
            $this->email,
            'Welcome!',
            "Hello, {$this->name}! Your account has been created."
        );
        error_log("WP-Queue Demo: Welcome email sent to {$this->email}");
    }
}

/**
 * Subscribe to newsletter (unique job).
 */
#[UniqueJob('subscribe-newsletter')]
class SubscribeToNewsletterJob extends BaseJob
{
    public function __construct(private string $email)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        // Simulate newsletter subscription (in real world - API call)
        update_option("newsletter_subscriber_{$this->email}", time());
        error_log("WP-Queue Demo: {$this->email} subscribed to newsletter");
    }
}
