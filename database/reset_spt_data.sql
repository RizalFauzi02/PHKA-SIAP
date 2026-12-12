-- Reset seluruh data SPT tanpa menghapus struktur tabel atau data master.
-- File fisik yang tercatat pada inp_spt/spt_dokumen dihapus oleh proses aplikasi
-- setelah verifikasi path folder upload.

START TRANSACTION;

DELETE FROM `spt_notifications`;
DELETE FROM `spt_view_access`;
DELETE FROM `spt_edit_access`;
DELETE FROM `spt_edit_history`;
DELETE FROM `spt_catatan`;
DELETE FROM `spt_detail`;
DELETE FROM `spt_dokumen`;
DELETE FROM `inp_spt`;

COMMIT;
