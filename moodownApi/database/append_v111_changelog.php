<?php

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$name = getenv('DB_NAME') ?: 'moodown';
$user = getenv('DB_USER') ?: '';
$password = getenv('DB_PASSWORD') ?: '';
$resourceId = (int)($argv[1] ?? 5);
$marker = 'moodown-update-v1.1.1';

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$updateHtml = <<<'HTML'
<section data-update="moodown-update-v1.1.1">
  <h2 id="version-1-1-1">v1.1.1 · 2026.8.26</h2>
  <p>本次更新完成前台框架升级与构建链路优化，并重点改善手机端登录体验、依赖安全和生产构建稳定性。</p>

  <h3>手机端登录体验</h3>
  <ul>
    <li>手机端登录由全屏页面调整为紧凑型居中弹窗，减少界面割裂感。</li>
    <li>适配刘海屏、安全区域和软键盘，内容过高时仅在弹窗内部滚动。</li>
    <li>压缩顶部插画、标题、表单和操作按钮间距，使小屏设备操作更加集中。</li>
    <li>手机端输入框字号统一为 16px，解决 iOS Safari 点击输入框时页面自动放大的问题。</li>
    <li>保留浏览器双指缩放能力，不通过禁用缩放影响无障碍访问。</li>
  </ul>

  <h3>Nuxt 4 框架升级</h3>
  <ul>
    <li>前台从 Nuxt 3.21 升级至 Nuxt 4.5.2，进入当前正式维护版本。</li>
    <li>构建链路升级至 Vite 8 与 Rolldown 1.2，并保持现有页面、组件和接口目录兼容。</li>
    <li>迁移阶段保留已验证的项目目录结构，避免一次性移动大量业务文件影响线上功能。</li>
    <li>修复 Nuxt 与 Vuetify 的 <code>useLayout</code> 自动导入命名冲突。</li>
    <li>升级 Vuetify Nuxt 模块并启用组合式函数前缀，消除框架 API 覆盖风险。</li>
  </ul>

  <h3>构建速度与产物优化</h3>
  <ul>
    <li>Sass 编译器切换为官方推荐的 <code>sass-embedded</code>。</li>
    <li>移除项目中重复安装的路由依赖，统一使用 Nuxt 管理的 Vue Router。</li>
    <li>客户端生产构建由约 23 秒缩短至约 10 秒，服务端构建由约 15 秒缩短至约 10 秒。</li>
    <li>最大公共 JavaScript 分包由约 727KB 降至约 444KB，改善首次下载与解析成本。</li>
    <li>消除原有 Vuetify CSS <code>@layer</code> 压缩警告及重复 <code>useLayout</code> 提示。</li>
  </ul>

  <h3>依赖与安全维护</h3>
  <ul>
    <li>重建并去重前端依赖锁文件，清理旧版依赖残留。</li>
    <li>修复 Nuxt 旧版本以及 <code>brace-expansion</code>、<code>nanoid</code> 等依赖安全问题。</li>
    <li>完成生产依赖审计，当前 <code>npm audit</code> 检查结果为 0 个已知漏洞。</li>
    <li>完成 Nuxt 4 类型生成、生产构建和本地 SSR 首页响应验证。</li>
  </ul>
</section>
<hr>
HTML;

$pdo->beginTransaction();
try {
    $query = $pdo->prepare('SELECT content FROM mo_resource_contents WHERE resource_id = :id FOR UPDATE');
    $query->execute(['id' => $resourceId]);
    $oldContent = (string)$query->fetchColumn();
    if ($oldContent === '') {
        throw new RuntimeException('Target changelog content is empty.');
    }
    if (str_contains($oldContent, $marker)) {
        $pdo->rollBack();
        echo "v1.1.1 already exists; no duplicate inserted.\n";
        exit(0);
    }

    $backupDir = dirname(__DIR__) . '/runtime/changelog-backups';
    if (!is_dir($backupDir) && !mkdir($backupDir, 0750, true) && !is_dir($backupDir)) {
        throw new RuntimeException('Unable to create changelog backup directory.');
    }
    $backupFile = $backupDir . '/resource-' . $resourceId . '-before-v1.1.1-' . date('Ymd-His') . '.html';
    if (file_put_contents($backupFile, $oldContent) === false) {
        throw new RuntimeException('Unable to back up existing changelog content.');
    }

    $content = $updateHtml . $oldContent;
    $blocks = json_encode([[
        'id' => 'public-changelog',
        'type' => 'public',
        'title' => '系统更新日志',
        'access_type' => 'free',
        'content' => $content,
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $now = date('Y-m-d H:i:s');

    $pdo->prepare('UPDATE mo_resource_contents SET content = :content, content_blocks = :blocks, editor_type = :editor, updated_at = :now WHERE resource_id = :id')
        ->execute(['content' => $content, 'blocks' => $blocks, 'editor' => 'html', 'now' => $now, 'id' => $resourceId]);
    $pdo->prepare('UPDATE mo_resources SET version_name = :version, last_updated_at = :now, updated_at = :now WHERE id = :id')
        ->execute(['version' => 'v1.1.1', 'now' => $now, 'id' => $resourceId]);

    $pdo->commit();
    echo "Appended v1.1.1 to resource {$resourceId}. Backup: {$backupFile}\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
