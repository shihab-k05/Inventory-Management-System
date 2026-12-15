<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Users extends CI_Controller {

    public function __construct() {
        parent::__construct();
        if (!$this->session->userdata('user_id')) {
            redirect('login');
        }
    }

    private function hasPermission($action) {
        $user_id = $this->session->userdata('user_id');
        $col  = 'can_' . $action;
        $perm = $this->db->get_where('permissions', ['user_id' => $user_id, 'module' => 'users'])->row();
        return ($perm && $perm->$col == 1);
    }

    public function index() {
        if (!$this->hasPermission('view')) {
            show_error('You do not have permission to view this page.', 403);
        }

        $data['page_title']  = 'Users';
        $data['page_view']   = 'users/index';

        $data['user_name']   = $this->session->userdata('user_name');
        $data['user_role']   = $this->session->userdata('user_role');
        $data['permissions'] = $this->db->get_where('permissions', ['user_id' => $this->session->userdata('user_id')])->result();
        $data['users']       = $this->db->get('users')->result();

        $this->load->view('layouts/main_page', $data);
    }

    // Save new user (AJAX)
    public function save() {
        if (!$this->hasPermission('add')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $email    = $this->input->post('email');
        $existing = $this->db->get_where('users', ['email' => $email])->row();
        if ($existing) {
            echo json_encode(['status' => 'error', 'message' => 'Email already exists']); return;
        }
        $this->db->insert('users', [
            'name'     => $this->input->post('name'),
            'email'    => $email,
            'password' => password_hash($this->input->post('password'), PASSWORD_DEFAULT),
            'role'     => $this->input->post('role'),
            'status'   => 1,
        ]);
        echo json_encode(['status' => 'success', 'message' => 'User added successfully']);
    }

    // Get single user for edit modal (AJAX) - excludes password
    public function edit($id) {
        $this->db->select('id, name, email, role, status');
        $user = $this->db->get_where('users', ['id' => $id])->row();
        echo json_encode($user);
    }

    // Update user (AJAX)
    public function update() {
        if (!$this->hasPermission('edit')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        $id   = $this->input->post('id');
        $data = [
            'name'   => $this->input->post('name'),
            'email'  => $this->input->post('email'),
            'role'   => $this->input->post('role'),
            'status' => $this->input->post('status'),
        ];
        $password = $this->input->post('password');
        if (!empty($password)) {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $this->db->where('id', $id)->update('users', $data);
        echo json_encode(['status' => 'success', 'message' => 'User updated successfully']);
    }

    // Delete user (AJAX)
    public function delete($id) {
        if (!$this->hasPermission('delete')) {
            echo json_encode(['status' => 'error', 'message' => 'Permission denied']); return;
        }
        if ($id == $this->session->userdata('user_id')) {
            echo json_encode(['status' => 'error', 'message' => 'You cannot delete yourself']); return;
        }
        $this->db->where('id', $id)->delete('users');
        echo json_encode(['status' => 'success', 'message' => 'User deleted']);
    }
}
