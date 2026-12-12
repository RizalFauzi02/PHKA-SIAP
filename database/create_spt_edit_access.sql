CREATE TABLE IF NOT EXISTS `spt_edit_access` (
    `id_akses_edit` INT NOT NULL AUTO_INCREMENT,
    `id_spt` INT NOT NULL,
    `user_id` INT NOT NULL,
    `granted_by` INT NOT NULL,
    `status` ENUM('active', 'used', 'revoked') NOT NULL DEFAULT 'active',
    `granted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `used_at` DATETIME DEFAULT NULL,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_akses_edit`),
    KEY `idx_spt_edit_access_spt` (`id_spt`),
    KEY `idx_spt_edit_access_user_status` (`user_id`, `status`),
    KEY `idx_spt_edit_access_granted_by` (`granted_by`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
