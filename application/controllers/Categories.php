<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Categories extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function hasPermission($action) {
        $user_id = $this->session->userdata('user_id');
        $col  = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'categories'])->row();
        return ($perm && $perm->$col == 1);
    }

    public function index() {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $data['page_title']  = 'Categories';
        $data['page_view']   = 'categories/index';

        $data['user_name']   = $this->session->userdata('user_name');
        $data['user_role']   = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['categories']  = $this->db->get('categories')->result();

        $this->load->view('layouts/main_page', $data);
    }

    public function save() {
        if (!$this->hasPermission('add')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $id  = $this->input->post('id');
        $row = [
            'name'        => $this->input->post('name'),
            'description' => $this->input->post('description'),
            'status'      => $this->input->post('status'),
        ];
        if ($id) {
            $this->db->where('id', $id)->update('categories', $row);
            echo json_encode(['status' => 'success', 'message' => 'Category updated']);
        } else {
            $this->db->insert('categories', $row);
            echo json_encode(['status' => 'success', 'message' => 'Category added']);
        }
    }

    public function edit($id) {
        $cat = $this->db->get_where('categories', ['id' => $id])->row();
        echo json_encode($cat);
    }

    public function delete($id) {
        if (!$this->hasPermission('delete')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $this->db->where('id', $id)->delete('categories');
        echo json_encode(['status' => 'success', 'message' => 'Category deleted']);
    }
}
