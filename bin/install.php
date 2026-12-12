<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Services\InstallService;

$options = getopt('', [
    'db-host::',
    'db-port::',
    'db-name:',
    'db-user::',
    'db-pass::',
    'admin-first:',
    'admin-last:',
    'admin-email:',
    'admin-phone:',
    'admin-password:',
    'seed-demo::',
    'app-url::',
]);

try {
    $result = InstallService::run([
        'db_host' => $options['db-host'] ?? '127.0.0.1',
        'db_port' => $options['db-port'] ?? '3306',
        'db_name' => $options['db-name'] ?? 'foodie_lovers',
        'db_user' => $options['db-user'] ?? 'root',
        'db_pass' => $options['db-pass'] ?? '',
        'admin_first' => $options['admin-first'] ?? '',
        'admin_last' => $options['admin-last'] ?? '',
        'admin_email' => $options['admin-email'] ?? '',
        'admin_phone' => $options['admin-phone'] ?? '',
        'admin_password' => $options['admin-password'] ?? '',
        'admin_password_confirmation' => $options['admin-password'] ?? '',
        'seed_demo' => ($options['seed-demo'] ?? '1') === '1',
        'app_url' => $options['app-url'] ?? 'http://localhost/foodieLovers',
        'business_name' => 'Foodie Lovers',
        'mail_driver' => 'log',
    ]);
    echo "Installed.\n";
    echo 'Admin: ' . $result['admin_email'] . "\n";
    if ($result['demo']) {
        echo 'Demo password: ' . $result['demo_password'] . "\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
