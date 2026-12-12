-- Migrasi tabel dokumen SPT untuk database yang sudah berjalan
CREATE TABLE IF NOT EXISTS `spt_dokumen` (
    `id_dokumen` INT NOT NULL AUTO_INCREMENT,
    `id_spt` INT NOT NULL,
    `NA` ENUM('N', 'Y') NOT NULL DEFAULT 'N',
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_extension` VARCHAR(10) NOT NULL,
    `file_mime_type` VARCHAR(100) DEFAULT NULL,
    `file_size` BIGINT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_by` INT DEFAULT NULL,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_dokumen`),
    KEY `idx_spt_dokumen_spt` (`id_spt`),
    KEY `idx_spt_dokumen_na` (`NA`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
