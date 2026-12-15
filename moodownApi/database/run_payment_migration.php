<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/support/bootstrap.php';
$sql = file_get_contents(__DIR__ . '/migrations/2026_08_13_payment_orders.sql');
$prefix = getenv('DB_PREFIX') ?: 'mo_';
support\Db::unprepared(str_replace('mo_', $prefix, $sql));
echo "payment_orders migration ok\n";
