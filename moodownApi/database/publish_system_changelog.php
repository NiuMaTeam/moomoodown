<?php

$host = getenv('REMOTE_DB_HOST') ?: '127.0.0.1';
$port = getenv('REMOTE_DB_PORT') ?: '3306';
$name = getenv('REMOTE_DB_NAME') ?: 'moodown';
$user = getenv('REMOTE_DB_USER') ?: '';
$password = getenv('REMOTE_DB_PASSWORD') ?: '';
$resourceId = (int)($argv[1] ?? 5);
$versionMarker = 'moodown-update-20260817';

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$updateHtml = <<<'HTML'
<section data-update="moodown-update-20260817">
  <h2>Moodown 1.0 更新日志</h2>
  <p><strong>更新日期：2026 年 8 月 17 日</strong></p>
  <p>本次更新围绕内容运营、付费体系、小说阅读、用户中心、首页装修和夜间模式进行了集中完善，并修复了多个影响发布、阅读、支付和页面交互的问题。</p>

  <h3>新增功能</h3>
  <ul>
    <li><strong>首页装修：</strong>新增独立的首页设计能力，可配置轮播、快捷板块、资源列表和文字列表，并支持排序及真实分类数据。</li>
    <li><strong>导航个性化：</strong>支持导航图标、颜色、文字渐变、流光效果和角标样式配置。</li>
    <li><strong>全局搜索：</strong>新增搜索交互及搜索结果页，统一前台内容检索入口。</li>
    <li><strong>会员与支付：</strong>新增 VIP 开通、余额充值、支付宝 RSA2 支付、PC 当面付二维码、移动端拉起支付、支付订单和异步回调处理。</li>
    <li><strong>资金中心：</strong>新增余额、积分、充值记录、提现记录和支付宝提现账户管理，并补充提现手续费配置。</li>
    <li><strong>用户中心：</strong>个人资料、订单、钱包、会员、签到和消息通知统一在个人中心内容区域切换，不再频繁跳转独立页面。</li>
    <li><strong>签到与消息：</strong>签到改为弹窗交互并接入真实积分、经验和连续签到数据；站内信按未读、评论、点赞、私信和系统通知分类展示。</li>
    <li><strong>资源权限：</strong>完善免费、付费、会员专属、会员折扣、积分价格、下载授权和隐藏内容等访问组合。</li>
    <li><strong>内容块：</strong>文章详情支持“公开内容块 + 购买后可见/会员可见内容块”，后台可分别编辑，前台采用正文渐隐方式引导解锁。</li>
  </ul>

  <h3>小说与内容发布优化</h3>
  <ul>
    <li>小说源文件先保存到本地，正式发布后再进入拆章队列；百度网盘上传与拆章流程互不阻塞，任务完成后自动清理服务器暂存文件。</li>
    <li>修复小说章节列表重复、章节跳转失败、免费章节未登录无法试看及错误提示缺失的问题。</li>
    <li>新增章节统一收费规则，可设置前 N 章免费，后续章节统一使用付费购买或会员阅读。</li>
    <li>统一章节标题、阅读器目录、上一章/下一章和收费提示的字体尺寸与交互样式。</li>
    <li>公告、文章等不依赖封面的内容类型不再强制上传封面，并增加资源缺图占位图。</li>
  </ul>

  <h3>体验与界面优化</h3>
  <ul>
    <li>后台“内容运营”菜单减少一层嵌套，常用功能入口更加直接。</li>
    <li>首页设计与详情模板编辑统一纳入装修能力，编辑画布支持模块真实数据预览和上下排序。</li>
    <li>优化资源详情页发布者信息、封面布局、目录、评论、相关推荐和下载区域的滚动关系。</li>
    <li>统一前后台字体、标题、提示信息、空状态、Toast、标签页和弹窗关闭动效。</li>
    <li>精简购买模块，删除无实际意义的泛化说明，只保留价格、优惠、访问方式和操作按钮。</li>
    <li>隐藏内容采用连续正文渐隐样式，完整正文在权益校验通过后才由服务端返回。</li>
  </ul>

  <h3>夜间模式修复</h3>
  <ul>
    <li>修复夜间模式刷新时先显示白色页面、全局加载动画使用浅色主题及页面闪屏的问题。</li>
    <li>统一小说、漫画阅读器与站点夜间主题。</li>
    <li>修复首页资源卡、文字列表、标签、详情内容、购买模块、消息中心、钱包、签到和个人中心在夜间模式下的文字、图标、边框及背景颜色。</li>
  </ul>

  <h3>问题修复</h3>
  <ul>
    <li>修复未登录访问会员资源时重复弹窗、跳转 500 页面以及登录按钮失效的问题。</li>
    <li>修复错误页继承上一页面滚动位置、返回上页只改变地址但页面未恢复的问题。</li>
    <li>修复后台关闭评论功能后前台仍显示发表评论入口的问题；历史评论仍可正常查看。</li>
    <li>修复资源已完结但列表仍显示连载、卡片只能点击“详情”才能进入的问题。</li>
    <li>修复百度网盘分享信息缺少提取码、允许下载配置未在前台正确显示的问题。</li>
    <li>修复支付配置启用状态读取错误、支付宝密钥模式识别、支付二维码获取、订单落库和充值成功后余额不刷新的问题。</li>
    <li>修复后台登录跨域、测试数据自动填充、支付配置页乱码和多个表单布局错位问题。</li>
  </ul>

  <h3>后续更新</h3>
  <p>后续功能新增、体验优化、安全调整和问题修复将继续记录在本公告中，并按日期和版本追加，方便统一查看系统演进情况。</p>
</section>
<hr>
HTML;

$pdo->beginTransaction();
try {
    $query = $pdo->prepare('SELECT r.id, r.title, rc.content FROM mo_resources r JOIN mo_resource_contents rc ON rc.resource_id = r.id WHERE r.id = :id AND r.deleted_at IS NULL FOR UPDATE');
    $query->execute(['id' => $resourceId]);
    $article = $query->fetch();
    if (!$article) {
        throw new RuntimeException('Target article does not exist.');
    }
    $oldContent = (string)$article['content'];
    if (str_contains($oldContent, $versionMarker)) {
        $pdo->rollBack();
        echo "Changelog already published; no duplicate inserted.\n";
        exit(0);
    }

    $content = $updateHtml . $oldContent;
    $blocks = json_encode([[
        'id' => 'public-changelog',
        'type' => 'public',
        'title' => '系统更新日志',
        'access_type' => 'free',
        'content' => $content,
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $now = date('Y-m-d H:i:s');

    $updateResource = $pdo->prepare('UPDATE mo_resources SET title = :title, summary = :summary, last_updated_at = :now, updated_at = :now WHERE id = :id');
    $updateResource->execute([
        'title' => 'Moodown 1.0 正式上线｜系统更新日志',
        'summary' => '集中记录 Moodown 的功能新增、体验优化、安全调整和问题修复，后续版本更新将在本公告中持续追加。',
        'now' => $now,
        'id' => $resourceId,
    ]);
    $updateContent = $pdo->prepare('UPDATE mo_resource_contents SET content = :content, content_blocks = :blocks, editor_type = :editor, updated_at = :now WHERE resource_id = :id');
    $updateContent->execute([
        'content' => $content,
        'blocks' => $blocks,
        'editor' => 'html',
        'now' => $now,
        'id' => $resourceId,
    ]);
    $pdo->commit();
    echo "Published changelog to resource {$resourceId}.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
