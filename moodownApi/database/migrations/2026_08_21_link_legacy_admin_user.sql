-- 统一身份过渡字段：旧管理员只负责兼容历史外键，公开身份与权限归 mo_users。
SET @has_user_id = (
  SELECT COUNT(1) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'mo_admin_users' AND column_name = 'user_id'
);
SET @sql = IF(
  @has_user_id = 0,
  'ALTER TABLE `mo_admin_users` ADD COLUMN `user_id` bigint unsigned DEFAULT NULL COMMENT ''关联统一用户ID'' AFTER `id`, ADD UNIQUE KEY `uk_admin_user_id` (`user_id`), ADD CONSTRAINT `fk_admin_public_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `mo_admin_users` SET `user_id`=1 WHERE `id`=1 AND `user_id` IS NULL;

