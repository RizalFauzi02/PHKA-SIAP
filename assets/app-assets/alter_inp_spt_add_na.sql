-- Migrasi soft delete untuk tabel SPT yang sudah dibuat sebelumnya.
-- Nilai N berarti aktif/tampil, sedangkan Y berarti nonaktif/tidak tampil.

ALTER TABLE `inp_spt`
    ADD COLUMN `NA` ENUM('N', 'Y') NOT NULL DEFAULT 'N' AFTER `id_pasien`;

ALTER TABLE `spt_catatan`
    ADD COLUMN `NA` ENUM('N', 'Y') NOT NULL DEFAULT 'N' AFTER `id_spt`;
