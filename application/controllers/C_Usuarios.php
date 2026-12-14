<?php
defined('BASEPATH') or exit('No direct script access allowed');

class C_Usuarios extends CI_Controller
{
    private $roles = array('Escaneo', 'Admin', 'supervisor', 'no_scan');

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login')) {
            redirect(app_url());
        }
    }

    public function index()
    {
        if (!$this->requireAdmin()) return;

        $token = $this->session->userdata('users_csrf');
        if (!$token) {
            $token = bin2hex(random_bytes(24));
            $this->session->set_userdata('users_csrf', $token);
        }

        $this->db->select('id_usuario, user, role');
        $this->db->from('tb_usuarios');
        $this->db->order_by('id_usuario', 'ASC');
        $users = $this->db->get()->result();

        $this->load->view('v_usuarios', array(
            'active_nav' => 'users',
            'csrf_token' => $token,
            'users' => $users,
            'message' => $this->session->flashdata('users_message'),
            'message_type' => $this->session->flashdata('users_message_type') ?: 'info',
            'roles' => $this->roles
        ));
    }

    public function create()
    {
        if (!$this->requireAdmin()) return;
        if (!$this->validPostToken()) {
            $this->flashMessage('La solicitud expiró. Recarga la página e inténtalo de nuevo.', 'danger');
            redirect(app_url('Usuarios'));
            return;
        }

        $username = trim((string) $this->input->post('user', TRUE));
        $password = (string) $this->input->post('password', FALSE);
        $role = (string) $this->input->post('role', TRUE);

        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/D', $username)) {
            $this->flashMessage('El usuario debe tener de 3 a 50 caracteres: letras, números, punto, guion o guion bajo.', 'danger');
            redirect(app_url('Usuarios'));
            return;
        }
        if (strlen($password) < 8 || strlen($password) > 100) {
            $this->flashMessage('La contraseña debe tener al menos 8 caracteres y no superar 100.', 'danger');
            redirect(app_url('Usuarios'));
            return;
        }
        if (!in_array($role, $this->roles, true)) {
            $this->flashMessage('Selecciona un rol válido.', 'danger');
            redirect(app_url('Usuarios'));
            return;
        }

        $this->db->where('user', $username);
        if ($this->db->count_all_results('tb_usuarios') > 0) {
            $this->flashMessage('Ese nombre de usuario ya está registrado.', 'danger');
            redirect(app_url('Usuarios'));
            return;
        }

        $usedIds = array();
        foreach ($this->db->select('id_usuario')->get('tb_usuarios')->result() as $row) {
            $usedIds[(int) $row->id_usuario] = true;
        }
        $newId = 0;
        for ($candidate = 1; $candidate <= 9999; $candidate++) {
            if (!isset($usedIds[$candidate])) {
                $newId = $candidate;
                break;
            }
        }
        if ($newId === 0) {
            $this->flashMessage('No quedan identificadores disponibles para usuarios.', 'danger');
            redirect(app_url('Usuarios'));
            return;
        }

        $originalDbDebug = $this->db->db_debug;
        $this->db->db_debug = false;
        $created = $this->db->insert('tb_usuarios', array(
            'id_usuario' => $newId,
            'user' => $username,
            'pass' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role
        ));
        $this->db->db_debug = $originalDbDebug;

        if (!$created) {
            $this->flashMessage('No se pudo crear el usuario. Verifica que el identificador o nombre no se hayan ocupado.', 'danger');
            redirect(app_url('Usuarios'));
            return;
        }

        $this->flashMessage('Usuario creado. Su identificador es ' . str_pad((string) $newId, 4, '0', STR_PAD_LEFT) . '.', 'success');
        redirect(app_url('Usuarios'));
    }

    private function requireAdmin()
    {
        if ($this->session->userdata('tipo') === 'Admin') return true;
        $this->output->set_status_header(403);
        $this->load->view('v_permission_denied');
        return false;
    }

    private function validPostToken()
    {
        $sessionToken = $this->session->userdata('users_csrf');
        $postToken = $this->input->post('csrf_token');
        return is_string($sessionToken) && is_string($postToken) && hash_equals($sessionToken, $postToken);
    }

    private function flashMessage($message, $type)
    {
        $this->session->set_flashdata('users_message', $message);
        $this->session->set_flashdata('users_message_type', $type);
    }
}
