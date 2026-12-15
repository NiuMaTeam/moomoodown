<?php

$host = getenv('REMOTE_DB_HOST') ?: '127.0.0.1';
$port = getenv('REMOTE_DB_PORT') ?: '3306';
$name = getenv('REMOTE_DB_NAME') ?: 'moodown';
$user = getenv('REMOTE_DB_USER') ?: '';
$password = getenv('REMOTE_DB_PASSWORD') ?: '';
$resourceId = (int)($argv[1] ?? 5);
$pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$pdo->beginTransaction();
try {
    $query = $pdo->prepare('SELECT content FROM mo_resource_contents WHERE resource_id = :id FOR UPDATE');
    $query->execute(['id' => $resourceId]);
    $content = (string)$query->fetchColumn();
    if ($content === '') throw new RuntimeException('Article content is empty.');

    $content = str_replace(
        '<h2 id="version-0-0-1">v0.0.1</h2><p class="version-date">更新于 2026 年 8 月 17 日</p>',
        '<h2 id="version-1-0-1">v1.0.1 · 2026.8.17</h2>',
        $content
    );
    $content = str_replace(
        '<h2 id="version-1-0">v1.0</h2><p class="version-date">正式上线于 2026 年 8 月 12 日</p>',
        '<h2 id="version-1-0">v1.0 · 2026.8.12</h2>',
        $content
    );
    $blocks = json_encode([[
        'id' => 'public-changelog', 'type' => 'public', 'title' => '系统更新日志',
        'access_type' => 'free', 'content' => $content,
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $now = date('Y-m-d H:i:s');
    $pdo->prepare('UPDATE mo_resource_contents SET content = :content, content_blocks = :blocks, updated_at = :now WHERE resource_id = :id')
        ->execute(['content' => $content, 'blocks' => $blocks, 'now' => $now, 'id' => $resourceId]);
    $pdo->prepare('UPDATE mo_resources SET version_name = :version, last_updated_at = :now, updated_at = :now WHERE id = :id')
        ->execute(['version' => 'v1.0.1', 'now' => $now, 'id' => $resourceId]);
    $pdo->commit();
    echo "Updated changelog {$resourceId} to v1.0.1.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
