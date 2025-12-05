<?php

declare(strict_types=1);

/**
 * Bootstrap for unit tests (without WordPress).
 * Uses Brain Monkey for mocking WordPress functions.
 */

// WordPress stubs for testing without WordPress
if (! defined('ABSPATH')) {
    define('ABSPATH', '/tmp/');
}

if (! defined('WP_CONTENT_DIR')) {
    define('WP_CONTENT_DIR', sys_get_temp_dir());
}

if (! defined('WP_QUEUE_DEMO_VERSION')) {
    define('WP_QUEUE_DEMO_VERSION', '1.0.0');
}

if (! defined('WP_QUEUE_DEMO_FILE')) {
    define('WP_QUEUE_DEMO_FILE', dirname(__DIR__) . '/example-plugin.php');
}

if (! defined('WP_QUEUE_DEMO_PATH')) {
    define('WP_QUEUE_DEMO_PATH', dirname(__DIR__) . '/');
}

if (! defined('WP_QUEUE_DEMO_URL')) {
    define('WP_QUEUE_DEMO_URL', 'http://localhost/wp-content/plugins/wp-queue-example-plugin/');
}

// Load Composer autoloader
require_once dirname(__DIR__) . '/vendor/autoload.php';

// Load WP-Queue autoloader (from parent plugin)
$wpQueueAutoloader = dirname(__DIR__, 2) . '/wp-queue/vendor/autoload.php';
if (file_exists($wpQueueAutoloader)) {
    require_once $wpQueueAutoloader;
}

// Load Brain Monkey
\Brain\Monkey\setUp();

// Define common WordPress constants if not defined
if (! defined('MINUTE_IN_SECONDS')) {
    define('MINUTE_IN_SECONDS', 60);
}
if (! defined('HOUR_IN_SECONDS')) {
    define('HOUR_IN_SECONDS', 3600);
}
if (! defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}
if (! defined('WEEK_IN_SECONDS')) {
    define('WEEK_IN_SECONDS', 604800);
}

// Mock WordPress functions that are commonly used
if (! function_exists('plugin_dir_path')) {
    function plugin_dir_path($file): string
    {
        return trailingslashit(dirname($file));
    }
}

if (! function_exists('plugin_dir_url')) {
    function plugin_dir_url($file): string
    {
        return 'http://localhost/wp-content/plugins/' . basename(dirname($file)) . '/';
    }
}

if (! function_exists('trailingslashit')) {
    function trailingslashit($string): string
    {
        return rtrim($string, '/\\') . '/';
    }
}

if (! function_exists('sanitize_key')) {
    function sanitize_key($key): string
    {
        return preg_replace('/[^a-z0-9_\-]/', '', strtolower($key));
    }
}

if (! function_exists('sanitize_text_field')) {
    function sanitize_text_field($str): string
    {
        return htmlspecialchars(strip_tags($str), ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_html')) {
    function esc_html($text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_attr')) {
    function esc_attr($text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('esc_url')) {
    function esc_url($url): string
    {
        return filter_var($url, FILTER_SANITIZE_URL);
    }
}

if (! function_exists('get_option')) {
    function get_option($option, $default = false)
    {
        $options = [
            'admin_email' => 'admin@example.com',
        ];
        return $options[$option] ?? $default;
    }
}

if (! function_exists('wp_mail')) {
    function wp_mail($to, $subject, $message, $headers = '', $attachments = []): bool
    {
        // Log email for testing
        error_log("Mock wp_mail: To={$to}, Subject={$subject}");
        return true;
    }
}

if (! function_exists('error_log')) {
    // error_log is a PHP function, but we can override behavior in tests
}

// WordPress multisite functions
if (! function_exists('get_site_option')) {
    function get_site_option($option, $default = false)
    {
        return get_option($option, $default);
    }
}

if (! function_exists('update_site_option')) {
    function update_site_option($option, $value): bool
    {
        return true;
    }
}

if (! function_exists('delete_site_option')) {
    function delete_site_option($option): bool
    {
        return true;
    }
}

// WordPress transient functions
if (! function_exists('get_transient')) {
    function get_transient($transient)
    {
        return false;
    }
}

if (! function_exists('set_transient')) {
    function set_transient($transient, $value, $expiration = 0): bool
    {
        return true;
    }
}

if (! function_exists('delete_transient')) {
    function delete_transient($transient): bool
    {
        return true;
    }
}

// WordPress hook functions
if (! function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $accepted_args = 1): bool
    {
        return true;
    }
}

if (! function_exists('add_filter')) {
    function add_filter($hook, $callback, $priority = 10, $accepted_args = 1): bool
    {
        return true;
    }
}

if (! function_exists('do_action')) {
    function do_action($hook, ...$args): void
    {
        // No-op for testing
    }
}

if (! function_exists('apply_filters')) {
    function apply_filters($hook, $value, ...$args)
    {
        return $value;
    }
}

if (! function_exists('wp_next_scheduled')) {
    function wp_next_scheduled($hook, $args = [])
    {
        return false;
    }
}

if (! function_exists('wp_schedule_event')) {
    function wp_schedule_event($timestamp, $recurrence, $hook, $args = [], $wp_error = false)
    {
        return true;
    }
}

if (! function_exists('wp_unschedule_event')) {
    function wp_unschedule_event($timestamp, $hook, $args = [], $wp_error = false)
    {
        return true;
    }
}

if (! function_exists('wp_clear_scheduled_hook')) {
    function wp_clear_scheduled_hook($hook, $args = [], $wp_error = false)
    {
        return 0;
    }
}

if (! function_exists('update_option')) {
    function update_option($option, $value, $autoload = null): bool
    {
        return true;
    }
}

if (! function_exists('delete_option')) {
    function delete_option($option): bool
    {
        return true;
    }
}

// WordPress count functions
if (! function_exists('wp_count_posts')) {
    function wp_count_posts($type = 'post', $perm = '')
    {
        return (object) ['publish' => 10, 'draft' => 2, 'pending' => 1];
    }
}

if (! function_exists('count_users')) {
    function count_users($strategy = 'time', $site_id = null): array
    {
        return ['total_users' => 5, 'avail_roles' => ['administrator' => 1, 'subscriber' => 4]];
    }
}

if (! function_exists('wp_count_comments')) {
    function wp_count_comments($post_id = 0)
    {
        return (object) ['approved' => 25, 'moderated' => 2, 'spam' => 5, 'trash' => 1, 'total_comments' => 33];
    }
}
