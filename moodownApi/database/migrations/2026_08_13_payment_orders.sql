CREATE TABLE IF NOT EXISTS `mo_payment_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_no` varchar(64) NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `business_type` varchar(30) NOT NULL COMMENT 'membership,recharge',
  `business_id` bigint unsigned DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'CNY',
  `channel` varchar(30) NOT NULL DEFAULT 'alipay',
  `status` tinyint NOT NULL DEFAULT 0 COMMENT '0待支付 1已支付 2关闭 3退款',
  `gateway_transaction_id` varchar(128) DEFAULT NULL,
  `callback_data` json DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `expired_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uk_order_no` (`order_no`), KEY `idx_user_status` (`user_id`,`status`), KEY `idx_business` (`business_type`,`business_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
