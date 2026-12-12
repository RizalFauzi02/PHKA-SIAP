<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Announcement extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_announcement');

        if (!$this->session->has_userdata('is_Loggin')) {
            redirect('/');
        }
    }

    public function active()
    {
        $this->output->set_content_type('application/json');

        $role = (int) $this->session->userdata('is_role');
        if ($role < 1 || $role > 5) {
            return $this->output
                ->set_status_header(403)
                ->set_output(json_encode(['success' => false, 'announcements' => []]));
        }

        return $this->output->set_output(json_encode([
            'success' => true,
            'announcements' => $this->M_announcement->getActiveForRole($role)
        ]));
    }
}
