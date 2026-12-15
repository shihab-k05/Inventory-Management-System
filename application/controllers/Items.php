<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Items extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function hasPermission($action) {
        $user_id = $this->session->userdata('user_id');
        $col  = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'items'])->row();
        return ($perm && $perm->$col == 1);
    }

    public function index() {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $data['page_title']    = 'Items';
        $data['page_view']     = 'items/index';

        $data['user_name']     = $this->session->userdata('user_name');
        $data['user_role']     = $this->session->userdata('user_role');
        $data['permissions']   = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['items']         = $this->db->select('items.*, subcategories.name as subcategory_name, categories.name as category_name, units.name as unit_name')
                                    ->from('items')
                                    ->join('subcategories', 'subcategories.id = items.subcategory_id')
                                    ->join('categories', 'categories.id = subcategories.category_id')
                                    ->join('units', 'units.id = items.unit_id', 'left')
                                    ->get()->result();
        $data['categories']    = $this->db->get('categories')->result();
        $data['subcategories'] = $this->db->get('subcategories')->result();
        $data['units']         = $this->db->get('units')->result();

        $this->load->view('layouts/main_page', $data);
    }

    public function save() {
        $id = $this->input->post('id');
        // Check correct permission: add for new, edit for update
        $action = $id ? 'edit' : 'add';
        if (!$this->hasPermission($action)) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $row = [
            'subcategory_id' => $this->input->post('subcategory_id'),
            'unit_id'        => $this->input->post('unit_id'),
            'name'           => $this->input->post('name'),
            'sku'            => $this->input->post('sku'),
            'description'    => $this->input->post('description'),
            'quantity'       => $this->input->post('quantity'),
            'status'         => $this->input->post('status'),
        ];
        if ($id) {
            $this->db->where('id', $id)->update('items', $row);
            echo json_encode(['status' => 'success', 'message' => 'Item updated']);
        } else {
            $this->db->insert('items', $row);
            echo json_encode(['status' => 'success', 'message' => 'Item added']);
        }
    }

    public function edit($id) {
        $item = $this->db->select('items.*, subcategories.category_id')
                    ->from('items')
                    ->join('subcategories', 'subcategories.id = items.subcategory_id')
                    ->where('items.id', $id)
                    ->get()->row();
        echo json_encode($item);
    }

    public function delete($id) {
        if (!$this->hasPermission('delete')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $this->db->where('id', $id)->delete('items');
        echo json_encode(['status' => 'success', 'message' => 'Item deleted']);
    }
}
