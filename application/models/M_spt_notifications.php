<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class M_spt_notifications extends CI_Model
{
    public function notifySptOwner($idSpt, $actorUserId, $eventType, $title, $message, $eventKey)
    {
        try {
            $now = date('Y-m-d H:i:s');
            $owner = $this->db
                ->select('inp_spt.created_by')
                ->from('inp_spt')
                ->join('tbl_user', 'tbl_user.id_user = inp_spt.created_by', 'inner')
                ->where('inp_spt.id_spt', (int) $idSpt)
                ->where('tbl_user.is_active', 1)
                ->get()
                ->row_array();

            if (!$owner || (int) ($owner['created_by'] ?? 0) < 1) {
                return false;
            }

            $this->db->query(
                'INSERT INTO `spt_notifications`
                    (`recipient_user_id`, `actor_user_id`, `id_spt`, `event_key`, `event_type`, `title`, `message`, `created_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE `id_notifikasi` = `id_notifikasi`',
                [
                    (int) $owner['created_by'],
                    (int) $actorUserId,
                    (int) $idSpt,
                    (string) $eventKey,
                    (string) $eventType,
                    (string) $title,
                    trim((string) $message),
                    $now
                ]
            );

            return true;
        } catch (Throwable $e) {
            log_message('error', 'SPT owner notification failed: ' . $e->getMessage());
            return false;
        }
    }

    public function notifySptViewAccess($idSpt, $actorUserId, $recipientUserId, $eventKey)
    {
        try {
            $context = $this->db
                ->select('m_pasien.nama_pasien')
                ->from('inp_spt')
                ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
                ->where('inp_spt.id_spt', (int) $idSpt)
                ->get()
                ->row_array();

            if (!$context || (int) $recipientUserId < 1) {
                return false;
            }

            $patientName = trim((string) ($context['nama_pasien'] ?? '')) ?: 'tidak diketahui';
            $this->db->query(
                'INSERT INTO `spt_notifications`
                    (`recipient_user_id`, `actor_user_id`, `id_spt`, `event_key`, `event_type`, `title`, `message`, `created_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE `id_notifikasi` = `id_notifikasi`',
                [
                    (int) $recipientUserId,
                    (int) $actorUserId,
                    (int) $idSpt,
                    (string) $eventKey,
                    'spt_view_access',
                    'Akses Lihat SPT',
                    'Akses Lihat SPT diberikan oleh admin pada pasien: ' . $patientName . '.',
                    date('Y-m-d H:i:s')
                ]
            );

            return true;
        } catch (Throwable $e) {
            log_message('error', 'SPT view access notification failed: ' . $e->getMessage());
            return false;
        }
    }

    public function notifySptChange($idSpt, $actorUserId, $eventType, $title, $message, $eventKey)
    {
        try {
            $now = date('Y-m-d H:i:s');
            $context = $this->db
                ->select('inp_spt.created_by, m_pasien.nama_pasien, actor.username AS actor_username')
                ->from('inp_spt')
                ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
                ->join('tbl_user AS actor', 'actor.id_user = ' . (int) $actorUserId, 'left', false)
                ->where('inp_spt.id_spt', (int) $idSpt)
                ->get()
                ->row_array();

            if (!$context) {
                return false;
            }

            $recipients = $this->db
                ->select('id_user')
                ->from('tbl_user')
                ->where('is_active', 1)
                ->group_start()
                    ->where_in('is_role', [1, 2, 5])
                    ->or_where('id_user', (int) $context['created_by'])
                ->group_end()
                ->where('id_user !=', (int) $actorUserId)
                ->get()
                ->result_array();

            if (empty($recipients)) {
                return true;
            }

            if ($eventType === 'catatan_baru') {
                $patientName = trim((string) ($context['nama_pasien'] ?? ''));
                $patientName = $patientName !== '' ? $patientName : 'tidak diketahui';
                $message = 'Catatan baru ditambahkan pada SPT dengan Nama Pasien: ' . $patientName . '.';
            } elseif ($eventType === 'spt_follow_up' || $eventType === 'spt_acc') {
                $patientName = trim((string) ($context['nama_pasien'] ?? ''));
                $patientName = $patientName !== '' ? $patientName : 'tidak diketahui';
                $message = $eventType === 'spt_follow_up'
                    ? 'Status follow-up SPT diperbarui pada: ' . $patientName . '.'
                    : 'Status ACC SPT diperbarui pada: ' . $patientName . '.';
            } elseif ($eventType === 'spt_edit_access') {
                $patientName = trim((string) ($context['nama_pasien'] ?? ''));
                $patientName = $patientName !== '' ? $patientName : 'tidak diketahui';
                $message = 'Admin memberikan akses edit dokumen SPT pada: ' . $patientName . '.';
            } elseif ($eventType === 'spt_patient_revision_access') {
                $patientName = trim((string) ($context['nama_pasien'] ?? ''));
                $patientName = $patientName !== '' ? $patientName : 'tidak diketahui';
                $message = 'Admin memberikan akses revisi data pasien: ' . $patientName . ' kepada Perawat.';
            } elseif ($eventType === 'spt_patient_revision_completed') {
                $patientName = trim((string) ($context['nama_pasien'] ?? ''));
                $patientName = $patientName !== '' ? $patientName : 'tidak diketahui';
                $message = 'Revisi data pasien: ' . $patientName . ' telah disimpan oleh Perawat.';
            } elseif ($eventType === 'spt_dokumen_diubah') {
                $patientName = trim((string) ($context['nama_pasien'] ?? ''));
                $patientName = $patientName !== '' ? $patientName : 'tidak diketahui';
                $message = 'Dokumen SPT sudah diperbarui pada pasien: ' . $patientName;
            } else {
                $message = trim((string) $message);
            }

            if ($message === '') {
                $patientName = trim((string) ($context['nama_pasien'] ?? ''));
                $message = 'Ada perubahan pada SPT' . ($patientName !== '' ? ' pasien ' . $patientName : '') . '.';
            }

            foreach ($recipients as $recipient) {
                $this->db->query(
                    'INSERT INTO `spt_notifications`
                        (`recipient_user_id`, `actor_user_id`, `id_spt`, `event_key`, `event_type`, `title`, `message`, `created_at`)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE `id_notifikasi` = `id_notifikasi`',
                    [
                        (int) $recipient['id_user'],
                        (int) $actorUserId,
                        (int) $idSpt,
                        (string) $eventKey,
                        (string) $eventType,
                        (string) $title,
                        $message,
                        $now
                    ]
                );
            }

            return true;
        } catch (Throwable $e) {
            log_message('error', 'SPT notification failed: ' . $e->getMessage());
            return false;
        }
    }

    public function getUnread($userId, $limit = 50)
    {
        try {
            return $this->db
                ->select('spt_notifications.*, inp_spt.nama_pembuat AS notification_nama_perawat, m_pasien.nama_pasien AS notification_patient_name, actor.username AS notification_actor_name')
                ->from('spt_notifications')
                ->join('inp_spt', 'inp_spt.id_spt = spt_notifications.id_spt', 'left')
                ->join('m_pasien', 'm_pasien.id_pasien = inp_spt.id_pasien', 'left')
                ->join('tbl_user AS actor', 'actor.id_user = spt_notifications.actor_user_id', 'left')
                ->where('recipient_user_id', (int) $userId)
                ->where('read_at IS NULL', null, false)
                ->order_by('created_at', 'DESC')
                ->limit((int) $limit)
                ->get()
                ->result_array();
        } catch (Throwable $e) {
            log_message('error', 'Unread SPT notifications failed: ' . $e->getMessage());
            return [];
        }
    }

    public function markRead($notificationId, $userId)
    {
        try {
            return $this->db
                ->where('id_notifikasi', (int) $notificationId)
                ->where('recipient_user_id', (int) $userId)
                ->where('read_at IS NULL', null, false)
                ->update('spt_notifications', ['read_at' => date('Y-m-d H:i:s')]);
        } catch (Throwable $e) {
            log_message('error', 'Mark SPT notification read failed: ' . $e->getMessage());
            return false;
        }
    }
}
