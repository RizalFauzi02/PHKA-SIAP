<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Spt_notifications extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_spt_notifications');

        if ($this->session->has_userdata('is_Loggin') != true) {
            redirect('/');
        }
    }

    public function unread()
    {
        $this->output->set_content_type('application/json');
        $userId = (int) $this->session->userdata('id_user');

        return $this->output->set_output(json_encode([
            'success' => true,
            'notifications' => $this->M_spt_notifications->getUnread($userId)
        ]));
    }

    public function mark_read()
    {
        $this->output->set_content_type('application/json');
        $notificationId = (int) $this->input->post('id_notifikasi');
        $userId = (int) $this->session->userdata('id_user');

        if ($notificationId < 1) {
            return $this->output
                ->set_status_header(400)
                ->set_output(json_encode(['success' => false, 'message' => 'Notifikasi tidak valid.']));
        }

        $updated = $this->M_spt_notifications->markRead($notificationId, $userId);
        return $this->output->set_output(json_encode([
            'success' => (bool) $updated
        ]));
    }
}
