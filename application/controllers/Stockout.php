<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Stockout extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function hasPermission($action) {
        $user_id = $this->session->userdata('user_id');
        $col  = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'stockout'])->row();
        return ($perm && $perm->$col == 1);
    }

    public function index() {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $data['page_title']    = 'Stock OUT';
        $data['page_view']     = 'stockout/index';
        $data['user_name']     = $this->session->userdata('user_name');
        $data['user_role']     = $this->session->userdata('user_role');
        $data['permissions']   = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();

        $this->load->view('layouts/main_page', $data);
    }

    public function fetch_batch() {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }

        $barcode = trim($this->input->post('barcode'));
        if ($barcode === '') {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a barcode.']); return;
        }

        $batch = $this->db->get_where('stock_in', ['barcode' => $barcode])->row();
        if (!$batch || intval($batch->remaining_qty) <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Batch not found or no stock available.']); return;
        }

        echo json_encode(['status' => 'success', 'data' => $batch]);
    }

    public function save() {
        if (!$this->hasPermission('add')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }

        $stock_in_id = (int) $this->input->post('stock_in_id');
        $qty_out     = (int) $this->input->post('qty_out');

        if ($stock_in_id <= 0 || $qty_out <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Valid batch selection and quantity are required.']); return;
        }

        $batch = $this->db->get_where('stock_in', ['id' => $stock_in_id])->row();
        if (!$batch) {
            echo json_encode(['status' => 'error', 'message' => 'Stock batch not found.']); return;
        }

        if ($qty_out > $batch->remaining_qty) {
            echo json_encode(['status' => 'error', 'message' => 'Quantity cannot exceed available stock.']); return;
        }

        $this->db->trans_start();

        $this->db->where('id', $stock_in_id);
        $this->db->where('remaining_qty >=', $qty_out);
        $this->db->set('remaining_qty', 'remaining_qty - ' . $qty_out, FALSE);
        $this->db->update('stock_in');

        $this->db->insert('stock_out', [
            'stock_in_id' => $stock_in_id,
            'qty'         => $qty_out,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            echo json_encode(['status' => 'error', 'message' => 'Could not save stock out. Please try again.']); return;
        }

        echo json_encode(['status' => 'success', 'message' => 'Stock OUT saved successfully.']);
    }
}
