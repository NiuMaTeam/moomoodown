CREATE TABLE IF NOT EXISTS `mo_friend_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT '站点名称',
  `url` varchar(500) NOT NULL COMMENT '站点地址',
  `description` varchar(255) NOT NULL DEFAULT '' COMMENT '站点说明',
  `logo_file_id` bigint unsigned DEFAULT NULL COMMENT 'Logo文件ID',
  `target` varchar(10) NOT NULL DEFAULT '_blank' COMMENT '打开方式',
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
