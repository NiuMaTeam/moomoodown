-- 审计记录新增统一用户 ID，旧 admin_id 保留用于兼容历史数据。
SET @has_column=(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mo_admin_login_logs' AND COLUMN_NAME='user_id');
SET @sql=IF(@has_column=0,'ALTER TABLE `mo_admin_login_logs` ADD COLUMN `user_id` bigint unsigned NULL AFTER `admin_id`, ADD KEY `idx_admin_login_user` (`user_id`), ADD CONSTRAINT `fk_admin_login_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_column=(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mo_admin_operation_logs' AND COLUMN_NAME='user_id');
SET @sql=IF(@has_column=0,'ALTER TABLE `mo_admin_operation_logs` ADD COLUMN `user_id` bigint unsigned NULL AFTER `admin_id`, ADD KEY `idx_admin_operation_user` (`user_id`), ADD CONSTRAINT `fk_admin_operation_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_column=(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mo_resource_audit_logs' AND COLUMN_NAME='user_id');
SET @sql=IF(@has_column=0,'ALTER TABLE `mo_resource_audit_logs` ADD COLUMN `user_id` bigint unsigned NULL AFTER `admin_id`, ADD KEY `idx_resource_audit_user` (`user_id`), ADD CONSTRAINT `fk_resource_audit_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `mo_admin_login_logs` l JOIN `mo_admin_users` a ON a.id=l.admin_id SET l.user_id=a.user_id WHERE l.user_id IS NULL AND a.user_id IS NOT NULL;
UPDATE `mo_admin_operation_logs` l JOIN `mo_admin_users` a ON a.id=l.admin_id SET l.user_id=a.user_id WHERE l.user_id IS NULL AND a.user_id IS NOT NULL;
UPDATE `mo_resource_audit_logs` l JOIN `mo_admin_users` a ON a.id=l.admin_id SET l.user_id=a.user_id WHERE l.user_id IS NULL AND a.user_id IS NOT NULL;
