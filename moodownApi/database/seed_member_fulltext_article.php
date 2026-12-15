<?php

declare(strict_types=1);

use app\common\model\AdminUser;
use app\common\model\Category;
use app\common\model\Resource;
use app\common\model\ResourceContent;
use support\Db;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/support/bootstrap.php';

// Optional remote connection for controlled fixture publishing. Dedicated
// variable names prevent the local Webman .env loader from replacing them.
if ($remoteHost = getenv('REMOTE_DB_HOST')) {
    $remotePort = getenv('REMOTE_DB_PORT') ?: '3306';
    $remoteName = getenv('REMOTE_DB_NAME') ?: 'moodown';
    $remoteUser = getenv('REMOTE_DB_USER') ?: '';
    $remotePassword = getenv('REMOTE_DB_PASSWORD') ?: '';
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $remoteHost, $remotePort, $remoteName),
        $remoteUser,
        $remotePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    Db::connection()->setPdo($pdo);
}

$result = Db::transaction(function (): array {
    $category = Category::query()
        ->where('slug', 'notice')
        ->where('status', 1)
        ->first();
    if (!$category) {
        throw new RuntimeException('没有找到已启用的 notice 分类');
    }

    $now = date('Y-m-d H:i:s');
    $slug = 'demo-member-free-fulltext';
    $resource = Resource::query()->withTrashed()->where('slug', $slug)->first() ?: new Resource();
    if (method_exists($resource, 'trashed') && $resource->trashed()) {
        $resource->restore();
    }

    $resource->fill([
        'resource_no' => 'DEMO-MEMBER-FULLTEXT',
        'user_id' => null,
        'admin_id' => AdminUser::query()->where('status', 1)->value('id'),
        'primary_category_id' => $category->id,
        'content_type' => 'article',
        'title' => '会员免费全文演示｜Moodown 会员专享文章',
        'subtitle' => '游客可查看前言，已开通会员可免费解锁完整正文',
        'slug' => $slug,
        'summary' => '用于测试会员免费阅读全文：非会员显示开通会员入口，会员无需下单即可查看完整正文。',
        'access_type' => 'member',
        'price' => 0,
        'points_price' => 0,
        'allow_comment' => 1,
        'allow_download' => 0,
        'allow_preview' => 1,
        'is_featured' => 0,
        'is_top' => 0,
        'is_original' => 1,
        'status' => 2,
        'sort' => 9790,
        'published_at' => $now,
        'last_updated_at' => $now,
        'version_name' => 'DEMO-1.0',
        'language' => 'zh-CN',
        'platform' => 'all',
        'extra_data' => [
            'detail_template' => 'article',
            'test_fixture' => true,
            'fixture_type' => 'member_free_fulltext',
        ],
    ])->save();

    $public = '<h2>会员免费文章说明</h2><p>这是一篇真实的会员免费全文测试文章。所有访客都能看到这段公开前言，下面的完整内容仅向有效会员开放。</p><h2>测试方式</h2><p>请分别使用游客、普通注册用户和有效会员账号访问，检查登录提示、开通会员入口和正文解锁结果。</p>';
    $hidden = '<h2>会员专享完整正文</h2><p><strong>MEMBER-CONTENT-OK</strong>：看到这段文字表示后端已经识别当前账号的有效会员身份，并成功返回了受保护正文。</p><h2>预期结果</h2><ul><li>游客点击时先登录。</li><li>普通用户点击时打开会员弹窗。</li><li>有效会员点击后直接加载全文，不创建支付订单。</li></ul><h2>安全说明</h2><p>会员专享正文由隐藏内容接口在鉴权成功后返回，未获得权限时不会下发完整正文。</p>';

    ResourceContent::query()->updateOrCreate(
        ['resource_id' => $resource->id],
        [
            'introduction' => (string)$resource->summary,
            'content' => $public,
            'editor_type' => 'html',
            'purchase_notice' => '有效会员可免费阅读全文，无需单独购买。',
            'content_blocks' => [
                ['id' => 'member-public-intro', 'type' => 'public', 'title' => '公开前言', 'content' => $public],
                ['id' => 'member-fulltext', 'type' => 'hidden', 'title' => '会员专享全文', 'access_type' => 'member', 'content' => $hidden],
            ],
        ]
    );

    return [
        'id' => (int)$resource->id,
        'title' => (string)$resource->title,
        'path' => '/resource/notice/' . $resource->id,
    ];
});

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
