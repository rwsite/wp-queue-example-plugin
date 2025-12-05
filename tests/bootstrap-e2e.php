<?php

declare(strict_types=1);

/**
 * Bootstrap для E2E тестов с реальным WordPress окружением.
 */

// Путь к корню WordPress
$wp_root = dirname(__DIR__, 4);

// Проверка наличия WordPress
if (! file_exists($wp_root . '/wp-load.php')) {
    echo "WordPress не найден в: {$wp_root}\n";
    exit(1);
}

// Загрузка WordPress
require_once $wp_root . '/wp-load.php';

// Загрузка WordPress тестовой библиотеки
$polyfillsPath = dirname(__DIR__) . '/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
if (file_exists($polyfillsPath)) {
    require_once $polyfillsPath;
}

// Загрузка WP-Queue плагина
$wpQueuePath = dirname(__DIR__, 2) . '/wp-queue/wp-queue.php';
if (file_exists($wpQueuePath)) {
    require_once $wpQueuePath;
}

// Загрузка демо плагина
require_once dirname(__DIR__) . '/example-plugin.php';

// Активация плагина
if (! function_exists('activate_plugin')) {
    require_once $wp_root . '/wp-admin/includes/plugin.php';
}

// Инициализация WP-Queue
if (class_exists('\WPQueue\WPQueue')) {
    \WPQueue\WPQueue::boot();
}

// Установка тестового пользователя с правами администратора
if (function_exists('wp_set_current_user')) {
    $admin_id = 1;
    wp_set_current_user($admin_id);
}

echo "E2E тесты инициализированы с WordPress окружением\n";
