<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

foreach (['categories', 'products', 'users', 'orders', 'coupons', 'roles', 'permissions', 'reviews'] as $table) {
    $row = App\Core\Database::fetch('SELECT COUNT(*) AS c FROM ' . $table);
    echo $table . ' ' . $row['c'] . PHP_EOL;
}
