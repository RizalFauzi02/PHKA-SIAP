CREATE TABLE IF NOT EXISTS `spt_edit_history` (
    `id_edit_history` INT NOT NULL AUTO_INCREMENT,
    `old_spt_id` INT NOT NULL,
    `new_spt_id` INT NOT NULL,
    `edited_by` INT NOT NULL,
    `edit_status` ENUM('pending', 'completed') NOT NULL DEFAULT 'completed',
    `edit_type` ENUM('dokumen', 'biaya') NOT NULL DEFAULT 'dokumen',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `used_at` DATETIME DEFAULT NULL,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_edit_history`),
    KEY `idx_spt_edit_history_old` (`old_spt_id`),
    KEY `idx_spt_edit_history_new` (`new_spt_id`),
    KEY `idx_spt_edit_history_editor` (`edited_by`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
