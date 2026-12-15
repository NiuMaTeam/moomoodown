<?php

namespace database\seeders;

use app\common\model\Config;
use app\common\model\ConfigGroup;

class SignInConfigSeeder
{
    public function run(): void
    {
        if (!ConfigGroup::query()->where('code', 'sign_in')->exists()) {
            ConfigGroup::query()->create([
                'code' => 'sign_in',
                'name' => '积分签到',
                'icon' => 'mdi-calendar-check-outline',
                'description' => '每日签到积分与经验规则',
                'status' => 1,
                'sort' => 80,
            ]);
        }

        $items = [
            [
                'key' => 'sign_in.enabled',
                'value' => '1',
                'type' => 'boolean',
                'name' => '启用签到',
                'description' => '关闭后前台不可签到',
                'sort' => 10,
            ],
            [
                'key' => 'sign_in.base_points',
                'value' => '5',
                'type' => 'integer',
                'name' => '基础签到积分',
                'description' => '每日签到固定获得的积分',
                'sort' => 20,
            ],
            [
                'key' => 'sign_in.experience',
                'value' => '10',
                'type' => 'integer',
                'name' => '签到经验',
                'description' => '每日签到获得的成长经验',
                'sort' => 30,
            ],
            [
                'key' => 'sign_in.bonus_points',
                'value' => '2',
                'type' => 'integer',
                'name' => '连续签到奖励积分',
                'description' => '达到连续天数门槛后额外奖励的积分',
                'sort' => 40,
            ],
            [
                'key' => 'sign_in.consecutive_days',
                'value' => '7',
                'type' => 'integer',
                'name' => '连续签到门槛(天)',
                'description' => '连续签到达到该天数后发放奖励积分',
                'sort' => 50,
            ],
            [
                'key' => 'sign_in.reset_on_break',
                'value' => '1',
                'type' => 'boolean',
                'name' => '中断后重置连续天数',
                'description' => '漏签后连续天数是否从 1 重新计算',
                'sort' => 60,
            ],
        ];

        foreach ($items as $item) {
            if (Config::query()->where('key', $item['key'])->exists()) {
                continue;
            }
            Config::query()->create(array_merge($item, [
                'group' => 'sign_in',
                'options' => null,
                'rules' => null,
                'is_public' => 0,
                'autoload' => 1,
                'status' => 1,
            ]));
        }
    }
}
