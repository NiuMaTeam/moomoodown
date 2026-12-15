# MOODOWN

数字资源付费下载平台：资源发布、分类浏览、付费购买、会员权益、评论互动、后台可视化装修，一套代码跑前台 + 管理后台 + API。

## 技术栈

| 模块 | 目录 | 技术 | 默认端口 |
|---|---|---|---|
| 前台 | `moodown/` | Nuxt 4 + Vue 3 + Vuetify | 3000 |
| 后台 | `moodownAdmin/` | Vite + Vue 3 + Vuetify + Pinia | 5173 |
| API | `moodownApi/` | PHP 8.1+ / webman + Eloquent | 8787 |
| 共享组件 | `packages/detail-widgets/` | 详情页组件包，前后台共用 | — |

依赖：MySQL 8（utf8mb4）、Redis（登录限流 / 图形验证码，可降级）、Node 18+、PHP 8.1+（pdo_mysql、mbstring、gd、redis、openssl、fileinfo、curl）。

## 目录结构

```
moodown/            前台（Nuxt）
moodownAdmin/       后台（Vite + Vue）
moodownApi/         API（webman）
packages/           前后台共享的前端包
install/            安装向导 + 初始 SQL
deploy/             部署示例（nginx SPA 回退等）
```

## 安装

### 方式一：安装向导（推荐）

1. 把 API 站点根目录指向项目根（或临时用 `php -S 127.0.0.1:8080` 起在项目根）。
2. 浏览器访问 `/install/`，四步走完：环境检查 → 数据库 → 管理员 → 完成。
3. 安装器会建库、导入 `install/schema.sql` + `install/seed.sql`、创建超级管理员、生成 `moodownApi/.env`、写入 `install/install.lock`。
4. **装完立刻删除 `install/` 目录**。

### 方式二：命令行

```bash
php install/index.php \
  --db-host=127.0.0.1 --db-name=moodown --db-user=root --db-pass=secret \
  --admin-user=admin --admin-pass='Admin@12345' --admin-email=admin@example.com
```

目标库必须是空库；已有 `mo_users` 会拒绝执行，避免误覆盖生产数据。

### 方式三：手动导入

```bash
mysql -u root -p -e "CREATE DATABASE moodown CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p moodown < install/schema.sql
mysql -u root -p moodown < install/seed.sql
```

之后自行复制 `moodownApi/.env.example`、创建管理员账号（见 `install/index.php` 中的插入逻辑）。

## 启动开发环境

```bash
# API
cd moodownApi && php windows.php        # Windows；Linux/macOS 用 php start.php start

# 前台
cd moodown && npm install && npm run dev

# 后台
cd moodownAdmin && npm install && npm run dev
```

前台 `moodown/.env` 的 `NUXT_API_BASE`、后台 `moodownAdmin/.env` 的 `VITE_API_PROXY_TARGET` 指向 API 地址即可。

## 环境变量

- `moodownApi/.env`：数据库、JWT 密钥、邮件、七牛、百度网盘等，模板见 `moodownApi/.env.example`（若无该文件，按安装器生成的 `.env` 结构填写）。
- `moodown/.env`：`NUXT_API_BASE`。
- `moodownAdmin/.env`：`VITE_API_BASE_URL`、`VITE_API_PROXY_TARGET`、`VITE_FRONTEND_URL`。

## 安全提示

- 不要把 `.env`、`db-backups/`、`public/uploads/` 提交进仓库，`.gitignore` 已默认排除。
- 后台登录自带失败计数 + 锁定 + 图形验证码（配置项 `security.captcha_after_fails`，默认错 1 次即要求验证码）。
- 上线后建议把 `install/` 目录删除或改名，并限制后台路径访问来源。

## 许可证

MIT，见 `LICENSE`。
