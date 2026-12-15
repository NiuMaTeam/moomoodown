<?php
$env = parse_ini_file(dirname(__DIR__) . '/.env', false, INI_SCANNER_RAW) ?: [];
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'] ?? '127.0.0.1', $env['DB_PORT'] ?? '3306', $env['DB_NAME'] ?? ''),
    $env['DB_USER'] ?? '',
    $env['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$result = [];
foreach (['categories','category_display_configs','navigation_items','templates','resources','resource_contents','files','resource_images','resource_categories','resource_statistics'] as $table) {
    $rows = $pdo->query('SHOW COLUMNS FROM `mo_' . $table . '`')->fetchAll(PDO::FETCH_ASSOC);
    $result[$table] = array_column($rows, 'Field');
}
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
echo json_encode([
    'categories' => $pdo->query("SELECT id,name,slug,content_type,sort FROM mo_categories WHERE deleted_at IS NULL ORDER BY id")->fetchAll(PDO::FETCH_ASSOC),
    'display_configs' => $pdo->query("SELECT * FROM mo_category_display_configs ORDER BY id")->fetchAll(PDO::FETCH_ASSOC),
    'templates' => $pdo->query("SELECT * FROM mo_templates ORDER BY id")->fetchAll(PDO::FETCH_ASSOC),
    'navigation' => $pdo->query("SELECT id,location,title,target_type,target_category_id,status,sort FROM mo_navigation_items ORDER BY location,sort,id")->fetchAll(PDO::FETCH_ASSOC),
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), PHP_EOL;
