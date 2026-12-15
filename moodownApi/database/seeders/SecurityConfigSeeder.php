<?php

namespace database\seeders;

use app\common\model\Config;

class SecurityConfigSeeder
{
    public function run(): void
    {
        $items = [
            [
                'group' => 'mail',
                'key' => 'mail.code_daily_limit',
                'value' => '10',
                'type' => 'integer',
                'name' => '每日发送上限(邮箱)',
                'description' => '同一邮箱每天最多发送验证码次数',
                'sort' => 70,
                'force' => true,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_ip_hourly_limit',
                'value' => '20',
                'type' => 'integer',
                'name' => '每小时发送上限(IP)',
                'description' => '同一 IP 每小时最多发送验证码次数',
                'sort' => 71,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_ip_daily_limit',
                'value' => '50',
                'type' => 'integer',
                'name' => '每日发送上限(IP)',
                'description' => '同一 IP 每天最多发送验证码次数',
                'sort' => 72,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_ttl_seconds',
                'value' => '300',
                'type' => 'integer',
                'name' => '验证码有效期(秒)',
                'description' => '默认 300 秒（5 分钟），且只能使用一次',
                'sort' => 50,
                'force' => true,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_resend_interval_seconds',
                'value' => '60',
                'type' => 'integer',
                'name' => '重发间隔(秒)',
                'description' => '同一邮箱最小重发间隔',
                'sort' => 60,
                'force' => true,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_max_attempts',
                'value' => '5',
                'type' => 'integer',
                'name' => '验证码最大尝试次数',
                'description' => '错误超过次数后验证码失效',
                'sort' => 80,
                'force' => true,
            ],
            [
                'group' => 'security',
                'key' => 'security.password_max_fails',
                'value' => '5',
                'type' => 'integer',
                'name' => '密码连续错误次数',
                'description' => '达到后冻结登录',
                'sort' => 10,
            ],
            [
                'group' => 'security',
                'key' => 'security.password_lock_seconds',
                'value' => '900',
                'type' => 'integer',
                'name' => '密码错误冻结时长(秒)',
                'description' => '默认 900 秒（15 分钟）',
                'sort' => 20,
            ],
            [
                'group' => 'security',
                'key' => 'security.honeypot_field',
                'value' => 'website',
                'type' => 'string',
                'name' => '注册蜜罐字段名',
                'description' => '前端隐藏字段，机器人填写则拒绝注册',
                'sort' => 30,
            ],
        ];

        foreach ($items as $item) {
            $force = (bool)($item['force'] ?? false);
            unset($item['force']);

            $exists = Config::query()->where('key', $item['key'])->first();
            if ($exists) {
                if ($force) {
                    $exists->value = $item['value'];
                    $exists->name = $item['name'];
                    $exists->description = $item['description'];
                    $exists->save();
                }
                continue;
            }

            Config::query()->create(array_merge($item, [
                'options' => null,
                'rules' => null,
                'is_public' => 0,
                'autoload' => 1,
                'status' => 1,
            ]));
        }
    }
}
