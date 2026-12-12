-- Migrasi backend form SPT terstruktur.
-- Jalankan satu kali pada database aplikasi.

ALTER TABLE `inp_spt`
    MODIFY COLUMN `jaminan` VARCHAR(100) NOT NULL,
    MODIFY COLUMN `file_name` VARCHAR(255) NULL,
    MODIFY COLUMN `file_path` VARCHAR(500) NULL,
    MODIFY COLUMN `file_extension` VARCHAR(10) NULL,
    MODIFY COLUMN `file_mime_type` VARCHAR(100) NULL,
    MODIFY COLUMN `file_size` BIGINT NULL,
    ADD COLUMN IF NOT EXISTS `no_rekam_medis` VARCHAR(8) NOT NULL AFTER `id_pasien`,
    ADD COLUMN IF NOT EXISTS `nama_karyawan` VARCHAR(150) NULL AFTER `no_rekam_medis`,
    ADD COLUMN IF NOT EXISTS `no_pegawai` VARCHAR(100) NULL AFTER `nama_karyawan`,
    ADD COLUMN IF NOT EXISTS `status_karyawan` ENUM('Karyawan', 'Istri', 'Suami', 'Anak') NULL AFTER `no_pegawai`,
    ADD COLUMN IF NOT EXISTS `diagnosa` TEXT NOT NULL AFTER `status_karyawan`,
    ADD COLUMN IF NOT EXISTS `nama_pembuat` VARCHAR(100) NULL AFTER `diagnosa`,
    ADD COLUMN IF NOT EXISTS `dpjp` VARCHAR(150) NOT NULL AFTER `diagnosa`,
    ADD COLUMN IF NOT EXISTS `status_spt` ENUM('Draft', 'Menunggu') NOT NULL DEFAULT 'Draft' AFTER `dpjp`,
    ADD COLUMN IF NOT EXISTS `status_biaya` ENUM('Belum Diisi', 'Selesai') NOT NULL DEFAULT 'Belum Diisi' AFTER `status_spt`,
    ADD COLUMN IF NOT EXISTS `perkiraan_biaya_total` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `status_biaya`,
    ADD COLUMN IF NOT EXISTS `biaya_diisi_by` INT NULL AFTER `perkiraan_biaya_total`,
    ADD COLUMN IF NOT EXISTS `biaya_diisi_at` DATETIME NULL AFTER `biaya_diisi_by`,
    ADD COLUMN IF NOT EXISTS `pdf_generated_at` DATETIME NULL AFTER `biaya_diisi_at`,
    ADD KEY IF NOT EXISTS `idx_inp_spt_status` (`status_spt`),
    ADD KEY IF NOT EXISTS `idx_inp_spt_status_biaya` (`status_biaya`);

CREATE TABLE IF NOT EXISTS `spt_detail` (
    `id_detail` INT NOT NULL AUTO_INCREMENT,
    `id_spt` INT NOT NULL,
    `pemeriksaan_tindakan` TEXT NOT NULL,
    `indikasi` TEXT NOT NULL,
    `perkiraan_biaya` DECIMAL(15,2) NULL,
    `urutan` INT NOT NULL DEFAULT 1,
    `biaya_diisi_by` INT NULL,
    `biaya_diisi_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_detail`),
    KEY `idx_spt_detail_spt` (`id_spt`),
    KEY `idx_spt_detail_urutan` (`id_spt`, `urutan`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_general_ci;
