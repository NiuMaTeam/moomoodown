CREATE TABLE IF NOT EXISTS `mo_config_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '配置分组ID',
  `code` varchar(50) NOT NULL COMMENT '分组编码',
  `name` varchar(100) NOT NULL COMMENT '分组名称',
  `icon` varchar(100) NOT NULL DEFAULT 'mdi-cog-outline' COMMENT '后台图标',
  `description` varchar(500) NOT NULL DEFAULT '' COMMENT '分组说明',
  `status` tinyint unsigned NOT NULL DEFAULT 1 COMMENT '状态：0禁用，1启用',
  `sort` int unsigned NOT NULL DEFAULT 0 COMMENT '排序值',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_config_group_code` (`code`),
  KEY `idx_config_group_status_sort` (`status`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统配置分组';

INSERT IGNORE INTO `mo_config_groups` (`code`,`name`,`icon`,`description`,`status`,`sort`)
SELECT `group`,
  CASE `group` WHEN 'site' THEN '站点设置' WHEN 'mail' THEN '邮件服务' WHEN 'security' THEN '安全策略' WHEN 'upload' THEN '上传存储' WHEN 'payment' THEN '支付配置' WHEN 'resource' THEN '资源设置' WHEN 'user' THEN '用户设置' WHEN 'theme' THEN '主题外观' ELSE `group` END,
  CASE `group` WHEN 'mail' THEN 'mdi-email-outline' WHEN 'security' THEN 'mdi-shield-lock-outline' WHEN 'upload' THEN 'mdi-cloud-upload-outline' WHEN 'payment' THEN 'mdi-credit-card-outline' ELSE 'mdi-cog-outline' END,
  '', 1, MIN(`sort`)
FROM `mo_config` GROUP BY `group`;
