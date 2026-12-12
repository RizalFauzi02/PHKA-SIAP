-- Menyimpan user yang melakukan aksi agar notifikasi tidak dikirim kembali ke pelaku.
ALTER TABLE `notifications`
    ADD COLUMN `actor_user_id` INT DEFAULT NULL AFTER `recipient_user_id`,
    ADD KEY `idx_notifications_actor` (`actor_user_id`);

-- Backfill notifikasi lama berdasarkan sumber aksi.
UPDATE `notifications` n
LEFT JOIN `inp_spt` spt
    ON spt.id_spt = n.reference_id_spt
LEFT JOIN `spt_catatan` catatan
    ON catatan.id_catatan = n.reference_id_catatan
SET n.actor_user_id = CASE
    WHEN n.type = 'spt_baru' THEN spt.created_by
    WHEN n.type = 'catatan_baru' THEN catatan.created_by
    WHEN n.type = 'spt_follow_up' THEN spt.follow_up_by
    WHEN n.type = 'spt_acc' THEN spt.acc_by
    ELSE NULL
END
WHERE n.actor_user_id IS NULL;
