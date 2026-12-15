<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {

    public function __construct() {
        parent::__construct();
    }

    // Show login page
    public function index() {
        // If already logged in, go to dashboard
        if ($this->session->userdata('user_id')) {
            redirect('dashboard');
        }
        $this->load->view('auth/login');
    }

    // Handle login form submit (AJAX)
    public function login() {
        $email    = $this->input->post('email');
        $password = $this->input->post('password');

        // Find user by email
        $user = $this->db->get_where('users', ['email' => $email, 'status' => 1])->row();

        if ($user && password_verify($password, $user->password)) {
            // Save user data in session
            $this->session->set_userdata([
                'user_id'   => $user->id,
                'user_name' => $user->name,
                'user_email'=> $user->email,
                'user_role' => $user->role,
            ]);
            echo json_encode(['status' => 'success', 'message' => 'Login successful']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Invalid email or password']);
        }
    }

    // Logout - clear session
    public function logout() {
        $this->session->sess_destroy();
        redirect('login');
    }
}
