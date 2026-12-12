-- Tabel notifikasi per pengguna.
CREATE TABLE IF NOT EXISTS `notifications` (
    `id_notifikasi` BIGINT NOT NULL AUTO_INCREMENT,
    `recipient_user_id` INT NOT NULL,
    `actor_user_id` INT DEFAULT NULL,
    `role_target` TINYINT NOT NULL,
    `type` VARCHAR(50) NOT NULL,
    `event_key` VARCHAR(191) NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `reference_id_spt` INT DEFAULT NULL,
    `reference_id_catatan` INT DEFAULT NULL,
    `source_created_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `read_at` DATETIME DEFAULT NULL,
    `dismissed_at` DATETIME DEFAULT NULL,
    PRIMARY KEY (`id_notifikasi`),
    UNIQUE KEY `uq_notifications_recipient_event` (`recipient_user_id`, `event_key`),
    KEY `idx_notifications_recipient_read` (`recipient_user_id`, `read_at`, `dismissed_at`),
    KEY `idx_notifications_actor` (`actor_user_id`),
    KEY `idx_notifications_created` (`created_at`),
    KEY `idx_notifications_spt` (`reference_id_spt`),
    KEY `idx_notifications_catatan` (`reference_id_catatan`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
