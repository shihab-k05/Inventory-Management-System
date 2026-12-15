<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Permissions extends CI_Controller
{

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function getModules()
    {
        return [
            'dashboard',
            'users',
            'permissions',
            'categories',
            'subcategories',
            'items',
            'units',
            'customers',
            'stockin',
            'stockout',
            'saleout',
            'sales',
        ];
    }

    private function hasPermission($action)
    {
        $user_id = $this->session->userdata('user_id');
        $col = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'permissions'])->row();
        return ($perm && $perm->$col == 1);
    }

    private function buildPermissionRows($user_id)
    {
        $permissions = $this->db->where('user_id', $user_id)->get('permissions')->result();
        $map = [];
        foreach ($permissions as $permission) {
            $map[$permission->module] = $permission;
        }

        $rows = [];
        foreach ($this->getModules() as $module) {
            $perm = isset($map[$module]) ? $map[$module] : null;
            $rows[] = [
                'id'         => $perm ? $perm->id : null,
                'module'     => $module,
                'can_view'   => $perm ? (int) $perm->can_view   : 0,
                'can_add'    => $perm ? (int) $perm->can_add    : 0,
                'can_edit'   => $perm ? (int) $perm->can_edit   : 0,
                'can_delete' => $perm ? (int) $perm->can_delete : 0,
            ];
        }
        return $rows;
    }

    public function index()
    {
        if (!$this->hasPermission('view')) {
            show_error('You do not have permission to view this page.', 403);
        }

        $data['page_title']        = 'Permissions';
        $data['page_view']         = 'permissions/index';
        $data['user_name']         = $this->session->userdata('user_name');
        $data['user_role']         = $this->session->userdata('user_role');
        $data['permissions']       = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['users']             = $this->db->select('id, name, email, role')->get('users')->result();
        $data['selected_user_id']  = !empty($data['users']) ? $data['users'][0]->id : 0;
        $data['permission_rows']   = $data['selected_user_id'] ? $this->buildPermissionRows($data['selected_user_id']) : [];
        $data['can_edit_permissions'] = $this->hasPermission('edit');

        $this->load->view('layouts/main_page', $data);
    }

    public function get_user_permissions($user_id = null)
    {
        if (!$this->hasPermission('view')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }
        $user_id = (int) $user_id;
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid user selected']);
            return;
        }
        $user = $this->db->get_where('users', ['id' => $user_id])->row();
        if (!$user) {
            echo json_encode(['status' => 'error', 'message' => 'User not found']);
            return;
        }

        echo json_encode(['status' => 'success', 'data' => $this->buildPermissionRows($user_id)]);
    }

    public function save()
    {
        if (!$this->hasPermission('edit')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']);
            return;
        }

        $user_id = (int) $this->input->post('user_id');
        $permissions = $this->input->post('permissions');
        // permissions may be sent as JSON string from AJAX; decode if necessary
        if (is_string($permissions)) {
            $decoded = json_decode($permissions, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $permissions = $decoded;
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Invalid permissions payload']);
                return;
            }
        }

        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Please select a user']);
            return;
        }

        $user = $this->db->get_where('users', ['id' => $user_id])->row();
        if (!$user) {
            echo json_encode(['status' => 'error', 'message' => 'Selected user does not exist']);
            return;
        }

        $modules = $this->getModules();
        // wrap in transaction to ensure atomicity
        $this->db->trans_start();
        $this->db->where('user_id', $user_id)->delete('permissions');

        if (!empty($permissions) && is_array($permissions)) {
            foreach ($permissions as $perm) {
                // normalize types
                $module = isset($perm['module']) ? (string) $perm['module'] : '';
                if ($module === '' || !in_array($module, $modules, true)) {
                    continue;
                }
                $this->db->insert('permissions', [
                    'user_id'    => $user_id,
                    'module'     => $module,
                    'can_view'   => isset($perm['can_view'])   && (int)$perm['can_view'] === 1 ? 1 : 0,
                    'can_add'    => isset($perm['can_add'])    && (int)$perm['can_add'] === 1 ? 1 : 0,
                    'can_edit'   => isset($perm['can_edit'])   && (int)$perm['can_edit'] === 1 ? 1 : 0,
                    'can_delete' => isset($perm['can_delete']) && (int)$perm['can_delete'] === 1 ? 1 : 0,
                ]);
            }
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            echo json_encode(['status' => 'error', 'message' => 'Database error while saving permissions']);
            return;
        }

        echo json_encode(['status' => 'success', 'message' => 'Permissions updated successfully']);
    }
}
