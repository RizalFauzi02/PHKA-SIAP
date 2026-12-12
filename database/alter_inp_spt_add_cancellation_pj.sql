-- Menyimpan nama PJ pada proses pembatalan SPT.
-- Jalankan satu kali pada database aplikasi.

ALTER TABLE `inp_spt`
    ADD COLUMN IF NOT EXISTS `nama_pj_pembatalan`
        VARCHAR(150) NULL
        AFTER `alasan_pembatalan`;
