<?php

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/support/bootstrap.php';

use support\Db;

$schema = Db::connection()->getSchemaBuilder();
$table = 'navigation_items';
$columns = [
    'icon_color' => "varchar(20) NOT NULL DEFAULT '' AFTER `icon_name`",
    'badge_text' => "varchar(12) NOT NULL DEFAULT '' AFTER `icon_color`",
    'badge_color' => "varchar(20) NOT NULL DEFAULT '#ff5b70' AFTER `badge_text`",
    'badge_text_color' => "varchar(20) NOT NULL DEFAULT '#ffffff' AFTER `badge_color`",
    'text_effect' => "varchar(20) NOT NULL DEFAULT 'default' AFTER `badge_text_color`",
    'text_color' => "varchar(20) NOT NULL DEFAULT '' AFTER `text_effect`",
    'text_gradient_color' => "varchar(20) NOT NULL DEFAULT '#8b5cf6' AFTER `text_color`",
    'badge_effect' => "varchar(20) NOT NULL DEFAULT 'solid' AFTER `text_gradient_color`",
    'badge_gradient_color' => "varchar(20) NOT NULL DEFAULT '#ff9f43' AFTER `badge_effect`",
];

foreach ($columns as $name => $definition) {
    if (!$schema->hasColumn($table, $name)) {
        Db::statement("ALTER TABLE `mo_navigation_items` ADD COLUMN `{$name}` {$definition}");
        echo "added {$name}\n";
    }
}

echo "navigation personalization migration complete\n";
