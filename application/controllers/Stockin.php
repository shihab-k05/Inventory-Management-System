<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Stockin extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function hasPermission($action) {
        $user_id = $this->session->userdata('user_id');
        $col  = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'stockin'])->row();
        return ($perm && $perm->$col == 1);
    }

    public function index() {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $data['page_title']    = 'Stock IN';
        $data['page_view']     = 'stockin/index';
        $data['user_name']     = $this->session->userdata('user_name');
        $data['user_role']     = $this->session->userdata('user_role');
        $data['permissions']   = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['stock_ins']     = $this->db->order_by('created_at', 'DESC')->get('stock_in')->result();

        $this->load->view('layouts/main_page', $data);
    }

    public function save() {
        if (!$this->hasPermission('add')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }

        $item_name   = trim($this->input->post('item_name'));
        $description = trim($this->input->post('description'));
        $qty         = (int) $this->input->post('qty');

        if ($item_name === '' || $qty <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Item name and quantity are required, and quantity must be greater than zero.']); return;
        }

        $today = date('Y-m-d');
        $batchCount = (int) $this->db
            ->where('created_at >=', $today . ' 00:00:00')
            ->where('created_at <=', $today . ' 23:59:59')
            ->count_all_results('stock_in');

        $sequence = str_pad($batchCount + 1, 3, '0', STR_PAD_LEFT);
        $batch_no = 'BAT-' . date('Ymd') . '-' . $sequence;
        $barcode  = $batch_no;

        $insertData = [
            'item_name'     => $item_name,
            'description'   => $description,
            'qty'           => $qty,
            'remaining_qty' => $qty,
            'batch_no'      => $batch_no,
            'barcode'       => $barcode,
            'created_at'    => date('Y-m-d H:i:s'),
        ];

        $this->db->insert('stock_in', $insertData);

        echo json_encode(['status' => 'success', 'message' => 'Stock IN entry saved successfully.']);
    }

    public function barcode($code = null) {
        if ($code === null) {
            show_404();
            return;
        }

        if (!class_exists('Picqer\Barcode\BarcodeGeneratorPNG')) {
            $autoload = FCPATH . 'vendor/autoload.php';
            if (file_exists($autoload)) {
                require_once $autoload;
            }
        }

        if (!class_exists('Picqer\Barcode\BarcodeGeneratorPNG')) {
            show_error('Barcode generator not available.', 500);
            return;
        }

        $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
        $barcodeData = $generator->getBarcode(urldecode($code), $generator::TYPE_CODE_128);

        header('Content-Type: image/png');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $barcodeData;
        exit;
    }
}
