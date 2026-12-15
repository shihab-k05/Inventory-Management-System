<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Customers extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function hasPermission($action) {
        $user_id = $this->session->userdata('user_id');
        $col  = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'customers'])->row();
        return ($perm && $perm->$col == 1);
    }

    public function index() {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $data['page_title']  = 'Customers';
        $data['page_view']   = 'customers/index';

        $data['user_name']   = $this->session->userdata('user_name');
        $data['user_role']   = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['customers']   = $this->db->get('customers')->result();

        $this->load->view('layouts/main_page', $data);
    }

    public function save() {
        $id = $this->input->post('id');
        $action = $id ? 'edit' : 'add';
        if (!$this->hasPermission($action)) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }

        $has_gst = $this->input->post('has_gst') ? 1 : 0;
        $gst_number = $this->input->post('gst_number');

        if ($has_gst) {
            $gst_number = trim($gst_number);
            if ($gst_number === '') {
                echo json_encode(['status' => 'error', 'message' => 'GST Number is required when GST is enabled']); return;
            }
            $gst_number = substr($gst_number, 0, 100);
        } else {
            $gst_number = null;
        }

        $row = [
            'name'       => trim($this->input->post('name')),
            'email'      => trim($this->input->post('email')),
            'phone'      => trim($this->input->post('phone')),
            'address'    => trim($this->input->post('address')),
            'status'     => $this->input->post('status'),
            'has_gst'    => $has_gst,
            'gst_number' => $gst_number,
        ];

        if (empty($row['name'])) {
            echo json_encode(['status' => 'error', 'message' => 'Customer name is required']); return;
        }

        if ($id) {
            $this->db->where('id', $id)->update('customers', $row);
            echo json_encode(['status' => 'success', 'message' => 'Customer updated']);
        } else {
            $this->db->insert('customers', $row);
            echo json_encode(['status' => 'success', 'message' => 'Customer added']);
        }
    }

    public function edit($id) {
        $customer = $this->db->get_where('customers', ['id' => $id])->row();
        echo json_encode($customer);
    }

    public function delete($id) {
        if (!$this->hasPermission('delete')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $this->db->where('id', $id)->delete('customers');
        echo json_encode(['status' => 'success', 'message' => 'Customer deleted']);
    }
}
