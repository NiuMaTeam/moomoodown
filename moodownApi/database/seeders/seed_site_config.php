<?php

/**
 * 初始化站点基础配置：
 * php database/seeders/seed_site_config.php
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use database\seeders\SiteConfigSeeder;
use Dotenv\Dotenv;
use support\App;
use Webman\Config;
use Webman\Database\Initializer;

Dotenv::createUnsafeMutable(dirname(__DIR__, 2))->safeLoad();
Config::clear();
App::loadAllConfig(['route']);
Initializer::init(config('database'));

(new SiteConfigSeeder())->run();
echo "Site config seeded.\n";
