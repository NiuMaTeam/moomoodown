<?php

namespace database\seeders;

use app\common\model\Config;
use app\common\model\ConfigGroup;

class SiteConfigSeeder
{
    public function run(): void
    {
        if (!ConfigGroup::query()->where('code', 'site')->exists()) {
            ConfigGroup::query()->create([
                'code' => 'site',
                'name' => '站点设置',
                'icon' => 'mdi-web',
                'description' => '站点名称、Logo、SEO 与基础信息',
                'status' => 1,
                'sort' => 10,
            ]);
        } else {
            ConfigGroup::query()->where('code', 'site')->update([
                'name' => '站点设置',
                'icon' => 'mdi-web',
                'description' => '站点名称、Logo、SEO 与基础信息',
                'status' => 1,
                'sort' => 10,
            ]);
        }

        $items = [
            [
                'key' => 'site.name',
                'value' => 'MOODOWN',
                'type' => 'string',
                'name' => '站点名称',
                'description' => '品牌名，用于页头、邮件等场景',
                'is_public' => 1,
                'sort' => 10,
            ],
            [
                'key' => 'site.title',
                'value' => 'MOODOWN - 资源下载站',
                'type' => 'string',
                'name' => '站点标题',
                'description' => '浏览器标题默认文案，可与 SEO 标题区分',
                'is_public' => 1,
                'sort' => 20,
            ],
            [
                'key' => 'site.subtitle',
                'value' => '',
                'type' => 'string',
                'name' => '站点副标题',
                'description' => '标语或一句话介绍',
                'is_public' => 1,
                'sort' => 30,
            ],
            [
                'key' => 'site.logo_file_id',
                'value' => '0',
                'type' => 'integer',
                'name' => '站点 Logo',
                'description' => '文件 ID，对应 files 表',
                'is_public' => 1,
                'sort' => 40,
            ],
            [
                'key' => 'site.logo_url',
                'value' => '',
                'type' => 'string',
                'name' => 'Logo 地址',
                'description' => '公开访问 URL，保存 Logo 时自动同步',
                'is_public' => 1,
                'sort' => 41,
            ],
            [
                'key' => 'site.favicon_file_id',
                'value' => '0',
                'type' => 'integer',
                'name' => '网站图标 ICO',
                'description' => '浏览器标签页图标文件 ID',
                'is_public' => 1,
                'sort' => 50,
            ],
            [
                'key' => 'site.favicon_url',
                'value' => '',
                'type' => 'string',
                'name' => 'ICO 地址',
                'description' => '公开访问 URL，保存图标时自动同步',
                'is_public' => 1,
                'sort' => 51,
            ],
            [
                'key' => 'site.seo_title',
                'value' => '',
                'type' => 'string',
                'name' => 'SEO 标题',
                'description' => '首页 meta title，为空则使用站点标题',
                'is_public' => 1,
                'sort' => 60,
            ],
            [
                'key' => 'site.seo_keywords',
                'value' => '',
                'type' => 'string',
                'name' => 'SEO 关键词',
                'description' => '多个关键词用英文逗号分隔',
                'is_public' => 1,
                'sort' => 70,
            ],
            [
                'key' => 'site.seo_description',
                'value' => '',
                'type' => 'string',
                'name' => 'SEO 描述',
                'description' => '首页 meta description',
                'is_public' => 1,
                'sort' => 80,
            ],
            [
                'key' => 'site.icp_beian',
                'value' => '',
                'type' => 'string',
                'name' => 'ICP 备案号',
                'description' => '页脚展示，如 粤ICP备xxxxxxxx号',
                'is_public' => 1,
                'sort' => 90,
            ],
            [
                'key' => 'site.police_beian',
                'value' => '',
                'type' => 'string',
                'name' => '公安备案号',
                'description' => '可选，页脚公安备案信息',
                'is_public' => 1,
                'sort' => 100,
            ],
            [
                'key' => 'site.copyright',
                'value' => '© MOODOWN',
                'type' => 'string',
                'name' => '版权文案',
                'description' => '页脚版权声明',
                'is_public' => 1,
                'sort' => 110,
            ],
            [
                'key' => 'site.contact_email',
                'value' => '',
                'type' => 'string',
                'name' => '联系邮箱',
                'description' => '对外展示的客服 / 联系邮箱',
                'is_public' => 1,
                'sort' => 120,
            ],
            [
                'key' => 'site.contact_qq',
                'value' => '',
                'type' => 'string',
                'name' => '联系 QQ',
                'description' => '可选',
                'is_public' => 1,
                'sort' => 130,
            ],
            [
                'key' => 'site.timezone',
                'value' => 'Asia/Shanghai',
                'type' => 'string',
                'name' => '站点时区',
                'description' => '例如 Asia/Shanghai',
                'is_public' => 1,
                'sort' => 140,
            ],
            [
                'key' => 'site.language',
                'value' => 'zh-CN',
                'type' => 'string',
                'name' => '默认语言',
                'description' => '前台默认语言代码',
                'is_public' => 1,
                'sort' => 150,
            ],
            [
                'key' => 'site.enabled',
                'value' => '1',
                'type' => 'boolean',
                'name' => '站点开放',
                'description' => '关闭后前台进入维护模式（需前台配合）',
                'is_public' => 1,
                'sort' => 160,
            ],
            [
                'key' => 'site.maintenance_message',
                'value' => '站点维护中，请稍后再访问',
                'type' => 'string',
                'name' => '维护提示',
                'description' => '站点关闭时对访客展示的说明',
                'is_public' => 1,
                'sort' => 170,
            ],
        ];

        foreach ($items as $item) {
            if (Config::query()->where('key', $item['key'])->exists()) {
                continue;
            }
            Config::query()->create([
                'group' => 'site',
                'key' => $item['key'],
                'value' => $item['value'],
                'type' => $item['type'],
                'name' => $item['name'],
                'description' => $item['description'],
                'options' => null,
                'rules' => null,
                'is_public' => $item['is_public'],
                'autoload' => 1,
                'status' => 1,
                'sort' => $item['sort'],
            ]);
        }
    }
}
