-- Tabel utama SPT
CREATE TABLE `inp_spt` (
    `id_spt` INT NOT NULL AUTO_INCREMENT,
    `id_pasien` INT NOT NULL,
    `NA` ENUM('N', 'Y') NOT NULL DEFAULT 'N',

    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `file_extension` VARCHAR(10) NOT NULL,
    `file_mime_type` VARCHAR(100) DEFAULT NULL,
    `file_size` BIGINT DEFAULT NULL,

    `status_follow_up` TINYINT(1) NOT NULL DEFAULT 0,
    `follow_up_at` DATETIME DEFAULT NULL,
    `follow_up_by` INT DEFAULT NULL,

    `status_acc` TINYINT(1) NOT NULL DEFAULT 0,
    `acc_at` DATETIME DEFAULT NULL,
    `acc_by` INT DEFAULT NULL,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_by` INT DEFAULT NULL,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id_spt`),
    KEY `idx_inp_spt_pasien` (`id_pasien`),
    KEY `idx_inp_spt_follow_up` (`status_follow_up`),
    KEY `idx_inp_spt_acc` (`status_acc`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;

-- Tabel catatan SPT
CREATE TABLE `spt_catatan` (
    `id_catatan` INT NOT NULL AUTO_INCREMENT,
    `id_spt` INT NOT NULL,
    `NA` ENUM('N', 'Y') NOT NULL DEFAULT 'N',
    `catatan` TEXT NOT NULL,

    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_by` INT DEFAULT NULL,
    `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id_catatan`),
    KEY `idx_spt_catatan_spt` (`id_spt`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
