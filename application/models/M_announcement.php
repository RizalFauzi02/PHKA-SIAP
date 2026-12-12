<?php

if (!defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class M_announcement extends CI_Model
{
    private $table = 'announcement';

    public function getAll()
    {
        $announcements = $this->db
            ->select('announcement.*, COALESCE(NULLIF(announcement.sender, ""), tbl_user.username) AS sender_display, tbl_user.username AS creator_username, GROUP_CONCAT(DISTINCT announcement_roles.role_id ORDER BY announcement_roles.role_id SEPARATOR ",") AS target_roles', false)
            ->from($this->table)
            ->join('tbl_user', 'tbl_user.id_user = announcement.created_by', 'left')
            ->join('announcement_roles', 'announcement_roles.id_announcement = announcement.id_announcement', 'left')
            ->group_by('announcement.id_announcement')
            ->order_by('announcement.created_at', 'DESC')
            ->get()
            ->result_array();

        return $this->sanitiseMessages($announcements);
    }

    public function getActiveForRole($role)
    {
        $timezone = new DateTimeZone('Asia/Jakarta');
        $nowDate = new DateTimeImmutable('now', $timezone);
        $now = $nowDate->format('Y-m-d H:i:s');

        $announcements = $this->db
            ->select('announcement.*, COALESCE(NULLIF(announcement.sender, ""), tbl_user.username) AS sender_display, tbl_user.username AS creator_username', false)
            ->join('tbl_user', 'tbl_user.id_user = announcement.created_by', 'left')
            ->join('announcement_roles', 'announcement_roles.id_announcement = announcement.id_announcement', 'inner')
            ->where('announcement_roles.role_id', (int) $role)
            ->where('announcement.is_active', 1)
            ->where('announcement.starts_at <=', $now)
            ->where('announcement.expires_at >=', $now)
            ->order_by('announcement.created_at', 'DESC')
            ->get($this->table)
            ->result_array();

        $announcements = $this->sanitiseMessages($announcements);
        foreach ($announcements as &$announcement) {
            $expiresAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($announcement['expires_at'] ?? ''), $timezone);
            $createdAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($announcement['created_at'] ?? ''), $timezone);
            $announcement['server_now_timestamp'] = $nowDate->getTimestamp();
            $announcement['expires_at_timestamp'] = $expiresAt ? $expiresAt->getTimestamp() : 0;
            $announcement['created_at_display'] = $createdAt ? $createdAt->format('d/m/Y, H.i') : 'Waktu tidak diketahui';
        }
        unset($announcement);

        return $announcements;
    }

    public function insertAnnouncement(array $data, array $roles)
    {
        $data['message'] = $this->sanitiseMessage($data['message'] ?? '');
        $this->db->trans_start();
        $this->db->insert($this->table, $data);
        $announcementId = (int) $this->db->insert_id();
        $this->insertAnnouncementRoles($announcementId, $roles);
        $this->db->trans_complete();

        return $this->db->trans_status() ? $announcementId : false;
    }

    public function updateAnnouncement($id, array $data, $roles = null)
    {
        if (array_key_exists('message', $data)) {
            $data['message'] = $this->sanitiseMessage($data['message']);
        }
        $this->db->trans_start();
        $this->db
            ->where('id_announcement', (int) $id)
            ->update($this->table, $data);

        if ($roles !== null) {
            $this->db->where('id_announcement', (int) $id)->delete('announcement_roles');
            $this->insertAnnouncementRoles($id, $roles);
        }

        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    public function deleteAnnouncement($id)
    {
        return $this->db
            ->where('id_announcement', (int) $id)
            ->delete($this->table);
    }

    private function insertAnnouncementRoles($announcementId, array $roles)
    {
        foreach ($roles as $role) {
            $this->db->insert('announcement_roles', [
                'id_announcement' => (int) $announcementId,
                'role_id' => (int) $role
            ]);
        }
    }

    public function sanitiseMessage($message)
    {
        $allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'a'];
        $message = strip_tags((string) $message, '<p><br><strong><b><em><i><u><s><ul><ol><li><a>');

        return preg_replace_callback('/<\s*(\/?)\s*([a-z0-9]+)([^>]*)>/i', function ($match) use ($allowedTags) {
            $tag = strtolower($match[2]);
            if (!in_array($tag, $allowedTags, true)) {
                return '';
            }

            if ($match[1] === '/') {
                return '</' . $tag . '>';
            }

            if ($tag !== 'a') {
                return '<' . $tag . '>';
            }

            $href = '';
            if (preg_match('/href\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $match[3], $hrefMatch)) {
                $href = $hrefMatch[1] !== '' ? $hrefMatch[1] : ($hrefMatch[2] !== '' ? $hrefMatch[2] : $hrefMatch[3]);
            }

            if (!preg_match('/^https?:\/\//i', html_entity_decode($href, ENT_QUOTES, 'UTF-8'))) {
                return '<a>';
            }

            $safeHref = htmlspecialchars(html_entity_decode($href, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');
            return '<a href="' . $safeHref . '" target="_blank" rel="noopener noreferrer">';
        }, $message);
    }

    private function sanitiseMessages(array $announcements)
    {
        foreach ($announcements as &$announcement) {
            $announcement['message'] = $this->sanitiseMessage($announcement['message'] ?? '');
        }

        return $announcements;
    }
}
