<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    public function index() {
        $data['page_title']  = 'Dashboard';
        $data['page_view']   = 'dashboard/index';

        $data['user_name']   = $this->session->userdata('user_name');
        $data['user_role']   = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();

        $data['total_users']         = $this->db->count_all('users');
        $data['total_categories']    = $this->db->count_all('categories');
        $data['total_subcategories'] = $this->db->count_all('subcategories');
        $data['total_items']         = $this->db->count_all('items');

        $this->load->view('layouts/main_page', $data);
    }
}
