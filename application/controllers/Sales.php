<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Sales extends CI_Controller
{

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
        $this->ensureSaleStatusColumn();
    }

    private function hasPermission($action)
    {
        $user_id = $this->session->userdata('user_id');
        $col = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'sales'])->row();
        return ($perm && isset($perm->$col) && $perm->$col == 1);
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

        $data['page_title']  = 'Sales Orders';
        $data['page_view']   = 'sales/index';
        $data['user_name']   = $this->session->userdata('user_name');
        $data['user_role']   = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['customers']   = $this->db->select('id, name')->order_by('name', 'ASC')->get('customers')->result();
        $data['categories']  = $this->db->select('id, name')->order_by('name', 'ASC')->get('categories')->result();
        $data['can_add']     = $this->hasPermission('add');
        $data['can_delete']  = $this->hasPermission('delete');

        $this->load->view('layouts/main_page', $data);
    }

    public function history()
    {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $sales = $this->db->select('sales.id, customers.name as customer_name, COUNT(sale_items.id) as total_items, sales.status, sales.created_at')
            ->from('sales')
            ->join('customers', 'customers.id = sales.customer_id', 'left')
            ->join('sale_items', 'sale_items.sale_id = sales.id', 'left')
            ->group_by(['sales.id', 'customers.name', 'sales.status', 'sales.created_at'])
            ->order_by('sales.created_at', 'DESC')
            ->get()
            ->result();

        $data['page_title']  = 'Sales History';
        $data['page_view']   = 'sales/history';
        $data['user_name']   = $this->session->userdata('user_name');
        $data['user_role']   = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['sales']       = $sales;

        $this->load->view('layouts/main_page', $data);
    }

    public function edit($sale_id = 0)
    {
        if (!$this->hasPermission('view')) {
            show_error('Permission denied.', 403);
        }

        $sale_id = (int) $sale_id;
        if ($sale_id <= 0) {
            show_error('Invalid sales order ID.', 404);
        }

        $sale = $this->db->select('sales.id, sales.customer_id, sales.status, sales.created_at, customers.name as customer_name')
            ->from('sales')
            ->join('customers', 'customers.id = sales.customer_id', 'left')
            ->where('sales.id', $sale_id)
            ->get()
            ->row();

        if (!$sale) {
            show_error('Sales order not found.', 404);
        }

        $data['page_title']  = 'Edit Sale Order #' . $sale->id;
        $data['page_view']   = 'sales/edit';
        $data['user_name']   = $this->session->userdata('user_name');
        $data['user_role']   = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['customers']   = $this->db->select('id, name')->order_by('name', 'ASC')->get('customers')->result();
        $data['categories']  = $this->db->select('id, name')->order_by('name', 'ASC')->get('categories')->result();
        $data['sale']        = $sale;
        $data['can_add']     = $this->hasPermission('add');
        $data['can_edit']    = $this->hasPermission('edit');
        $data['can_delete']  = $this->hasPermission('delete');

        $this->load->view('layouts/main_page', $data);
    }

    public function order_details()
    {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_id = (int) $this->input->post('sale_id');
        if ($sale_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Valid order ID is required.']);
            return;
        }

        $sale = $this->db->select('sales.id, sales.status, sales.created_at, customers.name as customer_name')
            ->from('sales')
            ->join('customers', 'customers.id = sales.customer_id', 'left')
            ->where('sales.id', $sale_id)
            ->get()
            ->row();

        if (!$sale) {
            echo json_encode(['status' => 'error', 'message' => 'Sales order not found.']);
            return;
        }

        $items = $this->db->select('categories.name as category_name, subcategories.name as subcategory_name, items.name as item_name, sale_items.qty')
            ->from('sale_items')
            ->join('items', 'items.id = sale_items.item_id')
            ->join('subcategories', 'subcategories.id = sale_items.subcategory_id')
            ->join('categories', 'categories.id = sale_items.category_id')
            ->where('sale_items.sale_id', $sale_id)
            ->order_by('sale_items.id', 'ASC')
            ->get()
            ->result();

        echo json_encode(['status' => 'success', 'data' => ['id' => $sale->id, 'customer_name' => $sale->customer_name, 'status' => $sale->status, 'created_at' => $sale->created_at, 'items' => $items]]);
    }

    public function create_order()
    {
        if (!$this->hasPermission('add')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $customer_id = (int) $this->input->post('customer_id');
        if ($customer_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please select a customer.']);
            return;
        }

        $customer = $this->db->get_where('customers', ['id' => $customer_id])->row();
        if (!$customer) {
            echo json_encode(['status' => 'error', 'message' => 'Customer not found.']);
            return;
        }

        $this->db->insert('sales', [
            'customer_id' => $customer_id,
            'status'      => 'pending',
            'created_by'  => $this->session->userdata('user_id'),
        ]);

        $sale_id = $this->db->insert_id();
        if (!$sale_id) {
            echo json_encode(['status' => 'error', 'message' => 'Unable to create sales order.']);
            return;
        }

        echo json_encode(['status' => 'success', 'sale_id' => $sale_id, 'message' => 'Pending sales order created.']);
    }

    public function get_subcategories()
    {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $category_id = (int) $this->input->post('category_id');
        if ($category_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please select a category.']);
            return;
        }

        $subcategories = $this->db->select('id, name')
            ->where('category_id', $category_id)
            ->order_by('name', 'ASC')
            ->get('subcategories')
            ->result();

        echo json_encode(['status' => 'success', 'data' => $subcategories]);
    }

    public function get_items()
    {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $subcategory_id = (int) $this->input->post('subcategory_id');
        if ($subcategory_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Please select a subcategory.']);
            return;
        }

        $items = $this->db->select('id, name')
            ->where('subcategory_id', $subcategory_id)
            ->order_by('name', 'ASC')
            ->get('items')
            ->result();

        echo json_encode(['status' => 'success', 'data' => $items]);
    }

    public function add_item()
    {
        if (!$this->hasPermission('add')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_id = (int) $this->input->post('sale_id');
        $category_id = (int) $this->input->post('category_id');
        $subcategory_id = (int) $this->input->post('subcategory_id');
        $item_id = (int) $this->input->post('item_id');
        $qty = (int) $this->input->post('qty');

        if ($sale_id <= 0 || $category_id <= 0 || $subcategory_id <= 0 || $item_id <= 0 || $qty <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'All fields are required and quantity must be greater than zero.']);
            return;
        }

        $sale = $this->db->get_where('sales', ['id' => $sale_id, 'status' => 'pending'])->row();
        if (!$sale) {
            echo json_encode(['status' => 'error', 'message' => 'Sales order not found or already completed.']);
            return;
        }

        $category = $this->db->get_where('categories', ['id' => $category_id])->row();
        if (!$category) {
            echo json_encode(['status' => 'error', 'message' => 'Selected category does not exist.']);
            return;
        }

        $subcategory = $this->db->get_where('subcategories', ['id' => $subcategory_id, 'category_id' => $category_id])->row();
        if (!$subcategory) {
            echo json_encode(['status' => 'error', 'message' => 'Selected subcategory does not belong to the chosen category.']);
            return;
        }

        $item = $this->db->get_where('items', ['id' => $item_id, 'subcategory_id' => $subcategory_id])->row();
        if (!$item) {
            echo json_encode(['status' => 'error', 'message' => 'Selected item does not belong to the chosen subcategory.']);
            return;
        }

        $existing = $this->db->get_where('sale_items', [
            'sale_id' => $sale_id,
            'category_id' => $category_id,
            'subcategory_id' => $subcategory_id,
            'item_id' => $item_id,
        ])->row();

        if ($existing) {
            $this->db->where('id', $existing->id)->set('qty', 'qty + ' . $qty, FALSE)->update('sale_items');
        } else {
            $this->db->insert('sale_items', [
                'sale_id' => $sale_id,
                'category_id' => $category_id,
                'subcategory_id' => $subcategory_id,
                'item_id' => $item_id,
                'qty' => $qty,
            ]);
        }

        echo json_encode(['status' => 'success', 'message' => 'Item added to sales order.']);
    }

    public function order_items()
    {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_id = (int) $this->input->post('sale_id');
        if ($sale_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Sales order is required.']);
            return;
        }

        $items = $this->db->select('sale_items.id as sale_item_id, categories.name as category_name, subcategories.name as subcategory_name, items.name as item_name, sale_items.qty')
            ->from('sale_items')
            ->join('items', 'items.id = sale_items.item_id')
            ->join('subcategories', 'subcategories.id = sale_items.subcategory_id')
            ->join('categories', 'categories.id = sale_items.category_id')
            ->where('sale_items.sale_id', $sale_id)
            ->order_by('sale_items.id', 'ASC')
            ->get()
            ->result();

        echo json_encode(['status' => 'success', 'data' => $items]);
    }

    public function update_customer()
    {
        if (!$this->hasPermission('edit')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_id = (int) $this->input->post('sale_id');
        $customer_id = (int) $this->input->post('customer_id');

        if ($sale_id <= 0 || $customer_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Sales order and customer are required.']);
            return;
        }

        $sale = $this->db->get_where('sales', ['id' => $sale_id, 'status' => 'pending'])->row();
        if (!$sale) {
            echo json_encode(['status' => 'error', 'message' => 'Sales order not found or cannot be edited.']);
            return;
        }

        $customer = $this->db->get_where('customers', ['id' => $customer_id])->row();
        if (!$customer) {
            echo json_encode(['status' => 'error', 'message' => 'Selected customer was not found.']);
            return;
        }

        $this->db->where('id', $sale_id)->update('sales', ['customer_id' => $customer_id]);
        echo json_encode(['status' => 'success', 'message' => 'Customer updated successfully.']);
    }

    public function update_item_qty()
    {
        if (!$this->hasPermission('edit')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_item_id = (int) $this->input->post('sale_item_id');
        $qty = (int) $this->input->post('qty');

        if ($sale_item_id <= 0 || $qty <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Valid order item and quantity are required.']);
            return;
        }

        $sale_item = $this->db->select('sale_items.id, sales.status')
            ->from('sale_items')
            ->join('sales', 'sales.id = sale_items.sale_id')
            ->where('sale_items.id', $sale_item_id)
            ->get()
            ->row();

        if (!$sale_item || $sale_item->status !== 'pending') {
            echo json_encode(['status' => 'error', 'message' => 'Order item not found or cannot be edited.']);
            return;
        }

        $this->db->where('id', $sale_item_id)->update('sale_items', ['qty' => $qty]);
        echo json_encode(['status' => 'success', 'message' => 'Quantity updated successfully.']);
    }

    public function save_edit()
    {
        if (!$this->hasPermission('edit')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_id = (int) $this->input->post('sale_id');
        $customer_id = (int) $this->input->post('customer_id');
        $existing_items = json_decode($this->input->post('existing_items'), true);
        $new_items = json_decode($this->input->post('new_items'), true);
        $removed_item_ids = json_decode($this->input->post('remove_item_ids'), true);

        if ($sale_id <= 0 || $customer_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Sales order and customer are required.']);
            return;
        }

        if (!is_array($existing_items) || !is_array($new_items) || !is_array($removed_item_ids)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid save payload.']);
            return;
        }

        $sale = $this->db->get_where('sales', ['id' => $sale_id, 'status' => 'pending'])->row();
        if (!$sale) {
            echo json_encode(['status' => 'error', 'message' => 'Sales order not found or cannot be edited.']);
            return;
        }

        $customer = $this->db->get_where('customers', ['id' => $customer_id])->row();
        if (!$customer) {
            echo json_encode(['status' => 'error', 'message' => 'Selected customer was not found.']);
            return;
        }

        $sale_items = $this->db->select('id, category_id, subcategory_id, item_id')->where('sale_id', $sale_id)->get('sale_items')->result();
        $sale_item_map = [];
        foreach ($sale_items as $row) {
            $sale_item_map[$row->id] = $row;
        }

        foreach ($existing_items as $item) {
            if (empty($item['sale_item_id']) || !isset($sale_item_map[$item['sale_item_id']])) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid existing order item detected.']);
                return;
            }
            if (empty($item['qty']) || (int)$item['qty'] <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'Quantity must be greater than zero for existing order items.']);
                return;
            }
        }

        $new_item_keys = [];
        foreach ($new_items as $item) {
            if (empty($item['category_id']) || empty($item['subcategory_id']) || empty($item['item_id']) || empty($item['qty']) || (int)$item['qty'] <= 0) {
                echo json_encode(['status' => 'error', 'message' => 'New item entries must include category, subcategory, item and positive quantity.']);
                return;
            }
            if (!$this->db->get_where('categories', ['id' => (int)$item['category_id']])->row()) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid category for new item.']);
                return;
            }
            if (!$this->db->get_where('subcategories', ['id' => (int)$item['subcategory_id'], 'category_id' => (int)$item['category_id']])->row()) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid subcategory for new item.']);
                return;
            }
            if (!$this->db->get_where('items', ['id' => (int)$item['item_id'], 'subcategory_id' => (int)$item['subcategory_id']])->row()) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid item for new item entry.']);
                return;
            }
            $key = implode(':', [(int)$item['category_id'], (int)$item['subcategory_id'], (int)$item['item_id']]);
            if (!isset($new_item_keys[$key])) {
                $new_item_keys[$key] = 0;
            }
            $new_item_keys[$key] += (int)$item['qty'];
        }

        $existing_item_key_map = [];
        foreach ($sale_items as $row) {
            $key = implode(':', [(int)$row->category_id, (int)$row->subcategory_id, (int)$row->item_id]);
            $existing_item_key_map[$key] = $row->id;
        }

        $this->db->trans_start();

        $this->db->where('id', $sale_id)->update('sales', ['customer_id' => $customer_id]);

        if (!empty($removed_item_ids)) {
            $this->db->where_in('id', $removed_item_ids)->where('sale_id', $sale_id)->delete('sale_items');
        }

        foreach ($existing_items as $item) {
            $qty = (int)$item['qty'];
            $this->db->where('id', (int)$item['sale_item_id'])->update('sale_items', ['qty' => $qty]);
        }

        foreach ($new_item_keys as $key => $qty) {
            list($category_id, $subcategory_id, $item_id) = explode(':', $key);
            if (isset($existing_item_key_map[$key])) {
                $this->db->where('id', $existing_item_key_map[$key])->set('qty', 'qty + ' . (int)$qty, FALSE)->update('sale_items');
            } else {
                $this->db->insert('sale_items', [
                    'sale_id' => $sale_id,
                    'category_id' => (int)$category_id,
                    'subcategory_id' => (int)$subcategory_id,
                    'item_id' => (int)$item_id,
                    'qty' => (int)$qty,
                ]);
            }
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save changes. Please try again.']);
            return;
        }

        echo json_encode(['status' => 'success', 'message' => 'Sale order updated successfully.']);
    }

    public function remove_item()
    {
        if (!$this->hasPermission('delete')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $sale_item_id = (int) $this->input->post('sale_item_id');
        $sale_id = (int) $this->input->post('sale_id');

        if ($sale_item_id <= 0 || $sale_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid removal request.']);
            return;
        }

        $sale = $this->db->get_where('sales', ['id' => $sale_id, 'status' => 'pending'])->row();
        if (!$sale) {
            echo json_encode(['status' => 'error', 'message' => 'Sales order not found or already completed.']);
            return;
        }

        $sale_item = $this->db->get_where('sale_items', ['id' => $sale_item_id, 'sale_id' => $sale_id])->row();
        if (!$sale_item) {
            echo json_encode(['status' => 'error', 'message' => 'Order item not found.']);
            return;
        }

        $this->db->where('id', $sale_item_id)->delete('sale_items');
        echo json_encode(['status' => 'success', 'message' => 'Order item removed.']);
    }
}
