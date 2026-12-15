<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Saleout extends CI_Controller
{

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
        $this->ensureSaleOutTables();
        $this->ensureSaleStatusColumn();
    }

    private function hasPermission($action)
    {
        $user_id = $this->session->userdata('user_id');
        $col = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'saleout'])->row();
        return ($perm && isset($perm->$col) && $perm->$col == 1);
    }

    private function ensureSaleOutTables()
    {
        if (!$this->db->table_exists('sale_out')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `sale_out` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `sale_id` INT NOT NULL,
                `processed_by` INT NULL,
                `status` ENUM('completed') NOT NULL DEFAULT 'completed',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('sale_out_items')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `sale_out_items` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `sale_out_id` INT NOT NULL,
                `sale_item_id` INT NOT NULL,
                `stock_in_id` INT NOT NULL,
                `barcode` VARCHAR(255),
                `qty` INT NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function ensureSaleStatusColumn()
    {
        $column = $this->db->query("SHOW COLUMNS FROM `sales` LIKE 'status'")->row();
        if (!$column) {
            $this->db->query("ALTER TABLE `sales` ADD `status` ENUM('pending','completed') NOT NULL DEFAULT 'pending'");
        }
    }

    public function index()
    {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $orders = $this->db->select('sales.id, customers.name AS customer_name, COUNT(sale_items.id) AS total_items, sales.created_at')
            ->from('sales')
            ->join('customers', 'customers.id = sales.customer_id', 'left')
            ->join('sale_items', 'sale_items.sale_id = sales.id', 'left')
            ->where('sales.status', 'pending')
            ->group_by(['sales.id', 'customers.name', 'sales.created_at'])
            ->order_by('sales.created_at', 'DESC')
            ->get()
            ->result();

        $data['page_title'] = 'Sale Out';
        $data['page_view'] = 'saleout/index';
        $data['user_name'] = $this->session->userdata('user_name');
        $data['user_role'] = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['orders'] = $orders;

        $this->load->view('layouts/main_page', $data);
    }

    public function process($sale_id = 0)
    {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $sale_id = (int) $sale_id;
        if ($sale_id <= 0) {
            redirect('saleout');
        }

        $sale = $this->db->select('sales.id, sales.status, sales.created_at, customers.name AS customer_name')
            ->from('sales')
            ->join('customers', 'customers.id = sales.customer_id', 'left')
            ->where('sales.id', $sale_id)
            ->get()
            ->row();

        if (!$sale) {
            show_error('Sale order not found.', 404);
        }

        $data['page_title'] = 'Process Sale Order';
        $data['page_view'] = 'saleout/process';
        $data['user_name'] = $this->session->userdata('user_name');
        $data['user_role'] = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['sale'] = $sale;

        $this->load->view('layouts/main_page', $data);
    }

    public function fetch_batch()
    {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_id = (int) $this->input->post('sale_id');
        $barcode = trim($this->input->post('barcode'));

        if ($sale_id <= 0 || $barcode === '') {
            echo json_encode(['status' => 'error', 'message' => 'Sale order and barcode are required.']);
            return;
        }

        $sale = $this->db->get_where('sales', ['id' => $sale_id])->row();
        if (!$sale) {
            echo json_encode(['status' => 'error', 'message' => 'Sale order not found.']);
            return;
        }

        $batch = $this->db->get_where('stock_in', ['barcode' => $barcode])->row();
        if (!$batch || intval($batch->remaining_qty) <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Batch not found or no stock available.']);
            return;
        }

        $sale_item = $this->db->select('sale_items.id AS sale_item_id, sale_items.qty AS ordered_qty, items.name AS item_name')
            ->from('sale_items')
            ->join('items', 'items.id = sale_items.item_id', 'left')
            ->where('sale_items.sale_id', $sale_id)
            ->where('items.name', $batch->item_name)
            ->get()
            ->row();

        if (!$sale_item) {
            echo json_encode(['status' => 'error', 'message' => 'This batch is not part of the selected order.']);
            return;
        }

        $dispatched = $this->db->select('SUM(qty) AS qty', FALSE)
            ->where('sale_item_id', $sale_item->sale_item_id)
            ->get('sale_out_items')
            ->row();

        $dispatched_qty = $dispatched ? (int)$dispatched->qty : 0;
        $remaining_order_qty = max(0, $sale_item->ordered_qty - $dispatched_qty);

        if ($remaining_order_qty <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'This item has already been fully dispatched for the order.']);
            return;
        }

        echo json_encode(['status' => 'success', 'data' => [
            'sale_item_id' => $sale_item->sale_item_id,
            'item_name' => $sale_item->item_name,
            'ordered_qty' => (int) $sale_item->ordered_qty,
            'dispatched_qty' => $dispatched_qty,
            'remaining_order_qty' => $remaining_order_qty,
            'batch' => [
                'id' => (int) $batch->id,
                'batch_no' => $batch->batch_no,
                'barcode' => $batch->barcode,
                'available_qty' => (int) $batch->remaining_qty,
                'item_name' => $batch->item_name,
            ],
        ]]);
    }

    public function dispatch()
    {
        if (!$this->hasPermission('add')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_id = (int) $this->input->post('sale_id');
        $sale_item_id = (int) $this->input->post('sale_item_id');
        $stock_in_id = (int) $this->input->post('stock_in_id');
        $barcode = trim($this->input->post('barcode'));
        $qty = (int) $this->input->post('qty');

        if ($sale_id <= 0 || $sale_item_id <= 0 || $stock_in_id <= 0 || $barcode === '' || $qty <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Valid order, batch and quantity are required.']);
            return;
        }

        $sale = $this->db->get_where('sales', ['id' => $sale_id])->row();
        if (!$sale || $sale->status !== 'pending') {
            echo json_encode(['status' => 'error', 'message' => 'Sale order is invalid or already completed.']);
            return;
        }

        $sale_item = $this->db->get_where('sale_items', ['id' => $sale_item_id, 'sale_id' => $sale_id])->row();
        if (!$sale_item) {
            echo json_encode(['status' => 'error', 'message' => 'Sale item does not belong to this order.']);
            return;
        }

        $batch = $this->db->get_where('stock_in', ['id' => $stock_in_id, 'barcode' => $barcode])->row();
        if (!$batch) {
            echo json_encode(['status' => 'error', 'message' => 'Stock batch not found.']);
            return;
        }

        if ($qty > intval($batch->remaining_qty)) {
            echo json_encode(['status' => 'error', 'message' => 'Quantity cannot exceed available batch stock.']);
            return;
        }

        $dispatched = $this->db->select('SUM(qty) AS qty', FALSE)
            ->where('sale_item_id', $sale_item_id)
            ->get('sale_out_items')
            ->row();

        $dispatched_qty = $dispatched ? (int)$dispatched->qty : 0;
        $remaining_order_qty = max(0, $sale_item->qty - $dispatched_qty);

        if ($remaining_order_qty <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Sale item is already fully dispatched.']);
            return;
        }

        if ($qty > $remaining_order_qty) {
            echo json_encode(['status' => 'error', 'message' => 'Quantity cannot exceed remaining order quantity.']);
            return;
        }

        $this->db->trans_start();

        $sale_out = $this->db->get_where('sale_out', ['sale_id' => $sale_id])->row();
        if (!$sale_out) {
            $this->db->insert('sale_out', [
                'sale_id' => $sale_id,
                'processed_by' => $this->session->userdata('user_id'),
                'status' => 'completed',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $sale_out_id = $this->db->insert_id();
        } else {
            $sale_out_id = $sale_out->id;
        }

        $this->db->insert('sale_out_items', [
            'sale_out_id' => $sale_out_id,
            'sale_item_id' => $sale_item_id,
            'stock_in_id' => $stock_in_id,
            'barcode' => $barcode,
            'qty' => $qty,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->db->where('id', $stock_in_id);
        $this->db->where('remaining_qty >=', $qty);
        $this->db->set('remaining_qty', 'remaining_qty - ' . $qty, FALSE);
        $this->db->update('stock_in');

        $total_order_qty = (int)$this->db->select_sum('qty')->where('sale_id', $sale_id)->get('sale_items')->row()->qty;
        $total_dispatched = (int)$this->db->select('SUM(sale_out_items.qty) AS qty', FALSE)
            ->from('sale_out_items')
            ->join('sale_out', 'sale_out.id = sale_out_items.sale_out_id', 'left')
            ->where('sale_out.sale_id', $sale_id)
            ->get()
            ->row()->qty;

        $order_completed = false;
        if ($total_order_qty > 0 && $total_dispatched >= $total_order_qty) {
            $this->db->where('id', $sale_id)->update('sales', ['status' => 'completed']);
            $order_completed = true;
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            echo json_encode(['status' => 'error', 'message' => 'Unable to save dispatch. Please try again.']);
            return;
        }

        echo json_encode(['status' => 'success', 'message' => 'Dispatch saved successfully.', 'order_completed' => $order_completed]);
    }

    public function get_order_data($sale_id = null)
    {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_id = (int) $sale_id;
        if ($sale_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Sale order is required.']);
            return;
        }

        $sale = $this->db->get_where('sales', ['id' => $sale_id])->row();
        if (!$sale) {
            echo json_encode(['status' => 'error', 'message' => 'Sale order not found.']);
            return;
        }

        $dispatchedTotals = [];
        $dispatchedRows = $this->db->select('sale_item_id, SUM(qty) AS qty', FALSE)
            ->group_by('sale_item_id')
            ->get('sale_out_items')
            ->result();

        foreach ($dispatchedRows as $row) {
            $dispatchedTotals[$row->sale_item_id] = (int) $row->qty;
        }

        $orderItems = $this->db->select('sale_items.id AS sale_item_id, sale_items.qty AS ordered_qty, items.name AS item_name, categories.name AS category_name, subcategories.name AS subcategory_name')
            ->from('sale_items')
            ->join('items', 'items.id = sale_items.item_id', 'left')
            ->join('categories', 'categories.id = sale_items.category_id', 'left')
            ->join('subcategories', 'subcategories.id = sale_items.subcategory_id', 'left')
            ->where('sale_items.sale_id', $sale_id)
            ->order_by('sale_items.id', 'ASC')
            ->get()
            ->result();

        $items = [];
        foreach ($orderItems as $item) {
            $dispatched_qty = isset($dispatchedTotals[$item->sale_item_id]) ? $dispatchedTotals[$item->sale_item_id] : 0;
            $remaining_qty = max(0, $item->ordered_qty - $dispatched_qty);
            $items[] = [
                'sale_item_id' => (int)$item->sale_item_id,
                'item_name' => $item->item_name,
                'category_name' => $item->category_name,
                'subcategory_name' => $item->subcategory_name,
                'ordered_qty' => (int)$item->ordered_qty,
                'dispatched_qty' => $dispatched_qty,
                'remaining_qty' => $remaining_qty,
            ];
        }

        $history = $this->db->select('sale_out_items.id, sale_out_items.qty, sale_out_items.barcode, stock_in.batch_no, stock_in.item_name AS batch_item_name, items.name AS order_item_name, sale_out_items.created_at')
            ->from('sale_out_items')
            ->join('sale_out', 'sale_out.id = sale_out_items.sale_out_id', 'left')
            ->join('stock_in', 'stock_in.id = sale_out_items.stock_in_id', 'left')
            ->join('sale_items', 'sale_items.id = sale_out_items.sale_item_id', 'left')
            ->join('items', 'items.id = sale_items.item_id', 'left')
            ->where('sale_out.sale_id', $sale_id)
            ->order_by('sale_out_items.created_at', 'ASC')
            ->get()
            ->result();

        echo json_encode(['status' => 'success', 'data' => [
            'sale_id' => $sale_id,
            'status' => $sale->status,
            'items' => $items,
            'history' => $history,
        ]]);
    }

    public function history()
    {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $rows = $this->db->select('sale_out.id AS sale_out_id, sale_out.sale_id, customers.name AS customer_name, users.name AS processed_by_name, sale_out.created_at')
            ->from('sale_out')
            ->join('sales', 'sales.id = sale_out.sale_id', 'left')
            ->join('customers', 'customers.id = sales.customer_id', 'left')
            ->join('users', 'users.id = sale_out.processed_by', 'left')
            ->order_by('sale_out.created_at', 'DESC')
            ->get()
            ->result();

        $data['page_title'] = 'Sale Out History';
        $data['page_view'] = 'saleout/history';
        $data['user_name'] = $this->session->userdata('user_name');
        $data['user_role'] = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['history'] = $rows;

        $this->load->view('layouts/main_page', $data);
    }

    public function details()
    {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_out_id = (int) $this->input->post('sale_out_id');
        if ($sale_out_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Sale out record is required.']);
            return;
        }

        $saleOut = $this->db->select('sale_out.id AS sale_out_id, sale_out.sale_id, customers.name AS customer_name, users.name AS processed_by_name, sale_out.created_at')
            ->from('sale_out')
            ->join('sales', 'sales.id = sale_out.sale_id', 'left')
            ->join('customers', 'customers.id = sales.customer_id', 'left')
            ->join('users', 'users.id = sale_out.processed_by', 'left')
            ->where('sale_out.id', $sale_out_id)
            ->get()
            ->row();

        if (!$saleOut) {
            echo json_encode(['status' => 'error', 'message' => 'Sale out record not found.']);
            return;
        }

        $items = $this->db->select('items.name AS item_name, stock_in.batch_no, sale_out_items.barcode, sale_out_items.qty')
            ->from('sale_out_items')
            ->join('sale_items', 'sale_items.id = sale_out_items.sale_item_id', 'left')
            ->join('items', 'items.id = sale_items.item_id', 'left')
            ->join('stock_in', 'stock_in.id = sale_out_items.stock_in_id', 'left')
            ->where('sale_out_items.sale_out_id', $sale_out_id)
            ->order_by('sale_out_items.created_at', 'ASC')
            ->get()
            ->result();

        echo json_encode(['status' => 'success', 'data' => [
            'sale_out_id' => $saleOut->sale_out_id,
            'sale_id' => $saleOut->sale_id,
            'customer_name' => $saleOut->customer_name,
            'processed_by' => $saleOut->processed_by_name,
            'created_at' => $saleOut->created_at,
            'items' => $items,
        ]]);
    }
}
