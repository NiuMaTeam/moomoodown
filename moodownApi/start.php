#!/usr/bin/env php
<?php
chdir(__DIR__);
ini_set('display_errors', 'on');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
require_once __DIR__ . '/vendor/autoload.php';
support\App::run();
