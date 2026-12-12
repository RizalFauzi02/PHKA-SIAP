ALTER TABLE `spt_edit_history`
    ADD COLUMN IF NOT EXISTS `edit_type` ENUM('dokumen', 'biaya') NOT NULL DEFAULT 'dokumen' AFTER `edit_status`;
