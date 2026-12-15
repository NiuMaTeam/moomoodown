-- 后台会话切换为统一用户身份；旧 admin_id 暂留用于历史日志和外键兼容。

INSERT INTO `mo_admin_capabilities` (`code`,`name`,`group`,`description`,`status`,`sort`) VALUES
('admin.access','访问后台','system','允许统一用户登录和访问管理后台',1,1)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`),`group`=VALUES(`group`),`description`=VALUES(`description`),`status`=VALUES(`status`),`sort`=VALUES(`sort`);

INSERT IGNORE INTO `mo_admin_role_capabilities` (`role_id`,`capability_id`)
SELECT r.id,c.id FROM `mo_admin_roles` r CROSS JOIN `mo_admin_capabilities` c
WHERE r.code IN ('administrator','editor','author') AND c.code='admin.access';

INSERT IGNORE INTO `mo_admin_role_capabilities` (`role_id`,`capability_id`)
SELECT r.id,c.id FROM `mo_admin_roles` r JOIN `mo_admin_capabilities` c
  ON (r.code='editor' AND c.code IN ('dashboard.view','resource.view','resource.create','resource.edit','resource.review','resource.chapter.manage','category.manage','file.manage','comment.manage','comment.settings','banner.manage','home.manage','navigation.manage','template.manage'))
  OR (r.code='author' AND c.code IN ('dashboard.view','resource.view','resource.create','file.manage'));

SET @has_user_id := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mo_admin_sessions' AND COLUMN_NAME='user_id'
);
SET @sql := IF(
  @has_user_id=0,
  'ALTER TABLE `mo_admin_sessions` ADD COLUMN `user_id` bigint unsigned NULL AFTER `admin_id`, ADD KEY `idx_admin_sessions_user_id` (`user_id`), ADD CONSTRAINT `fk_admin_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `mo_admin_sessions` s
JOIN `mo_admin_users` a ON a.id=s.admin_id
SET s.user_id=a.user_id
WHERE s.user_id IS NULL AND a.user_id IS NOT NULL;

-- 新增后台用户不再要求先创建一条 mo_admin_users 记录。
SET @admin_id_nullable := (
  SELECT IS_NULLABLE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mo_admin_sessions' AND COLUMN_NAME='admin_id'
  LIMIT 1
);
SET @sql := IF(
  @admin_id_nullable='NO',
  'ALTER TABLE `mo_admin_sessions` MODIFY COLUMN `admin_id` bigint unsigned NULL COMMENT ''旧管理员ID，仅用于兼容历史外键''',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
