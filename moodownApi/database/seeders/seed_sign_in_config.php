<?php

/**
 * 初始化积分签到配置：
 * php database/seeders/seed_sign_in_config.php
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use database\seeders\SignInConfigSeeder;
use Dotenv\Dotenv;
use support\App;
use Webman\Config;
use Webman\Database\Initializer;

Dotenv::createUnsafeMutable(dirname(__DIR__, 2))->safeLoad();
Config::clear();
App::loadAllConfig(['route']);
Initializer::init(config('database'));

(new SignInConfigSeeder())->run();
echo "Sign-in config seeded.\n";
