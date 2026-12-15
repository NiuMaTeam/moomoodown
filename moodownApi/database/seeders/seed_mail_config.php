<?php

/**
 * 初始化邮件业务配置：
 * php database/seeders/seed_mail_config.php
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use database\seeders\MailConfigSeeder;
use Dotenv\Dotenv;
use support\App;
use Webman\Config;
use Webman\Database\Initializer;

Dotenv::createMutable(dirname(__DIR__, 2))->safeLoad();
Config::clear();
App::loadAllConfig(['route']);
Initializer::init(config('database'));

(new MailConfigSeeder())->run();
echo "Mail config seeded.\n";
