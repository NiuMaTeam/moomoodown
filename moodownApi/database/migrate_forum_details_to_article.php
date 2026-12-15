<?php

declare(strict_types=1);

$host = getenv('REMOTE_DB_HOST') ?: '127.0.0.1';
$port = getenv('REMOTE_DB_PORT') ?: '3306';
$name = getenv('REMOTE_DB_NAME') ?: 'moodown';
$user = getenv('REMOTE_DB_USER') ?: '';
$password = getenv('REMOTE_DB_PASSWORD') ?: '';

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name),
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$pdo->beginTransaction();
try {
    $articleTemplateId = $pdo->query("SELECT id FROM mo_templates WHERE code='article' AND template_type='detail' AND deleted_at IS NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
    $forumDetailIds = $pdo->query("SELECT id FROM mo_templates WHERE code='forum' AND template_type='detail'")->fetchAll(PDO::FETCH_COLUMN);

    $configsChanged = 0;
    $configs = $pdo->query('SELECT id, detail_template_id, detail_config FROM mo_category_display_configs')->fetchAll();
    $updateConfig = $pdo->prepare('UPDATE mo_category_display_configs SET detail_template_id=:template_id, detail_template_version_id=NULL, detail_config=:config, updated_at=NOW() WHERE id=:id');
    foreach ($configs as $row) {
        $config = json_decode((string)($row['detail_config'] ?? ''), true);
        $config = is_array($config) ? $config : [];
        $usesForum = (($config['detail_template'] ?? '') === 'forum')
            || in_array((int)($row['detail_template_id'] ?? 0), array_map('intval', $forumDetailIds), true);
        if (!$usesForum) continue;
        $config['detail_template'] = 'article';
        $updateConfig->execute([
            'template_id' => $articleTemplateId ?: null,
            'config' => json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'id' => (int)$row['id'],
        ]);
        $configsChanged++;
    }

    $resourcesChanged = 0;
    $resources = $pdo->query("SELECT id, content_type, extra_data FROM mo_resources WHERE deleted_at IS NULL")->fetchAll();
    $updateResource = $pdo->prepare('UPDATE mo_resources SET extra_data=:extra, updated_at=NOW() WHERE id=:id');
    foreach ($resources as $row) {
        $extra = json_decode((string)($row['extra_data'] ?? ''), true);
        $extra = is_array($extra) ? $extra : [];
        if ((string)$row['content_type'] !== 'forum' && ($extra['detail_template'] ?? '') !== 'forum') continue;
        $extra['detail_template'] = 'article';
        $updateResource->execute([
            'extra' => json_encode($extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'id' => (int)$row['id'],
        ]);
        $resourcesChanged++;
    }

    $forumTemplateDisabled = $pdo->exec("UPDATE mo_templates SET status=0, updated_at=NOW() WHERE code='forum' AND template_type='detail' AND status<>0");

    $result = [
        'category_configs_changed' => $configsChanged,
        'resources_changed' => $resourcesChanged,
        'forum_detail_templates_disabled' => $forumTemplateDisabled,
        'article_template_id' => $articleTemplateId ? (int)$articleTemplateId : null,
    ];
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $error;
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
