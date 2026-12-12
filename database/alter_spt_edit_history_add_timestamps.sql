ALTER TABLE `spt_edit_history`
    ADD COLUMN IF NOT EXISTS `used_at` DATETIME NULL AFTER `created_at`,
    ADD COLUMN IF NOT EXISTS `updated_at` DATETIME NULL AFTER `used_at`;
