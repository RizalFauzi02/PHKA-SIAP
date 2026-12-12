-- Menambahkan nama/judul catatan pada tabel SPT
ALTER TABLE `spt_catatan`
    ADD COLUMN `nama_catatan` VARCHAR(150) NULL AFTER `id_spt`;
