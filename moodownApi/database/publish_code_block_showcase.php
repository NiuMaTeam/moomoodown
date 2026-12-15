<?php

$host = getenv('REMOTE_DB_HOST') ?: '127.0.0.1';
$port = getenv('REMOTE_DB_PORT') ?: '3306';
$name = getenv('REMOTE_DB_NAME') ?: 'moodown';
$user = getenv('REMOTE_DB_USER') ?: '';
$password = getenv('REMOTE_DB_PASSWORD') ?: '';
$pdo = new PDO("mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4", $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$slug = 'moodown-code-block-showcase';
$title = 'Moodown 代码块展示与使用说明';
$summary = '展示 Moodown 富文本中的行内代码、HTML、CSS、JavaScript、PHP 和 Shell 代码块效果。';
$content = <<<'HTML'
<h2 id="code-overview">代码块效果说明</h2>
<p>Moodown 的文章、资源介绍和安装说明现已支持统一的代码展示样式。普通命令可以使用行内代码，例如 <code>npm run build</code>；多行代码使用代码块展示。</p>
<p>代码块采用 macOS 窗口风格，包含红、黄、绿三个控制点，支持横向滚动、移动端显示和夜间模式。</p>

<h2 id="code-html">HTML 示例</h2>
<pre><code>&lt;section class=&quot;welcome-card&quot;&gt;
  &lt;h1&gt;欢迎使用 Moodown&lt;/h1&gt;
  &lt;p&gt;发现和分享优质数字资源。&lt;/p&gt;
  &lt;button type=&quot;button&quot;&gt;立即查看&lt;/button&gt;
&lt;/section&gt;</code></pre>

<h2 id="code-css">CSS 示例</h2>
<pre><code>.welcome-card {
  display: grid;
  padding: 24px;
  border-radius: 16px;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  color: #fff;
  gap: 12px;
}

.welcome-card button {
  width: max-content;
  padding: 10px 18px;
  border: 0;
  border-radius: 999px;
}</code></pre>

<h2 id="code-javascript">JavaScript 示例</h2>
<pre><code>const loadResource = async (id) =&gt; {
  const response = await fetch(`/api/resources/${id}`)
  if (!response.ok) {
    throw new Error('资源加载失败')
  }
  return response.json()
}

loadResource(5).then(resource =&gt; {
  console.log(resource.title)
})</code></pre>

<h2 id="code-php">PHP 示例</h2>
<pre><code>&lt;?php

use app\common\model\Resource;

$resource = Resource::query()
    -&gt;where('status', 2)
    -&gt;where('is_top', 1)
    -&gt;first();

echo $resource?-&gt;title ?? '暂无置顶内容';</code></pre>

<h2 id="code-shell">Shell 示例</h2>
<pre><code># 安装依赖
npm install

# 本地开发
npm run dev

# 正式构建
npm run build

# 启动 Nuxt 服务端产物
node .output/server/index.mjs</code></pre>

<h2 id="code-usage">编辑器使用方式</h2>
<ul>
  <li>短命令或字段名使用行内代码，例如 <code>access_type</code>。</li>
  <li>多行代码使用 <code>&lt;pre&gt;&lt;code&gt;...&lt;/code&gt;&lt;/pre&gt;</code>。</li>
  <li>HTML 标签需要转义后再放入代码块，避免被浏览器当作页面元素解析。</li>
  <li>代码较长时会自动出现横向滚动条，不会撑破文章宽度。</li>
</ul>
HTML;

$pdo->beginTransaction();
try {
    $category = $pdo->query("SELECT id FROM mo_categories WHERE slug = 'notice' AND deleted_at IS NULL LIMIT 1")->fetch();
    if (!$category) throw new RuntimeException('Notice category does not exist.');
    $categoryId = (int)$category['id'];
    $source = $pdo->query('SELECT admin_id FROM mo_resources WHERE id = 5 LIMIT 1')->fetch();
    $adminId = $source && $source['admin_id'] !== null ? (int)$source['admin_id'] : null;
    $existingQuery = $pdo->prepare('SELECT id, deleted_at FROM mo_resources WHERE slug = :slug LIMIT 1');
    $existingQuery->execute(['slug' => $slug]);
    $existing = $existingQuery->fetch();
    $now = date('Y-m-d H:i:s');
    $isNew = !$existing;

    if ($existing) {
        $resourceId = (int)$existing['id'];
        $update = $pdo->prepare(<<<'SQL'
UPDATE mo_resources SET title=:title, summary=:summary, primary_category_id=:category_id,
content_type='article', access_type='free', price=0, points_price=0,
allow_comment=1, allow_download=0, allow_preview=1, status=2, is_top=0,
version_name='1.0', extra_data=:extra_data, deleted_at=NULL,
published_at=COALESCE(published_at,:now), last_updated_at=:now, updated_at=:now
WHERE id=:id
SQL);
        $update->execute([
            'title'=>$title, 'summary'=>$summary, 'category_id'=>$categoryId,
            'extra_data'=>json_encode(['detail_template'=>'article'], JSON_UNESCAPED_UNICODE),
            'now'=>$now, 'id'=>$resourceId,
        ]);
    } else {
        $insert = $pdo->prepare(<<<'SQL'
INSERT INTO mo_resources
(resource_no,admin_id,primary_category_id,content_type,title,subtitle,slug,summary,access_type,price,points_price,
 allow_comment,allow_download,allow_preview,is_featured,is_top,is_original,status,sort,published_at,last_updated_at,
 version_name,language,platform,extra_data,created_at,updated_at)
VALUES
(:resource_no,:admin_id,:category_id,'article',:title,'富文本代码样式演示',:slug,:summary,'free',0,0,
 1,0,1,0,0,1,2,0,:now,:now,'1.0','zh-CN','all',:extra_data,:now,:now)
SQL);
        $insert->execute([
            'resource_no'=>'ARTICLE-CODE-'.date('Ymd'), 'admin_id'=>$adminId, 'category_id'=>$categoryId,
            'title'=>$title, 'slug'=>$slug, 'summary'=>$summary, 'now'=>$now,
            'extra_data'=>json_encode(['detail_template'=>'article'], JSON_UNESCAPED_UNICODE),
        ]);
        $resourceId = (int)$pdo->lastInsertId();
    }

    $blocks = json_encode([[
        'id'=>'public-code-showcase', 'type'=>'public', 'title'=>'代码展示',
        'access_type'=>'free', 'content'=>$content,
    ]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $contentQuery = $pdo->prepare('SELECT id FROM mo_resource_contents WHERE resource_id=:id LIMIT 1');
    $contentQuery->execute(['id'=>$resourceId]);
    if ($contentQuery->fetchColumn()) {
        $pdo->prepare("UPDATE mo_resource_contents SET introduction=:summary,content=:content,content_blocks=:blocks,editor_type='html',updated_at=:now WHERE resource_id=:id")
            ->execute(['summary'=>$summary,'content'=>$content,'blocks'=>$blocks,'now'=>$now,'id'=>$resourceId]);
    } else {
        $pdo->prepare("INSERT INTO mo_resource_contents (resource_id,introduction,content,content_blocks,editor_type,created_at,updated_at) VALUES (:id,:summary,:content,:blocks,'html',:now,:now)")
            ->execute(['id'=>$resourceId,'summary'=>$summary,'content'=>$content,'blocks'=>$blocks,'now'=>$now]);
    }

    $relation = $pdo->prepare('SELECT id FROM mo_resource_categories WHERE resource_id=:resource_id AND category_id=:category_id LIMIT 1');
    $relation->execute(['resource_id'=>$resourceId,'category_id'=>$categoryId]);
    if (!$relation->fetchColumn()) {
        $pdo->prepare('INSERT INTO mo_resource_categories (resource_id,category_id,is_primary,sort,created_at) VALUES (:resource_id,:category_id,1,0,:now)')
            ->execute(['resource_id'=>$resourceId,'category_id'=>$categoryId,'now'=>$now]);
        if ($isNew) $pdo->prepare('UPDATE mo_categories SET resource_count=resource_count+1,updated_at=:now WHERE id=:id')->execute(['now'=>$now,'id'=>$categoryId]);
    }

    // The system changelog remains the single pinned notice.
    $pdo->prepare('UPDATE mo_resources SET is_top=0,updated_at=:now WHERE primary_category_id=:category_id AND id<>5 AND deleted_at IS NULL')
        ->execute(['now'=>$now,'category_id'=>$categoryId]);
    $pdo->prepare('UPDATE mo_resources SET is_top=1,sort=9999,updated_at=:now WHERE id=5 AND deleted_at IS NULL')
        ->execute(['now'=>$now]);

    $pdo->commit();
    echo json_encode(['id'=>$resourceId,'slug'=>$slug,'title'=>$title,'pinned_resource_id'=>5], JSON_UNESCAPED_UNICODE), PHP_EOL;
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
}
