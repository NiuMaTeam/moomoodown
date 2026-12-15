<?php

namespace database\seeders;

use app\common\model\Config;
use app\common\model\ConfigGroup;

class ResourceConfigSeeder
{
    public function run(): void
    {
        if (!ConfigGroup::query()->where('code', 'resource')->exists()) {
            ConfigGroup::query()->create([
                'code' => 'resource',
                'name' => '资源设置',
                'icon' => 'mdi-package-variant-closed',
                'description' => '资源发布与用户投稿相关开关',
                'status' => 1,
                'sort' => 60,
            ]);
        }

        $items = [
            [
                'key' => 'resource.allow_user_submit',
                'value' => '0',
                'type' => 'boolean',
                'name' => '开放用户投稿',
                'description' => '关闭时前台不可投稿；开启后用户投稿进入待审，后台直接发布仍免审',
                'sort' => 10,
            ],
            [
                'key' => 'resource.user_submit_require_review',
                'value' => '1',
                'type' => 'boolean',
                'name' => '用户投稿需审核',
                'description' => '仅对用户投稿生效；后台管理员发布不受影响',
                'sort' => 20,
            ],
        ];

        foreach ($items as $item) {
            if (Config::query()->where('key', $item['key'])->exists()) {
                continue;
            }
            Config::query()->create(array_merge($item, [
                'group' => 'resource',
                'options' => null,
                'rules' => null,
                'is_public' => 1,
                'autoload' => 1,
                'status' => 1,
            ]));
        }
    }
}
