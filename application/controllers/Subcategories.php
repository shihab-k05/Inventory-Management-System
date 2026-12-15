<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Subcategories extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function hasPermission($action) {
        $user_id = $this->session->userdata('user_id');
        $col  = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'subcategories'])->row();
        return ($perm && $perm->$col == 1);
    }

    public function index() {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $data['page_title']    = 'Subcategories';
        $data['page_view']     = 'subcategories/index';

        $data['user_name']     = $this->session->userdata('user_name');
        $data['user_role']     = $this->session->userdata('user_role');
        $data['permissions']   = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['subcategories'] = $this->db->select('subcategories.*, categories.name as category_name')
                                    ->from('subcategories')
                                    ->join('categories', 'categories.id = subcategories.category_id')
                                    ->get()->result();
        $data['categories']    = $this->db->get('categories')->result();

        $this->load->view('layouts/main_page', $data);
    }

    public function save() {
        if (!$this->hasPermission('add')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $id  = $this->input->post('id');
        $row = [
            'category_id' => $this->input->post('category_id'),
            'name'        => $this->input->post('name'),
            'description' => $this->input->post('description'),
            'status'      => $this->input->post('status'),
        ];
        if ($id) {
            $this->db->where('id', $id)->update('subcategories', $row);
            echo json_encode(['status' => 'success', 'message' => 'Subcategory updated']);
        } else {
            $this->db->insert('subcategories', $row);
            echo json_encode(['status' => 'success', 'message' => 'Subcategory added']);
        }
    }

    public function edit($id) {
        $sub = $this->db->get_where('subcategories', ['id' => $id])->row();
        echo json_encode($sub);
    }

    public function delete($id) {
        if (!$this->hasPermission('delete')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $this->db->where('id', $id)->delete('subcategories');
        echo json_encode(['status' => 'success', 'message' => 'Subcategory deleted']);
    }

    public function by_category() {
        $cat_id = $this->input->post('category_id');
        $subs   = $this->db->get_where('subcategories', ['category_id' => $cat_id, 'status' => 1])->result();
        echo json_encode($subs);
    }
}
