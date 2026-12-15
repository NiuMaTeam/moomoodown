<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';

use database\seeders\ResourceCommerceTestSeeder;
use Dotenv\Dotenv;
use support\App;
use Webman\Config;
use Webman\Database\Initializer;

Dotenv::createMutable(dirname(__DIR__, 2))->safeLoad();
foreach ($_ENV as $key => $value) {
    if (is_string($value) && str_starts_with($key, 'DB_')) putenv($key.'='.$value);
}
Config::clear();
App::loadAllConfig(['route']);
Initializer::init(config('database'));

$rows = (new ResourceCommerceTestSeeder())->run();
echo json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT).PHP_EOL;
