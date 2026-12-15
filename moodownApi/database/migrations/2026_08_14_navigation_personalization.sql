ALTER TABLE `mo_navigation_items`
  ADD COLUMN `icon_color` varchar(20) NOT NULL DEFAULT '' AFTER `icon_name`,
  ADD COLUMN `badge_text` varchar(12) NOT NULL DEFAULT '' AFTER `icon_color`,
  ADD COLUMN `badge_color` varchar(20) NOT NULL DEFAULT '#ff5b70' AFTER `badge_text`,
  ADD COLUMN `badge_text_color` varchar(20) NOT NULL DEFAULT '#ffffff' AFTER `badge_color`;
