<?php

/**
 * 初始化资源投稿相关配置：
 * php database/seeders/seed_resource_config.php
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use database\seeders\ResourceConfigSeeder;
use Dotenv\Dotenv;
use support\App;
use Webman\Config;
use Webman\Database\Initializer;

Dotenv::createUnsafeMutable(dirname(__DIR__, 2))->safeLoad();
Config::clear();
App::loadAllConfig(['route']);
Initializer::init(config('database'));

(new ResourceConfigSeeder())->run();
echo "Resource config seeded.\n";
