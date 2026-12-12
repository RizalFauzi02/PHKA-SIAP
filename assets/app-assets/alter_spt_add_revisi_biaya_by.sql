-- Menyimpan user yang melakukan revisi perkiraan biaya SPT.
ALTER TABLE `inp_spt`
    ADD COLUMN IF NOT EXISTS `revisi_biaya_by` INT NULL AFTER `nama_revisi_biaya`;
