<?php

declare(strict_types=1);

use app\common\model\AdminUser;
use app\common\model\Category;
use app\common\model\Resource;
use app\common\model\ResourceContent;
use support\Db;

require dirname(__DIR__) . '/vendor/autoload.php';

// Boot Webman so database/model configuration is identical to the application.
require dirname(__DIR__) . '/support/bootstrap.php';

$templates = [
    'marketplace' => [
        'title' => '付费全文演示｜商城资源使用手册',
        'summary' => '商城详情模板：公开介绍后展示渐隐正文，购买资源后继续阅读全文。',
        'public' => '<h2>资源简介</h2><p>这是一条商城详情模板的付费全文演示。游客可以阅读基础介绍，下面的安装说明与完整使用手册需要购买后查看。</p>',
        'hidden' => '<h2>完整安装说明</h2><p>购买后，这部分正文由接口按权限返回。这里可以编写部署步骤、授权说明、更新方法和售后须知。</p><h2>配置示例</h2><pre><code class="language-shell">npm install\nnpm run build\nnode .output/server/index.mjs</code></pre><p>商城模板适合“资源下载 + 配套文档”的内容组合。</p>',
    ],
    'article' => [
        'title' => '付费全文演示｜深度技术文章',
        'summary' => '文章详情模板：左侧连续正文与解锁区，右侧自动文章目录。',
        'public' => '<h2>为什么需要服务端保护</h2><p>付费文章不能只在浏览器中用 CSS 隐藏。公开段落会正常返回，受保护正文仅展示一小段渐隐预览。</p><h2>公开阅读部分</h2><p>读者先看到有价值的前言和文章脉络，再决定是否购买全文。</p>',
        'hidden' => '<h2>完整实现方案</h2><p>购买成功后，前端携带登录凭证请求隐藏正文接口；后端校验订单权益，再返回完整内容。</p><h2>接口示例</h2><pre><code class="language-javascript">const content = await fetchHiddenContent(resourceId, blockId)\nrenderArticle(content)</code></pre><h2>安全边界</h2><p>未解锁时，浏览器网络请求中不会包含完整受保护正文，因此无法通过查看源代码直接取得。</p>',
    ],
    'notice' => [
        'title' => '付费全文演示｜会员运营公告',
        'summary' => '公告分类下的文章详情：正文、点赞操作和右侧目录保持现有公告布局。',
        'public' => '<h2>公告摘要</h2><p>本公告用于展示公告模板中的付费阅读全文效果。更新概览公开展示，详细变更和迁移说明需购买后阅读。</p>',
        'hidden' => '<h2>详细更新内容</h2><p>本次更新优化了详情模板、付费正文保护、夜间模式以及后台可视化预览。</p><h2>升级注意事项</h2><p>升级前请备份数据库和上传文件，并在维护窗口完成接口与前端版本切换。</p><h2>回滚步骤</h2><pre><code class="language-shell">php webman stop\ngit checkout release-backup\nphp webman start -d</code></pre>',
    ],
    'forum' => [
        'title' => '付费全文演示｜论坛实战教程帖',
        'summary' => '论坛帖子模板：保留作者栏与楼层结构，在帖子正文中完成付费解锁。',
        'public' => '<h2>问题背景</h2><p>这是论坛帖子详情模板的演示。首层公开说明问题、环境和预期结果，核心解决方案放在付费正文中。</p>',
        'hidden' => '<h2>解决步骤</h2><p>第一步检查接口响应，第二步核对权限订单，第三步清理旧缓存并重新验证。</p><h2>最终代码</h2><pre><code class="language-php">if ($entitlement->isActive()) {\n    return $protectedContent;\n}</code></pre><p>该内容只会在购买权益有效时由服务端返回。</p>',
    ],
];

$result = Db::transaction(function () use ($templates): array {
    $adminId = AdminUser::query()->where('status', 1)->value('id');
    $categories = Category::query()
        ->where('status', 1)
        ->with('categoryDisplayConfig')
        ->get();

    $findCategory = static function (string $type) use ($categories): ?Category {
        if ($type === 'notice') {
            return $categories->first(fn (Category $category) => $category->slug === 'notice');
        }

        $matched = $categories->first(function (Category $category) use ($type): bool {
            $config = $category->categoryDisplayConfig;
            $detailConfig = is_array($config?->detail_config) ? $config->detail_config : [];
            $detailTemplate = (string)($detailConfig['detail_template'] ?? $category->content_type ?? '');
            return $detailTemplate === $type;
        });

        if ($matched) {
            return $matched;
        }

        // The demo site historically used `articles` for its community/forum list.
        return $type === 'forum'
            ? $categories->first(fn (Category $category) => $category->slug === 'articles')
            : null;
    };

    $created = [];
    foreach ($templates as $type => $fixture) {
        $category = $findCategory($type);
        if (!$category) {
            $created[] = ['template' => $type, 'skipped' => true, 'reason' => '没有找到对应的启用分类'];
            continue;
        }

        $detailTemplate = $type === 'notice' ? 'article' : $type;
        $slug = 'demo-paid-fulltext-' . $type;
        $resource = Resource::query()->withTrashed()->where('slug', $slug)->first() ?: new Resource();
        if (method_exists($resource, 'trashed') && $resource->trashed()) {
            $resource->restore();
        }

        $resource->fill([
            'resource_no' => 'DEMO-FULLTEXT-' . strtoupper($type),
            'user_id' => null,
            'admin_id' => $adminId,
            'primary_category_id' => $category->id,
            'content_type' => $detailTemplate,
            'title' => $fixture['title'],
            'subtitle' => '不同详情模板付费查看全文演示',
            'slug' => $slug,
            'summary' => $fixture['summary'],
            'access_type' => 'paid',
            'price' => 1.00,
            'points_price' => 0,
            'allow_comment' => 1,
            'allow_download' => 0,
            'allow_preview' => 1,
            'is_featured' => 0,
            'is_top' => 0,
            'is_original' => 1,
            'status' => 2,
            'sort' => 9800,
            'published_at' => date('Y-m-d H:i:s'),
            'last_updated_at' => date('Y-m-d H:i:s'),
            'version_name' => 'DEMO-1.0',
            'language' => 'zh-CN',
            'platform' => 'all',
            'extra_data' => [
                'detail_template' => $detailTemplate,
                'test_fixture' => true,
                'fixture_type' => 'paid_fulltext',
            ],
        ])->save();

        ResourceContent::query()->updateOrCreate(
            ['resource_id' => $resource->id],
            [
                'introduction' => $fixture['summary'],
                'content' => $fixture['public'],
                'editor_type' => 'html',
                'purchase_notice' => '演示数据：支付 ¥1.00 后可永久查看完整正文。',
                'content_blocks' => [
                    [
                        'id' => 'public-intro',
                        'type' => 'public',
                        'title' => '公开内容',
                        'content' => $fixture['public'],
                    ],
                    [
                        'id' => 'paid-fulltext',
                        'type' => 'hidden',
                        'title' => '付费完整正文',
                        'access_type' => 'purchase',
                        'content' => $fixture['hidden'],
                    ],
                ],
            ]
        );

        $created[] = [
            'id' => (int)$resource->id,
            'template' => $detailTemplate,
            'category' => $category->slug,
            'title' => $resource->title,
            'path' => '/resource/' . $category->slug . '/' . $resource->id,
        ];
    }

    return $created;
});

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
