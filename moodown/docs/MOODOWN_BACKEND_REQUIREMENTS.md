# MOODOWN 数字资源付费下载平台——后端需求与数据库设计

> 文档用途：交给 Cursor 或后端开发人员，用于创建 MOODOWN 后端 API、数据库迁移、业务服务与管理端接口。  
> 文档版本：v1.0  
> 更新日期：2026-08-03  
> 当前阶段：前端原型已建立，后端尚未接入。

## 1. 项目背景

MOODOWN 是一个支持多种数字内容形态的资源发布、付费购买和下载平台。平台不是单一“网盘下载站”，而是一个可配置的数字内容 CMS 与交易系统。

前台用户可以浏览、搜索、收藏、购买和下载以下资源：

- 游戏资源
- 网站源码、应用源码、代码模板
- 小说
- 漫画
- 动漫与视频
- 图片、壁纸、插画和设计素材
- 应用软件
- 纯文字帖子、公告和社区内容

不同分类可以由后台配置不同的列表模板、详情模板和加载方式。例如：

- 游戏、源码、应用：封面卡片列表 + 标准/源码详情页。
- 小说、漫画：图文列表 + 阅读详情页 + 章节付费。
- 图片、壁纸：瀑布流列表 + 图集详情页。
- 社区帖子、公告：纯文字列表 + 文章详情页。

项目包含三部分：

1. `moodown`：Nuxt/Vue 前台站点。
2. `moodownAdmin`：Vue 3 + Vite + Vuetify 管理后台。
3. PHP 后端 API：本需求文档要实现的部分。

## 2. 技术建议

后端建议使用开发者熟悉的 PHP 技术栈，不强制 TypeScript/NestJS。

推荐组合：

- PHP 8.2+
- Webman / Hyperf / ThinkPHP 8 三选一
- MySQL 8.0+
- Redis 7+
- JWT 或服务端 Token 认证
- RESTful JSON API
- 本地磁盘、阿里云 OSS、腾讯云 COS、S3 兼容存储可切换
- 队列用于邮件、文件解析、转码、统计汇总等任务

选择建议：

- 需要 Windows 本地直接开发：优先 Webman 或 ThinkPHP。
- 部署环境为 Linux/Docker，且需要高并发与队列：可使用 Hyperf。

后端必须保持分层，禁止把主要业务全部写在 Controller：

```text
Controller -> Request/Validator -> Service -> Repository/Model -> Database
                                  -> Event/Queue
```

## 3. 项目目标

### 3.1 MVP 目标

- 邮箱验证码注册、密码登录、模拟第三方登录入口。
- 前后台 Token 认证。
- 分类与模板配置。
- 资源创建、编辑、审核、发布和下架。
- 图片、压缩包和普通附件上传。
- 资源价格、会员价格和免费资源配置。
- 订单创建、模拟支付、购买权限校验。
- 已购资源下载。
- 小说/漫画章节管理和章节付费权限。
- 点赞、收藏、评论和回复。
- 首页轮播、推荐区和网站设置。
- 用户中心、订单记录、收藏记录、下载记录。
- 后台工作台和基础统计。

### 3.2 后续阶段

- 微信、QQ、支付宝真实 OAuth。
- 微信支付、支付宝支付。
- 百度网盘、阿里云盘等外链管理。
- 自动解压并生成源码文件目录。
- 视频转码与试看。
- 创作者入驻、佣金和提现。
- 优惠券、积分、签到和推广分佣。
- Elasticsearch/Meilisearch 全文搜索。
- 多语言和多站点。

## 4. 用户角色

系统初期为个人运营站，不需要复杂 RBAC，但代码层面需要保留角色字段。

| 角色 | 标识 | 权限 |
|---|---|---|
| 游客 | guest | 浏览公开内容、搜索、查看免费章节 |
| 注册用户 | user | 评论、收藏、购买、下载已购资源 |
| 会员 | vip | 根据会员等级获得折扣或免费权限 |
| 作者 | creator | 后续阶段发布资源、查看收入 |
| 管理员 | admin | 进入后台并管理全站数据 |

管理员接口统一使用 `/api/admin/*`，用户接口使用 `/api/v1/*`。

## 5. API 通用规范

### 5.1 基础规则

- API 前缀：`/api/v1`
- 管理端前缀：`/api/admin`
- 数据格式：`application/json; charset=utf-8`
- 时间格式：ISO 8601，例如 `2026-08-03T12:30:00+08:00`
- 数据库统一保存 UTC 时间，响应时按站点时区转换。
- 主键可用 `BIGINT UNSIGNED` 自增；对外可增加 UUID/雪花 ID。
- 金额使用 `DECIMAL(12,2)`，禁止使用 float。

### 5.2 标准响应

```json
{
  "code": 0,
  "message": "success",
  "data": {},
  "request_id": "01J..."
}
```

分页响应：

```json
{
  "code": 0,
  "message": "success",
  "data": {
    "items": [],
    "pagination": {
      "page": 1,
      "page_size": 20,
      "total": 100,
      "total_pages": 5
    }
  }
}
```

### 5.3 错误码建议

| code | 含义 |
|---:|---|
| 0 | 成功 |
| 40001 | 参数验证失败 |
| 40101 | 未登录或 Token 失效 |
| 40301 | 无访问权限 |
| 40302 | 资源尚未购买 |
| 40303 | 会员等级不足 |
| 40401 | 数据不存在 |
| 40901 | 数据重复或状态冲突 |
| 42201 | 业务规则校验失败 |
| 42901 | 请求过于频繁 |
| 50001 | 系统内部错误 |

### 5.4 列表参数

- `page`：页码，默认 1。
- `page_size`：每页数量，默认按分类配置。
- `keyword`：搜索词。
- `sort`：排序字段。
- `order`：`asc` 或 `desc`。
- `status`：状态筛选。
- 其他筛选项按分类配置传入。

## 6. 核心业务模块

### 6.1 认证与账户

- 邮箱验证码注册。
- 用户名/邮箱 + 密码登录。
- 记住登录状态。
- 忘记密码、邮件重置密码。
- 登录后返回用户资料、Token 和刷新 Token。
- 人机验证预留 Turnstile、hCaptcha、极验等 Provider。
- 登录成功后支持 `redirect` 参数回到原页面，不能固定跳转个人中心。
- 退出登录只清理登录状态，不强制跳回首页。

### 6.2 分类与模板

管理员可创建多级分类，并配置：

- 分类名称、slug、父级、图标、说明、排序和状态。
- 列表模板。
- 详情模板。
- 加载方式：分页、无限滚动、点击加载更多。
- 每页数量。
- 是否显示资源数量。
- 是否允许用户投稿。
- SEO 标题、关键词和描述。
- 分类专属筛选条件。

列表模板枚举：

| 标识 | 名称 | 用途 |
|---|---|---|
| resource-card | 资源卡片 | 游戏、源码、应用 |
| cover-list | 图文列表 | 小说、漫画、资讯 |
| masonry | 图片瀑布流 | 图片、壁纸、素材 |
| text-forum | 纯文字列表 | 社区帖子、公告 |

详情模板枚举：

| 标识 | 名称 | 用途 |
|---|---|---|
| standard | 标准资源详情 | 普通游戏、应用、资源 |
| source | 源码详情 | 环境、版本、文件目录 |
| reader | 阅读详情 | 小说、漫画、章节 |
| gallery | 图集详情 | 多图与原图下载 |
| video | 视频详情 | 动漫、视频、试看 |

### 6.3 资源管理

资源通用字段：

- 分类、作者、标题、slug、摘要、正文。
- 封面、多图、标签。
- 资源类型和详情模板。
- 发布状态、审核状态、可见范围。
- 原价、普通会员价、VIP/SVIP 价格。
- 免费、单次购买、会员免费等销售模式。
- 浏览、点赞、收藏、评论、购买、下载统计。
- SEO 信息。

源码类额外字段：

- 版本号、更新时间。
- 技术栈、运行环境、系统要求。
- 演示地址、文档地址。
- 压缩包及文件目录树。
- 更新日志。

阅读类额外字段：

- 作者、连载状态、字数/页数、章节总数。
- 免费章节数量。
- 单章价格、全本价格。
- 章节内容或漫画图片列表。

### 6.4 文件上传与目录解析

上传流程建议：

1. 客户端请求上传凭证。
2. 服务端创建上传任务。
3. 客户端直传本地服务器或对象存储。
4. 上传完成后回调服务端确认。
5. 服务端异步读取文件元数据。
6. 压缩包可进入队列，安全解压到临时目录并生成目录树。
7. 保存文件目录 JSON，临时文件及时清理。

安全要求：

- 校验 MIME、扩展名、大小和文件签名。
- 禁止路径穿越，例如 `../`。
- 解压限制文件数量、总大小和嵌套深度，防止压缩炸弹。
- 下载真实地址不得直接公开。
- 下载接口生成短期签名 URL 或通过服务端鉴权转发。
- 私有资源默认使用私有 Bucket。

### 6.5 交易与权限

资源支持以下购买模式：

- 免费资源。
- 固定价格购买。
- 普通会员折扣。
- VIP 折扣或免费。
- SVIP 折扣或免费。
- 单章购买。
- 全本购买。

权限判断顺序：

1. 管理员直接允许。
2. 资源是否免费。
3. 用户是否已购买资源/章节。
4. 用户当前会员等级是否包含免费权限。
5. 是否在免费预览范围内。
6. 否则返回需要登录或购买。

订单状态：

- pending：待支付。
- paid：已支付。
- cancelled：已取消。
- refunded：已退款。
- closed：已关闭。

订单支付必须保证幂等。支付回调需要验证签名、金额和订单状态，并在事务中完成支付记录与购买权益发放。

### 6.6 互动系统

- 点赞、取消点赞。
- 收藏、取消收藏。
- 评论、回复、多级回复。
- 评论中支持 `@用户`、`#话题`、Emoji 文本。
- 当前阶段禁止评论上传图片。
- 游客可浏览，登录后才能评论。
- 评论状态支持正常、待审核、隐藏、删除。
- 分享接口生成分享链接和二维码内容。

### 6.7 首页与网站配置

- 轮播图：单图时为纯图片，多图时轮播。
- 首页分类入口。
- 最新发布。
- 推荐资源。
- 首页模块可排序、启用、禁用。
- Logo、网站名称、备案、联系方式、默认 SEO。
- 主题色、背景图等前台配置。
- 配置建议存数据库并通过 Redis 缓存。

## 7. 数据库设计

### 7.1 通用约定

- 数据库：MySQL 8.0，字符集 `utf8mb4`，排序规则建议 `utf8mb4_0900_ai_ci`。
- 所有表使用 InnoDB。
- 常规表包含 `id`、`created_at`、`updated_at`。
- 需要软删除的内容表包含 `deleted_at`。
- 状态字段使用 `TINYINT` 或短字符串枚举，并在代码中定义常量。
- JSON 只保存变化频繁、结构不固定的配置；可检索字段必须独立成列。

### 7.2 用户与认证

#### `users`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | BIGINT UNSIGNED PK | 用户 ID |
| username | VARCHAR(50) UNIQUE | 用户名 |
| email | VARCHAR(190) UNIQUE | 邮箱 |
| phone | VARCHAR(30) NULL | 手机号 |
| password_hash | VARCHAR(255) | 密码哈希 |
| nickname | VARCHAR(80) | 昵称 |
| avatar_file_id | BIGINT NULL | 头像文件 |
| role | VARCHAR(20) | user/creator/admin |
| status | TINYINT | 0禁用、1正常 |
| email_verified_at | DATETIME NULL | 邮箱验证时间 |
| last_login_at | DATETIME NULL | 最后登录时间 |
| last_login_ip | VARCHAR(45) NULL | 登录 IP |
| profile | JSON NULL | 简介、地区等扩展资料 |
| created_at/updated_at/deleted_at | DATETIME | 时间字段 |

索引：`email`、`username`、`status`、`created_at`。

#### `user_oauth_accounts`

`id, user_id, provider, provider_user_id, union_id, access_token_encrypted, refresh_token_encrypted, expires_at, created_at, updated_at`

唯一索引：`(provider, provider_user_id)`。

#### `email_verification_codes`

`id, email, scene, code_hash, attempts, expires_at, used_at, ip, created_at`

`scene`：register/reset_password/bind_email。

#### `auth_tokens`

用于刷新 Token 和多设备退出：

`id, user_id, token_hash, device_name, ip, expires_at, revoked_at, created_at`

### 7.3 分类与模板

#### `categories`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | BIGINT UNSIGNED PK | 分类 ID |
| parent_id | BIGINT NULL INDEX | 父级分类 |
| name | VARCHAR(100) | 分类名称 |
| slug | VARCHAR(120) UNIQUE | URL 标识 |
| icon | VARCHAR(100) NULL | MDI 图标名称 |
| description | VARCHAR(500) NULL | 分类说明 |
| list_template | VARCHAR(40) | 列表模板 |
| detail_template | VARCHAR(40) | 详情模板 |
| load_mode | VARCHAR(20) | pagination/infinite/load-more |
| page_size | SMALLINT UNSIGNED | 每页数量 |
| show_count | TINYINT | 是否显示资源数 |
| allow_submit | TINYINT | 是否允许投稿 |
| filter_schema | JSON NULL | 分类筛选字段配置 |
| seo_title | VARCHAR(190) NULL | SEO 标题 |
| seo_keywords | VARCHAR(255) NULL | 关键词 |
| seo_description | VARCHAR(500) NULL | 描述 |
| sort_order | INT | 排序 |
| status | TINYINT | 0停用、1启用 |
| created_at/updated_at/deleted_at | DATETIME | 时间字段 |

索引：`parent_id`、`status`、`sort_order`、唯一索引 `slug`。

### 7.4 资源内容

#### `resources`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | BIGINT UNSIGNED PK | 资源 ID |
| uuid | CHAR(36) UNIQUE | 对外 ID |
| category_id | BIGINT INDEX | 分类 |
| user_id | BIGINT INDEX | 发布者 |
| title | VARCHAR(255) | 标题 |
| slug | VARCHAR(255) UNIQUE | URL 标识 |
| resource_type | VARCHAR(30) | game/source/novel/comic/image/video/app/post |
| summary | VARCHAR(1000) NULL | 摘要 |
| content | LONGTEXT NULL | 正文 HTML/Markdown |
| cover_file_id | BIGINT NULL | 封面 |
| detail_template | VARCHAR(40) | 可覆盖分类模板 |
| sale_mode | VARCHAR(30) | free/paid/member/chapter |
| price | DECIMAL(12,2) | 普通价格 |
| vip_price | DECIMAL(12,2) NULL | VIP 价格 |
| svip_price | DECIMAL(12,2) NULL | SVIP 价格 |
| currency | CHAR(3) | 默认 CNY |
| status | VARCHAR(20) | draft/pending/published/offline/rejected |
| visibility | VARCHAR(20) | public/login/private |
| published_at | DATETIME NULL | 发布时间 |
| view_count | BIGINT UNSIGNED | 浏览数 |
| like_count | BIGINT UNSIGNED | 点赞数 |
| favorite_count | BIGINT UNSIGNED | 收藏数 |
| comment_count | BIGINT UNSIGNED | 评论数 |
| purchase_count | BIGINT UNSIGNED | 购买数 |
| download_count | BIGINT UNSIGNED | 下载数 |
| extra | JSON NULL | 类型专属信息 |
| seo_title/seo_keywords/seo_description | VARCHAR | SEO |
| created_at/updated_at/deleted_at | DATETIME | 时间字段 |

索引：`category_id`、`user_id`、`resource_type`、`status`、`published_at`、`created_at`。标题搜索初期可加 FULLTEXT，后期使用搜索引擎。

#### `resource_media`

`id, resource_id, file_id, media_type, title, sort_order, metadata_json, created_at`

`media_type`：image/video/preview/screenshot。

#### `resource_files`

`id, resource_id, file_id, file_role, version_id, download_name, access_level, sort_order, created_at`

`file_role`：main/attachment/document/preview/chapter。

#### `resource_versions`

`id, resource_id, version, changelog, environment_json, published_at, created_at, updated_at`

#### `resource_file_trees`

`id, resource_id, resource_file_id, tree_json, file_count, total_size, parse_status, parse_error, parsed_at`

#### `tags`

`id, name, slug, color, status, created_at, updated_at`

#### `resource_tags`

`resource_id, tag_id`，联合主键和双向索引。

### 7.5 阅读与章节

#### `resource_chapters`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | BIGINT UNSIGNED PK | 章节 ID |
| resource_id | BIGINT INDEX | 作品 ID |
| title | VARCHAR(255) | 章节标题 |
| chapter_no | INT | 章节序号 |
| content | LONGTEXT NULL | 小说正文 |
| media_json | JSON NULL | 漫画图片/视频分集 |
| word_count | INT UNSIGNED | 字数 |
| duration | INT UNSIGNED NULL | 视频时长秒 |
| is_free | TINYINT | 是否免费 |
| price | DECIMAL(12,2) | 单章价格 |
| status | TINYINT | 状态 |
| published_at | DATETIME NULL | 发布时间 |
| created_at/updated_at/deleted_at | DATETIME | 时间字段 |

唯一索引：`(resource_id, chapter_no)`。

#### `reading_progress`

`id, user_id, resource_id, chapter_id, progress_json, updated_at`

唯一索引：`(user_id, resource_id)`。

### 7.6 文件系统

#### `files`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | BIGINT UNSIGNED PK | 文件 ID |
| disk | VARCHAR(30) | local/oss/cos/s3 |
| bucket | VARCHAR(100) NULL | Bucket |
| path | VARCHAR(1000) | 对象路径 |
| original_name | VARCHAR(255) | 原文件名 |
| extension | VARCHAR(30) | 扩展名 |
| mime_type | VARCHAR(120) | MIME |
| size | BIGINT UNSIGNED | 字节数 |
| hash_sha256 | CHAR(64) NULL INDEX | 文件哈希 |
| width/height | INT NULL | 图片尺寸 |
| duration | INT NULL | 音视频时长 |
| visibility | VARCHAR(20) | public/private |
| uploader_id | BIGINT NULL | 上传者 |
| status | VARCHAR(20) | uploading/ready/failed/deleted |
| metadata_json | JSON NULL | 扩展数据 |
| created_at/updated_at/deleted_at | DATETIME | 时间字段 |

#### `upload_sessions`

`id, user_id, upload_id, disk, target_path, original_name, size, chunk_size, uploaded_parts_json, status, expires_at, created_at, updated_at`

### 7.7 会员与交易

#### `membership_plans`

`id, code, name, level, duration_days, price, benefits_json, status, sort_order, created_at, updated_at`

#### `user_memberships`

`id, user_id, plan_id, started_at, expires_at, source_order_id, status, created_at, updated_at`

#### `orders`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | BIGINT UNSIGNED PK | 订单 ID |
| order_no | VARCHAR(40) UNIQUE | 订单号 |
| user_id | BIGINT INDEX | 用户 |
| order_type | VARCHAR(30) | resource/chapter/membership |
| status | VARCHAR(20) INDEX | 状态 |
| currency | CHAR(3) | 币种 |
| original_amount | DECIMAL(12,2) | 原金额 |
| discount_amount | DECIMAL(12,2) | 优惠金额 |
| payable_amount | DECIMAL(12,2) | 应付金额 |
| paid_amount | DECIMAL(12,2) | 实付金额 |
| payment_method | VARCHAR(30) NULL | 支付方式 |
| paid_at/cancelled_at/refunded_at | DATETIME NULL | 状态时间 |
| client_ip | VARCHAR(45) NULL | 下单 IP |
| remark | VARCHAR(500) NULL | 备注 |
| created_at/updated_at | DATETIME | 时间字段 |

#### `order_items`

`id, order_id, item_type, item_id, title_snapshot, price, quantity, amount, metadata_json, created_at`

#### `payments`

`id, order_id, payment_no, provider, provider_trade_no, amount, status, request_json, callback_json, paid_at, created_at, updated_at`

唯一索引：`payment_no`；`provider_trade_no` 建普通或唯一索引。

#### `user_entitlements`

购买权益统一表：

`id, user_id, target_type, target_id, source_type, source_id, started_at, expires_at, status, created_at`

`target_type`：resource/chapter/category。  
唯一索引建议：`(user_id, target_type, target_id, status)`。

### 7.8 互动与统计

#### `likes`

`id, user_id, target_type, target_id, created_at`  
唯一索引：`(user_id, target_type, target_id)`。

#### `favorites`

`id, user_id, resource_id, folder_id, created_at`  
唯一索引：`(user_id, resource_id)`。

#### `favorite_folders`

`id, user_id, name, sort_order, created_at, updated_at`

#### `comments`

| 字段 | 类型 | 说明 |
|---|---|---|
| id | BIGINT UNSIGNED PK | 评论 ID |
| resource_id | BIGINT INDEX | 资源 |
| user_id | BIGINT INDEX | 用户 |
| parent_id | BIGINT NULL INDEX | 直接父评论 |
| root_id | BIGINT NULL INDEX | 根评论 |
| reply_to_user_id | BIGINT NULL | 回复用户 |
| content | TEXT | 评论文本 |
| like_count | INT UNSIGNED | 点赞数 |
| reply_count | INT UNSIGNED | 回复数 |
| status | VARCHAR(20) | pending/visible/hidden/deleted |
| ip | VARCHAR(45) NULL | IP |
| created_at/updated_at/deleted_at | DATETIME | 时间字段 |

#### `comment_mentions`

`id, comment_id, mentioned_user_id, created_at`

#### `resource_views`

`id, resource_id, user_id NULL, visitor_hash, ip_hash, user_agent_hash, viewed_date, created_at`

用于去重统计；数据量大后按月分区或写入分析库。

#### `download_logs`

`id, user_id, resource_id, resource_file_id, order_id NULL, ip, user_agent, created_at`

### 7.9 运营配置

#### `banners`

`id, title, image_file_id, link_url, link_target, position, start_at, end_at, sort_order, status, created_at, updated_at`

#### `home_sections`

`id, code, title, section_type, config_json, sort_order, status, created_at, updated_at`

#### `settings`

`id, group_name, config_key, config_value, value_type, is_public, updated_by, updated_at`

唯一索引：`(group_name, config_key)`。敏感配置必须加密，不能通过公开接口返回。

#### `notices`

`id, title, content, notice_type, status, published_at, created_at, updated_at, deleted_at`

#### `admin_operation_logs`

`id, admin_id, action, module, target_type, target_id, request_method, request_path, request_ip, before_json, after_json, created_at`

## 8. API 清单

### 8.1 公开与认证 API

```text
POST   /api/v1/auth/email-code
POST   /api/v1/auth/register
POST   /api/v1/auth/login
POST   /api/v1/auth/refresh
POST   /api/v1/auth/logout
POST   /api/v1/auth/forgot-password
POST   /api/v1/auth/reset-password
GET    /api/v1/auth/me
PUT    /api/v1/auth/profile
PUT    /api/v1/auth/password
```

### 8.2 分类与资源 API

```text
GET    /api/v1/categories
GET    /api/v1/categories/{slug}
GET    /api/v1/categories/{slug}/filters
GET    /api/v1/categories/{slug}/resources
GET    /api/v1/resources
GET    /api/v1/resources/{id-or-slug}
GET    /api/v1/resources/{id}/related
GET    /api/v1/resources/{id}/access
POST   /api/v1/resources/{id}/view
POST   /api/v1/resources/{id}/like
DELETE /api/v1/resources/{id}/like
POST   /api/v1/resources/{id}/favorite
DELETE /api/v1/resources/{id}/favorite
GET    /api/v1/resources/{id}/download-files
POST   /api/v1/resources/{id}/download/{fileId}
```

### 8.3 章节 API

```text
GET    /api/v1/resources/{id}/chapters
GET    /api/v1/chapters/{chapterId}
GET    /api/v1/chapters/{chapterId}/access
POST   /api/v1/chapters/{chapterId}/purchase
PUT    /api/v1/resources/{id}/reading-progress
GET    /api/v1/resources/{id}/reading-progress
```

当章节收费且用户未购买时，章节详情不得返回完整内容，仅返回基本信息和购买提示。

### 8.4 评论 API

```text
GET    /api/v1/resources/{id}/comments
POST   /api/v1/resources/{id}/comments
POST   /api/v1/comments/{id}/replies
PUT    /api/v1/comments/{id}
DELETE /api/v1/comments/{id}
POST   /api/v1/comments/{id}/like
DELETE /api/v1/comments/{id}/like
```

### 8.5 订单与用户中心 API

```text
POST   /api/v1/orders
GET    /api/v1/orders
GET    /api/v1/orders/{orderNo}
POST   /api/v1/orders/{orderNo}/pay
POST   /api/v1/orders/{orderNo}/cancel
GET    /api/v1/user/purchases
GET    /api/v1/user/downloads
GET    /api/v1/user/favorites
GET    /api/v1/user/comments
GET    /api/v1/user/membership
GET    /api/v1/membership-plans
```

### 8.6 首页与搜索 API

```text
GET    /api/v1/site/config
GET    /api/v1/home
GET    /api/v1/banners
GET    /api/v1/search
GET    /api/v1/search/suggestions
GET    /api/v1/search/hot-keywords
```

### 8.7 管理后台 API

```text
POST   /api/admin/auth/login
GET    /api/admin/dashboard/summary
GET    /api/admin/dashboard/trends

GET    /api/admin/categories
POST   /api/admin/categories
GET    /api/admin/categories/{id}
PUT    /api/admin/categories/{id}
DELETE /api/admin/categories/{id}
PATCH  /api/admin/categories/{id}/status
POST   /api/admin/categories/sort

GET    /api/admin/resources
POST   /api/admin/resources
GET    /api/admin/resources/{id}
PUT    /api/admin/resources/{id}
DELETE /api/admin/resources/{id}
POST   /api/admin/resources/{id}/submit-review
POST   /api/admin/resources/{id}/approve
POST   /api/admin/resources/{id}/reject
POST   /api/admin/resources/{id}/publish
POST   /api/admin/resources/{id}/offline

GET    /api/admin/resources/{id}/chapters
POST   /api/admin/resources/{id}/chapters
PUT    /api/admin/chapters/{id}
DELETE /api/admin/chapters/{id}
POST   /api/admin/chapters/sort

POST   /api/admin/uploads/init
POST   /api/admin/uploads/{uploadId}/complete
POST   /api/admin/files/{id}/parse-archive
GET    /api/admin/files/{id}/parse-status

GET    /api/admin/orders
GET    /api/admin/orders/{id}
POST   /api/admin/orders/{id}/refund

GET    /api/admin/users
GET    /api/admin/users/{id}
PUT    /api/admin/users/{id}
PATCH  /api/admin/users/{id}/status

GET    /api/admin/comments
PATCH  /api/admin/comments/{id}/status
DELETE /api/admin/comments/{id}

GET/POST/PUT/DELETE /api/admin/banners
GET/POST/PUT/DELETE /api/admin/home-sections
GET    /api/admin/settings
PUT    /api/admin/settings
```

## 9. 关键接口示例

### 9.1 创建分类

`POST /api/admin/categories`

```json
{
  "name": "源码模板",
  "slug": "source-code",
  "parent_id": null,
  "icon": "mdi-code-tags",
  "description": "网站源码、应用源码和开发模板",
  "list_template": "resource-card",
  "detail_template": "source",
  "load_mode": "pagination",
  "page_size": 20,
  "show_count": true,
  "allow_submit": true,
  "filter_schema": [
    { "key": "language", "label": "开发语言", "type": "select", "options": ["PHP", "JavaScript", "Java"] }
  ],
  "sort_order": 20,
  "status": 1
}
```

### 9.2 资源访问权限

`GET /api/v1/resources/{id}/access`

```json
{
  "code": 0,
  "data": {
    "can_view": true,
    "can_download": false,
    "can_purchase": true,
    "reason": "not_purchased",
    "sale_mode": "paid",
    "display_price": "20.00",
    "membership_price": "10.00"
  }
}
```

### 9.3 创建订单

`POST /api/v1/orders`

```json
{
  "item_type": "resource",
  "item_id": 1001,
  "payment_method": "mock"
}
```

服务端必须重新读取商品价格，禁止使用客户端传入金额。

## 10. 缓存与队列

建议缓存：

- 网站公开设置。
- 分类树和分类模板配置。
- 首页模块。
- 热门资源与热门搜索词。
- 资源详情中的统计数字可短期缓存。

建议队列任务：

- 发送邮件验证码。
- 图片缩略图生成。
- 压缩包目录解析。
- 视频转码和截图。
- 搜索索引同步。
- 浏览、下载、销售统计聚合。
- 支付回调后的通知。

缓存更新必须在数据库事务成功后执行，避免脏数据。

## 11. 安全要求

- 密码使用 Argon2id 或 bcrypt。
- Token、验证码和重置链接只保存哈希。
- 登录、注册、验证码、评论、搜索接口限流。
- 所有后台写接口记录操作日志。
- 富文本内容必须经过 XSS 白名单清洗。
- SQL 必须使用参数绑定或 ORM，禁止拼接用户输入。
- 对象存储密钥、支付密钥等敏感配置加密保存。
- 下载权限必须服务端实时判断。
- 管理后台接口必须检查 admin 角色。
- CORS 只允许配置的前台和后台域名。
- 上传文件名不能直接作为磁盘路径。
- 订单、支付回调和发放权益必须具备幂等机制。

## 12. 后端目录建议

框架名称可不同，但职责建议如下：

```text
app/
├── Controller/
│   ├── Api/V1/
│   └── Admin/
├── Request/
├── Service/
├── Repository/
├── Model/
├── Resource/          # API DTO/序列化
├── Policy/            # 资源访问权限
├── Event/
├── Listener/
├── Job/
├── Enum/
├── Exception/
└── Support/
database/
├── migrations/
└── seeders/
routes/
├── api.php
└── admin.php
tests/
├── Feature/
└── Unit/
```

## 13. 开发阶段

### 阶段一：工程骨架

- 环境配置、数据库连接、Redis。
- 统一响应、异常处理、日志和参数验证。
- 数据库迁移基础设施。
- Token 认证和管理员种子账号。

### 阶段二：分类与资源

- 分类 CRUD 和模板配置。
- 文件上传。
- 资源 CRUD、审核和发布。
- 前台分类列表和资源详情 API。

### 阶段三：交易与权限

- 价格计算服务。
- 订单、模拟支付、权益表。
- 下载鉴权。
- 章节购买与阅读权限。

### 阶段四：互动和运营

- 评论、回复、点赞、收藏。
- 首页配置、轮播和搜索。
- 用户中心接口。
- 工作台统计。

### 阶段五：生产准备

- 单元测试和接口测试。
- 限流、安全检查、备份策略。
- Docker/Linux 部署。
- 接入真实对象存储、邮件和支付 Provider。

## 14. MVP 验收标准

- 数据库可以通过迁移从零创建，禁止依赖手工建表。
- 提供开发环境 Seeder，包含管理员、分类、资源和测试用户。
- OpenAPI/Swagger 或 Apifox 文档完整。
- 所有列表接口支持分页、搜索、状态筛选和排序。
- 用户购买资源后可以获得下载权限，未购买不能获得真实下载地址。
- 小说/漫画免费章节可直接阅读，收费章节必须验证登录与权益。
- 分类修改模板后，前台 API 能返回对应模板配置。
- 上传的压缩包能够保存文件信息；目录解析允许先使用异步模拟实现。
- 登录后能根据 redirect 回到原页面。
- 夜间主题属于前端职责，API 不返回写死的颜色值。
- 关键业务具备 Feature Test：登录、创建分类、发布资源、创建订单、支付回调、权益判断、下载鉴权。

## 15. 给 Cursor 的实施指令

将本文交给 Cursor 后，可使用以下提示：

```text
请严格根据 MOODOWN_BACKEND_REQUIREMENTS.md 开发后端。
先不要一次实现所有业务，请先完成：
1. 项目分层目录；
2. 统一 JSON 响应和异常处理；
3. MySQL migrations 与 seeders；
4. Token 认证；
5. categories 模块完整 CRUD；
6. OpenAPI 接口文档；
7. categories Feature Test。

要求：
- 不修改文档中定义的 API 字段名称；
- 金额使用 decimal；
- Controller 只负责接收参数和返回响应；
- 业务逻辑写在 Service；
- 所有写接口使用 Request Validator；
- 数据库修改必须通过 migration；
- 完成后列出文件清单、运行命令和测试结果，再继续下一模块。
```

---

本文档中的字段和接口是第一版契约。后端实现过程中如果需要变更，必须先更新文档，再同步修改前台和管理后台，避免三端字段不一致。
