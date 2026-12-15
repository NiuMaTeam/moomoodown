-- WordPress 风格统一用户身份的第一阶段：角色与能力。
-- 仅新增结构，不移除旧 mo_admin_users，确保现有后台认证可继续运行。

CREATE TABLE IF NOT EXISTS `mo_admin_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(64) NOT NULL COMMENT '稳定角色代码',
  `name` varchar(100) NOT NULL COMMENT '角色名称',
  `description` varchar(500) NOT NULL DEFAULT '',
  `status` tinyint unsigned NOT NULL DEFAULT 1,
  `sort` int unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_role_code` (`code`),
  KEY `idx_admin_role_status_sort` (`status`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台角色';

CREATE TABLE IF NOT EXISTS `mo_admin_capabilities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(100) NOT NULL COMMENT '能力代码，如 resource.create',
  `name` varchar(100) NOT NULL COMMENT '能力名称',
  `group` varchar(64) NOT NULL DEFAULT '' COMMENT '所属模块',
  `description` varchar(500) NOT NULL DEFAULT '',
  `status` tinyint unsigned NOT NULL DEFAULT 1,
  `sort` int unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admin_capability_code` (`code`),
  KEY `idx_admin_capability_group_sort` (`group`,`sort`),
  KEY `idx_admin_capability_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台能力节点';

CREATE TABLE IF NOT EXISTS `mo_admin_role_capabilities` (
  `role_id` bigint unsigned NOT NULL,
  `capability_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`,`capability_id`),
  KEY `idx_arc_capability` (`capability_id`),
  CONSTRAINT `fk_arc_role` FOREIGN KEY (`role_id`) REFERENCES `mo_admin_roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_arc_capability` FOREIGN KEY (`capability_id`) REFERENCES `mo_admin_capabilities` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色能力关联';

CREATE TABLE IF NOT EXISTS `mo_admin_user_roles` (
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `idx_aur_role` (`role_id`),
  CONSTRAINT `fk_aur_user` FOREIGN KEY (`user_id`) REFERENCES `mo_users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_aur_role` FOREIGN KEY (`role_id`) REFERENCES `mo_admin_roles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='统一用户后台角色关联';

INSERT INTO `mo_admin_roles` (`code`,`name`,`description`,`status`,`sort`) VALUES
('administrator','超级管理员','拥有全部后台能力',1,10),
('editor','编辑','负责内容、分类、评论和页面运营',1,20),
('author','作者','发布和维护自己的内容',1,30)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`),`description`=VALUES(`description`),`status`=VALUES(`status`),`sort`=VALUES(`sort`);

INSERT INTO `mo_admin_capabilities` (`code`,`name`,`group`,`description`,`status`,`sort`) VALUES
('dashboard.view','查看工作台','dashboard','查看后台工作台与统计',1,10),
('resource.view','查看资源','resource','查看资源列表与详情',1,100),
('resource.create','发布资源','resource','创建和发布资源',1,110),
('resource.edit','编辑资源','resource','编辑已有资源',1,120),
('resource.delete','删除资源','resource','删除或回收资源',1,130),
('resource.review','审核资源','resource','通过、拒绝或下架资源',1,140),
('resource.chapter.manage','管理章节','resource','导入、定价和管理章节',1,150),
('category.manage','管理分类','content','管理分类和模板配置',1,200),
('file.manage','管理文件','content','上传、查看和删除文件',1,210),
('comment.manage','管理评论','content','审核、隐藏和删除评论',1,220),
('comment.settings','评论设置','content','修改评论开关和风控规则',1,230),
('banner.manage','管理 Banner','operation','管理轮播内容',1,300),
('home.manage','装修首页','operation','管理首页板块与首页设计',1,310),
('navigation.manage','管理导航','operation','管理前台导航菜单',1,320),
('template.manage','管理模板','operation','管理详情页模板装修',1,330),
('user.view','查看用户','user','查看会员列表与资料',1,400),
('user.manage','管理用户','user','修改状态、密码和用户资料',1,410),
('membership.manage','管理会员','user','管理 VIP、等级和签到规则',1,420),
('order.view','查看订单','commerce','查看订单和支付记录',1,500),
('order.refund','处理退款','commerce','关闭订单和发起退款',1,510),
('setting.site','站点设置','setting','修改站点基础配置',1,600),
('setting.payment','支付设置','setting','修改支付和提现配置',1,610),
('setting.system','系统配置','setting','管理底层配置项和账号绑定',1,620),
('role.manage','角色授权','setting','管理后台角色和能力分配',1,630)
ON DUPLICATE KEY UPDATE `name`=VALUES(`name`),`group`=VALUES(`group`),`description`=VALUES(`description`),`status`=VALUES(`status`),`sort`=VALUES(`sort`);

-- administrator 始终获得当前全部有效能力。
INSERT IGNORE INTO `mo_admin_role_capabilities` (`role_id`,`capability_id`)
SELECT r.id,c.id FROM `mo_admin_roles` r CROSS JOIN `mo_admin_capabilities` c
WHERE r.code='administrator' AND c.status=1;

-- 当前指定的统一管理员用户。权限来自角色，不在业务代码中写死 ID。
INSERT IGNORE INTO `mo_admin_user_roles` (`user_id`,`role_id`)
SELECT u.id,r.id FROM `mo_users` u JOIN `mo_admin_roles` r ON r.code='administrator'
WHERE u.id=1;

