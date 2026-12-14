<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class C_Login extends CI_Controller {


	public function loging()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);
		if (!is_object($json_php) || !isset($json_php->user, $json_php->pass)) {
			echo "Datos de acceso inválidos.";
			return;
		}

		$this->ensureNoScanUser();
		$this->db->where('id_usuario', 0);
		$this->db->where('user', 'no_scan');
		$this->db->where('role', 'no_scan');
		$hasOnlyReservedUser = $this->db->count_all_results('tb_usuarios') === 1
			&& $this->db->count_all('tb_usuarios') === 1;
		if ($hasOnlyReservedUser) {
			$bootstrap = $this->createInitialAdmin();
			if (!$bootstrap['ok']) {
				echo $bootstrap['message'];
				return;
			}
		}

		$fila = $this->M_login->isUser($json_php->user);

		if ($fila != null && $fila->role !== 'no_scan') {
			$storedPassword = (string) $fila->pass;
			$plainPassword = (string) $json_php->pass;
			$validPassword = password_verify($plainPassword, $storedPassword);
			$legacyPassword = strlen($storedPassword) === 32 && hash_equals(strtolower($storedPassword), md5($plainPassword));
			if ($validPassword || $legacyPassword) {
				if ($legacyPassword) {
					$this->db->where('id_usuario', $fila->id_usuario);
					$this->db->update('tb_usuarios', array('pass' => password_hash($plainPassword, PASSWORD_DEFAULT)));
				}
				echo "Redireccionando..........";
				$data['uid'] = $fila->id_usuario;
				$data['user'] = $fila->user;
				$data['tipo'] = $fila->role;
				$data['login'] = true;
				$this->session->set_userdata($data);
			} else {
				echo "La contraseña es incorrecta.";
			}
		} else {
			echo "El usuario no existe en el sistema.";
		}
	}

	private function createInitialAdmin()
	{
		$username = trim((string) getenv('INITIAL_ADMIN_USER'));
		$password = (string) getenv('INITIAL_ADMIN_PASSWORD');
		if ($username === '' || $password === '') {
			return array(
				'ok' => false,
				'message' => 'Solo existe la cuenta reservada 0000. Configura INITIAL_ADMIN_USER e INITIAL_ADMIN_PASSWORD en .env para crear el administrador inicial.'
			);
		}
		if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/D', $username) || strlen($password) < 12 || strlen($password) > 100) {
			return array(
				'ok' => false,
				'message' => 'La configuración del administrador inicial es inválida: el usuario debe tener 3–50 caracteres y la contraseña al menos 12.'
			);
		}

		$originalDbDebug = $this->db->db_debug;
		$this->db->db_debug = false;
		$created = $this->db->insert('tb_usuarios', array(
			'id_usuario' => 1,
			'user' => $username,
			'pass' => password_hash($password, PASSWORD_DEFAULT),
			'role' => 'Admin'
		));
		$this->db->db_debug = $originalDbDebug;

		if ($created || $this->db->count_all('tb_usuarios') > 1) {
			return array('ok' => true, 'message' => '');
		}
		return array(
			'ok' => false,
			'message' => 'No se pudo crear el administrador inicial. Revisa la conexión con la base de datos.'
		);
	}

	private function ensureNoScanUser()
	{
		$this->db->where('id_usuario', 0);
		$existing = $this->db->get('tb_usuarios')->row();
		if ($existing) {
			if ($existing->user !== 'no_scan' || $existing->role !== 'no_scan' || $existing->pass !== null) {
				$originalDbDebug = $this->db->db_debug;
				$this->db->db_debug = false;
				$this->db->where('id_usuario', 0);
				$this->db->update('tb_usuarios', array(
					'user' => 'no_scan',
					'pass' => null,
					'role' => 'no_scan'
				));
				$this->db->db_debug = $originalDbDebug;
			}
			return;
		}

		$originalDbDebug = $this->db->db_debug;
		$this->db->db_debug = false;
		$this->db->insert('tb_usuarios', array(
			'id_usuario' => 0,
			'user' => 'no_scan',
			'pass' => null,
			'role' => 'no_scan'
		));
		$this->db->db_debug = $originalDbDebug;
	}

	public function logout(){
		$this->session->sess_destroy();
		echo"Saliendo";
	}
}

    /* End of file  C_Login.php */
