-- 后台业务记录补充统一用户外键。旧管理员字段暂时保留，待全部写入链路验证后再删除。
SET @specs = 'mo_banners:created_by_user_id:created_by,mo_config:updated_by_user_id:updated_by,mo_config_logs:user_id:admin_id,mo_notices:created_by_user_id:created_by,mo_refund_records:processed_by_user_id:processed_by,mo_reports:processed_by_user_id:processed_by,mo_resource_versions:created_by_user_id:created_by,mo_template_versions:created_by_user_id:created_by,mo_template_versions:published_by_user_id:published_by,mo_user_feedback:processed_by_user_id:processed_by';

DROP PROCEDURE IF EXISTS migrate_legacy_business_users;
DELIMITER $$
CREATE PROCEDURE migrate_legacy_business_users()
BEGIN
  DECLARE done INT DEFAULT 0;
  DECLARE table_name_value VARCHAR(64);
  DECLARE new_column_value VARCHAR(64);
  DECLARE old_column_value VARCHAR(64);
  DECLARE spec VARCHAR(255);
  DECLARE remaining TEXT DEFAULT @specs;

  WHILE remaining <> '' DO
    SET spec = SUBSTRING_INDEX(remaining, ',', 1);
    SET remaining = IF(LOCATE(',', remaining) = 0, '', SUBSTRING(remaining, LOCATE(',', remaining) + 1));
    SET table_name_value = SUBSTRING_INDEX(spec, ':', 1);
    SET new_column_value = SUBSTRING_INDEX(SUBSTRING_INDEX(spec, ':', 2), ':', -1);
    SET old_column_value = SUBSTRING_INDEX(spec, ':', -1);

    IF EXISTS (SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=table_name_value)
       AND NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=table_name_value AND COLUMN_NAME=new_column_value) THEN
      SET @ddl = CONCAT('ALTER TABLE `', table_name_value, '` ADD COLUMN `', new_column_value, '` bigint unsigned NULL AFTER `', old_column_value, '`, ADD KEY `idx_', new_column_value, '` (`', new_column_value, '`)');
      PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;

    IF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=table_name_value AND COLUMN_NAME=new_column_value) THEN
      SET @dml = CONCAT('UPDATE `', table_name_value, '` t JOIN `mo_admin_users` a ON a.id=t.`', old_column_value, '` SET t.`', new_column_value, '`=a.user_id WHERE t.`', new_column_value, '` IS NULL AND a.user_id IS NOT NULL');
      PREPARE stmt FROM @dml; EXECUTE stmt; DEALLOCATE PREPARE stmt;
    END IF;
  END WHILE;

  -- 文件表原本已有 user_id，直接用旧管理员映射补齐即可。
  UPDATE `mo_files` f JOIN `mo_admin_users` a ON a.id=f.admin_id
     SET f.user_id=a.user_id WHERE f.user_id IS NULL AND a.user_id IS NOT NULL;
END$$
DELIMITER ;

CALL migrate_legacy_business_users();
DROP PROCEDURE migrate_legacy_business_users;
