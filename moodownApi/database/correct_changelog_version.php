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

    // Navigation belongs to the page component, never to stored rich text.
    $content = preg_replace('/\s*<nav class="update-toc"[\s\S]*?<\/nav>\s*/u', "\n", $content, 1);
    $content = str_replace(
        '<p class="version-line"><code>v1.0.0</code>首个正式版本 · 发布于 2026 年 8 月 17 日</p>',
        '<p class="version-line"><code>v0.0.1</code>首次增量更新 · 发布于 2026 年 8 月 17 日</p>',
        $content
    );

    $blocks = json_encode([[
        'id' => 'public-changelog',
        'type' => 'public',
        'title' => '系统更新日志',
        'access_type' => 'free',
        'content' => $content,
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $now = date('Y-m-d H:i:s');
    $pdo->prepare('UPDATE mo_resource_contents SET content = :content, content_blocks = :blocks, updated_at = :now WHERE resource_id = :id')
        ->execute(['content' => $content, 'blocks' => $blocks, 'now' => $now, 'id' => $resourceId]);
    $pdo->prepare('UPDATE mo_resources SET version_name = :version, last_updated_at = :now, updated_at = :now WHERE id = :id')
        ->execute(['version' => 'v0.0.1', 'now' => $now, 'id' => $resourceId]);
    $pdo->commit();
    echo "Corrected changelog {$resourceId} to v0.0.1 and removed stored TOC.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
