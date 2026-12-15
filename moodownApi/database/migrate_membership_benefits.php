<?php

declare(strict_types=1);

use app\common\model\MembershipLevel;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/support/bootstrap.php';

$labels = [
    'member_badge' => static fn ($value) => $value ? '会员专属标识' : null,
    'priority_support' => static fn ($value) => $value ? '优先技术支持' : null,
    'resource_discount' => static fn ($value) => $value ? "资源购买享{$value}" : null,
    'unlimited_download' => static fn ($value) => $value ? '全站资源不限次数下载' : null,
    'free_resource_level' => static fn ($value) => $value ? strtoupper((string)$value) . ' 专属资源免费' : null,
];

$updated = [];
foreach (MembershipLevel::query()->get() as $level) {
    $benefits = $level->benefits;
    if (!is_array($benefits) || array_is_list($benefits)) continue;

    $items = [];
    foreach ($benefits as $key => $value) {
        $text = isset($labels[$key])
            ? $labels[$key]($value)
            : ($value === true ? (string)$key : ($value ? "{$key}：{$value}" : null));
        if ($text) $items[] = $text;
    }

    $level->benefits = array_values(array_unique($items));
    $level->save();
    $updated[] = ['id' => (int)$level->id, 'name' => $level->name, 'benefits' => $level->benefits];
}

echo json_encode($updated, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
