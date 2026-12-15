<?php

namespace database\seeders;

use app\common\model\Config;
use app\common\model\ConfigGroup;

class CommentConfigSeeder
{
    public function run(): void
    {
        if (!ConfigGroup::query()->where('code', 'comment')->exists()) {
            ConfigGroup::query()->create([
                'code' => 'comment',
                'name' => '评论设置',
                'icon' => 'mdi-comment-text-outline',
                'description' => '评论开关、审核与风控规则',
                'status' => 1,
                'sort' => 70,
            ]);
        }

        $items = [
            [
                'key' => 'comment.enabled',
                'value' => '1',
                'type' => 'boolean',
                'name' => '开放评论',
                'description' => '关闭后前台不可发表评论',
                'sort' => 10,
            ],
            [
                'key' => 'comment.require_review',
                'value' => '1',
                'type' => 'boolean',
                'name' => '评论需审核',
                'description' => '开启后新评论进入待审核；关闭则直接展示（仍受敏感词风控影响）',
                'sort' => 20,
            ],
            [
                'key' => 'comment.sensitive_words',
                'value' => '',
                'type' => 'string',
                'name' => '敏感词列表',
                'description' => '每行一个词；命中后按下方策略处理',
                'sort' => 30,
            ],
            [
                'key' => 'comment.sensitive_action',
                'value' => 'pending',
                'type' => 'string',
                'name' => '敏感词处理',
                'description' => 'pending=待审，reject=直接违规隐藏，block=禁止提交',
                'options' => json_encode([
                    ['label' => '进入待审', 'value' => 'pending'],
                    ['label' => '标为违规', 'value' => 'reject'],
                    ['label' => '禁止提交', 'value' => 'block'],
                ], JSON_UNESCAPED_UNICODE),
                'sort' => 40,
            ],
            [
                'key' => 'comment.block_links',
                'value' => '0',
                'type' => 'boolean',
                'name' => '禁止外链',
                'description' => '开启后评论中不允许包含 http/https 链接',
                'sort' => 50,
            ],
            [
                'key' => 'comment.min_interval_seconds',
                'value' => '30',
                'type' => 'integer',
                'name' => '发表间隔（秒）',
                'description' => '同一用户两次评论的最小间隔，0 表示不限制',
                'sort' => 60,
            ],
            [
                'key' => 'comment.max_length',
                'value' => '1000',
                'type' => 'integer',
                'name' => '最大字数',
                'description' => '单条评论最大字符数',
                'sort' => 70,
            ],
            [
                'key' => 'comment.min_length',
                'value' => '2',
                'type' => 'integer',
                'name' => '最小字数',
                'description' => '单条评论最少字符数',
                'sort' => 80,
            ],
        ];

        foreach ($items as $item) {
            if (Config::query()->where('key', $item['key'])->exists()) {
                continue;
            }
            $options = $item['options'] ?? null;
            unset($item['options']);
            Config::query()->create(array_merge($item, [
                'group' => 'comment',
                'options' => $options,
                'rules' => null,
                'is_public' => 1,
                'autoload' => 1,
                'status' => 1,
            ]));
        }
    }
}
