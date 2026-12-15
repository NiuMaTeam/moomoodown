<?php

$env = parse_ini_file(dirname(__DIR__) . '/.env', false, INI_SCANNER_RAW) ?: [];
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'] ?? '127.0.0.1', $env['DB_PORT'] ?? '3306', $env['DB_NAME'] ?? ''),
    $env['DB_USER'] ?? '',
    $env['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$pdo->beginTransaction();
try {
    $query = $pdo->query("SELECT id FROM mo_categories WHERE slug IN ('articles','multi-gallery') ORDER BY slug='articles' DESC LIMIT 1");
    $categoryId = (int)$query->fetchColumn();
    if (!$categoryId) {
        throw new RuntimeException('Demo category not found');
    }

    $pdo->prepare("UPDATE mo_categories SET name='图文资源',slug='articles',description='社区帖子、图文附件与互动内容',content_type='forum',theme_color='#ef6c78',seo_title='图文资源',seo_keywords='图文,社区,论坛',seo_description='社区图文帖子与附件内容',updated_at=NOW() WHERE id=:id")
        ->execute(['id' => $categoryId]);

    $config = json_encode([
        'menu_icon' => 'PhNewspaper',
        'show_count' => 1,
        'allow_submit' => 0,
        'list_template' => 'forum',
    ], JSON_UNESCAPED_UNICODE);
    $pdo->prepare("UPDATE mo_category_display_configs SET load_mode='pagination',page_size=12,list_config=:config,updated_at=NOW() WHERE category_id=:id")
        ->execute(['config' => $config, 'id' => $categoryId]);

    $pdo->prepare("UPDATE mo_category_display_configs SET detail_config=:config,updated_at=NOW() WHERE category_id=:id")
        ->execute(['config' => json_encode(['detail_template' => 'forum'], JSON_UNESCAPED_UNICODE), 'id' => $categoryId]);

    $pdo->prepare("UPDATE mo_resources SET content_type='forum',extra_data='{}',updated_at=NOW() WHERE primary_category_id=:id AND slug LIKE 'gallery-%'")
        ->execute(['id' => $categoryId]);

    $pdo->prepare("UPDATE mo_navigation_items SET title='图文资源',icon_name='PhNewspaper',target_category_id=:id,updated_at=NOW() WHERE location='header' AND (target_category_id=:id OR title='多图展示')")
        ->execute(['id' => $categoryId]);

    $pdo->commit();
    echo json_encode(['category_id' => $categoryId, 'slug' => 'articles', 'list_template' => 'forum', 'detail_template' => 'forum'], JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}
