CREATE TABLE IF NOT EXISTS `mo_user_withdraw_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT, `user_id` bigint unsigned NOT NULL,
  `channel` varchar(20) NOT NULL DEFAULT 'alipay', `account_name` varchar(80) NOT NULL,
  `account_no` varchar(160) NOT NULL, `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uk_user_channel` (`user_id`,`channel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mo_withdrawal_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT, `order_no` varchar(64) NOT NULL,
  `user_id` bigint unsigned NOT NULL, `wallet_id` bigint unsigned NOT NULL,
  `channel` varchar(20) NOT NULL DEFAULT 'alipay', `account_name` varchar(80) NOT NULL,
  `account_no` varchar(160) NOT NULL, `amount` decimal(10,2) NOT NULL,
  `fee` decimal(10,2) NOT NULL DEFAULT 0, `received_amount` decimal(10,2) NOT NULL,
  `status` tinyint NOT NULL DEFAULT 0 COMMENT '0待审核 1已通过 2已拒绝 3已打款 4已取消',
  `remark` varchar(500) DEFAULT NULL, `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL, `paid_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL, `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uk_order_no` (`order_no`), KEY `idx_user_status` (`user_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
