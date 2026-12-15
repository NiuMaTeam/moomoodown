<?php

/**
 * 执行认证风控表结构 + 配置种子
 * php database/seeders/seed_auth_risk.php
 */

require dirname(__DIR__, 2) . '/vendor/autoload.php';

ini_set('display_errors', 'on');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

use database\seeders\SecurityConfigSeeder;
use support\Db;

Dotenv\Dotenv::createMutable(dirname(__DIR__, 2))->load();
support\App::loadAllConfig(['route']);

$statements = [
    <<<'SQL'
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='安全风控异常日志'
SQL,
    <<<'SQL'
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='密码登录失败锁定'
SQL,
    <<<'SQL'
ALTER TABLE `mo_email_verification_codes`
  ADD INDEX `idx_email_code_request_ip_created` (`request_ip`, `created_at`)
SQL,
];

foreach ($statements as $statement) {
    try {
        Db::connection()->statement($statement);
        echo 'OK: ' . substr(preg_replace('/\s+/', ' ', $statement), 0, 72) . "...\n";
    } catch (Throwable $e) {
        $msg = $e->getMessage();
        if (str_contains($msg, 'Duplicate key name') || str_contains($msg, 'already exists')) {
            echo "SKIP: {$msg}\n";
            continue;
        }
        throw $e;
    }
}

(new SecurityConfigSeeder())->run();
echo "Security config seeded.\n";
