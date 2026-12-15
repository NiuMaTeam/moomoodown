SET @has_column=(SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mo_users' AND COLUMN_NAME='profile_banner_file_id');
SET @sql=IF(@has_column=0,'ALTER TABLE `mo_users` ADD COLUMN `profile_banner_file_id` bigint unsigned NULL AFTER `avatar_file_id`, ADD KEY `idx_user_profile_banner` (`profile_banner_file_id`), ADD CONSTRAINT `fk_user_profile_banner_file` FOREIGN KEY (`profile_banner_file_id`) REFERENCES `mo_files` (`id`) ON DELETE SET NULL ON UPDATE CASCADE','SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
