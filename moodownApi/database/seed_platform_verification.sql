INSERT INTO `mo_verification_types` (`name`,`code`,`description`,`requirements`,`status`,`sort`,`created_at`,`updated_at`)
SELECT '平台认证','platform','平台官方认证账号','平台认证由站点管理员授予。',1,0,NOW(),NOW()
WHERE NOT EXISTS (SELECT 1 FROM `mo_verification_types` WHERE `code`='platform');

INSERT INTO `mo_user_verification_applications` (`user_id`,`verification_type_id`,`real_name`,`contact`,`statement`,`status`,`review_note`,`reviewed_at`,`created_at`,`updated_at`)
SELECT 1,t.id,'Moodown','','平台初始认证账号','approved','系统迁移：平台认证',NOW(),NOW(),NOW()
FROM `mo_verification_types` t
WHERE t.code='platform' AND EXISTS (SELECT 1 FROM `mo_users` WHERE id=1)
AND NOT EXISTS (SELECT 1 FROM `mo_user_verification_applications` WHERE user_id=1 AND status IN ('pending','approved'));
