<?php

$host = getenv('REMOTE_DB_HOST') ?: '127.0.0.1';
$port = getenv('REMOTE_DB_PORT') ?: '3306';
$name = getenv('REMOTE_DB_NAME') ?: 'moodown';
$user = getenv('REMOTE_DB_USER') ?: '';
$password = getenv('REMOTE_DB_PASSWORD') ?: '';

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$statement = $pdo->prepare(<<<'SQL'
SELECT r.id, r.title, r.slug, r.summary, r.status, r.content_type, r.version_name, r.is_top, r.extra_data,
       r.primary_category_id, c.name AS category_name, c.slug AS category_slug,
       c.content_type AS category_content_type,
       rc.content, rc.content_blocks, r.published_at, r.updated_at
FROM mo_resources r
LEFT JOIN mo_categories c ON c.id = r.primary_category_id
LEFT JOIN mo_resource_contents rc ON rc.resource_id = r.id
WHERE r.id = :id AND r.deleted_at IS NULL
LIMIT 1
SQL);
$statement->execute(['id' => (int)($argv[1] ?? 5)]);
$row = $statement->fetch();
if (!$row) {
    fwrite(STDERR, "Target article not found.\n");
    exit(2);
}

echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), PHP_EOL;
