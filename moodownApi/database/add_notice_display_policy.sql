ALTER TABLE `mo_notices`
  ADD COLUMN `is_forced` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否强制公告' AFTER `sort`,
  ADD COLUMN `allow_snooze` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否允许一段时间内不再提示' AFTER `is_forced`,
  ADD COLUMN `snooze_days` int unsigned NOT NULL DEFAULT 7 COMMENT '不再提示天数' AFTER `allow_snooze`;
