CREATE TABLE IF NOT EXISTS `announcement` (
    `id_announcement` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `sender` VARCHAR(150) DEFAULT NULL,
    `message` TEXT NOT NULL,
    `starts_at` DATETIME NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_announcement`),
    KEY `idx_announcement_active_window` (`is_active`, `starts_at`, `expires_at`),
    KEY `idx_announcement_created_by` (`created_by`),
    CONSTRAINT `fk_announcement_created_by` FOREIGN KEY (`created_by`) REFERENCES `tbl_user` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
