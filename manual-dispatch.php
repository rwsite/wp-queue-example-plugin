<?php

declare(strict_types=1);

/**
 * Manual dispatch examples for real-world tasks in blogs and e-commerce.
 *
 * Triggered in admin area via URL:
 *  - ?example_job=log_batch      — Example 1: Write array of messages to log
 *  - ?example_job=email_batch    — Example 2: Send emails (test - use real emails)
 *  - ?example_job=publish_batch  — Example 3: Publish posts and send emails (test)
 *  - ?example_job=user_register  — Example 4: User registration chain
 *  - ?example_job=inventory_check — Example 5: Manual inventory check
 *  - ?example_job=order_sync     — Example 6: Manual order synchronization
 *  - ?example_job=product_import — Example 7: Import products from CSV
 *  - ?example_job=sales_report   — Example 8: Generate sales report
 */
if (! is_admin()) {
    return;
}

add_action('admin_init', static function (): void {
    if (! isset($_GET['example_job'])) {
        return;
    }

    // Load job classes
    $jobFiles = [
        'BatchLogJob',
        'BatchEmailJob',
        'BatchPublishAndNotifyJob',
        'UserRegistrationJobs',
        'InventoryJobs',
        'OrderSyncJob',
        'ProductImportJob',
        'SalesMonitoringJob',
    ];

    foreach ($jobFiles as $file) {
        $path = WP_QUEUE_DEMO_PATH.'Jobs/'.$file.'.php';
        if (file_exists($path)) {
            require_once $path;
        }
    }

    $action = sanitize_key((string) $_GET['example_job']);
    $message = null;

    switch ($action) {
        case 'log_batch':
            // Example 1: Batch data processing - write array of messages to log
            $messages = [
                'First test log',
                'Second test log with data: '.date('Y-m-d H:i:s'),
                'Third log with calculation: 2 + 2 = '.(2 + 2),
            ];
            \WPQueue\WPQueue::dispatch(new ExamplePlugin\Jobs\BatchLogJob($messages));
            $message = 'Batch log job dispatched with '.count($messages).' messages.';

            break;

        case 'email_batch':
            // Example 2: Send multiple emails (test - use real emails)
            $emails = ['test@example.com', 'another@example.com'];
            $subject = 'WP-Queue Batch Email Test';
            $body = 'This is a test email from WP-Queue batch processing.';
            \WPQueue\WPQueue::dispatch(new ExamplePlugin\Jobs\BatchEmailJob($emails, $subject, $body));
            $message = 'Batch email job dispatched to '.count($emails).' recipients.';

            break;

        case 'publish_batch':
            // Example 3: Publish posts and send emails (test)
            $posts = [
                [
                    'title' => 'First published post',
                    'content' => 'This is the content of the first post published through WP-Queue.',
                ],
                [
                    'title' => 'Second published post',
                    'content' => 'This is the content of the second post published through WP-Queue.',
                ],
            ];
            $emails = ['test@example.com'];
            \WPQueue\WPQueue::dispatch(new ExamplePlugin\Jobs\BatchPublishAndNotifyJob($posts, $emails));
            $message = 'Batch publish and notify job dispatched ('.count($posts).' posts, '.count($emails).' emails).';

            break;

        case 'user_register':
            // Example 4: User registration chain
            $userData = [
                'login' => 'testuser_'.time(),
                'email' => 'testuser_'.time().'@example.com',
                'password' => 'password123',
                'name' => 'Test User',
            ];
            \WPQueue\WPQueue::dispatch(new ExamplePlugin\Jobs\UserRegistrationChainJob($userData));
            $message = 'User registration chain dispatched for '.$userData['email'].'.';

            break;

        case 'inventory_check':
            // Example 5: Manual inventory check (usually by cron, but can be triggered manually)
            \WPQueue\WPQueue::dispatch(new ExamplePlugin\Jobs\InventoryMonitoringJob());
            $message = 'Inventory monitoring job dispatched.';

            break;

        case 'order_sync':
            // Example 6: Manual order synchronization with external API
            \WPQueue\WPQueue::dispatch(new ExamplePlugin\Jobs\OrderSyncJob());
            $message = 'Order sync job dispatched.';

            break;

        case 'product_import':
            // Example 7: Import products from CSV (real file needed)
            $csvPath = WP_CONTENT_DIR.'/products.csv'; // Create file with columns: name,description,price,stock
            if (file_exists($csvPath)) {
                \WPQueue\WPQueue::dispatch(new ExamplePlugin\Jobs\ProductImportJob($csvPath));
                $message = 'Product import job dispatched from '.basename($csvPath).'.';
            } else {
                $message = 'CSV file not found at '.$csvPath.'. Create it with columns: name,description,price,stock';
            }

            break;

        case 'sales_report':
            // Example 8: Generate sales report (usually by cron, but can be triggered manually)
            \WPQueue\WPQueue::dispatch(new ExamplePlugin\Jobs\SalesMonitoringJob());
            $message = 'Sales monitoring job dispatched.';

            break;
    }

    if ($message === null) {
        return;
    }

    add_action('admin_notices', static function () use ($message): void {
        echo '<div class="notice notice-success is-dismissible"><p>'.esc_html($message).'</p></div>';
    });
});
