-- Menambahkan status dan metadata pembatalan SPT.
-- Jalankan satu kali pada database aplikasi.

ALTER TABLE `inp_spt`
    MODIFY COLUMN `status_spt`
        ENUM('Draft', 'Menunggu', 'Dibatalkan')
        NOT NULL DEFAULT 'Draft',
    ADD COLUMN IF NOT EXISTS `alasan_pembatalan`
        TEXT NULL
        AFTER `status_spt`,
    ADD COLUMN IF NOT EXISTS `dibatalkan_at`
        DATETIME NULL
        AFTER `alasan_pembatalan`,
    ADD COLUMN IF NOT EXISTS `dibatalkan_by`
        INT NULL
        AFTER `dibatalkan_at`;
