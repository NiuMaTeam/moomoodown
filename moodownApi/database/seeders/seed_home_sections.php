<?php

/**
 * 初始化首页 Banner（轮播附件）+ 四个分类资源列表：
 * php database/seeders/seed_home_sections.php
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use database\seeders\HomeSectionSeeder;
use Dotenv\Dotenv;
use support\App;
use Webman\Config;
use Webman\Database\Initializer;

Dotenv::createUnsafeMutable(dirname(__DIR__, 2))->safeLoad();
Config::clear();
App::loadAllConfig(['route']);
Initializer::init(config('database'));

(new HomeSectionSeeder())->run();
echo "Home sections seeded.\n";
