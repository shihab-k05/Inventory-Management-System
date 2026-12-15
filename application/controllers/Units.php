<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Units extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function hasPermission($action) {
        $user_id = $this->session->userdata('user_id');
        $col  = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'units'])->row();
        return ($perm && $perm->$col == 1);
    }

    public function index() {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $data['page_title']  = 'Units';
        $data['page_view']   = 'units/index';

        $data['user_name']   = $this->session->userdata('user_name');
        $data['user_role']   = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['units']       = $this->db->get('units')->result();

        $this->load->view('layouts/main_page', $data);
    }

    public function save() {
        $id = $this->input->post('id');
        $action = $id ? 'edit' : 'add';
        if (!$this->hasPermission($action)) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }

        $row = [
            'name'        => $this->input->post('name'),
            'description' => $this->input->post('description'),
            'status'      => $this->input->post('status'),
        ];

        if ($id) {
            $this->db->where('id', $id)->update('units', $row);
            echo json_encode(['status' => 'success', 'message' => 'Unit updated']);
        } else {
            $this->db->insert('units', $row);
            echo json_encode(['status' => 'success', 'message' => 'Unit added']);
        }
    }

    public function edit($id) {
        $unit = $this->db->get_where('units', ['id' => $id])->row();
        echo json_encode($unit);
    }

    public function delete($id) {
        if (!$this->hasPermission('delete')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $this->db->where('id', $id)->delete('units');
        echo json_encode(['status' => 'success', 'message' => 'Unit deleted']);
    }
}
