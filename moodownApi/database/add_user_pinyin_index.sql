-- 用户昵称拼音索引：支持 @提及 用拼音 / 首字母搜索中文昵称
-- 默笙 -> pinyin=mosheng, pinyin_abbr=ms
ALTER TABLE `mo_users`
    ADD COLUMN `pinyin` VARCHAR(191) NOT NULL DEFAULT '' COMMENT '昵称全拼（去声调小写）' AFTER `nickname`,
    ADD COLUMN `pinyin_abbr` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '昵称拼音首字母' AFTER `pinyin`;
