ALTER TABLE `mo_navigation_items`
  ADD COLUMN `text_effect` varchar(20) NOT NULL DEFAULT 'default' AFTER `badge_text_color`,
  ADD COLUMN `text_color` varchar(20) NOT NULL DEFAULT '' AFTER `text_effect`,
  ADD COLUMN `text_gradient_color` varchar(20) NOT NULL DEFAULT '#8b5cf6' AFTER `text_color`,
  ADD COLUMN `badge_effect` varchar(20) NOT NULL DEFAULT 'solid' AFTER `text_gradient_color`,
  ADD COLUMN `badge_gradient_color` varchar(20) NOT NULL DEFAULT '#ff9f43' AFTER `badge_effect`;
