<?php

$host = getenv('DB_HOST') ?: getenv('REMOTE_DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: getenv('REMOTE_DB_PORT') ?: '3306';
$name = getenv('DB_NAME') ?: getenv('REMOTE_DB_NAME') ?: 'moodown';
$user = getenv('DB_USER') ?: getenv('REMOTE_DB_USER') ?: '';
$password = getenv('DB_PASSWORD') ?: getenv('REMOTE_DB_PASSWORD') ?: '';
$resourceId = (int)($argv[1] ?? 5);
$marker = 'moodown-update-v1.0.2';

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$updateHtml = <<<'HTML'
<section data-update="moodown-update-v1.0.2">
  <h2>v1.0.2 · 2026.8.21</h2>
  <p>本次更新主要完善会员体系、付费内容保护、支付配置、头像同步及前端启动稳定性。</p>

  <h3>前台启动与稳定性</h3>
  <ul>
    <li>关闭 <code>experimental.appManifest</code>，减少开发环境下的 <code>#app-manifest</code> 报错。</li>
    <li>默认关闭 Nuxt DevTools，减轻项目冷启动负担。</li>
    <li>API 请求增加 8 秒超时，后端不可用时不再长时间卡住页面。</li>
    <li>增加 <code>/collection/[slug]</code> 兼容页面。</li>
    <li>修正种子 Banner 跳转地址，将 <code>/collection/weekly-games</code> 调整为 <code>/category/games</code>。</li>
    <li>修复夜间模式下错误页面显示异常的问题。</li>
    <li>完善前后台正式接口地址及跨域配置。</li>
  </ul>

  <h3>会员后台</h3>
  <ul>
    <li>VIP 档位和用户等级支持上传徽章图标，列表同步展示档位图标。</li>
    <li>修复售价、原价输入框错位及宽度异常。</li>
    <li>会员权益调整为可排序的文本配置，清理不合理的固定 JSON 权益字段。</li>
    <li>删除会员档位时增加订单、用户会员、访问规则等关联检查，并为数据库外键 1451 错误提供明确提示。</li>
    <li>清理无效的白银会员档位及关联配置。</li>
  </ul>

  <h3>会员开通弹窗</h3>
  <ul>
    <li>将独立 VIP 页面调整为全局会员开通弹窗，并删除废弃的 <code>pages/vip.vue</code>。</li>
    <li>重新设计会员档位、权益说明、价格和支付方式布局。</li>
    <li>会员档位使用后台上传的徽章图标作为卡片视觉元素，切换档位时自动匹配主题渐变。</li>
    <li>优化弹窗宽度、透明边框、卡通装饰图层和按钮遮挡问题。</li>
    <li>支付方式改为读取后台真实配置，支持支付宝与余额支付状态联动。</li>
  </ul>

  <h3>用户头像同步</h3>
  <ul>
    <li>修复用户上传头像后，顶部用户菜单仍显示默认蓝色头像的问题。</li>
    <li>修复会员开通弹窗未同步最新用户头像的问题。</li>
    <li>用户资料接口补充头像文件关联加载，打开会员弹窗时自动刷新当前用户资料。</li>
    <li>用户菜单与会员弹窗改用稳定图片渲染，避免隐藏浮层内图片懒加载失效。</li>
  </ul>

  <h3>支付配置</h3>
  <ul>
    <li>站点公开接口增加可用支付方式配置。</li>
    <li>前台支付入口与后台支付总开关、支付宝开关和微信开关联动。</li>
    <li>修复后台已经启用支付宝，但前台会员弹窗仍不显示的问题。</li>
    <li>余额支付保持独立，不依赖第三方支付网关开关。</li>
  </ul>

  <h3>付费内容与资源安全</h3>
  <ul>
    <li>支持普通内容与隐藏内容分块存储。</li>
    <li>未购买用户只接收公开正文和隐藏内容预览，完整受保护内容在权益验证通过后返回。</li>
    <li>付费内容采用“公开正文、模糊预览、解锁入口”的连续阅读形式。</li>
    <li>支持购买资源后查看隐藏正文，以及会员有效期内查看会员专属正文。</li>
    <li>统一未登录、购买权益和会员权益判断，修复免费资源及免费章节访问异常。</li>
  </ul>

  <h3>文章详情</h3>
  <ul>
    <li>文章详情支持公开内容与付费隐藏内容组合展示。</li>
    <li>代码块增加语法高亮、macOS 风格窗口装饰和复制按钮。</li>
    <li>修复行内代码宽度不足时提前换行的问题。</li>
    <li>优化文章目录的标题提取、时间轴、滚动定位和当前版本状态。</li>
    <li>文章底部增加点赞、分享和收藏操作。</li>
    <li>取消文章详情顶部重复展示列表封面，正文内上传的图片继续正常展示。</li>
  </ul>

  <h3>鉴权与其他修复</h3>
  <ul>
    <li>强制登录接口统一交由 <code>ApiAuthMiddleware</code> 验证，业务逻辑通过 <code>ApiPresenter::authId()</code> 获取当前用户。</li>
    <li><code>MembershipLogic</code>、<code>PaymentLogic</code> 和 <code>UserLogic</code> 按统一鉴权规范整理。</li>
    <li>修复 <code>UserMobileDashboard.vue</code> 编码损坏造成的模板语法错误。</li>
    <li>完善会员相关组件的夜间模式显示。</li>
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
        echo "v1.0.2 already exists; no duplicate inserted.\n";
        exit(0);
    }

    $backupDir = dirname(__DIR__) . '/runtime/changelog-backups';
    if (!is_dir($backupDir) && !mkdir($backupDir, 0750, true) && !is_dir($backupDir)) {
        throw new RuntimeException('Unable to create changelog backup directory.');
    }
    $backupFile = $backupDir . '/resource-' . $resourceId . '-before-v1.0.2-' . date('Ymd-His') . '.html';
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
        ->execute(['version' => 'v1.0.2', 'now' => $now, 'id' => $resourceId]);

    $pdo->commit();
    echo "Appended v1.0.2 to resource {$resourceId}. Backup: {$backupFile}\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
