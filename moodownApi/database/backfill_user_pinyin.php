<?php
/**
 * 回填/刷新用户昵称拼音索引（可重复执行）。
 *
 * 用法：php database/backfill_user_pinyin.php
 * 依赖：database/add_user_pinyin_index.sql 已执行；vendor 已安装 overtrue/pinyin。
 */
require __DIR__ . '/../vendor/autoload.php';

use app\common\service\PinyinService;

$host = getenv('DB_HOST') ?: '127.0.0.1';
$name = getenv('DB_NAME') ?: 'moodown';
$user = getenv('DB_USER') ?: 'moodown';
$pass = getenv('DB_PASSWORD') ?: 'moodown';
$prefix = getenv('DB_PREFIX') ?: 'mo_';

$pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass);
$table = $prefix . 'users';
$rows = $pdo->query("SELECT id, nickname, pinyin, pinyin_abbr FROM `{$table}` WHERE deleted_at IS NULL")->fetchAll(PDO::FETCH_ASSOC);
$update = $pdo->prepare("UPDATE `{$table}` SET pinyin = ?, pinyin_abbr = ? WHERE id = ?");

$changed = 0;
foreach ($rows as $row) {
    [$full, $abbr] = PinyinService::index((string)$row['nickname']);
    if ($full === $row['pinyin'] && $abbr === $row['pinyin_abbr']) continue;
    $update->execute([$full, $abbr, $row['id']]);
    $changed++;
}

echo "total=" . count($rows) . " updated={$changed}\n";
