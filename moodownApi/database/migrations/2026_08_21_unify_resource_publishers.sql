-- 后台发布资源归属统一用户；admin_id 暂留为历史审计字段。
UPDATE `mo_resources` r
JOIN `mo_admin_users` a ON a.id=r.admin_id
SET r.user_id=a.user_id
WHERE r.user_id IS NULL AND a.user_id IS NOT NULL;

