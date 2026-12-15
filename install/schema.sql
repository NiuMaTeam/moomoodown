-- MOODOWN 数据库结构（开源安装用，不含任何数据）
-- 由本地开发库导出，共 97 张表；导入前请先创建 utf8mb4 数据库。
-- 说明：使用 CREATE TABLE IF NOT EXISTS，可重复执行；外键检查在导入期间关闭。

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_admin_capabilities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '能力代码，如 resource.create',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '能力名称',
  `group` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '所属模块',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  `sort` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_capability_code` (`code`),
  KEY `idx_admin_capability_group_sort` (`group`,`sort`),
  KEY `idx_admin_capability_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台能力节点';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_admin_login_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '管理员ID',
  `user_id` bigint unsigned DEFAULT NULL,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '尝试登录的用户名',
  `login_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'password' COMMENT '登录方式：password、token等',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '登录结果：0失败，1成功',
  `failure_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '失败原因',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '登录IP',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器User-Agent',
  `device` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '设备信息',
  `browser` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器',
  `operating_system` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '操作系统',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登录时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_admin_login_admin_id` (`admin_id`) USING BTREE,
  KEY `idx_admin_login_username` (`username`) USING BTREE,
  KEY `idx_admin_login_status` (`status`) USING BTREE,
  KEY `idx_admin_login_ip` (`ip_address`) USING BTREE,
  KEY `idx_admin_login_created_at` (`created_at`) USING BTREE,
  KEY `idx_admin_login_user` (`user_id`),
  CONSTRAINT `fk_admin_login_admin` FOREIGN KEY (`admin_id`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_admin_login_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='管理员登录日志表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_admin_operation_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '操作日志ID',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '操作管理员ID',
  `user_id` bigint unsigned DEFAULT NULL,
  `module` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '操作模块：resource、user、order、config等',
  `action` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '操作动作：create、update、delete、approve、refund等',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '操作说明',
  `target_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '操作对象类型',
  `target_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '操作对象ID',
  `request_method` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'HTTP请求方法',
  `request_path` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '请求路径',
  `request_data` json DEFAULT NULL COMMENT '脱敏后的请求参数，密码和密钥不可写入',
  `response_code` int NOT NULL DEFAULT '200' COMMENT '接口响应状态码',
  `is_success` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '操作是否成功：0失败，1成功',
  `error_message` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '错误信息',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '操作IP地址',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器User-Agent',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '操作时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_admin_operation_admin` (`admin_id`,`created_at`) USING BTREE,
  KEY `idx_admin_operation_module` (`module`,`action`,`created_at`) USING BTREE,
  KEY `idx_admin_operation_target` (`target_type`,`target_id`) USING BTREE,
  KEY `idx_admin_operation_success` (`is_success`,`created_at`) USING BTREE,
  KEY `idx_admin_operation_user` (`user_id`),
  CONSTRAINT `fk_admin_operation_admin` FOREIGN KEY (`admin_id`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_admin_operation_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='后台管理员操作审计日志表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_admin_role_capabilities` (
  `role_id` bigint unsigned NOT NULL,
  `capability_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`,`capability_id`),
  KEY `idx_arc_capability` (`capability_id`),
  CONSTRAINT `fk_arc_capability` FOREIGN KEY (`capability_id`) REFERENCES `mo_admin_capabilities` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_arc_role` FOREIGN KEY (`role_id`) REFERENCES `mo_admin_roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色能力关联';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_admin_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '稳定角色代码',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '角色名称',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  `sort` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_role_code` (`code`),
  KEY `idx_admin_role_status_sort` (`status`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台角色';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_admin_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '管理员会话ID',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '旧管理员ID，仅用于兼容历史外键',
  `user_id` bigint unsigned DEFAULT NULL,
  `token_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '访问令牌唯一标识，对应JWT中的jti',
  `refresh_token_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '刷新令牌哈希值，不保存明文令牌',
  `device_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '客户端设备唯一标识',
  `device_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '设备名称',
  `browser` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器名称',
  `operating_system` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '操作系统名称',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '登录IP地址',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器User-Agent',
  `last_active_at` datetime DEFAULT NULL COMMENT '最后活跃时间',
  `expires_at` datetime NOT NULL COMMENT '刷新令牌过期时间',
  `revoked_at` datetime DEFAULT NULL COMMENT '会话撤销时间',
  `revoke_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '撤销原因',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_admin_session_token_id` (`token_id`) USING BTREE,
  KEY `idx_admin_session_admin` (`admin_id`,`expires_at`) USING BTREE,
  KEY `idx_admin_session_refresh_hash` (`refresh_token_hash`) USING BTREE,
  KEY `idx_admin_session_revoked` (`revoked_at`) USING BTREE,
  KEY `idx_admin_sessions_user_id` (`user_id`),
  CONSTRAINT `fk_admin_session_admin` FOREIGN KEY (`admin_id`) REFERENCES `mo_admin_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_admin_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='后台管理员登录会话与刷新令牌表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_admin_user_roles` (
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `idx_aur_role` (`role_id`),
  CONSTRAINT `fk_aur_role` FOREIGN KEY (`role_id`) REFERENCES `mo_admin_roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_aur_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='统一用户后台角色关联';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_admin_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '管理员ID',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '关联统一用户ID',
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '登录用户名',
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '密码哈希',
  `nickname` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '管理员昵称',
  `avatar_file_id` bigint unsigned DEFAULT NULL,
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '邮箱',
  `mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '手机号',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1正常',
  `is_super` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否超级管理员：0否，1是',
  `last_login_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '最后登录IP',
  `last_login_at` datetime DEFAULT NULL COMMENT '最后登录时间',
  `password_changed_at` datetime DEFAULT NULL COMMENT '密码最后修改时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_admin_username` (`username`) USING BTREE,
  UNIQUE KEY `uk_admin_email` (`email`) USING BTREE,
  UNIQUE KEY `uk_admin_mobile` (`mobile`) USING BTREE,
  UNIQUE KEY `uk_admin_user_id` (`user_id`),
  KEY `idx_admin_status` (`status`) USING BTREE,
  KEY `idx_admin_created_at` (`created_at`) USING BTREE,
  KEY `idx_admin_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_admin_avatar_file_id` (`avatar_file_id`) USING BTREE,
  CONSTRAINT `fk_admin_avatar_file` FOREIGN KEY (`avatar_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_admin_public_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='后台管理员表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_auth_login_locks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lock_key` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '锁定键：账号归一化值',
  `fail_count` int unsigned NOT NULL DEFAULT '0' COMMENT '连续失败次数',
  `locked_until` datetime DEFAULT NULL COMMENT '冻结截止时间',
  `last_failed_at` datetime DEFAULT NULL COMMENT '最近失败时间',
  `last_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_auth_login_lock_key` (`lock_key`) USING BTREE,
  KEY `idx_auth_login_locked_until` (`locked_until`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='密码登录失败锁定';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_banners` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT 'Banner ID',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'Banner标题',
  `subtitle` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'Banner副标题',
  `image_file_id` bigint unsigned NOT NULL COMMENT 'PC端图片文件ID',
  `mobile_image_file_id` bigint unsigned DEFAULT NULL COMMENT '移动端图片文件ID',
  `position` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'home' COMMENT '展示位置：home、category、resource、user_center等',
  `position_value` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '展示位置附加值，例如指定分类slug或页面标识',
  `target_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none' COMMENT '跳转类型：none、resource、article、category、external_url',
  `target_resource_id` bigint unsigned DEFAULT NULL COMMENT '目标资源或文章ID，article也是资源',
  `target_category_id` bigint unsigned DEFAULT NULL COMMENT '目标分类ID',
  `target_url` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '外部URL或自定义站内路径',
  `open_target` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '_self' COMMENT '打开方式：_self、_blank',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `started_at` datetime DEFAULT NULL COMMENT '开始展示时间',
  `ended_at` datetime DEFAULT NULL COMMENT '结束展示时间',
  `created_by` bigint unsigned DEFAULT NULL COMMENT '创建管理员ID',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_banner_position_status` (`position`,`status`,`sort`) USING BTREE,
  KEY `idx_banner_display_time` (`started_at`,`ended_at`) USING BTREE,
  KEY `idx_banner_resource_id` (`target_resource_id`) USING BTREE,
  KEY `idx_banner_category_id` (`target_category_id`) USING BTREE,
  KEY `fk_banner_image` (`image_file_id`) USING BTREE,
  KEY `fk_banner_mobile_image` (`mobile_image_file_id`) USING BTREE,
  KEY `fk_banner_admin` (`created_by`) USING BTREE,
  KEY `idx_created_by_user_id` (`created_by_user_id`),
  CONSTRAINT `fk_banner_admin` FOREIGN KEY (`created_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_banner_category` FOREIGN KEY (`target_category_id`) REFERENCES `mo_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_banner_image` FOREIGN KEY (`image_file_id`) REFERENCES `mo_files` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_banner_mobile_image` FOREIGN KEY (`mobile_image_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_banner_resource` FOREIGN KEY (`target_resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='站点Banner与轮播图表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '分类ID',
  `parent_id` bigint unsigned DEFAULT NULL COMMENT '父分类ID，顶级分类为空',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '分类名称',
  `slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '分类路由标识',
  `description` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '分类说明',
  `icon_file_id` bigint unsigned DEFAULT NULL,
  `cover_file_id` bigint unsigned DEFAULT NULL,
  `banner_file_id` bigint unsigned DEFAULT NULL,
  `theme_color` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '分类主题颜色',
  `content_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'marketplace' COMMENT '内容类型：marketplace、gallery、serial、article、forum',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `is_navigation` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否显示在导航：0否，1是',
  `is_featured` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否推荐分类：0否，1是',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `resource_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '资源数量缓存',
  `seo_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'SEO标题',
  `seo_keywords` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'SEO关键词',
  `seo_description` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'SEO描述',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_category_slug` (`slug`) USING BTREE,
  KEY `idx_category_parent_id` (`parent_id`) USING BTREE,
  KEY `idx_category_content_type` (`content_type`) USING BTREE,
  KEY `idx_category_status_sort` (`status`,`sort`) USING BTREE,
  KEY `idx_category_navigation` (`is_navigation`,`status`,`sort`) USING BTREE,
  KEY `idx_category_featured` (`is_featured`,`status`,`sort`) USING BTREE,
  KEY `idx_category_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_category_icon_file_id` (`icon_file_id`) USING BTREE,
  KEY `idx_category_cover_file_id` (`cover_file_id`) USING BTREE,
  KEY `idx_category_banner_file_id` (`banner_file_id`) USING BTREE,
  CONSTRAINT `fk_category_banner_file` FOREIGN KEY (`banner_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_category_cover_file` FOREIGN KEY (`cover_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_category_icon_file` FOREIGN KEY (`icon_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_category_parent` FOREIGN KEY (`parent_id`) REFERENCES `mo_categories` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源分类表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_category_display_configs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '配置ID',
  `category_id` bigint unsigned NOT NULL COMMENT '分类ID',
  `list_template_id` bigint unsigned DEFAULT NULL COMMENT '列表页模板ID',
  `detail_template_id` bigint unsigned DEFAULT NULL COMMENT '详情页模板ID',
  `reader_template_id` bigint unsigned DEFAULT NULL COMMENT '阅读页模板ID',
  `list_template_version_id` bigint unsigned DEFAULT NULL COMMENT '当前使用的列表模板版本',
  `detail_template_version_id` bigint unsigned DEFAULT NULL COMMENT '当前使用的详情模板版本',
  `reader_template_version_id` bigint unsigned DEFAULT NULL COMMENT '当前使用的阅读模板版本',
  `load_mode` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pagination' COMMENT '加载方式：pagination、infinite、load_more',
  `page_size` int unsigned NOT NULL DEFAULT '20' COMMENT '每页数量',
  `default_sort_field` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'published_at' COMMENT '默认排序字段',
  `default_sort_direction` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'desc' COMMENT '默认排序方向：asc、desc',
  `list_config` json DEFAULT NULL COMMENT '列表页分类级配置',
  `detail_config` json DEFAULT NULL COMMENT '详情页分类级配置',
  `reader_config` json DEFAULT NULL COMMENT '阅读页分类级配置',
  `inherit_global_list` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否继承全局列表配置：0否，1是',
  `inherit_global_detail` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否继承全局详情配置：0否，1是',
  `inherit_global_reader` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否继承全局阅读配置：0否，1是',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_category_display_category_id` (`category_id`) USING BTREE,
  KEY `idx_category_list_template` (`list_template_id`) USING BTREE,
  KEY `idx_category_detail_template` (`detail_template_id`) USING BTREE,
  KEY `idx_category_reader_template` (`reader_template_id`) USING BTREE,
  KEY `fk_category_list_version` (`list_template_version_id`) USING BTREE,
  KEY `fk_category_detail_version` (`detail_template_version_id`) USING BTREE,
  KEY `fk_category_reader_version` (`reader_template_version_id`) USING BTREE,
  CONSTRAINT `fk_category_detail_template` FOREIGN KEY (`detail_template_id`) REFERENCES `mo_templates` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_category_detail_version` FOREIGN KEY (`detail_template_version_id`) REFERENCES `mo_template_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_category_display_category` FOREIGN KEY (`category_id`) REFERENCES `mo_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_category_list_template` FOREIGN KEY (`list_template_id`) REFERENCES `mo_templates` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_category_list_version` FOREIGN KEY (`list_template_version_id`) REFERENCES `mo_template_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_category_reader_template` FOREIGN KEY (`reader_template_id`) REFERENCES `mo_templates` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_category_reader_version` FOREIGN KEY (`reader_template_version_id`) REFERENCES `mo_template_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='分类页面模板与加载配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_category_filter_fields` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '筛选字段ID',
  `category_id` bigint unsigned NOT NULL COMMENT '分类ID',
  `field_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '筛选字段标识',
  `field_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '筛选字段名称',
  `field_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'select' COMMENT '字段类型：select、multiple、switch、range、date、keyword',
  `data_source` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'options' COMMENT '数据来源：options、tags、categories、api',
  `options` json DEFAULT NULL COMMENT '静态选项配置',
  `default_value` json DEFAULT NULL COMMENT '默认值',
  `query_field` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '实际查询字段',
  `is_required` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否必选：0否，1是',
  `is_collapsed` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '默认是否折叠：0否，1是',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_category_filter_field` (`category_id`,`field_key`) USING BTREE,
  KEY `idx_category_filter_status_sort` (`category_id`,`status`,`sort`) USING BTREE,
  CONSTRAINT `fk_category_filter_category` FOREIGN KEY (`category_id`) REFERENCES `mo_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='分类列表筛选字段配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_comment_likes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `comment_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_comment_like` (`user_id`,`comment_id`) USING BTREE,
  KEY `idx_comment_like_comment` (`comment_id`,`created_at`) USING BTREE,
  CONSTRAINT `fk_comment_like_comment` FOREIGN KEY (`comment_id`) REFERENCES `mo_comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_like_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='评论点赞表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_comments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL COMMENT '评论用户ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `chapter_id` bigint unsigned DEFAULT NULL COMMENT '章节ID',
  `parent_id` bigint unsigned DEFAULT NULL COMMENT '父评论ID',
  `root_id` bigint unsigned DEFAULT NULL COMMENT '根评论ID',
  `reply_to_user_id` bigint unsigned DEFAULT NULL COMMENT '回复目标用户ID',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '评论内容',
  `like_count` bigint unsigned NOT NULL DEFAULT '0',
  `reply_count` bigint unsigned NOT NULL DEFAULT '0',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '0待审核，1正常，2隐藏，3违规',
  `is_top` tinyint unsigned NOT NULL DEFAULT '0',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metadata` json DEFAULT NULL COMMENT '@用户、话题等扩展信息',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_comment_resource` (`resource_id`,`status`,`created_at`) USING BTREE,
  KEY `idx_comment_chapter` (`chapter_id`,`status`,`created_at`) USING BTREE,
  KEY `idx_comment_parent` (`parent_id`,`created_at`) USING BTREE,
  KEY `idx_comment_root` (`root_id`,`created_at`) USING BTREE,
  KEY `idx_comment_user` (`user_id`,`created_at`) USING BTREE,
  KEY `fk_comment_reply_user` (`reply_to_user_id`) USING BTREE,
  CONSTRAINT `fk_comment_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `mo_serial_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_parent` FOREIGN KEY (`parent_id`) REFERENCES `mo_comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_reply_user` FOREIGN KEY (`reply_to_user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_root` FOREIGN KEY (`root_id`) REFERENCES `mo_comments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_comment_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='评论与回复表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_config` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '配置ID',
  `group` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system' COMMENT '配置分组：site、user、upload、mail、payment、resource、security、theme',
  `key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '配置键',
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '配置值',
  `type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string' COMMENT '值类型：string、integer、decimal、boolean、json、array',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '配置名称',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '配置说明',
  `options` json DEFAULT NULL COMMENT '后台表单可选项',
  `rules` json DEFAULT NULL COMMENT '后台表单验证规则',
  `is_public` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否允许前台公开读取：0否，1是',
  `autoload` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否启动时加载到缓存：0否，1是',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `updated_by` bigint unsigned DEFAULT NULL COMMENT '最后修改管理员ID',
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_config_key` (`key`) USING BTREE,
  KEY `idx_config_group` (`group`,`status`,`sort`) USING BTREE,
  KEY `idx_config_public` (`is_public`,`status`) USING BTREE,
  KEY `idx_config_autoload` (`autoload`,`status`) USING BTREE,
  KEY `idx_config_updated_by` (`updated_by`) USING BTREE,
  KEY `idx_updated_by_user_id` (`updated_by_user_id`),
  CONSTRAINT `fk_config_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='全站通用键值配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_config_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '配置分组ID',
  `code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '分组编码',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '分组名称',
  `icon` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mdi-cog-outline' COMMENT '后台图标',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '分组说明',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_config_group_code` (`code`) USING BTREE,
  KEY `idx_config_group_status_sort` (`status`,`sort`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='系统配置分组';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_config_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '配置日志ID',
  `config_id` bigint unsigned NOT NULL COMMENT '配置ID',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '修改管理员ID',
  `user_id` bigint unsigned DEFAULT NULL,
  `config_key` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '配置键快照',
  `old_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '修改前配置值',
  `new_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '修改后配置值',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '修改说明',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '修改操作IP',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '修改时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_config_log_config` (`config_id`,`created_at`) USING BTREE,
  KEY `idx_config_log_admin` (`admin_id`,`created_at`) USING BTREE,
  KEY `idx_config_log_key` (`config_key`,`created_at`) USING BTREE,
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `fk_config_log_admin` FOREIGN KEY (`admin_id`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_config_log_config` FOREIGN KEY (`config_id`) REFERENCES `mo_config` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='系统配置修改历史表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_email_send_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '邮件日志ID',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '关联用户ID',
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '收件邮箱',
  `mail_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '邮件类型：verification、register、reset_password、notice等',
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '邮件标题',
  `content_summary` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '邮件内容摘要，不保存敏感验证码明文',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0待发送，1发送成功，2发送失败',
  `provider_message_id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '邮件服务商返回的消息ID',
  `failure_reason` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '发送失败原因',
  `attempt_count` int unsigned NOT NULL DEFAULT '0' COMMENT '发送尝试次数',
  `sent_at` datetime DEFAULT NULL COMMENT '发送成功时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_email_send_user` (`user_id`,`created_at`) USING BTREE,
  KEY `idx_email_send_email` (`email`,`created_at`) USING BTREE,
  KEY `idx_email_send_status` (`status`,`created_at`) USING BTREE,
  KEY `idx_email_send_type` (`mail_type`,`created_at`) USING BTREE,
  CONSTRAINT `fk_email_send_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='系统邮件发送日志表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_email_verification_codes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '记录ID',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '用户ID，注册前可为空',
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '接收验证码的邮箱',
  `purpose` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '用途：register、login、reset_password、bind_email、change_email',
  `code_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '验证码哈希，不保存明文验证码',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0未使用，1已使用，2已失效',
  `attempt_count` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '验证失败次数',
  `max_attempts` tinyint unsigned NOT NULL DEFAULT '5' COMMENT '最大验证次数',
  `request_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '请求IP',
  `expires_at` datetime NOT NULL COMMENT '过期时间',
  `used_at` datetime DEFAULT NULL COMMENT '使用时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_email_code_email_purpose` (`email`,`purpose`) USING BTREE,
  KEY `idx_email_code_user_id` (`user_id`) USING BTREE,
  KEY `idx_email_code_status` (`status`) USING BTREE,
  KEY `idx_email_code_expires_at` (`expires_at`) USING BTREE,
  KEY `idx_email_code_created_at` (`created_at`) USING BTREE,
  KEY `idx_email_code_request_ip_created` (`request_ip`,`created_at`) USING BTREE,
  CONSTRAINT `fk_email_code_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='邮箱验证码记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '失败任务ID',
  `job_id` bigint unsigned DEFAULT NULL COMMENT '原任务ID',
  `queue` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '队列名称',
  `job_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '任务类型',
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '任务参数JSON',
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '异常堆栈信息',
  `attempts` int unsigned NOT NULL DEFAULT '0' COMMENT '失败前尝试次数',
  `failed_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '最终失败时间',
  `retried_at` datetime DEFAULT NULL COMMENT '重新投递时间',
  `resolved_at` datetime DEFAULT NULL COMMENT '问题解决时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_failed_job_job_id` (`job_id`) USING BTREE,
  KEY `idx_failed_job_queue` (`queue`,`failed_at`) USING BTREE,
  KEY `idx_failed_job_type` (`job_type`,`failed_at`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='异步任务失败记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_files` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '文件ID',
  `file_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '文件唯一编号',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '上传用户ID',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '上传管理员ID',
  `disk` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'local' COMMENT '存储驱动：local、qiniu、oss、cos、s3',
  `file_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other' COMMENT '文件类型：image、archive、document、video、audio、other',
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '用户上传时的原始文件名',
  `file_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '存储后的文件名',
  `extension` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '文件扩展名',
  `mime_type` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'MIME类型',
  `path` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '存储相对路径或对象存储Key',
  `url` varchar(1500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '文件访问地址缓存，可由disk和path动态生成',
  `file_size` bigint unsigned NOT NULL DEFAULT '0' COMMENT '文件大小，单位字节',
  `file_hash` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '文件哈希',
  `hash_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sha256' COMMENT '哈希算法',
  `width` int unsigned DEFAULT NULL COMMENT '图片或视频宽度',
  `height` int unsigned DEFAULT NULL COMMENT '图片或视频高度',
  `duration` int unsigned DEFAULT NULL COMMENT '音视频时长，单位秒',
  `visibility` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private' COMMENT '访问权限：public、private',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0处理中，1正常，2失效，3隔离',
  `reference_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '文件引用次数缓存',
  `metadata` json DEFAULT NULL COMMENT '文件扩展信息',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '上传时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_file_no` (`file_no`) USING BTREE,
  KEY `idx_file_user_id` (`user_id`) USING BTREE,
  KEY `idx_file_admin_id` (`admin_id`) USING BTREE,
  KEY `idx_file_disk_path` (`disk`,`path`(191)) USING BTREE,
  KEY `idx_file_type` (`file_type`) USING BTREE,
  KEY `idx_file_hash` (`file_hash`) USING BTREE,
  KEY `idx_file_status` (`status`) USING BTREE,
  KEY `idx_file_created_at` (`created_at`) USING BTREE,
  KEY `idx_file_deleted_at` (`deleted_at`) USING BTREE,
  CONSTRAINT `fk_file_admin` FOREIGN KEY (`admin_id`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_file_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='全局统一文件表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_friend_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '站点名称',
  `url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '站点地址',
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '站点说明',
  `logo_file_id` bigint unsigned DEFAULT NULL COMMENT 'Logo文件ID',
  `target` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '_blank' COMMENT '打开方式',
  `nofollow` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否添加nofollow',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_friend_links_status_sort` (`status`,`sort`),
  KEY `idx_friend_links_logo_file` (`logo_file_id`),
  CONSTRAINT `fk_friend_links_logo_file` FOREIGN KEY (`logo_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='友情链接';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_home_section_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '板块内容ID',
  `section_id` bigint unsigned NOT NULL COMMENT '所属首页板块ID',
  `item_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'resource' COMMENT '内容类型：resource、article、category、banner、custom',
  `resource_id` bigint unsigned DEFAULT NULL COMMENT '资源或文章ID',
  `category_id` bigint unsigned DEFAULT NULL COMMENT '分类ID',
  `banner_id` bigint unsigned DEFAULT NULL COMMENT 'Banner ID',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '自定义标题，为空使用关联内容标题',
  `description` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '自定义描述',
  `image_file_id` bigint unsigned DEFAULT NULL COMMENT '自定义图片文件ID',
  `target_url` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '自定义跳转地址',
  `extra_data` json DEFAULT NULL COMMENT '扩展数据',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_section_item_section` (`section_id`,`status`,`sort`) USING BTREE,
  KEY `idx_section_item_resource` (`resource_id`) USING BTREE,
  KEY `idx_section_item_category` (`category_id`) USING BTREE,
  KEY `fk_section_item_banner` (`banner_id`) USING BTREE,
  KEY `fk_section_item_image` (`image_file_id`) USING BTREE,
  CONSTRAINT `fk_section_item_banner` FOREIGN KEY (`banner_id`) REFERENCES `mo_banners` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_section_item_category` FOREIGN KEY (`category_id`) REFERENCES `mo_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_section_item_image` FOREIGN KEY (`image_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_section_item_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_section_item_section` FOREIGN KEY (`section_id`) REFERENCES `mo_home_sections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='首页板块手动关联内容表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_home_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '首页板块ID',
  `code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '板块唯一代码',
  `title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '板块标题',
  `subtitle` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '板块副标题',
  `section_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '板块类型：categories、resources、ranking、banner、custom',
  `data_source` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual' COMMENT '数据来源：manual、latest、popular、sales、category',
  `category_id` bigint unsigned DEFAULT NULL COMMENT '指定数据分类ID',
  `item_limit` int unsigned NOT NULL DEFAULT '10' COMMENT '最多展示数量',
  `more_link` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '查看更多跳转地址',
  `config` json DEFAULT NULL COMMENT '布局、列数、颜色和响应式等板块配置',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_home_section_code` (`code`) USING BTREE,
  KEY `idx_home_section_status_sort` (`status`,`sort`) USING BTREE,
  KEY `idx_home_section_category` (`category_id`) USING BTREE,
  CONSTRAINT `fk_home_section_category` FOREIGN KEY (`category_id`) REFERENCES `mo_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='首页可排序板块配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_job_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '任务日志ID',
  `job_id` bigint unsigned DEFAULT NULL COMMENT '任务ID',
  `job_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '任务类型',
  `status` tinyint unsigned NOT NULL COMMENT '执行状态：1开始，2成功，3失败，4重试',
  `message` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '执行说明或错误摘要',
  `progress` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '记录时任务进度百分比',
  `duration_ms` bigint unsigned NOT NULL DEFAULT '0' COMMENT '任务执行耗时，单位毫秒',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '日志时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_job_log_job` (`job_id`,`created_at`) USING BTREE,
  KEY `idx_job_log_type_status` (`job_type`,`status`,`created_at`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='异步任务执行过程日志表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '任务ID',
  `queue` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default' COMMENT '队列名称',
  `job_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '任务类型：novel_split、archive_parse、email_send、image_process等',
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '任务参数JSON',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0等待，1执行中，2成功，3失败，4取消',
  `attempts` int unsigned NOT NULL DEFAULT '0' COMMENT '已尝试次数',
  `max_attempts` int unsigned NOT NULL DEFAULT '3' COMMENT '最大尝试次数',
  `progress` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '任务进度百分比，0到100',
  `available_at` datetime NOT NULL COMMENT '允许开始执行时间',
  `reserved_at` datetime DEFAULT NULL COMMENT '任务被消费者领取时间',
  `started_at` datetime DEFAULT NULL COMMENT '任务实际开始时间',
  `completed_at` datetime DEFAULT NULL COMMENT '任务完成时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '任务创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_job_queue_status` (`queue`,`status`,`available_at`) USING BTREE,
  KEY `idx_job_type_status` (`job_type`,`status`) USING BTREE,
  KEY `idx_job_created_at` (`created_at`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='后台异步任务队列表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_membership_levels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '会员等级ID',
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '会员代码：member、vip、svip',
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '会员名称',
  `icon_file_id` bigint unsigned DEFAULT NULL,
  `color` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#64748b' COMMENT '会员主题颜色',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '销售价格',
  `original_price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '原价',
  `duration_days` int unsigned NOT NULL DEFAULT '0' COMMENT '有效天数，0表示永久',
  `discount_rate` decimal(5,2) unsigned NOT NULL DEFAULT '100.00' COMMENT '资源购买折扣百分比',
  `daily_points` int unsigned NOT NULL DEFAULT '0' COMMENT '每日签到额外积分',
  `daily_download_limit` int unsigned NOT NULL DEFAULT '0' COMMENT '每日下载次数，0不限制',
  `benefits` json DEFAULT NULL COMMENT '会员权益配置',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '会员介绍',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_membership_code` (`code`) USING BTREE,
  KEY `idx_membership_status_sort` (`status`,`sort`) USING BTREE,
  KEY `idx_membership_icon_file_id` (`icon_file_id`) USING BTREE,
  CONSTRAINT `fk_membership_icon_file` FOREIGN KEY (`icon_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='付费会员套餐表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_membership_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '订单ID',
  `order_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '会员订单号',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `membership_level_id` bigint unsigned NOT NULL COMMENT '购买的会员等级ID',
  `membership_name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '会员名称快照',
  `duration_days` int unsigned NOT NULL DEFAULT '0' COMMENT '购买有效天数快照',
  `original_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '原始金额',
  `discount_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '优惠金额',
  `pay_amount` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '实付金额',
  `pay_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '支付方式：wechat、alipay、balance、manual',
  `pay_status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '支付状态：0待支付，1已支付，2已退款，3已关闭',
  `transaction_id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '第三方支付流水号',
  `paid_at` datetime DEFAULT NULL COMMENT '支付时间',
  `closed_at` datetime DEFAULT NULL COMMENT '关闭时间',
  `refunded_at` datetime DEFAULT NULL COMMENT '退款时间',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '订单备注',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_membership_order_no` (`order_no`) USING BTREE,
  UNIQUE KEY `uk_membership_transaction_id` (`transaction_id`) USING BTREE,
  KEY `idx_membership_order_user_id` (`user_id`) USING BTREE,
  KEY `idx_membership_order_level_id` (`membership_level_id`) USING BTREE,
  KEY `idx_membership_order_pay_status` (`pay_status`) USING BTREE,
  KEY `idx_membership_order_created_at` (`created_at`) USING BTREE,
  CONSTRAINT `fk_membership_order_level` FOREIGN KEY (`membership_level_id`) REFERENCES `mo_membership_levels` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_membership_order_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='会员购买订单表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_navigation_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '导航菜单ID',
  `parent_id` bigint unsigned DEFAULT NULL COMMENT '父菜单ID，顶级菜单为空',
  `location` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'header' COMMENT '菜单位置：header、footer、mobile、user_center',
  `title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '菜单名称',
  `icon_file_id` bigint unsigned DEFAULT NULL COMMENT '自定义菜单图标文件ID',
  `icon_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '组件图标名称，例如mdi-home-outline',
  `icon_color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `badge_text` varchar(12) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `badge_color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#ff5b70',
  `badge_text_color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#ffffff',
  `text_effect` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default',
  `text_color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `text_gradient_color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#8b5cf6',
  `badge_effect` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'solid',
  `badge_gradient_color` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#ff9f43',
  `target_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'url' COMMENT '跳转类型：home、resource、article、category、url、none',
  `target_resource_id` bigint unsigned DEFAULT NULL COMMENT '目标资源或文章ID',
  `target_category_id` bigint unsigned DEFAULT NULL COMMENT '目标分类ID',
  `target_url` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '自定义URL或站内路径',
  `open_target` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '_self' COMMENT '打开方式：_self、_blank',
  `permission` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '显示权限：空表示全部，guest、user、member、admin',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_navigation_location_status` (`location`,`status`,`sort`) USING BTREE,
  KEY `idx_navigation_parent` (`parent_id`,`sort`) USING BTREE,
  KEY `idx_navigation_resource` (`target_resource_id`) USING BTREE,
  KEY `idx_navigation_category` (`target_category_id`) USING BTREE,
  KEY `fk_navigation_icon_file` (`icon_file_id`) USING BTREE,
  CONSTRAINT `fk_navigation_category` FOREIGN KEY (`target_category_id`) REFERENCES `mo_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_navigation_icon_file` FOREIGN KEY (`icon_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_navigation_parent` FOREIGN KEY (`parent_id`) REFERENCES `mo_navigation_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_navigation_resource` FOREIGN KEY (`target_resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='站点顶部底部和移动端导航菜单表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_notices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '公告ID',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '公告标题',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '公告内容',
  `image_file_id` bigint unsigned DEFAULT NULL COMMENT '公告图片文件ID',
  `button_text` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '按钮文字，为空不显示按钮',
  `button_url` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '按钮跳转地址',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值，数值越小越优先',
  `is_forced` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否强制公告',
  `allow_snooze` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否允许一段时间内不再提示',
  `snooze_days` int unsigned NOT NULL DEFAULT '7' COMMENT '不再提示天数',
  `started_at` datetime DEFAULT NULL COMMENT '开始展示时间，为空不限制',
  `ended_at` datetime DEFAULT NULL COMMENT '结束展示时间，为空不限制',
  `created_by` bigint unsigned DEFAULT NULL COMMENT '创建管理员ID',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_notice_status_sort` (`status`,`sort`) USING BTREE,
  KEY `idx_notice_display_time` (`started_at`,`ended_at`) USING BTREE,
  KEY `idx_notice_image_file` (`image_file_id`) USING BTREE,
  KEY `fk_notice_created_admin` (`created_by`) USING BTREE,
  KEY `idx_created_by_user_id` (`created_by_user_id`),
  CONSTRAINT `fk_notice_created_admin` FOREIGN KEY (`created_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_notice_image_file` FOREIGN KEY (`image_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='网站弹窗公告表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '通知ID',
  `user_id` bigint unsigned NOT NULL COMMENT '接收通知的用户ID',
  `type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system' COMMENT '通知类型：system、order、resource、comment、follow、wallet',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '通知标题',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '通知内容',
  `link` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '通知跳转地址',
  `sender_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system' COMMENT '发送者类型：system、admin、user',
  `sender_id` bigint unsigned DEFAULT NULL COMMENT '发送者ID，根据sender_type确定来源',
  `is_read` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否已读：0未读，1已读',
  `read_at` datetime DEFAULT NULL COMMENT '阅读时间',
  `data` json DEFAULT NULL COMMENT '通知扩展数据',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '用户删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_notification_user_read` (`user_id`,`is_read`,`created_at`) USING BTREE,
  KEY `idx_notification_type` (`type`,`created_at`) USING BTREE,
  KEY `idx_notification_deleted` (`deleted_at`) USING BTREE,
  CONSTRAINT `fk_notification_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户站内通知表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '订单明细ID',
  `order_id` bigint unsigned NOT NULL COMMENT '订单ID',
  `item_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'resource' COMMENT '商品类型：resource、chapter、collection',
  `resource_id` bigint unsigned DEFAULT NULL COMMENT '资源ID',
  `resource_version_id` bigint unsigned DEFAULT NULL COMMENT '购买时的资源版本ID',
  `target_id` bigint unsigned DEFAULT NULL COMMENT '扩展目标ID，例如章节ID或合集ID',
  `item_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '商品标题快照',
  `item_cover_file_id` bigint unsigned DEFAULT NULL COMMENT '商品封面文件ID快照',
  `version_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '资源版本名称快照',
  `unit_price` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '商品单价',
  `quantity` int unsigned NOT NULL DEFAULT '1' COMMENT '购买数量',
  `original_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '明细原始金额',
  `discount_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '明细优惠金额',
  `pay_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '明细实付金额',
  `refunded_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '明细退款金额',
  `access_duration_days` int unsigned NOT NULL DEFAULT '0' COMMENT '授权有效天数，0表示永久',
  `item_snapshot` json DEFAULT NULL COMMENT '购买时完整商品快照',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_order_item_order_id` (`order_id`) USING BTREE,
  KEY `idx_order_item_resource_id` (`resource_id`) USING BTREE,
  KEY `idx_order_item_version_id` (`resource_version_id`) USING BTREE,
  KEY `idx_order_item_type_target` (`item_type`,`target_id`) USING BTREE,
  KEY `fk_order_item_cover_file` (`item_cover_file_id`) USING BTREE,
  CONSTRAINT `fk_order_item_cover_file` FOREIGN KEY (`item_cover_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_order_item_order` FOREIGN KEY (`order_id`) REFERENCES `mo_orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_item_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_order_item_version` FOREIGN KEY (`resource_version_id`) REFERENCES `mo_resource_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源订单商品明细表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '订单ID',
  `order_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '订单号',
  `user_id` bigint unsigned NOT NULL COMMENT '购买用户ID',
  `order_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'resource' COMMENT '订单类型：resource、chapter、collection等',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '订单状态：0待支付，1已支付，2已完成，3已关闭，4退款中，5已退款',
  `payment_status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '支付状态：0未支付，1支付中，2已支付，3支付失败，4已退款，5部分退款',
  `original_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '商品原始总金额',
  `discount_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '优惠总金额',
  `points_deduction_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '积分抵扣金额',
  `balance_paid_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '余额支付金额',
  `online_paid_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '在线支付金额',
  `pay_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '订单最终应付金额',
  `refunded_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '累计退款金额',
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CNY' COMMENT '币种',
  `client_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '下单IP',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '下单设备User-Agent',
  `remark` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '用户订单备注',
  `admin_remark` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '后台订单备注',
  `expired_at` datetime DEFAULT NULL COMMENT '订单支付过期时间',
  `paid_at` datetime DEFAULT NULL COMMENT '支付完成时间',
  `completed_at` datetime DEFAULT NULL COMMENT '订单完成时间',
  `closed_at` datetime DEFAULT NULL COMMENT '订单关闭时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_order_no` (`order_no`) USING BTREE,
  KEY `idx_order_user_id` (`user_id`) USING BTREE,
  KEY `idx_order_type` (`order_type`) USING BTREE,
  KEY `idx_order_status` (`status`) USING BTREE,
  KEY `idx_order_payment_status` (`payment_status`) USING BTREE,
  KEY `idx_order_user_status` (`user_id`,`status`,`created_at`) USING BTREE,
  KEY `idx_order_created_at` (`created_at`) USING BTREE,
  KEY `idx_order_paid_at` (`paid_at`) USING BTREE,
  KEY `idx_order_deleted_at` (`deleted_at`) USING BTREE,
  CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源购买订单主表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_payment_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `business_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'membership,recharge',
  `business_id` bigint unsigned DEFAULT NULL,
  `subject` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CNY',
  `channel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'alipay',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '0待支付 1已支付 2关闭 3退款',
  `gateway_transaction_id` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `callback_data` json DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `expired_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_order_no` (`order_no`) USING BTREE,
  KEY `idx_user_status` (`user_id`,`status`) USING BTREE,
  KEY `idx_business` (`business_type`,`business_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_payment_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '支付记录ID',
  `payment_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '站内支付流水号',
  `order_id` bigint unsigned NOT NULL COMMENT '订单ID',
  `user_id` bigint unsigned NOT NULL COMMENT '支付用户ID',
  `payment_channel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '支付渠道：alipay、wechat、balance、points、manual',
  `payment_method` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '具体支付产品：wap、web、native、jsapi等',
  `amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '支付金额',
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CNY' COMMENT '币种',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0待支付，1处理中，2成功，3失败，4关闭，5已退款，6部分退款',
  `gateway_transaction_id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '第三方支付交易号',
  `gateway_buyer_id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '第三方支付用户标识',
  `request_data` json DEFAULT NULL COMMENT '支付请求摘要',
  `callback_data` json DEFAULT NULL COMMENT '支付回调数据',
  `failure_reason` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '支付失败原因',
  `client_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '支付请求IP',
  `paid_at` datetime DEFAULT NULL COMMENT '支付成功时间',
  `expired_at` datetime DEFAULT NULL COMMENT '支付过期时间',
  `closed_at` datetime DEFAULT NULL COMMENT '支付关闭时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_payment_no` (`payment_no`) USING BTREE,
  UNIQUE KEY `uk_payment_gateway_transaction` (`payment_channel`,`gateway_transaction_id`) USING BTREE,
  KEY `idx_payment_order_id` (`order_id`) USING BTREE,
  KEY `idx_payment_user_id` (`user_id`) USING BTREE,
  KEY `idx_payment_status` (`status`) USING BTREE,
  KEY `idx_payment_channel_status` (`payment_channel`,`status`) USING BTREE,
  KEY `idx_payment_created_at` (`created_at`) USING BTREE,
  CONSTRAINT `fk_payment_order` FOREIGN KEY (`order_id`) REFERENCES `mo_orders` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_payment_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='订单支付流水表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_refund_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '退款记录ID',
  `refund_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '站内退款单号',
  `order_id` bigint unsigned NOT NULL COMMENT '订单ID',
  `order_item_id` bigint unsigned DEFAULT NULL COMMENT '退款订单明细ID',
  `payment_record_id` bigint unsigned DEFAULT NULL COMMENT '原支付流水ID',
  `user_id` bigint unsigned NOT NULL COMMENT '退款用户ID',
  `refund_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full' COMMENT '退款类型：full、partial',
  `refund_channel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '退款渠道：alipay、wechat、balance、manual',
  `refund_amount` decimal(18,2) unsigned NOT NULL COMMENT '申请退款金额',
  `actual_refund_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '实际退款金额',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0待处理，1处理中，2退款成功，3退款失败，4已拒绝，5已取消',
  `reason` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '用户退款原因',
  `admin_remark` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '管理员处理备注',
  `gateway_refund_id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '第三方退款流水号',
  `gateway_response` json DEFAULT NULL COMMENT '第三方退款响应',
  `processed_by` bigint unsigned DEFAULT NULL COMMENT '处理管理员ID',
  `processed_by_user_id` bigint unsigned DEFAULT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '申请时间',
  `processed_at` datetime DEFAULT NULL COMMENT '处理时间',
  `completed_at` datetime DEFAULT NULL COMMENT '退款完成时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_refund_no` (`refund_no`) USING BTREE,
  KEY `idx_refund_order_id` (`order_id`) USING BTREE,
  KEY `idx_refund_order_item_id` (`order_item_id`) USING BTREE,
  KEY `idx_refund_payment_id` (`payment_record_id`) USING BTREE,
  KEY `idx_refund_user_id` (`user_id`) USING BTREE,
  KEY `idx_refund_status` (`status`) USING BTREE,
  KEY `idx_refund_processed_by` (`processed_by`) USING BTREE,
  KEY `idx_refund_created_at` (`created_at`) USING BTREE,
  KEY `idx_processed_by_user_id` (`processed_by_user_id`),
  CONSTRAINT `fk_refund_admin` FOREIGN KEY (`processed_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_refund_order` FOREIGN KEY (`order_id`) REFERENCES `mo_orders` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_refund_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `mo_order_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_refund_payment` FOREIGN KEY (`payment_record_id`) REFERENCES `mo_payment_records` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_refund_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='订单退款记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL COMMENT '举报用户ID',
  `target_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'resource、comment、user',
  `target_id` bigint unsigned NOT NULL COMMENT '被举报对象ID',
  `reason_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '举报原因类型',
  `reason` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `evidence_file_ids` json DEFAULT NULL COMMENT '证据文件ID数组',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '0待处理，1处理中，2已处理，3已驳回',
  `processed_by` bigint unsigned DEFAULT NULL,
  `processed_by_user_id` bigint unsigned DEFAULT NULL,
  `processed_result` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `processed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_report_target` (`target_type`,`target_id`) USING BTREE,
  KEY `idx_report_status` (`status`,`created_at`) USING BTREE,
  KEY `idx_report_user` (`user_id`,`created_at`) USING BTREE,
  KEY `fk_report_admin` (`processed_by`) USING BTREE,
  KEY `idx_processed_by_user_id` (`processed_by_user_id`),
  CONSTRAINT `fk_report_admin` FOREIGN KEY (`processed_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_report_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='内容举报表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '审核日志ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '审核管理员ID',
  `user_id` bigint unsigned DEFAULT NULL,
  `action` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '审核动作：submit、approve、reject、offline、restore',
  `before_status` tinyint unsigned DEFAULT NULL COMMENT '操作前资源状态',
  `after_status` tinyint unsigned NOT NULL COMMENT '操作后资源状态',
  `reason` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '审核说明或拒绝原因',
  `snapshot` json DEFAULT NULL COMMENT '审核时资源关键信息快照',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '审核操作IP',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '审核时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_resource_audit_resource` (`resource_id`,`created_at`) USING BTREE,
  KEY `idx_resource_audit_admin` (`admin_id`,`created_at`) USING BTREE,
  KEY `idx_resource_audit_action` (`action`,`created_at`) USING BTREE,
  KEY `idx_resource_audit_user` (`user_id`),
  CONSTRAINT `fk_resource_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_audit_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_audit_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源提交与审核历史表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '关联ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `category_id` bigint unsigned NOT NULL COMMENT '分类ID',
  `is_primary` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否主分类：0否，1是',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '分类内排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_category` (`resource_id`,`category_id`) USING BTREE,
  KEY `idx_resource_category_category` (`category_id`,`resource_id`) USING BTREE,
  KEY `idx_resource_category_primary` (`resource_id`,`is_primary`) USING BTREE,
  CONSTRAINT `fk_resource_category_category` FOREIGN KEY (`category_id`) REFERENCES `mo_categories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_category_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源分类关联表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_contents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '内容ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `introduction` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '资源详细介绍',
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '主要正文内容',
  `installation` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '安装或部署说明',
  `usage_instructions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '使用说明',
  `system_requirements` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '系统要求',
  `changelog` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '更新日志',
  `purchase_notice` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '购买须知',
  `download_notice` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '下载说明',
  `editor_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'html' COMMENT '编辑器格式：html、markdown、json',
  `content_blocks` json DEFAULT NULL COMMENT '结构化内容区块',
  `toc_data` json DEFAULT NULL COMMENT '内容目录数据',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_content_resource_id` (`resource_id`) USING BTREE,
  CONSTRAINT `fk_resource_content_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源正文内容表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_download_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '下载链接ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `version_id` bigint unsigned DEFAULT NULL COMMENT '资源版本ID',
  `provider` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '下载平台：baidu、quark、aliyun、lanzou、onedrive、custom',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '链接名称',
  `url` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '下载链接',
  `access_code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '提取码',
  `decompression_password` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '解压密码',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0失效，1正常',
  `download_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '点击下载次数',
  `checked_at` datetime DEFAULT NULL COMMENT '最后检测时间',
  `expired_at` datetime DEFAULT NULL COMMENT '链接失效时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_download_link_resource` (`resource_id`,`status`,`sort`) USING BTREE,
  KEY `idx_download_link_version` (`version_id`) USING BTREE,
  KEY `idx_download_link_provider` (`provider`) USING BTREE,
  KEY `idx_download_link_deleted_at` (`deleted_at`) USING BTREE,
  CONSTRAINT `fk_download_link_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_download_link_version` FOREIGN KEY (`version_id`) REFERENCES `mo_resource_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源外部下载链接表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_download_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '下载日志ID',
  `download_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '下载请求编号',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '下载用户ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `resource_version_id` bigint unsigned DEFAULT NULL COMMENT '下载资源版本ID',
  `entitlement_id` bigint unsigned DEFAULT NULL COMMENT '使用的资源授权ID',
  `resource_file_relation_id` bigint unsigned DEFAULT NULL COMMENT '下载的内部资源文件关系ID',
  `download_link_id` bigint unsigned DEFAULT NULL COMMENT '使用的外部网盘链接ID',
  `download_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'file' COMMENT '下载类型：file、external_link、preview',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0失败，1成功，2拒绝，3链接失效',
  `failure_reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '下载失败或拒绝原因',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '下载IP',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '下载设备User-Agent',
  `referer` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '请求来源页面',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '下载时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_download_no` (`download_no`) USING BTREE,
  KEY `idx_download_log_user_id` (`user_id`) USING BTREE,
  KEY `idx_download_log_resource_id` (`resource_id`) USING BTREE,
  KEY `idx_download_log_version_id` (`resource_version_id`) USING BTREE,
  KEY `idx_download_log_entitlement_id` (`entitlement_id`) USING BTREE,
  KEY `idx_download_log_file_relation` (`resource_file_relation_id`) USING BTREE,
  KEY `idx_download_log_link_id` (`download_link_id`) USING BTREE,
  KEY `idx_download_log_status` (`status`) USING BTREE,
  KEY `idx_download_log_created_at` (`created_at`) USING BTREE,
  KEY `idx_download_log_user_resource` (`user_id`,`resource_id`,`created_at`) USING BTREE,
  CONSTRAINT `fk_download_log_entitlement` FOREIGN KEY (`entitlement_id`) REFERENCES `mo_user_resource_entitlements` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_download_log_external_link` FOREIGN KEY (`download_link_id`) REFERENCES `mo_resource_download_links` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_download_log_file_relation` FOREIGN KEY (`resource_file_relation_id`) REFERENCES `mo_resource_file_relations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_download_log_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_download_log_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_download_log_version` FOREIGN KEY (`resource_version_id`) REFERENCES `mo_resource_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源下载日志表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_favorites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `folder_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '默认收藏夹' COMMENT '收藏夹名称',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_favorite` (`user_id`,`resource_id`) USING BTREE,
  KEY `idx_favorite_resource` (`resource_id`,`created_at`) USING BTREE,
  KEY `idx_favorite_user_folder` (`user_id`,`folder_name`) USING BTREE,
  CONSTRAINT `fk_favorite_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_favorite_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源收藏表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_file_directories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '目录节点ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `version_id` bigint unsigned DEFAULT NULL COMMENT '资源版本ID',
  `resource_file_id` bigint unsigned DEFAULT NULL COMMENT '来源压缩包文件ID',
  `parent_id` bigint unsigned DEFAULT NULL COMMENT '父目录节点ID',
  `node_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'file' COMMENT '节点类型：directory、file',
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '文件或目录名称',
  `relative_path` varchar(1500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '压缩包内相对路径',
  `extension` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '文件扩展名',
  `file_size` bigint unsigned NOT NULL DEFAULT '0' COMMENT '文件大小',
  `depth` int unsigned NOT NULL DEFAULT '0' COMMENT '目录深度',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `is_hidden` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否隐藏：0否，1是',
  `metadata` json DEFAULT NULL COMMENT '目录节点扩展信息',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_file_directory_resource` (`resource_id`,`parent_id`,`sort`) USING BTREE,
  KEY `idx_file_directory_version` (`version_id`) USING BTREE,
  KEY `idx_file_directory_source_file` (`resource_file_id`) USING BTREE,
  KEY `idx_file_directory_parent` (`parent_id`) USING BTREE,
  KEY `idx_file_directory_path` (`resource_id`,`relative_path`(191)) USING BTREE,
  CONSTRAINT `fk_file_directory_parent` FOREIGN KEY (`parent_id`) REFERENCES `mo_resource_file_directories` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_file_directory_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_file_directory_source_file` FOREIGN KEY (`resource_file_id`) REFERENCES `mo_resource_file_relations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_file_directory_version` FOREIGN KEY (`version_id`) REFERENCES `mo_resource_versions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源压缩包文件目录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_file_relations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '文件ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `version_id` bigint unsigned DEFAULT NULL COMMENT '所属资源版本ID',
  `file_id` bigint unsigned NOT NULL,
  `file_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'archive' COMMENT '文件类型：archive、document、image、video、audio、other',
  `download_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '下载时显示的文件名',
  `download_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '下载次数',
  `is_primary` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否主下载文件：0否，1是',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1正常',
  `metadata` json DEFAULT NULL COMMENT '文件扩展信息',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_file_relation` (`resource_id`,`version_id`,`file_id`) USING BTREE,
  KEY `idx_resource_file_resource` (`resource_id`,`status`) USING BTREE,
  KEY `idx_resource_file_version` (`version_id`) USING BTREE,
  KEY `idx_resource_file_primary` (`resource_id`,`is_primary`) USING BTREE,
  KEY `idx_resource_file_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_resource_file_relation_file_id` (`file_id`) USING BTREE,
  CONSTRAINT `fk_resource_file_relation_file` FOREIGN KEY (`file_id`) REFERENCES `mo_files` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_file_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_file_version` FOREIGN KEY (`version_id`) REFERENCES `mo_resource_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源存储文件表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '图片ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `version_id` bigint unsigned DEFAULT NULL COMMENT '所属资源版本ID',
  `file_id` bigint unsigned NOT NULL,
  `thumbnail_file_id` bigint unsigned DEFAULT NULL,
  `image_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'screenshot' COMMENT '图片类型：cover、banner、screenshot、gallery、content',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '图片标题',
  `alt_text` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '图片替代文本',
  `is_cover` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否主封面：0否，1是',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_resource_image_resource` (`resource_id`,`image_type`,`sort`) USING BTREE,
  KEY `idx_resource_image_version` (`version_id`) USING BTREE,
  KEY `idx_resource_image_cover` (`resource_id`,`is_cover`) USING BTREE,
  KEY `idx_resource_image_file_id` (`file_id`) USING BTREE,
  KEY `idx_resource_image_thumbnail_file_id` (`thumbnail_file_id`) USING BTREE,
  CONSTRAINT `fk_resource_image_file` FOREIGN KEY (`file_id`) REFERENCES `mo_files` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_image_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_image_thumbnail_file` FOREIGN KEY (`thumbnail_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_image_version` FOREIGN KEY (`version_id`) REFERENCES `mo_resource_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源图片表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_likes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_like` (`user_id`,`resource_id`) USING BTREE,
  KEY `idx_like_resource` (`resource_id`,`created_at`) USING BTREE,
  CONSTRAINT `fk_like_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_like_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源点赞表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_membership_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '规则ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `membership_level_id` bigint unsigned NOT NULL COMMENT '会员等级ID',
  `access_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'discount' COMMENT '权限类型：normal、discount、fixed_price、free、deny',
  `discount_rate` decimal(5,2) unsigned DEFAULT NULL COMMENT '资源单独折扣百分比，例如80表示8折；为空使用会员等级全局折扣',
  `fixed_price` decimal(18,2) unsigned DEFAULT NULL COMMENT '会员固定购买价格，仅fixed_price时使用',
  `can_view` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否允许查看：0否，1是',
  `can_preview` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否允许预览：0否，1是',
  `can_download` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否允许下载：0否，1是',
  `download_limit` int unsigned NOT NULL DEFAULT '0' COMMENT '该资源会员下载次数限制，0表示不限制',
  `valid_from` datetime DEFAULT NULL COMMENT '规则生效时间',
  `valid_until` datetime DEFAULT NULL COMMENT '规则结束时间',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `priority` int unsigned NOT NULL DEFAULT '0' COMMENT '规则优先级',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_membership_rule` (`resource_id`,`membership_level_id`) USING BTREE,
  KEY `idx_membership_rule_level` (`membership_level_id`,`status`) USING BTREE,
  KEY `idx_membership_rule_resource_status` (`resource_id`,`status`,`priority`) USING BTREE,
  CONSTRAINT `fk_resource_membership_rule_level` FOREIGN KEY (`membership_level_id`) REFERENCES `mo_membership_levels` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_membership_rule_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源会员等级权限和价格规则表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_ratings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `resource_id` bigint unsigned NOT NULL,
  `score` tinyint unsigned NOT NULL COMMENT '评分1至5',
  `content` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '评分说明',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_rating` (`user_id`,`resource_id`) USING BTREE,
  KEY `idx_rating_resource_score` (`resource_id`,`score`) USING BTREE,
  CONSTRAINT `fk_rating_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rating_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源评分表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_shares` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `resource_id` bigint unsigned NOT NULL,
  `channel` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'link' COMMENT 'link、qq、wechat、weibo、qrcode',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_share_resource` (`resource_id`,`created_at`) USING BTREE,
  KEY `idx_share_user` (`user_id`,`created_at`) USING BTREE,
  CONSTRAINT `fk_share_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_share_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源分享记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_statistics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '统计ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `view_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '浏览次数',
  `unique_view_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '独立访客数',
  `download_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '下载次数',
  `purchase_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '购买次数',
  `like_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '点赞数',
  `favorite_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '收藏数',
  `comment_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '评论数',
  `share_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '分享次数',
  `rating_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '评分人数',
  `rating_total` bigint unsigned NOT NULL DEFAULT '0' COMMENT '评分总分',
  `rating_average` decimal(3,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '平均评分',
  `revenue_amount` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '累计销售金额',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_statistics_resource_id` (`resource_id`) USING BTREE,
  KEY `idx_resource_stats_views` (`view_count`) USING BTREE,
  KEY `idx_resource_stats_downloads` (`download_count`) USING BTREE,
  KEY `idx_resource_stats_purchases` (`purchase_count`) USING BTREE,
  KEY `idx_resource_stats_likes` (`like_count`) USING BTREE,
  KEY `idx_resource_stats_favorites` (`favorite_count`) USING BTREE,
  KEY `idx_resource_stats_rating` (`rating_average`) USING BTREE,
  CONSTRAINT `fk_resource_statistics_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源统计汇总表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '关联ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `tag_id` bigint unsigned NOT NULL COMMENT '标签ID',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_tag` (`resource_id`,`tag_id`) USING BTREE,
  KEY `idx_resource_tag_tag_id` (`tag_id`,`resource_id`) USING BTREE,
  CONSTRAINT `fk_resource_tag_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_tag_tag` FOREIGN KEY (`tag_id`) REFERENCES `mo_tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源标签关联表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '资源版本ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `version_no` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '版本号',
  `version_name` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '版本名称',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '版本说明',
  `changelog` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '版本更新日志',
  `file_size` bigint unsigned NOT NULL DEFAULT '0' COMMENT '该版本文件总大小',
  `is_current` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否当前版本：0否，1是',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `published_at` datetime DEFAULT NULL COMMENT '版本发布时间',
  `created_by` bigint unsigned DEFAULT NULL COMMENT '创建管理员ID',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_version_no` (`resource_id`,`version_no`) USING BTREE,
  KEY `idx_resource_version_current` (`resource_id`,`is_current`,`status`) USING BTREE,
  KEY `idx_resource_version_created_by` (`created_by`) USING BTREE,
  KEY `idx_resource_version_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_created_by_user_id` (`created_by_user_id`),
  CONSTRAINT `fk_resource_version_admin` FOREIGN KEY (`created_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_version_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源版本表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resource_views` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL COMMENT '用户ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `visitor_key` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '游客设备标识',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `referer` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `view_date` date NOT NULL COMMENT '浏览日期',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_view_resource_date` (`resource_id`,`view_date`) USING BTREE,
  KEY `idx_view_user` (`user_id`,`created_at`) USING BTREE,
  KEY `idx_view_visitor` (`visitor_key`,`resource_id`,`view_date`) USING BTREE,
  CONSTRAINT `fk_view_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_view_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源浏览记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_resources` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '资源ID',
  `resource_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '资源编号',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '发布用户ID，后台发布可为空',
  `admin_id` bigint unsigned DEFAULT NULL COMMENT '后台发布或录入管理员ID',
  `primary_category_id` bigint unsigned NOT NULL COMMENT '主分类ID',
  `content_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'marketplace' COMMENT '内容类型：marketplace、gallery、serial、article、forum',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '资源标题',
  `subtitle` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '资源副标题',
  `slug` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '资源路由标识',
  `summary` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '资源摘要',
  `cover_file_id` bigint unsigned DEFAULT NULL,
  `banner_file_id` bigint unsigned DEFAULT NULL,
  `author_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '原作者或资源作者',
  `version_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '当前版本名称',
  `language` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '资源语言',
  `platform` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '运行平台',
  `runtime_environment` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '运行环境',
  `file_size` bigint unsigned NOT NULL DEFAULT '0' COMMENT '资源文件总大小，单位字节',
  `access_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'free' COMMENT '访问类型：free、paid、member、password',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '普通购买价格',
  `points_price` bigint unsigned NOT NULL DEFAULT '0' COMMENT '积分兑换价格',
  `allow_comment` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否允许评论：0否，1是',
  `allow_download` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否允许下载：0否，1是',
  `allow_preview` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '是否允许预览：0否，1是',
  `is_featured` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否推荐：0否，1是',
  `is_top` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否置顶：0否，1是',
  `is_original` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否原创：0否，1是',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0草稿，1待审核，2已发布，3已拒绝，4已下架',
  `reject_reason` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '审核拒绝原因',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `published_at` datetime DEFAULT NULL COMMENT '发布时间',
  `last_updated_at` datetime DEFAULT NULL COMMENT '内容最后更新时间',
  `seo_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'SEO标题',
  `seo_keywords` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'SEO关键词',
  `seo_description` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'SEO描述',
  `extra_data` json DEFAULT NULL COMMENT '不同资源类型的扩展字段',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_resource_no` (`resource_no`) USING BTREE,
  UNIQUE KEY `uk_resource_slug` (`slug`) USING BTREE,
  KEY `idx_resource_user_id` (`user_id`) USING BTREE,
  KEY `idx_resource_admin_id` (`admin_id`) USING BTREE,
  KEY `idx_resource_primary_category` (`primary_category_id`) USING BTREE,
  KEY `idx_resource_content_type` (`content_type`) USING BTREE,
  KEY `idx_resource_status_published` (`status`,`published_at`) USING BTREE,
  KEY `idx_resource_featured` (`is_featured`,`status`,`sort`) USING BTREE,
  KEY `idx_resource_top` (`is_top`,`status`,`sort`) USING BTREE,
  KEY `idx_resource_access_type` (`access_type`) USING BTREE,
  KEY `idx_resource_created_at` (`created_at`) USING BTREE,
  KEY `idx_resource_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_resource_cover_file_id` (`cover_file_id`) USING BTREE,
  KEY `idx_resource_banner_file_id` (`banner_file_id`) USING BTREE,
  CONSTRAINT `fk_resource_admin` FOREIGN KEY (`admin_id`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_banner_file` FOREIGN KEY (`banner_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_cover_file` FOREIGN KEY (`cover_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_primary_category` FOREIGN KEY (`primary_category_id`) REFERENCES `mo_categories` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_resource_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源主表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_search_hotwords` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '热词ID',
  `keyword` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '搜索关键词',
  `search_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '累计搜索次数',
  `is_recommended` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否后台推荐：0否，1是',
  `target_url` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '点击热词后的自定义地址',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_hotword_keyword` (`keyword`) USING BTREE,
  KEY `idx_hotword_status_sort` (`status`,`sort`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='搜索热门关键词表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_search_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '搜索记录ID',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '搜索用户ID，游客为空',
  `keyword` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '搜索关键词',
  `category_id` bigint unsigned DEFAULT NULL COMMENT '搜索时指定分类ID',
  `result_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '搜索结果数量',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '搜索IP',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器User-Agent',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '搜索时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_search_log_keyword` (`keyword`,`created_at`) USING BTREE,
  KEY `idx_search_log_user` (`user_id`,`created_at`) USING BTREE,
  KEY `idx_search_log_category` (`category_id`,`created_at`) USING BTREE,
  CONSTRAINT `fk_search_log_category` FOREIGN KEY (`category_id`) REFERENCES `mo_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_search_log_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户搜索记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_security_risk_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '事件类型',
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '关联邮箱',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'IP',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'User-Agent',
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '原因说明',
  `meta` json DEFAULT NULL COMMENT '附加信息',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_risk_event_type` (`event_type`) USING BTREE,
  KEY `idx_risk_email` (`email`) USING BTREE,
  KEY `idx_risk_ip` (`ip_address`) USING BTREE,
  KEY `idx_risk_created_at` (`created_at`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='安全风控异常日志';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_serial_chapter_contents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '正文ID',
  `chapter_id` bigint unsigned NOT NULL COMMENT '章节ID',
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '小说章节正文',
  `editor_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'html' COMMENT '内容格式：html、markdown、text',
  `content_blocks` json DEFAULT NULL COMMENT '结构化内容区块',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_chapter_content_chapter_id` (`chapter_id`) USING BTREE,
  CONSTRAINT `fk_chapter_content_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `mo_serial_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='小说章节正文表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_serial_chapter_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '漫画图片ID',
  `chapter_id` bigint unsigned NOT NULL COMMENT '章节ID',
  `file_id` bigint unsigned NOT NULL COMMENT '漫画图片文件ID',
  `page_no` int unsigned NOT NULL COMMENT '页码',
  `width` int unsigned DEFAULT NULL COMMENT '展示宽度缓存',
  `height` int unsigned DEFAULT NULL COMMENT '展示高度缓存',
  `is_preview` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否允许未购买用户预览：0否，1是',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_chapter_image_page` (`chapter_id`,`page_no`) USING BTREE,
  KEY `idx_chapter_image_sort` (`chapter_id`,`sort`) USING BTREE,
  KEY `idx_chapter_image_file_id` (`file_id`) USING BTREE,
  CONSTRAINT `fk_chapter_image_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `mo_serial_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_chapter_image_file` FOREIGN KEY (`file_id`) REFERENCES `mo_files` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='漫画章节图片表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_serial_chapters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '章节ID',
  `serial_id` bigint unsigned NOT NULL COMMENT '连载作品ID',
  `volume_id` bigint unsigned DEFAULT NULL COMMENT '所属分卷ID',
  `chapter_no` decimal(10,2) unsigned NOT NULL COMMENT '章节编号',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '章节标题',
  `subtitle` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '章节副标题',
  `summary` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '章节简介',
  `cover_file_id` bigint unsigned DEFAULT NULL COMMENT '章节封面或剧集缩略图',
  `access_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'free' COMMENT '访问类型：free、paid、member',
  `price` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '章节购买价格',
  `points_price` bigint unsigned NOT NULL DEFAULT '0' COMMENT '章节积分价格',
  `preview_percentage` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '免费预览比例，0到100',
  `word_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '小说字数',
  `image_count` int unsigned NOT NULL DEFAULT '0' COMMENT '漫画图片数量',
  `duration` int unsigned NOT NULL DEFAULT '0' COMMENT '动漫时长，单位秒',
  `view_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '浏览或播放次数',
  `purchase_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '购买次数',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0草稿，1待审核，2已发布，3已下架',
  `is_preview` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否试看章节：0否，1是',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `published_at` datetime DEFAULT NULL COMMENT '发布时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_serial_chapter_no` (`serial_id`,`volume_id`,`chapter_no`) USING BTREE,
  KEY `idx_serial_chapter_serial` (`serial_id`,`status`,`sort`) USING BTREE,
  KEY `idx_serial_chapter_volume` (`volume_id`,`status`,`sort`) USING BTREE,
  KEY `idx_serial_chapter_access_type` (`access_type`) USING BTREE,
  KEY `idx_serial_chapter_published_at` (`published_at`) USING BTREE,
  KEY `idx_serial_chapter_cover_file` (`cover_file_id`) USING BTREE,
  KEY `idx_serial_chapter_deleted_at` (`deleted_at`) USING BTREE,
  CONSTRAINT `fk_serial_chapter_cover_file` FOREIGN KEY (`cover_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_serial_chapter_serial` FOREIGN KEY (`serial_id`) REFERENCES `mo_serials` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_serial_chapter_volume` FOREIGN KEY (`volume_id`) REFERENCES `mo_serial_volumes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='小说漫画动漫统一章节表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_serial_episode_videos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '视频源ID',
  `chapter_id` bigint unsigned NOT NULL COMMENT '对应剧集章节ID',
  `source_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'file' COMMENT '视频源类型：file、hls、dash、external',
  `quality` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'original' COMMENT '清晰度：original、1080p、720p、480p',
  `file_id` bigint unsigned DEFAULT NULL COMMENT '上传的视频文件ID',
  `source_url` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'HLS、DASH或第三方视频地址',
  `poster_file_id` bigint unsigned DEFAULT NULL COMMENT '视频封面文件ID',
  `subtitle_file_id` bigint unsigned DEFAULT NULL COMMENT '字幕文件ID',
  `duration` int unsigned NOT NULL DEFAULT '0' COMMENT '视频时长，单位秒',
  `is_default` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否默认播放源',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `metadata` json DEFAULT NULL COMMENT '视频编码、分辨率等信息',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_episode_video_chapter` (`chapter_id`,`status`,`sort`) USING BTREE,
  KEY `idx_episode_video_file_id` (`file_id`) USING BTREE,
  KEY `idx_episode_video_poster_file_id` (`poster_file_id`) USING BTREE,
  KEY `idx_episode_video_subtitle_file_id` (`subtitle_file_id`) USING BTREE,
  CONSTRAINT `fk_episode_video_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `mo_serial_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_episode_video_file` FOREIGN KEY (`file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_episode_video_poster_file` FOREIGN KEY (`poster_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_episode_video_subtitle_file` FOREIGN KEY (`subtitle_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='动漫剧集视频源表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_serial_volumes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '分卷ID',
  `serial_id` bigint unsigned NOT NULL COMMENT '连载作品ID',
  `volume_no` int unsigned NOT NULL DEFAULT '1' COMMENT '卷号或季度号',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '分卷标题',
  `description` varchar(2000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '分卷介绍',
  `cover_file_id` bigint unsigned DEFAULT NULL COMMENT '分卷封面文件ID',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `published_at` datetime DEFAULT NULL COMMENT '发布时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_serial_volume_no` (`serial_id`,`volume_no`) USING BTREE,
  KEY `idx_serial_volume_sort` (`serial_id`,`status`,`sort`) USING BTREE,
  KEY `idx_serial_volume_cover_file` (`cover_file_id`) USING BTREE,
  CONSTRAINT `fk_serial_volume_cover_file` FOREIGN KEY (`cover_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_serial_volume_serial` FOREIGN KEY (`serial_id`) REFERENCES `mo_serials` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='连载作品分卷与季度表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_serials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '连载作品ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '对应资源ID',
  `serial_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '作品类型：novel、comic、anime',
  `author` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '作者',
  `artist` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '画师',
  `director` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '导演',
  `studio` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '制作公司',
  `region` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '地区',
  `language` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '语言',
  `age_rating` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '年龄分级',
  `serial_status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ongoing' COMMENT '连载状态：ongoing、completed、paused',
  `release_year` smallint unsigned DEFAULT NULL COMMENT '发行年份',
  `total_volumes` int unsigned NOT NULL DEFAULT '0' COMMENT '总卷数缓存',
  `total_chapters` int unsigned NOT NULL DEFAULT '0' COMMENT '总章节数缓存',
  `latest_chapter_id` bigint unsigned DEFAULT NULL COMMENT '最新章节ID缓存',
  `latest_chapter_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '最新章节标题缓存',
  `latest_updated_at` datetime DEFAULT NULL COMMENT '最后章节更新时间',
  `metadata` json DEFAULT NULL COMMENT '作品扩展信息',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_serial_resource_id` (`resource_id`) USING BTREE,
  KEY `idx_serial_type_status` (`serial_type`,`serial_status`) USING BTREE,
  KEY `idx_serial_release_year` (`release_year`) USING BTREE,
  KEY `idx_serial_latest_chapter_id` (`latest_chapter_id`) USING BTREE,
  CONSTRAINT `fk_serial_latest_chapter` FOREIGN KEY (`latest_chapter_id`) REFERENCES `mo_serial_chapters` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_serial_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='小说漫画动漫作品扩展表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '标签ID',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '标签名称',
  `slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '标签路由标识',
  `color` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '标签颜色',
  `icon_file_id` bigint unsigned DEFAULT NULL,
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '标签说明',
  `resource_count` bigint unsigned NOT NULL DEFAULT '0' COMMENT '资源数量缓存',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_tag_name` (`name`) USING BTREE,
  UNIQUE KEY `uk_tag_slug` (`slug`) USING BTREE,
  KEY `idx_tag_status_sort` (`status`,`sort`) USING BTREE,
  KEY `idx_tag_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_tag_icon_file_id` (`icon_file_id`) USING BTREE,
  CONSTRAINT `fk_tag_icon_file` FOREIGN KEY (`icon_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='资源标签表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_template_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '模板版本ID',
  `template_id` bigint unsigned NOT NULL COMMENT '模板ID',
  `version_no` int unsigned NOT NULL COMMENT '版本号',
  `version_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '版本名称',
  `config_data` json NOT NULL COMMENT '模板完整配置数据',
  `change_summary` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '变更说明',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0草稿，1已发布，2已废弃',
  `created_by` bigint unsigned DEFAULT NULL COMMENT '创建管理员ID',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `published_by` bigint unsigned DEFAULT NULL COMMENT '发布管理员ID',
  `published_by_user_id` bigint unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL COMMENT '发布时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_template_version` (`template_id`,`version_no`) USING BTREE,
  KEY `idx_template_version_status` (`template_id`,`status`) USING BTREE,
  KEY `idx_template_version_created_by` (`created_by`) USING BTREE,
  KEY `idx_template_version_published_by` (`published_by`) USING BTREE,
  KEY `idx_template_version_created_at` (`created_at`) USING BTREE,
  KEY `idx_created_by_user_id` (`created_by_user_id`),
  KEY `idx_published_by_user_id` (`published_by_user_id`),
  CONSTRAINT `fk_template_version_creator` FOREIGN KEY (`created_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_template_version_publisher` FOREIGN KEY (`published_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_template_version_template` FOREIGN KEY (`template_id`) REFERENCES `mo_templates` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='模板装修版本表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '模板ID',
  `code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '模板唯一代码',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '模板名称',
  `template_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '模板类型：list、detail、reader、home、user_center',
  `render_component` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '前端渲染组件标识',
  `description` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '模板说明',
  `preview_file_id` bigint unsigned DEFAULT NULL,
  `supported_content_types` json DEFAULT NULL COMMENT '支持的内容类型数组',
  `config_schema` json DEFAULT NULL COMMENT '模板可配置字段结构',
  `default_config` json DEFAULT NULL COMMENT '模板默认配置',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `is_system` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否系统内置模板：0否，1是',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_template_code` (`code`) USING BTREE,
  KEY `idx_template_type` (`template_type`) USING BTREE,
  KEY `idx_template_status_sort` (`status`,`sort`) USING BTREE,
  KEY `idx_template_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_template_preview_file_id` (`preview_file_id`) USING BTREE,
  CONSTRAINT `fk_template_preview_file` FOREIGN KEY (`preview_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='页面模板定义表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_auth_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '记录ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `provider` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '登录平台：qq、wechat、github等',
  `provider_user_id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '第三方平台用户唯一ID',
  `union_id` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '第三方开放平台UnionID',
  `provider_nickname` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '第三方昵称',
  `provider_avatar_file_id` bigint unsigned DEFAULT NULL,
  `access_token` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '加密后的访问令牌',
  `refresh_token` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '加密后的刷新令牌',
  `token_expires_at` datetime DEFAULT NULL COMMENT '令牌过期时间',
  `provider_data` json DEFAULT NULL COMMENT '第三方平台扩展数据',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '绑定时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '解绑时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_provider_account` (`provider`,`provider_user_id`) USING BTREE,
  KEY `idx_auth_user_id` (`user_id`) USING BTREE,
  KEY `idx_auth_union_id` (`union_id`) USING BTREE,
  KEY `idx_auth_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_auth_avatar_file_id` (`provider_avatar_file_id`) USING BTREE,
  CONSTRAINT `fk_auth_avatar_file` FOREIGN KEY (`provider_avatar_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_auth_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户第三方登录账号绑定表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_chapter_entitlements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '章节授权ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `chapter_id` bigint unsigned NOT NULL COMMENT '章节ID',
  `order_id` bigint unsigned DEFAULT NULL COMMENT '来源订单ID',
  `order_item_id` bigint unsigned DEFAULT NULL COMMENT '来源订单明细ID',
  `source_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'purchase' COMMENT '授权来源：purchase、membership、points、gift、admin',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0未生效，1有效，2已过期，3已撤销，4已退款',
  `started_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '授权开始时间',
  `expires_at` datetime DEFAULT NULL COMMENT '授权到期时间，永久为空',
  `revoked_at` datetime DEFAULT NULL COMMENT '撤销时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_chapter_entitlement` (`user_id`,`chapter_id`) USING BTREE,
  KEY `idx_chapter_entitlement_chapter` (`chapter_id`) USING BTREE,
  KEY `idx_chapter_entitlement_order` (`order_id`) USING BTREE,
  KEY `idx_chapter_entitlement_order_item` (`order_item_id`) USING BTREE,
  KEY `idx_chapter_entitlement_status` (`user_id`,`status`,`expires_at`) USING BTREE,
  CONSTRAINT `fk_chapter_entitlement_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `mo_serial_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_chapter_entitlement_order` FOREIGN KEY (`order_id`) REFERENCES `mo_orders` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_chapter_entitlement_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `mo_order_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_chapter_entitlement_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户章节访问授权表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_feedback` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '反馈ID',
  `feedback_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '反馈编号',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '反馈用户ID，游客反馈时为空',
  `type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'feedback' COMMENT '反馈类型：feedback、bug、complaint、suggestion',
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '反馈标题',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '反馈内容',
  `contact` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '联系方式',
  `file_ids` json DEFAULT NULL COMMENT '反馈附件文件ID数组',
  `status` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '状态：0待处理，1处理中，2已完成，3已关闭',
  `processed_by` bigint unsigned DEFAULT NULL COMMENT '处理管理员ID',
  `processed_by_user_id` bigint unsigned DEFAULT NULL,
  `reply_content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '管理员回复内容',
  `processed_at` datetime DEFAULT NULL COMMENT '处理完成时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_feedback_no` (`feedback_no`) USING BTREE,
  KEY `idx_feedback_user` (`user_id`,`created_at`) USING BTREE,
  KEY `idx_feedback_status` (`status`,`created_at`) USING BTREE,
  KEY `idx_feedback_admin` (`processed_by`,`created_at`) USING BTREE,
  KEY `idx_processed_by_user_id` (`processed_by_user_id`),
  CONSTRAINT `fk_feedback_admin` FOREIGN KEY (`processed_by`) REFERENCES `mo_admin_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户意见反馈与问题工单表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_follows` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `follower_id` bigint unsigned NOT NULL COMMENT '关注者',
  `following_id` bigint unsigned NOT NULL COMMENT '被关注者',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_follow` (`follower_id`,`following_id`) USING BTREE,
  KEY `idx_following_user` (`following_id`,`created_at`) USING BTREE,
  CONSTRAINT `fk_follow_follower` FOREIGN KEY (`follower_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_follow_following` FOREIGN KEY (`following_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户关注表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_growth_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '成长账户ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `level_id` bigint unsigned NOT NULL COMMENT '当前等级ID',
  `experience` bigint unsigned NOT NULL DEFAULT '0' COMMENT '当前累计经验值',
  `total_earned` bigint unsigned NOT NULL DEFAULT '0' COMMENT '累计获得经验值',
  `version` int unsigned NOT NULL DEFAULT '0' COMMENT '乐观锁版本号',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_growth_user_id` (`user_id`) USING BTREE,
  KEY `idx_growth_level_id` (`level_id`) USING BTREE,
  KEY `idx_growth_experience` (`experience`) USING BTREE,
  CONSTRAINT `fk_growth_level` FOREIGN KEY (`level_id`) REFERENCES `mo_user_levels` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_growth_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户成长账户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_growth_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '经验流水ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `transaction_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '经验流水号',
  `business_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '业务类型：register、signin、comment、publish、purchase、admin_adjust',
  `business_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '关联业务ID',
  `change_type` tinyint unsigned NOT NULL COMMENT '变动方向：1增加，2减少',
  `experience` bigint unsigned NOT NULL COMMENT '变动经验值',
  `experience_before` bigint unsigned NOT NULL COMMENT '变动前经验值',
  `experience_after` bigint unsigned NOT NULL COMMENT '变动后经验值',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '流水说明',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_growth_transaction_no` (`transaction_no`) USING BTREE,
  KEY `idx_growth_log_user_id` (`user_id`) USING BTREE,
  KEY `idx_growth_log_business` (`business_type`,`business_id`) USING BTREE,
  KEY `idx_growth_log_created_at` (`created_at`) USING BTREE,
  CONSTRAINT `fk_growth_log_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户经验值流水表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_levels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '等级ID',
  `level` int unsigned NOT NULL COMMENT '等级数值',
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '等级名称',
  `icon_file_id` bigint unsigned DEFAULT NULL,
  `color` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#3b82f6' COMMENT '等级颜色',
  `min_experience` bigint unsigned NOT NULL DEFAULT '0' COMMENT '该等级最低经验值',
  `max_experience` bigint unsigned DEFAULT NULL COMMENT '该等级最高经验值，最高等级为空',
  `benefits` json DEFAULT NULL COMMENT '等级权益配置',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '等级说明',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT '0' COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_level` (`level`) USING BTREE,
  KEY `idx_user_level_status_sort` (`status`,`sort`) USING BTREE,
  KEY `idx_user_level_icon_file_id` (`icon_file_id`) USING BTREE,
  CONSTRAINT `fk_user_level_icon_file` FOREIGN KEY (`icon_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户成长等级配置表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_login_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '日志ID',
  `user_id` bigint unsigned DEFAULT NULL COMMENT '用户ID',
  `login_account` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '登录账号',
  `login_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'password' COMMENT '登录方式：password、email、qq、wechat等',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '登录结果：0失败，1成功',
  `failure_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '失败原因',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '登录IP',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器User-Agent',
  `device` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '设备信息',
  `browser` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器',
  `operating_system` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '操作系统',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '登录时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user_login_user_id` (`user_id`) USING BTREE,
  KEY `idx_user_login_account` (`login_account`) USING BTREE,
  KEY `idx_user_login_status` (`status`) USING BTREE,
  KEY `idx_user_login_ip` (`ip_address`) USING BTREE,
  KEY `idx_user_login_created_at` (`created_at`) USING BTREE,
  CONSTRAINT `fk_user_login_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='前台用户登录日志表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_memberships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '用户会员记录ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `membership_level_id` bigint unsigned NOT NULL COMMENT '会员等级ID',
  `source` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'purchase' COMMENT '来源：purchase、exchange、gift、admin',
  `source_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '来源订单或兑换记录ID',
  `started_at` datetime NOT NULL COMMENT '会员开始时间',
  `expires_at` datetime DEFAULT NULL COMMENT '会员到期时间，永久会员为空',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0未生效，1生效中，2已过期，3已取消',
  `auto_renew` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否自动续费：0否，1是',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_membership_user_id` (`user_id`) USING BTREE,
  KEY `idx_user_membership_level_id` (`membership_level_id`) USING BTREE,
  KEY `idx_user_membership_status_expires` (`status`,`expires_at`) USING BTREE,
  CONSTRAINT `fk_user_membership_level` FOREIGN KEY (`membership_level_id`) REFERENCES `mo_membership_levels` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_user_membership_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户当前会员状态表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_point_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '积分账户ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `points` bigint unsigned NOT NULL DEFAULT '0' COMMENT '可用积分',
  `frozen_points` bigint unsigned NOT NULL DEFAULT '0' COMMENT '冻结积分',
  `total_earned` bigint unsigned NOT NULL DEFAULT '0' COMMENT '累计获得积分',
  `total_spent` bigint unsigned NOT NULL DEFAULT '0' COMMENT '累计使用积分',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '账户状态：0冻结，1正常',
  `version` int unsigned NOT NULL DEFAULT '0' COMMENT '乐观锁版本号',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_point_account_user_id` (`user_id`) USING BTREE,
  KEY `idx_point_account_status` (`status`) USING BTREE,
  CONSTRAINT `fk_point_account_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户积分账户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_point_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '积分流水ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `account_id` bigint unsigned NOT NULL COMMENT '积分账户ID',
  `transaction_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '积分流水号',
  `business_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '业务类型：register、signin、purchase、refund、exchange、admin_adjust',
  `business_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '关联业务ID',
  `change_type` tinyint unsigned NOT NULL COMMENT '变动方向：1增加，2减少，3冻结，4解冻',
  `points` bigint unsigned NOT NULL COMMENT '变动积分',
  `points_before` bigint unsigned NOT NULL COMMENT '变动前可用积分',
  `points_after` bigint unsigned NOT NULL COMMENT '变动后可用积分',
  `frozen_before` bigint unsigned NOT NULL DEFAULT '0' COMMENT '变动前冻结积分',
  `frozen_after` bigint unsigned NOT NULL DEFAULT '0' COMMENT '变动后冻结积分',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '流水说明',
  `operator_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system' COMMENT '操作来源：system、user、admin',
  `operator_id` bigint unsigned DEFAULT NULL COMMENT '操作人ID',
  `expires_at` datetime DEFAULT NULL COMMENT '积分过期时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_point_transaction_no` (`transaction_no`) USING BTREE,
  KEY `idx_point_log_user_id` (`user_id`) USING BTREE,
  KEY `idx_point_log_account_id` (`account_id`) USING BTREE,
  KEY `idx_point_log_business` (`business_type`,`business_id`) USING BTREE,
  KEY `idx_point_log_expires_at` (`expires_at`) USING BTREE,
  KEY `idx_point_log_created_at` (`created_at`) USING BTREE,
  CONSTRAINT `fk_point_log_account` FOREIGN KEY (`account_id`) REFERENCES `mo_user_point_accounts` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_point_log_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户积分流水表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_reading_history` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '阅读历史ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `serial_id` bigint unsigned NOT NULL COMMENT '连载作品ID',
  `chapter_id` bigint unsigned NOT NULL COMMENT '章节ID',
  `progress_value` bigint unsigned NOT NULL DEFAULT '0' COMMENT '离开章节时的阅读位置或播放秒数',
  `progress_percentage` decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '阅读或观看百分比',
  `duration_seconds` int unsigned NOT NULL DEFAULT '0' COMMENT '本次停留时长，单位秒',
  `device_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '设备类型：desktop、mobile、tablet',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '访问IP',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '访问时间',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_reading_history_user` (`user_id`,`created_at`) USING BTREE,
  KEY `idx_reading_history_serial` (`serial_id`,`created_at`) USING BTREE,
  KEY `idx_reading_history_chapter` (`chapter_id`,`created_at`) USING BTREE,
  CONSTRAINT `fk_reading_history_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `mo_serial_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reading_history_serial` FOREIGN KEY (`serial_id`) REFERENCES `mo_serials` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reading_history_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户阅读与观看历史表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_reading_progress` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '阅读进度ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `serial_id` bigint unsigned NOT NULL COMMENT '连载作品ID',
  `chapter_id` bigint unsigned NOT NULL COMMENT '当前章节ID',
  `progress_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'position' COMMENT '进度类型：position、percentage、time',
  `progress_value` bigint unsigned NOT NULL DEFAULT '0' COMMENT '文字位置、图片页码或视频秒数',
  `progress_percentage` decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '阅读或观看百分比',
  `is_completed` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '当前章节是否完成：0否，1是',
  `last_read_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '最后阅读时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_serial_progress` (`user_id`,`serial_id`) USING BTREE,
  KEY `idx_reading_progress_serial` (`serial_id`) USING BTREE,
  KEY `idx_reading_progress_chapter` (`chapter_id`) USING BTREE,
  KEY `idx_reading_progress_last_read` (`user_id`,`last_read_at`) USING BTREE,
  CONSTRAINT `fk_reading_progress_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `mo_serial_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reading_progress_serial` FOREIGN KEY (`serial_id`) REFERENCES `mo_serials` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reading_progress_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户最新阅读与观看进度表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_resource_entitlements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '授权ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `resource_id` bigint unsigned NOT NULL COMMENT '资源ID',
  `resource_version_id` bigint unsigned DEFAULT NULL COMMENT '购买时资源版本，是否允许后续版本由权限规则决定',
  `order_id` bigint unsigned DEFAULT NULL COMMENT '来源订单ID',
  `order_item_id` bigint unsigned DEFAULT NULL COMMENT '来源订单明细ID',
  `source_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'purchase' COMMENT '授权来源：purchase、membership、points、gift、admin、free',
  `access_scope` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all_versions' COMMENT '授权范围：current_version、all_versions、specified_versions',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0未生效，1有效，2已过期，3已撤销，4已退款',
  `started_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '授权开始时间',
  `expires_at` datetime DEFAULT NULL COMMENT '授权到期时间，永久为空',
  `revoked_at` datetime DEFAULT NULL COMMENT '授权撤销时间',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '授权说明',
  `metadata` json DEFAULT NULL COMMENT '授权扩展配置',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_resource_entitlement` (`user_id`,`resource_id`) USING BTREE,
  KEY `idx_entitlement_resource_id` (`resource_id`) USING BTREE,
  KEY `idx_entitlement_version_id` (`resource_version_id`) USING BTREE,
  KEY `idx_entitlement_order_id` (`order_id`) USING BTREE,
  KEY `idx_entitlement_order_item_id` (`order_item_id`) USING BTREE,
  KEY `idx_entitlement_user_status` (`user_id`,`status`,`expires_at`) USING BTREE,
  KEY `idx_entitlement_source_type` (`source_type`) USING BTREE,
  CONSTRAINT `fk_entitlement_order` FOREIGN KEY (`order_id`) REFERENCES `mo_orders` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_entitlement_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `mo_order_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_entitlement_resource` FOREIGN KEY (`resource_id`) REFERENCES `mo_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_entitlement_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_entitlement_version` FOREIGN KEY (`resource_version_id`) REFERENCES `mo_resource_versions` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户资源访问与下载授权表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '用户会话ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `token_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '访问令牌唯一标识，对应JWT中的jti',
  `refresh_token_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '刷新令牌哈希值，不保存明文令牌',
  `device_id` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '客户端设备唯一标识',
  `device_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '设备名称',
  `device_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '设备类型：desktop、mobile、tablet',
  `browser` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器名称',
  `operating_system` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '操作系统名称',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '登录IP地址',
  `user_agent` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '浏览器User-Agent',
  `last_active_at` datetime DEFAULT NULL COMMENT '最后活跃时间',
  `expires_at` datetime NOT NULL COMMENT '刷新令牌过期时间',
  `revoked_at` datetime DEFAULT NULL COMMENT '会话撤销时间，为空表示未撤销',
  `revoke_reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '会话撤销原因',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_session_token_id` (`token_id`) USING BTREE,
  KEY `idx_user_session_user` (`user_id`,`expires_at`) USING BTREE,
  KEY `idx_user_session_refresh_hash` (`refresh_token_hash`) USING BTREE,
  KEY `idx_user_session_device` (`user_id`,`device_id`) USING BTREE,
  KEY `idx_user_session_revoked` (`revoked_at`) USING BTREE,
  CONSTRAINT `fk_user_session_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='前台用户登录会话与刷新令牌表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_sign_ins` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '签到记录ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `sign_date` date NOT NULL COMMENT '签到日期',
  `consecutive_days` int unsigned NOT NULL DEFAULT '1' COMMENT '连续签到天数',
  `base_points` int unsigned NOT NULL DEFAULT '0' COMMENT '基础签到积分',
  `bonus_points` int unsigned NOT NULL DEFAULT '0' COMMENT '连续签到奖励积分',
  `membership_points` int unsigned NOT NULL DEFAULT '0' COMMENT '会员额外积分',
  `total_points` int unsigned NOT NULL DEFAULT '0' COMMENT '本次总积分',
  `experience` int unsigned NOT NULL DEFAULT '0' COMMENT '本次获得经验值',
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '签到IP',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '签到时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_sign_user_date` (`user_id`,`sign_date`) USING BTREE,
  KEY `idx_sign_date` (`sign_date`) USING BTREE,
  KEY `idx_sign_created_at` (`created_at`) USING BTREE,
  CONSTRAINT `fk_sign_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户每日签到记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_verification_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `verification_type_id` bigint unsigned NOT NULL,
  `real_name` varchar(80) NOT NULL DEFAULT '',
  `contact` varchar(120) NOT NULL DEFAULT '',
  `statement` text,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `review_note` varchar(500) NOT NULL DEFAULT '',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_verification_user_status` (`user_id`,`status`),
  KEY `idx_verification_type_status` (`verification_type_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_wallet_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '流水ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `wallet_id` bigint unsigned NOT NULL COMMENT '钱包ID',
  `transaction_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '钱包流水号',
  `business_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '业务类型：recharge、purchase、refund、reward、withdraw、admin_adjust',
  `business_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '关联业务ID或订单号',
  `change_type` tinyint unsigned NOT NULL COMMENT '变动方向：1增加，2减少，3冻结，4解冻',
  `amount` decimal(18,2) unsigned NOT NULL COMMENT '变动金额',
  `balance_before` decimal(18,2) unsigned NOT NULL COMMENT '变动前可用余额',
  `balance_after` decimal(18,2) unsigned NOT NULL COMMENT '变动后可用余额',
  `frozen_before` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '变动前冻结余额',
  `frozen_after` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '变动后冻结余额',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '流水说明',
  `operator_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system' COMMENT '操作来源：system、user、admin',
  `operator_id` bigint unsigned DEFAULT NULL COMMENT '操作人ID',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_wallet_transaction_no` (`transaction_no`) USING BTREE,
  KEY `idx_wallet_log_user_id` (`user_id`) USING BTREE,
  KEY `idx_wallet_log_wallet_id` (`wallet_id`) USING BTREE,
  KEY `idx_wallet_log_business` (`business_type`,`business_id`) USING BTREE,
  KEY `idx_wallet_log_created_at` (`created_at`) USING BTREE,
  CONSTRAINT `fk_wallet_log_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_wallet_log_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `mo_user_wallets` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户余额流水表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_wallets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '钱包ID',
  `user_id` bigint unsigned NOT NULL COMMENT '用户ID',
  `balance` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '可用余额',
  `frozen_balance` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '冻结余额',
  `total_recharged` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '累计充值',
  `total_consumed` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '累计消费',
  `total_refunded` decimal(18,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '累计退款',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '钱包状态：0冻结，1正常',
  `version` int unsigned NOT NULL DEFAULT '0' COMMENT '乐观锁版本号',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_wallet_user_id` (`user_id`) USING BTREE,
  KEY `idx_wallet_status` (`status`) USING BTREE,
  CONSTRAINT `fk_wallet_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='用户钱包表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_user_withdraw_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `channel` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'alipay',
  `account_name` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_no` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_channel` (`user_id`,`channel`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '用户名',
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '密码哈希，第三方登录用户可为空',
  `nickname` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '用户昵称',
  `pinyin` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `pinyin_abbr` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `avatar_file_id` bigint unsigned DEFAULT NULL,
  `profile_banner_file_id` bigint unsigned DEFAULT NULL,
  `email` varchar(191) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '邮箱',
  `mobile` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '手机号',
  `email_verified_at` datetime DEFAULT NULL COMMENT '邮箱验证时间',
  `mobile_verified_at` datetime DEFAULT NULL COMMENT '手机号验证时间',
  `gender` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '性别：0未知，1男，2女',
  `birthday` date DEFAULT NULL COMMENT '生日',
  `bio` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '个人简介',
  `status` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '状态：0禁用，1正常，2注销',
  `register_source` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web' COMMENT '注册来源：web、qq、wechat等',
  `register_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '注册IP',
  `last_login_ip` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '最后登录IP',
  `last_login_at` datetime DEFAULT NULL COMMENT '最后登录时间',
  `password_changed_at` datetime DEFAULT NULL COMMENT '密码最后修改时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted_at` datetime DEFAULT NULL COMMENT '软删除时间',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_username` (`username`) USING BTREE,
  UNIQUE KEY `uk_user_email` (`email`) USING BTREE,
  UNIQUE KEY `uk_user_mobile` (`mobile`) USING BTREE,
  KEY `idx_user_status` (`status`) USING BTREE,
  KEY `idx_user_register_source` (`register_source`) USING BTREE,
  KEY `idx_user_created_at` (`created_at`) USING BTREE,
  KEY `idx_user_deleted_at` (`deleted_at`) USING BTREE,
  KEY `idx_user_avatar_file_id` (`avatar_file_id`) USING BTREE,
  KEY `idx_user_profile_banner` (`profile_banner_file_id`),
  CONSTRAINT `fk_user_avatar_file` FOREIGN KEY (`avatar_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_user_profile_banner_file` FOREIGN KEY (`profile_banner_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC COMMENT='前台用户表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_verification_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `requirements` text,
  `icon_file_id` bigint unsigned DEFAULT NULL,
  `status` tinyint unsigned NOT NULL DEFAULT '1',
  `sort` int unsigned NOT NULL DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_verification_type_code` (`code`),
  KEY `idx_verification_type_status_sort` (`status`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `mo_withdrawal_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `wallet_id` bigint unsigned NOT NULL,
  `channel` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'alipay',
  `account_name` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_no` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `received_amount` decimal(10,2) NOT NULL,
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '0待审核 1已通过 2已拒绝 3已打款 4已取消',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_order_no` (`order_no`) USING BTREE,
  KEY `idx_user_status` (`user_id`,`status`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


SET FOREIGN_KEY_CHECKS = 1;

