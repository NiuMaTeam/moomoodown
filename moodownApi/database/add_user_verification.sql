CREATE TABLE `mo_verification_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `code` varchar(50) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `requirements` text NULL,
  `icon_file_id` bigint unsigned NULL,
  `status` tinyint unsigned NOT NULL DEFAULT 1,
  `sort` int unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NULL,
  `updated_at` datetime NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uk_verification_type_code` (`code`), KEY `idx_verification_type_status_sort` (`status`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `mo_user_verification_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `verification_type_id` bigint unsigned NOT NULL,
  `real_name` varchar(80) NOT NULL DEFAULT '',
  `contact` varchar(120) NOT NULL DEFAULT '',
  `statement` text NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `review_note` varchar(500) NOT NULL DEFAULT '',
  `reviewed_by` bigint unsigned NULL,
  `reviewed_at` datetime NULL,
  `created_at` datetime NULL,
  `updated_at` datetime NULL,
  PRIMARY KEY (`id`), KEY `idx_verification_user_status` (`user_id`,`status`), KEY `idx_verification_type_status` (`verification_type_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `mo_verification_types` (`name`,`code`,`description`,`requirements`,`status`,`sort`,`created_at`,`updated_at`) VALUES
('作者认证','author','适用于持续发布原创文章、小说或教程的创作者','请填写真实姓名、常用联系方式和创作领域说明。',1,10,NOW(),NOW()),
('机构认证','organization','适用于工作室、企业及内容机构','请填写机构名称、联系方式及认证说明。',1,20,NOW(),NOW());
