<?php

$host = getenv('REMOTE_DB_HOST') ?: '127.0.0.1';
$port = getenv('REMOTE_DB_PORT') ?: '3306';
$name = getenv('REMOTE_DB_NAME') ?: 'moodown';
$user = getenv('REMOTE_DB_USER') ?: '';
$password = getenv('REMOTE_DB_PASSWORD') ?: '';
$resourceId = (int)($argv[1] ?? 5);

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$pdo->beginTransaction();
try {
    $query = $pdo->prepare('SELECT content FROM mo_resource_contents WHERE resource_id = :id FOR UPDATE');
    $query->execute(['id' => $resourceId]);
    $content = (string)$query->fetchColumn();
    if ($content === '') throw new RuntimeException('Article content is empty.');

    if (!str_contains($content, 'class="update-toc"')) {
        $toc = <<<'HTML'
  <p class="version-line"><code>v1.0.0</code>首个正式版本 · 发布于 2026 年 8 月 17 日</p>
  <nav class="update-toc" aria-label="更新日志目录">
    <strong>本页目录</strong>
    <a href="#update-features">新增功能</a>
    <a href="#update-publishing">小说与内容发布</a>
    <a href="#update-experience">体验与界面</a>
    <a href="#update-dark-mode">夜间模式</a>
    <a href="#update-fixes">问题修复</a>
    <a href="#update-next">后续更新</a>
  </nav>
HTML;
        $needle = '  <p><strong>更新日期：2026 年 8 月 17 日</strong></p>';
        $content = str_replace($needle, $needle . "\n" . $toc, $content, $count);
        if ($count !== 1) throw new RuntimeException('Could not locate changelog heading.');
    }

    $headings = [
        '<h3>新增功能</h3>' => '<h3 id="update-features">新增功能</h3>',
        '<h3>小说与内容发布优化</h3>' => '<h3 id="update-publishing">小说与内容发布优化</h3>',
        '<h3>体验与界面优化</h3>' => '<h3 id="update-experience">体验与界面优化</h3>',
        '<h3>夜间模式修复</h3>' => '<h3 id="update-dark-mode">夜间模式修复</h3>',
        '<h3>问题修复</h3>' => '<h3 id="update-fixes">问题修复</h3>',
        '<h3>后续更新</h3>' => '<h3 id="update-next">后续更新</h3>',
    ];
    $content = str_replace(array_keys($headings), array_values($headings), $content);

    $blocks = json_encode([[
        'id' => 'public-changelog',
        'type' => 'public',
        'title' => '系统更新日志',
        'access_type' => 'free',
        'content' => $content,
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $now = date('Y-m-d H:i:s');
    $update = $pdo->prepare('UPDATE mo_resource_contents SET content = :content, content_blocks = :blocks, updated_at = :now WHERE resource_id = :id');
    $update->execute(['content' => $content, 'blocks' => $blocks, 'now' => $now, 'id' => $resourceId]);
    $pdo->prepare('UPDATE mo_resources SET version_name = :version, last_updated_at = :now, updated_at = :now WHERE id = :id')
        ->execute(['version' => 'v1.0.0', 'now' => $now, 'id' => $resourceId]);
    $pdo->commit();
    echo "Enhanced changelog {$resourceId} with TOC and version v1.0.0.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
