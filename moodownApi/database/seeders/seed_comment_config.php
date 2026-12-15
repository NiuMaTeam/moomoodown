<?php

/**
 * 初始化评论审核与风控配置：
 * php database/seeders/seed_comment_config.php
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use database\seeders\CommentConfigSeeder;
use Dotenv\Dotenv;
use support\App;
use Webman\Config;
use Webman\Database\Initializer;

Dotenv::createUnsafeMutable(dirname(__DIR__, 2))->safeLoad();
Config::clear();
App::loadAllConfig(['route']);
Initializer::init(config('database'));

(new CommentConfigSeeder())->run();
echo "Comment config seeded.\n";
