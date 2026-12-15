<?php
/**
 * MOODOWN 安装程序（单文件，无框架依赖）
 *
 * 两种用法：
 *   1) 浏览器：把 API 站点根目录指向项目根，访问 /install/ 走四步向导
 *   2) 命令行：php install/index.php --db-host=127.0.0.1 --db-name=moodown \
 *        --db-user=root --db-pass=secret --admin-user=admin --admin-pass=Admin@123
 *
 * 做的事情：建库 → 导入 schema.sql → 导入 seed.sql → 创建管理员 → 生成 moodownApi/.env → 写 install.lock
 */

declare(strict_types=1);

const MIN_PHP = '8.1.0';

$root = dirname(__DIR__);
$apiDir = $root . '/moodownApi';
$lockFile = __DIR__ . '/install.lock';
$isCli = PHP_SAPI === 'cli';

/* ------------------------------------------------------------------ 公共方法 */

function h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function sqlStatements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $quote = null;
    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];
        if ($quote !== null) {
            $buffer .= $char;
            if ($char === '\\' && $i + 1 < $length) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($char === $quote) {
                $quote = null;
            }
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $buffer .= $char;
            continue;
        }
        if ($char === '-' && substr($sql, $i, 2) === '--') {
            $end = strpos($sql, "\n", $i);
            if ($end === false) {
                break;
            }
            $i = $end;
            continue;
        }
        if ($char === ';') {
            if (trim($buffer) !== '') {
                $statements[] = trim($buffer);
            }
            $buffer = '';
            continue;
        }
        $buffer .= $char;
    }
    if (trim($buffer) !== '') {
        $statements[] = trim($buffer);
    }

    return $statements;
}

function importSql(PDO $pdo, string $file): int
{
    if (!is_file($file)) {
        throw new RuntimeException('缺少 SQL 文件：' . $file);
    }
    $count = 0;
    foreach (sqlStatements((string)file_get_contents($file)) as $statement) {
        $pdo->exec($statement);
        $count++;
    }

    return $count;
}

function checkEnvironment(string $root, string $apiDir): array
{
    $items = [];
    $items[] = ['PHP 版本 ≥ ' . MIN_PHP, version_compare(PHP_VERSION, MIN_PHP, '>='), PHP_VERSION];
    foreach (['pdo_mysql', 'mbstring', 'json', 'openssl', 'fileinfo', 'curl'] as $ext) {
        $items[] = ['扩展 ' . $ext, extension_loaded($ext), extension_loaded($ext) ? '已安装' : '缺失'];
    }
    $items[] = ['扩展 gd（图形验证码）', extension_loaded('gd'), extension_loaded('gd') ? '已安装' : '缺失，登录验证码不可用'];
    $items[] = ['扩展 redis（登录限流/验证码）', extension_loaded('redis'), extension_loaded('redis') ? '已安装' : '缺失，限流会退化为数据库模式'];
    $items[] = ['moodownApi 目录', is_dir($apiDir), $apiDir];
    $items[] = ['moodownApi 可写（生成 .env）', is_writable($apiDir), $apiDir];
    $items[] = ['runtime 可写', is_dir($apiDir . '/runtime') ? is_writable($apiDir . '/runtime') : false, $apiDir . '/runtime'];
    $items[] = ['public/uploads 可写', is_dir($apiDir . '/public/uploads') ? is_writable($apiDir . '/public/uploads') : false, $apiDir . '/public/uploads'];
    $items[] = ['install 目录可写（写锁文件）', is_writable(__DIR__), __DIR__];

    return $items;
}

function connectServer(array $db): PDO
{
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $db['host'], (int)$db['port']);
    return new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function install(array $db, array $admin, string $root, string $apiDir, string $lockFile, bool $overwriteEnv = false): array
{
    $log = [];
    $server = connectServer($db);
    $server->exec(sprintf(
        'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
        str_replace('`', '', $db['name'])
    ));
    $log[] = '数据库 ' . $db['name'] . ' 就绪';

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], (int)$db['port'], $db['name']),
        $db['user'],
        $db['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $exists = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'mo_users'")->fetchColumn();
    if ($exists > 0) {
        throw new RuntimeException('目标数据库已存在 MOODOWN 数据表，为避免覆盖请换一个空库，或先手动删除旧表');
    }

    $log[] = '导入表结构 ' . importSql($pdo, __DIR__ . '/schema.sql') . ' 条语句';
    $log[] = '导入初始数据 ' . importSql($pdo, __DIR__ . '/seed.sql') . ' 条语句';

    $now = date('Y-m-d H:i:s');
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    $stmt = $pdo->prepare('INSERT INTO mo_users (username, password_hash, nickname, pinyin, pinyin_abbr, email, status, register_source, password_changed_at, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, 1, "install", ?, ?, ?)');
    $stmt->execute([
        $admin['username'],
        password_hash($admin['password'], $algo),
        $admin['nickname'] ?: $admin['username'],
        '',
        '',
        $admin['email'] ?: null,
        $now,
        $now,
        $now,
    ]);
    $userId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO mo_admin_user_roles (user_id, role_id) VALUES (?, 1)')->execute([$userId]);
    $log[] = '创建管理员 ' . $admin['username'] . '（user_id=' . $userId . '，角色：超级管理员）';

    $env = envTemplate($db, $apiDir);
    $envPath = $apiDir . '/.env';
    if (is_file($envPath) && !$overwriteEnv) {
        $backup = $apiDir . '/.env.bak.' . date('YmdHis');
        @copy($envPath, $backup);
        if (file_put_contents($apiDir . '/.env.install', $env) === false) {
            throw new RuntimeException('写入 ' . $apiDir . '/.env.install 失败，请检查目录权限');
        }
        $log[] = '检测到已有 .env，已备份为 ' . basename($backup) . '，新配置写入 moodownApi/.env.install（确认后自行替换）';
    } else {
        if (file_put_contents($envPath, $env) === false) {
            throw new RuntimeException('写入 ' . $apiDir . '/.env 失败，请检查目录权限');
        }
        $log[] = '生成 moodownApi/.env';
    }

    file_put_contents($lockFile, 'installed at ' . $now . PHP_EOL);
    $log[] = '写入 install.lock';

    return $log;
}

function envTemplate(array $db, string $apiDir): string
{
    $jwt = base64_encode(random_bytes(72));
    $template = <<<ENV
APP_INDEX_PREFIX=
APP_API_PREFIX=api
APP_ADMIN_PREFIX=admin
SERVER_PORT=8787

DB_HOST={DB_HOST}
DB_PORT={DB_PORT}
DB_NAME={DB_NAME}
DB_USER={DB_USER}
DB_PASSWORD={DB_PASSWORD}
DB_PREFIX=mo_
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

# 发件服务（配置后邮箱验证码才可用，也可稍后在后台设置）
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=465
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME=MOODOWN

# 七牛云存储（不使用可留空，文件落本地 public/uploads）
QINIU_ACCESS_KEY=
QINIU_SECRET_KEY=
QINIU_BUCKET=
QINIU_DOMAIN=
QINIU_PREFIX=upload
QINIU_TOKEN_EXPIRE=3600
QINIU_MAX_UPLOAD_KB=10240
QINIU_ALLOWED_EXT=jpg,jpeg,png,gif,webp,svg,pdf,xls,xlsx,doc,docx,ppt,pptx,wav,mp3,txt

# JWT（安装程序随机生成，请勿泄露）
JWT_SECRET="{JWT_SECRET}"
JWT_ALGO=HS256
JWT_ADMIN_TTL=7200
JWT_ADMIN_REFRESH_TTL=604800
JWT_USER_TTL=7200
JWT_USER_REFRESH_TTL=2592000

# 百度网盘开放平台（可选）
BAIDU_PAN_APP_ID=
BAIDU_PAN_APP_KEY=
BAIDU_PAN_SECRET_KEY=
BAIDU_PAN_SIGN_KEY=
BAIDU_PAN_SHARE_SECRET=
BAIDU_PAN_REDIRECT_URI=
BAIDU_PAN_ADMIN_UI_URL=
BAIDU_PAN_APP_FOLDER=moodown
BAIDU_PAN_PATH_PREFIX=resource
BAIDU_PAN_MAX_UPLOAD_KB=2048000
BAIDU_PAN_ALLOWED_EXT=zip,rar,7z,tar,gz,iso,apk,exe,dmg,pkg,deb,rpm,msi,bin,txt

ENV;

    return strtr($template, [
        '{DB_HOST}' => $db['host'],
        '{DB_PORT}' => (string)(int)$db['port'],
        '{DB_NAME}' => $db['name'],
        '{DB_USER}' => $db['user'],
        '{DB_PASSWORD}' => $db['pass'],
        '{JWT_SECRET}' => $jwt,
    ]);
}

/* ------------------------------------------------------------------ 命令行 */

if ($isCli) {
    $options = [];
    foreach (array_slice($argv, 1) as $arg) {
        if (preg_match('/^--([a-z\-]+)=(.*)$/', $arg, $m)) {
            $options[$m[1]] = $m[2];
        }
    }

    if (is_file($lockFile) && !isset($options['force'])) {
        fwrite(STDERR, "已安装（存在 install/install.lock）。如需重装请先删除该文件。\n");
        exit(1);
    }

    foreach (checkEnvironment($root, $apiDir) as [$name, $ok, $detail]) {
        if (!$ok && str_contains($name, 'PHP 版本')) {
            fwrite(STDERR, "环境检查失败：{$name}（当前 {$detail}）\n");
            exit(1);
        }
    }

    $db = [
        'host' => $options['db-host'] ?? '127.0.0.1',
        'port' => $options['db-port'] ?? '3306',
        'name' => $options['db-name'] ?? 'moodown',
        'user' => $options['db-user'] ?? 'root',
        'pass' => $options['db-pass'] ?? '',
    ];
    $admin = [
        'username' => $options['admin-user'] ?? 'admin',
        'password' => $options['admin-pass'] ?? '',
        'nickname' => $options['admin-nickname'] ?? '超级管理员',
        'email' => $options['admin-email'] ?? '',
    ];

    if ($admin['password'] === '' || strlen($admin['password']) < 8) {
        fwrite(STDERR, "请用 --admin-pass= 指定至少 8 位的管理员密码\n");
        exit(1);
    }

    try {
        foreach (install($db, $admin, $root, $apiDir, $lockFile, isset($options['overwrite-env'])) as $line) {
            echo '[ok] ' . $line . PHP_EOL;
        }
        echo PHP_EOL . "安装完成：后台 /admin 使用 {$admin['username']} 登录，安装完成后请删除 install 目录。" . PHP_EOL;
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, '[fail] ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}

/* ------------------------------------------------------------------ 网页向导 */

session_start();

if (is_file($lockFile)) {
    http_response_code(200);
    echo '<!doctype html><meta charset="utf-8"><title>MOODOWN 已安装</title><body style="font:15px/1.7 system-ui;padding:60px;max-width:720px;margin:auto">'
        . '<h2>MOODOWN 已安装完成</h2><p>检测到 <code>install/install.lock</code>。重新安装请先删除该文件，并清空目标数据库。</p>'
        . '<p>出于安全考虑，建议安装完成后直接删除整个 <code>install</code> 目录。</p></body>';
    exit;
}

$step = $_GET['step'] ?? 'check';
$errors = [];
$notices = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'database') {
        $_SESSION['db'] = [
            'host' => trim((string)($_POST['db_host'] ?? '127.0.0.1')),
            'port' => trim((string)($_POST['db_port'] ?? '3306')),
            'name' => trim((string)($_POST['db_name'] ?? 'moodown')),
            'user' => trim((string)($_POST['db_user'] ?? 'root')),
            'pass' => (string)($_POST['db_pass'] ?? ''),
        ];
        try {
            connectServer($_SESSION['db']);
            header('Location: ?step=admin');
            exit;
        } catch (Throwable $e) {
            $errors[] = '数据库连接失败：' . $e->getMessage();
            $step = 'database';
        }
    }
    if ($action === 'install') {
        $admin = [
            'username' => trim((string)($_POST['admin_user'] ?? 'admin')),
            'password' => (string)($_POST['admin_pass'] ?? ''),
            'nickname' => trim((string)($_POST['admin_nickname'] ?? '超级管理员')),
            'email' => trim((string)($_POST['admin_email'] ?? '')),
        ];
        if (strlen($admin['password']) < 8) {
            $errors[] = '管理员密码至少 8 位';
            $step = 'admin';
        } elseif (empty($_SESSION['db'])) {
            $errors[] = '数据库配置已过期，请重新填写';
            $step = 'database';
        } else {
            try {
                $logs = install($_SESSION['db'], $admin, $root, $apiDir, $lockFile, !empty($_POST['overwrite_env']));
                $_SESSION = [];
                $step = 'done';
            } catch (Throwable $e) {
                $errors[] = '安装失败：' . $e->getMessage();
                $step = 'admin';
            }
        }
    }
}

$checks = checkEnvironment($root, $apiDir);
$blocking = array_filter($checks, fn ($c) => !$c[1] && str_contains($c[0], 'PHP 版本'));
?>
<!doctype html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MOODOWN 安装向导</title>
<style>
  :root{color-scheme:light;}
  *{box-sizing:border-box}
  body{margin:0;padding:48px 20px;background:#f4f6fa;color:#1f2937;font:15px/1.65 system-ui,-apple-system,"Segoe UI",sans-serif}
  .wrap{max-width:760px;margin:0 auto}
  h1{font-size:24px;margin:0 0 6px}
  .sub{color:#6b7280;margin:0 0 28px;font-size:14px}
  .card{background:#fff;border:1px solid #e5e9f0;border-radius:14px;padding:26px;margin-bottom:18px;box-shadow:0 8px 24px rgba(31,41,55,.06)}
  .steps{display:flex;gap:8px;margin-bottom:22px;font-size:13px;color:#9aa4b2}
  .steps b{color:#2563eb}
  table{width:100%;border-collapse:collapse;font-size:14px}
  td{padding:9px 0;border-bottom:1px solid #f0f2f6;vertical-align:top}
  td:first-child{width:52%}
  .ok{color:#15803d}.bad{color:#dc2626}.warn{color:#b45309}
  label{display:block;margin:14px 0 6px;font-size:13px;color:#374151}
  input{width:100%;height:42px;padding:0 12px;border:1px solid #d8dee9;border-radius:9px;font-size:14px;background:#fff}
  input:focus{outline:2px solid #bfd4ff;border-color:#7aa7f8}
  .row{display:flex;gap:12px}.row>div{flex:1}
  button{height:42px;margin-top:22px;padding:0 22px;border:0;border-radius:9px;background:#2563eb;color:#fff;font-size:14px;font-weight:600;cursor:pointer}
  button.secondary{background:#eef2ff;color:#2563eb}
  .hint{color:#6b7280;font-size:12.5px;margin-top:8px}
  .err{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;padding:11px 14px;border-radius:9px;font-size:13.5px;margin-bottom:14px}
  .log{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px;font-size:13.5px}
  .log li{margin:4px 0}
  code{background:#f1f5f9;padding:1px 6px;border-radius:5px;font-size:13px}
  a{color:#2563eb}
</style>
</head>
<body>
<div class="wrap">
  <h1>MOODOWN 安装向导</h1>
  <p class="sub">四步完成部署：环境检查 → 数据库 → 管理员 → 完成。安装完成后请删除 <code>install</code> 目录。</p>
  <div class="steps">
    <span><?= $step === 'check' ? '<b>1 环境检查</b>' : '1 环境检查' ?></span><span>›</span>
    <span><?= $step === 'database' ? '<b>2 数据库</b>' : '2 数据库' ?></span><span>›</span>
    <span><?= $step === 'admin' ? '<b>3 管理员</b>' : '3 管理员' ?></span><span>›</span>
    <span><?= $step === 'done' ? '<b>4 完成</b>' : '4 完成' ?></span>
  </div>

  <?php foreach ($errors as $error): ?><div class="err"><?= h($error) ?></div><?php endforeach; ?>

  <?php if ($step === 'check'): ?>
    <div class="card">
      <table>
        <?php foreach ($checks as [$name, $ok, $detail]): ?>
          <tr>
            <td><?= h($name) ?></td>
            <td class="<?= $ok ? 'ok' : 'warn' ?>"><?= $ok ? '✓ 通过' : '! 需注意' ?> <span class="hint"><?= h($detail) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </table>
      <?php if ($blocking): ?>
        <p class="hint bad">PHP 版本不满足要求，无法继续。</p>
      <?php else: ?>
        <p class="hint">gd / redis 缺失不影响安装，但登录验证码、登录限流会降级或缺功能，建议补装。</p>
        <a href="?step=database"><button type="button">下一步：填写数据库</button></a>
      <?php endif; ?>
    </div>

  <?php elseif ($step === 'database'): ?>
    <form class="card" method="post">
      <input type="hidden" name="action" value="database">
      <div class="row">
        <div><label>数据库地址</label><input name="db_host" value="<?= h($_SESSION['db']['host'] ?? '127.0.0.1') ?>" required></div>
        <div><label>端口</label><input name="db_port" value="<?= h($_SESSION['db']['port'] ?? '3306') ?>" required></div>
      </div>
      <label>数据库名（不存在会自动创建）</label><input name="db_name" value="<?= h($_SESSION['db']['name'] ?? 'moodown') ?>" required>
      <div class="row">
        <div><label>用户名</label><input name="db_user" value="<?= h($_SESSION['db']['user'] ?? 'root') ?>" required></div>
        <div><label>密码</label><input name="db_pass" type="password" value="<?= h($_SESSION['db']['pass'] ?? '') ?>"></div>
      </div>
      <p class="hint">需要该账号具备建库、建表权限；目标库必须是空库。字符集固定 utf8mb4。</p>
      <button type="submit">测试连接并继续</button>
    </form>

  <?php elseif ($step === 'admin'): ?>
    <form class="card" method="post">
      <input type="hidden" name="action" value="install">
      <label>管理员账号</label><input name="admin_user" value="admin" required>
      <div class="row">
        <div><label>登录密码（≥8 位）</label><input name="admin_pass" type="password" required minlength="8"></div>
        <div><label>昵称</label><input name="admin_nickname" value="超级管理员"></div>
      </div>
      <label>邮箱（可选）</label><input name="admin_email" type="email" placeholder="admin@example.com">
      <label style="display:flex;align-items:center;gap:8px;margin-top:16px">
        <input type="checkbox" name="overwrite_env" value="1" style="width:16px;height:16px">
        <span>覆盖已有的 moodownApi/.env（默认会备份后写入 .env.install 供人工确认）</span>
      </label>
      <p class="hint">该账号会写入 <code>mo_users</code> 并绑定“超级管理员”角色，可登录后台 <code>/admin</code>。</p>
      <button type="submit">开始安装</button>
    </form>

  <?php elseif ($step === 'done'): ?>
    <div class="card">
      <p class="ok" style="font-weight:600;margin-top:0">安装完成</p>
      <ul class="log">
        <?php foreach ($logs ?? [] as $line): ?><li><?= h($line) ?></li><?php endforeach; ?>
      </ul>
      <p class="hint">下一步：</p>
      <ul class="hint">
        <li>把 API、前台、后台三个站点按文档启动（默认 API 8787 / 前台 3000 / 后台 5173）。</li>
        <li>用刚才的账号登录后台，先在“站点设置”里改站点名称、域名与联系方式。</li>
        <li><b>务必删除 install 目录</b>，否则任何人都能重跑安装流程。</li>
      </ul>
    </div>
  <?php endif; ?>
</div>
</body>
</html>
