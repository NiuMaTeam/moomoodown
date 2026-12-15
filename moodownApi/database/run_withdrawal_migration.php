<?php
require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/support/bootstrap.php';
$sql=file_get_contents(__DIR__.'/migrations/2026_08_14_withdrawals.sql');
foreach(array_filter(array_map('trim',preg_split('/;\s*(?:\r?\n|$)/',$sql))) as $statement) support\Db::statement($statement);
echo "withdrawal migration complete\n";
