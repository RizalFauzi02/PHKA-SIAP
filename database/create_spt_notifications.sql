CREATE TABLE IF NOT EXISTS `spt_notifications` (
    `id_notifikasi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `recipient_user_id` INT NOT NULL,
    `actor_user_id` INT DEFAULT NULL,
    `id_spt` INT NOT NULL,
    `event_key` VARCHAR(191) NOT NULL,
    `event_type` VARCHAR(50) NOT NULL,
    `title` VARCHAR(150) NOT NULL,
    `message` VARCHAR(255) NOT NULL,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id_notifikasi`),
    UNIQUE KEY `uq_spt_notification_recipient_event` (`recipient_user_id`, `event_key`),
    KEY `idx_spt_notification_recipient_read` (`recipient_user_id`, `read_at`, `created_at`),
    KEY `idx_spt_notification_actor` (`actor_user_id`),
    KEY `idx_spt_notification_spt` (`id_spt`),
    KEY `idx_spt_notification_created` (`created_at`)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_general_ci;

-- Jalankan terjadwal untuk menghapus notifikasi yang sudah dibaca lebih dari 7 hari.
-- DELETE FROM `spt_notifications`
-- WHERE `read_at` IS NOT NULL
--   AND `read_at` < DATE_SUB(NOW(), INTERVAL 7 DAY);
