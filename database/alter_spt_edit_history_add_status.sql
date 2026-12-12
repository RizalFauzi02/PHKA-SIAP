ALTER TABLE `spt_edit_history`
    ADD COLUMN `edit_status` ENUM('pending', 'completed') NOT NULL DEFAULT 'completed' AFTER `edited_by`;
