-- 认证风控：异常事件日志 + 密码登录锁定
CREATE TABLE IF NOT EXISTS `mo_security_risk_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(50) NOT NULL COMMENT '事件类型',
  `email` varchar(191) NOT NULL DEFAULT '' COMMENT '关联邮箱',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IP',
  `user_agent` varchar(1000) NOT NULL DEFAULT '' COMMENT 'User-Agent',
  `reason` varchar(255) NOT NULL DEFAULT '' COMMENT '原因说明',
  `meta` json DEFAULT NULL COMMENT '附加信息',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_risk_event_type` (`event_type`),
  KEY `idx_risk_email` (`email`),
  KEY `idx_risk_ip` (`ip_address`),
  KEY `idx_risk_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='安全风控异常日志';

CREATE TABLE IF NOT EXISTS `mo_auth_login_locks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `lock_key` varchar(191) NOT NULL COMMENT '锁定键：账号归一化值',
  `fail_count` int unsigned NOT NULL DEFAULT 0 COMMENT '连续失败次数',
  `locked_until` datetime DEFAULT NULL COMMENT '冻结截止时间',
  `last_failed_at` datetime DEFAULT NULL COMMENT '最近失败时间',
  `last_ip` varchar(45) DEFAULT NULL,
  `last_user_agent` varchar(1000) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_auth_login_lock_key` (`lock_key`),
  KEY `idx_auth_login_locked_until` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='密码登录失败锁定';

-- 可选：DB 回退统计时加速按 IP 查发码（发码限流优先走 Redis）
-- 若已存在会报 1061 Duplicate key，可忽略，不必重复执行
-- ALTER TABLE `mo_email_verification_codes`
--   ADD INDEX `idx_email_code_request_ip_created` (`request_ip`, `created_at`);
