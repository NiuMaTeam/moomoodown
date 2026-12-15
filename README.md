<p align="center">
  <img src="moodown/assets/logo.png" width="88" alt="MOODOWN Logo">
</p>

<h1 align="center">MOODOWN</h1>

<p align="center">面向数字资源站点的发布、付费下载与会员运营系统。</p>

<p align="center">
  <a href="moodown/README.md">前台说明</a> ·
  <a href="moodownAdmin/README.md">后台说明</a> ·
  <a href="moodownApi/README.md">API 说明</a> ·
  <a href="install/index.php">安装向导</a> ·
  <a href="deploy/nginx">部署配置</a>
</p>

## 能做什么

- 资源发布与管理：源码、游戏、壁纸、图文、连载多形态，支持分类、标签、多图、版本与文件树
- 付费下载：下单、支付回调、退款、会员专享与单资源授权
- 会员与成长体系：会员等级、成长值、积分、签到
- 评论互动：二级评论、表情、@提及并推送站内信、话题、敏感词自动打码
- 后台可视化装修：首页模块与详情页模板拖拽设计，画布直接渲染前台真实组件
- 用户中心：收藏、下载记录、消息中心、实名认证、钱包与提现
- 安全防护：登录失败计数与锁定、图形验证码、操作审计日志

## 界面预览

<p align="center">
  <img src="docs/screenshots/home.png" width="49%" alt="前台首页">
  <img src="docs/screenshots/login.png" width="49%" alt="前台登录 / 注册">
</p>
<p align="center"><sub>前台首页（公告弹窗可后台配置）· 登录 / 注册弹窗</sub></p>

<p align="center">
  <img src="docs/screenshots/profile.png" width="49%" alt="用户主页">
  <img src="docs/screenshots/reader-unlock.png" width="49%" alt="连载章节解锁">
</p>
<p align="center"><sub>用户主页与作品列表 · 连载章节的登录 / 会员解锁拦截</sub></p>

<p align="center">
  <img src="docs/screenshots/admin-workbench.png" width="49%" alt="后台工作台">
  <img src="docs/screenshots/admin-login.png" width="49%" alt="后台登录">
</p>
<p align="center"><sub>后台工作台（实时指标与待办）· 后台登录</sub></p>

## 技术栈

PHP 8.1+ · Webman · MySQL 8 · Redis · Nuxt 4 · Vue 3 · Vuetify · Vite

## 环境要求

后端（`moodownApi`）运行在 Webman 上，最低 PHP 8.1，必须安装 Composer 2。

| 扩展 | 要求 | 用途 |
|---|---|---|
| `pdo_mysql` | 必装 | 数据库连接 |
| `mbstring` | 必装 | 中文与多字节字符串处理 |
| `openssl` | 必装 | JWT、支付签名、SMTP SSL |
| `json` | 必装 | 接口与配置序列化 |
| `fileinfo` | 必装 | 上传文件类型识别 |
| `curl` | 必装 | 对象存储、邮件、支付、网盘接口 |
| `pcntl` / `posix` | Linux 必装 | Webman 常驻进程与平滑重启 |
| `gd` | 推荐 | 图形验证码绘制（缺失则登录验证码不可用） |
| `redis` | 推荐 | 登录限流、验证码、队列（缺失时降级为数据库模式） |
| `event` | 可选 | 高并发下更高效的事件循环 |

其它依赖：MySQL 8（`utf8mb4`）、Redis 6+、Node.js 18+（前后台构建）。

## 快速开始

```bash
# 后端依赖
cd moodownApi
composer install

# 初始化数据库（建库 + 表结构 + 初始数据 + 管理员 + 生成 .env）
cd ..
php install/index.php \
  --db-host=127.0.0.1 --db-name=moodown --db-user=root --db-pass=secret \
  --admin-user=admin --admin-pass='Admin@12345'

# 启动 API
cd moodownApi
php windows.php          # Windows
php start.php start      # Linux / macOS

# 前台
cd ../moodown
npm install
npm run dev

# 后台
cd ../moodownAdmin
npm install
npm run dev
```

浏览器访问 `/install/` 也可以走四步安装向导（环境检查 → 数据库 → 管理员 → 完成），效果与命令行一致。

## 宝塔面板部署（Linux）

参考 Webman 官方文档 [宝塔面板安装 Webman 项目](https://www.workerman.net/doc/webman/bt-install.html)，关键步骤：

1. **环境**：PHP 8.1+，按上表安装扩展；安装 Composer、MySQL 8、Redis。
2. **添加站点**：网站 → 添加站点 → 选「PHP 项目」，PHP 版本选 8.1+，根目录指向 `moodownApi`。
3. **启动命令**：`php /www/wwwroot/moodown/moodownApi/start.php start`，**不要加 `-d`**，宝塔自带守护进程。
4. **运行目录**：必须设为 `/public`，否则 `.env`、`app/` 等敏感文件会被外网直接访问。
5. **伪静态**：把请求转发到 `127.0.0.1:8787`（与 `.env` 的 `SERVER_PORT` 保持一致）：

```nginx
location ^~ / {
    proxy_set_header Host $http_host;
    proxy_set_header X-Forwarded-For $remote_addr;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_http_version 1.1;
    proxy_set_header Connection "";
    if (!-f $request_filename) {
        proxy_pass http://127.0.0.1:8787;
    }
}

location ~ \.php$ { return 404; }
location ~ ^/\.well-known/ { allow all; }
location ~ /\. { return 404; }
```

6. **runtime 权限**：`chmod -R 777 /www/wwwroot/moodown/moodownApi/runtime`（宝塔偶发以 daemon 用户拉起进程，导致无法写日志）。
7. **重启服务**：站点设置 → 服务管理 → 重启，然后访问域名验证。

前端与后台是静态站点：`npm run build` 后把 `moodown/.output/public`、`moodownAdmin/dist` 放到各自站点，刷新 404 时套用 `deploy/nginx/admin.niusir.com.rewrite.conf` 里的 `try_files` 回退规则。

## 数据库与安装

统一走 `install/`：

```bash
# 网页向导
访问 http://你的域名/install/

# 命令行
php install/index.php --db-host= --db-name= --db-user= --db-pass= --admin-user= --admin-pass=

# 手动导入（已有环境变量与管理员时）
mysql -u root -p -e "CREATE DATABASE moodown CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p moodown < install/schema.sql
mysql -u root -p moodown < install/seed.sql
```

- 目标库必须是空库，检测到 `mo_users` 会拒绝执行，避免覆盖线上数据。
- 安装完成会写入 `install/install.lock`，**装完请删除整个 `install` 目录**。
- 已有 `.env` 时，安装器备份为 `.env.bak.时间戳`，新配置写入 `.env.install` 供人工比对。

## 项目目录

```text
moodown/            前台（Nuxt 4）
moodownAdmin/       后台（Vite + Vue 3）
moodownApi/         API（Webman，端口 8787）
packages/           前后台共享的详情页组件包
install/            安装向导与初始 SQL
deploy/             部署示例（nginx SPA 回退等）
docs/               界面截图（README 引用）
```

## 部署提示

站点地址可以是公网域名、内网域名或带端口的地址，请在 `.env` 中分别配置实际的 `DB_*`、`JWT_SECRET`、`SERVER_PORT`，前台 `NUXT_API_BASE`、后台 `VITE_API_BASE_URL` 指向 API 地址，不要照抄示例里的域名。

后台登录默认“密码错误 1 次后即要求图形验证码”，阈值可通过配置项 `security.captcha_after_fails` 调整；连续失败 8 次（同账号）或 30 次（同 IP）会锁定 15 分钟。

## 许可证

[MIT License](LICENSE)
