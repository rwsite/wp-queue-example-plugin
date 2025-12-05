<?php

/**
 * Plugin Name: WP-Queue Demo Examples
 * Plugin URI: https://github.com/rwsite/wp-queue
 * Description: Interactive demo plugin showcasing WP-Queue capabilities with real-world examples for blogs and e-commerce.
 * Version: 1.0.0
 * Author: Cascade (AI)
 * Author URI: https://rwsite.ru
 * License: GPL-2.0-or-later
 * Requires at least: 6.0
 * Tested up to: 6.9
 * Requires PHP: 8.3
 * Text Domain: wp-queue-demo
 */
if (! defined('ABSPATH')) {
    exit;
}

// Prevent multiple plugin loads
if (defined('WP_QUEUE_DEMO_VERSION')) {
    _doing_it_wrong(__FUNCTION__, 'WP-Queue Demo: Multiple copies detected. Please deactivate duplicates.', '1.0.0');

    return;
}

define('WP_QUEUE_DEMO_VERSION', '1.1.0');
define('WP_QUEUE_DEMO_FILE', __FILE__);
define('WP_QUEUE_DEMO_PATH', plugin_dir_path(__FILE__));
define('WP_QUEUE_DEMO_URL', plugin_dir_url(__FILE__));

// Check if WP-Queue is active
function wp_queue_demo_is_wp_queue_active(): bool
{
    // Check if the main WP-Queue plugin file exists and is active
    $wp_queue_plugin = 'wp-queue/wp-queue.php';

    if (! function_exists('is_plugin_active')) {
        include_once ABSPATH.'wp-admin/includes/plugin.php';
    }

    return is_plugin_active($wp_queue_plugin);
}

// Load text domain for translations
function wp_queue_demo_load_textdomain(): void
{
    load_plugin_textdomain(
        'wp-queue-demo',
        false,
        dirname(plugin_basename(__FILE__)).'/languages',
    );
}
add_action('plugins_loaded', 'wp_queue_demo_load_textdomain');

// Initialize the demo plugin
function wp_queue_demo_init(): void
{
    // Check WP-Queue dependency
    if (! wp_queue_demo_is_wp_queue_active()) {
        add_action('admin_notices', 'wp_queue_demo_dependency_notice');

        return;
    }

    // WP-Queue is active, load our demo functionality
    wp_queue_demo_load_demo();
}

function wp_queue_demo_dependency_notice(): void
{
    $wp_queue_url = admin_url('plugins.php?s=wp-queue');
    ?>
    <div class="notice notice-error">
        <p>
            <strong>WP-Queue Demo:</strong>
            This demo plugin requires <strong>WP-Queue</strong> to be installed and activated.
            <a href="<?php echo esc_url($wp_queue_url); ?>" class="button button-primary">Find WP-Queue Plugin</a>
        </p>
        <p>
            <em>WP-Queue Demo showcases queue processing capabilities with interactive examples for developers and users.</em>
        </p>
    </div>
    <?php
}

function wp_queue_demo_load_demo(): void
{
    // Load legacy job classes (for backward compatibility)
    require_once WP_QUEUE_DEMO_PATH.'Jobs/BatchLogJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/BatchEmailJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/BatchPublishAndNotifyJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/UserRegistrationJobs.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/InventoryJobs.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/OrderSyncJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/ProductImportJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/SalesMonitoringJob.php';

    // Load new organized job classes
    // Queue Only
    require_once WP_QUEUE_DEMO_PATH.'Jobs/QueueOnly/SimpleLogJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/QueueOnly/DelayedNotificationJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/QueueOnly/ChainedProcessingJob.php';

    // Cron Only
    require_once WP_QUEUE_DEMO_PATH.'Jobs/CronOnly/ScheduledCleanupJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/CronOnly/DailyReportJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/CronOnly/HourlyHealthCheckJob.php';

    // Mixed (Cron + Queue)
    require_once WP_QUEUE_DEMO_PATH.'Jobs/Mixed/ScheduledImportJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/Mixed/ScheduledSyncWithNotifyJob.php';
    require_once WP_QUEUE_DEMO_PATH.'Jobs/Mixed/ScheduledBatchProcessorJob.php';

    // Load demo admin page
    require_once WP_QUEUE_DEMO_PATH.'admin-page.php';

    // Register custom cron schedules
    add_filter('cron_schedules', static function (array $schedules): array {
        $schedules['wp_queue_5min'] = ['interval' => 300, 'display' => 'Every 5 Minutes'];
        $schedules['wp_queue_10min'] = ['interval' => 600, 'display' => 'Every 10 Minutes'];
        $schedules['wp_queue_15min'] = ['interval' => 900, 'display' => 'Every 15 Minutes'];
        $schedules['wp_queue_30min'] = ['interval' => 1800, 'display' => 'Every 30 Minutes'];
        $schedules['2hourly'] = ['interval' => 2 * HOUR_IN_SECONDS, 'display' => 'Every 2 Hours'];

        return $schedules;
    });

    // Register cron hooks for scheduled jobs
    wp_queue_demo_register_cron_hooks();

    // Load manual dispatch examples
    require_once WP_QUEUE_DEMO_PATH.'manual-dispatch.php';

    // Show success notice
    add_action('admin_notices', 'wp_queue_demo_success_notice');
}

/**
 * Register cron hooks for scheduled jobs.
 * Jobs will auto-unschedule after execution.
 */
function wp_queue_demo_register_cron_hooks(): void
{
    // Cron Only jobs
    $cronJobs = [
        'ExamplePlugin\\Jobs\\CronOnly\\ScheduledCleanupJob',
        'ExamplePlugin\\Jobs\\CronOnly\\DailyReportJob',
        'ExamplePlugin\\Jobs\\CronOnly\\HourlyHealthCheckJob',
    ];

    // Mixed jobs
    $mixedJobs = [
        'ExamplePlugin\\Jobs\\Mixed\\ScheduledImportJob',
        'ExamplePlugin\\Jobs\\Mixed\\ScheduledSyncWithNotifyJob',
        'ExamplePlugin\\Jobs\\Mixed\\ScheduledBatchProcessorJob',
    ];

    $allScheduledJobs = array_merge($cronJobs, $mixedJobs);

    foreach ($allScheduledJobs as $jobClass) {
        $hookName = 'wp_queue_job_'.$jobClass;

        add_action($hookName, static function () use ($jobClass): void {
            if (! class_exists($jobClass)) {
                error_log("WP-Queue Demo: Job class not found: {$jobClass}");

                return;
            }

            $job = new $jobClass();
            \WPQueue\WPQueue::dispatch($job);

            error_log("WP-Queue Demo: Cron triggered job: {$jobClass}");
        });
    }
}

function wp_queue_demo_success_notice(): void
{
    if (! isset($_GET['page']) || $_GET['page'] !== 'wp-queue-demo') {
        $demo_url = admin_url('admin.php?page=wp-queue-demo');
        ?>
        <div class="notice notice-success is-dismissible">
            <p>
                <strong>WP-Queue Demo activated!</strong>
                <a href="<?php echo esc_url($demo_url); ?>" class="button button-primary">Open Demo Dashboard</a>
            </p>
            <p>
                <em>Explore 8 real-world examples of queue processing with interactive UI.</em>
            </p>
        </div>
<?php
    }
}

// Activation hook
register_activation_hook(__FILE__, 'wp_queue_demo_activate');

function wp_queue_demo_activate(): void
{
    // Check dependency on activation
    if (! wp_queue_demo_is_wp_queue_active()) {
        // Deactivate ourselves and show error
        deactivate_plugins(plugin_basename(__FILE__));

        wp_die(
            'WP-Queue Demo requires WP-Queue plugin to be installed and activated first. '.
                '<a href="'.admin_url('plugins.php').'">Return to Plugins</a>',
            'Plugin dependency error',
            ['back_link' => true],
        );
    }

    // Set default options if needed
    add_option('wp_queue_demo_version', WP_QUEUE_DEMO_VERSION);
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'wp_queue_demo_deactivate');

function wp_queue_demo_deactivate(): void
{
    // Clean up transients
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wp_queue_demo_%'");
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_wp_queue_demo_%'");
}

// Initialize on plugins_loaded
add_action('plugins_loaded', 'wp_queue_demo_init');
