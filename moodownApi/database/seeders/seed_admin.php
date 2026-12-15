<?php

/**
 * 初始化超级管理员：
 * php database/seeders/seed_admin.php
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use database\seeders\AdminUserSeeder;
use Dotenv\Dotenv;
use support\App;
use Webman\Config;
use Webman\Database\Initializer;

Dotenv::createMutable(dirname(__DIR__, 2))->safeLoad();
Config::clear();
App::loadAllConfig(['route']);
Initializer::init(config('database'));

$admin = (new AdminUserSeeder())->run();

echo "Admin ready\n";
echo "  id:       {$admin->id}\n";
echo "  username: " . AdminUserSeeder::USERNAME . "\n";
echo "  password: " . AdminUserSeeder::PASSWORD . "\n";
echo "  nickname: " . AdminUserSeeder::NICKNAME . "\n";
echo "  email:    " . AdminUserSeeder::EMAIL . "\n";
echo "  is_super: {$admin->is_super}\n";
