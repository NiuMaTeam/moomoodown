<?php

namespace database\seeders;

use app\common\model\Config;

class MailConfigSeeder
{
    public function run(): void
    {
        $items = [
            [
                'group' => 'mail',
                'key' => 'mail.enabled',
                'value' => '1',
                'type' => 'boolean',
                'name' => '启用邮件发送',
                'description' => '关闭后系统不再对外发送邮件',
                'sort' => 10,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.from_name',
                'value' => 'MOODOWN',
                'type' => 'string',
                'name' => '发件人名称',
                'description' => '邮件显示的发件人昵称，可覆盖 .env 中的 MAIL_FROM_NAME',
                'sort' => 20,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.from_address',
                'value' => '',
                'type' => 'string',
                'name' => '发件人邮箱',
                'description' => '为空则使用 .env 的 MAIL_FROM_ADDRESS',
                'sort' => 30,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_length',
                'value' => '6',
                'type' => 'integer',
                'name' => '验证码位数',
                'description' => '邮箱验证码长度',
                'sort' => 40,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_ttl_seconds',
                'value' => '300',
                'type' => 'integer',
                'name' => '验证码有效期(秒)',
                'description' => '默认 300 秒（5 分钟）',
                'sort' => 50,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_resend_interval_seconds',
                'value' => '60',
                'type' => 'integer',
                'name' => '重发间隔(秒)',
                'description' => '同一邮箱同一用途的最小重发间隔',
                'sort' => 60,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.code_daily_limit',
                'value' => '10',
                'type' => 'integer',
                'name' => '每日发送上限(邮箱)',
                'description' => '同一邮箱每天最多发送验证码次数',
                'sort' => 70,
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
                'key' => 'mail.code_max_attempts',
                'value' => '5',
                'type' => 'integer',
                'name' => '验证码最大尝试次数',
                'description' => '超过后验证码失效',
                'sort' => 80,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.subject_verification',
                'value' => '【MOODOWN】邮箱验证码',
                'type' => 'string',
                'name' => '验证码邮件标题',
                'description' => '支持占位符：{site_name}',
                'sort' => 90,
            ],
            [
                'group' => 'mail',
                'key' => 'mail.template_verification',
                'value' => 'view',
                'type' => 'string',
                'name' => '验证码邮件模板',
                'description' => '固定使用视图文件 app/common/view/mail/verification.html，此项仅作标记',
                'sort' => 100,
            ],
        ];

        foreach ($items as $item) {
            $exists = Config::query()->where('key', $item['key'])->first();
            if ($exists) {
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
