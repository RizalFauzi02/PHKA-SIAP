-- Memastikan nama pembuat SPT tersedia.
-- Nilai diisi manual melalui form Tambah SPT.
ALTER TABLE `inp_spt`
    ADD COLUMN IF NOT EXISTS `nama_pembuat` VARCHAR(100) NULL AFTER `diagnosa`;
