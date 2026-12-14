<?php

defined('BASEPATH') or exit('No direct script access allowed');

class C_Escaneo extends CI_Controller
{

	function __construct()
	{
		parent::__construct();

		if (!$this->session->userdata('login')) {
			redirect(app_url());
			return;
		}
		if ($this->session->userdata('tipo') === 'supervisor') {
			redirect(app_url('Reportes'));
			return;
		}
		if (!in_array($this->session->userdata('tipo'), array('Escaneo', 'Admin'), true)) {
			redirect(app_url());
			return;
		}
	}
	public function index()
	{
		$this->load->view('v_dashboard');
	}

	function unlockScreen()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		if (!$json_php) {
			echo json_encode(["status" => "error", "message" => "Datos inválidos"]);
			return;
		}

		$contrasenias = $this->getSupervisorTokens();

		$data = [
			'tipo_error' => $json_php->error ?? "",
			'id_usuario' => $this->session->userdata('uid'),
			'cartera_escaneada' => $json_php->wallet ?? "",
			'folio_escaneado' => $json_php->ticket ?? ""
		];

		// Validar que los datos no estén vacíos
		if (empty($data['tipo_error']) || empty($data['cartera_escaneada']) || empty($data['folio_escaneado'])) {
			echo json_encode(["status" => "error", "message" => "Faltan datos obligatorios"]);
			return;
		}

		$contadorE = $this->M_Escaneo->existFolioinWallet($data['folio_escaneado'], $data['cartera_escaneada']);
		$res = 3; // Código por defecto (error)

		if ($contadorE == 10 && in_array($data['tipo_error'], ['Daño', 'Acomodo', 'VDuplicado', 'FDuplicado','Lectura', 'acomodo', 'vduplicado', 'fduplicado','lectura','acomodo'])) {
			$authorized = false;
			foreach ($contrasenias as $user => $pass) {
				if ($json_php->token === $pass) {
					$data['desbloqueo'] = $user;
					$this->M_Escaneo->insertErrorData($data);
					$res = 1;
					$authorized = true;
					break;
				}
			}

			// Solo solicitar reposición después de validar un token.
			if ($authorized && $data['tipo_error'] === 'Daño') {
				$data2 = [
					'id_usuario' => $data['id_usuario'],
					'cartera_solicitada' => $data['cartera_escaneada'],
					'folio_disparador' => $data['folio_escaneado']
				];
				$this->M_Escaneo->updateFail($data['cartera_escaneada'], $data['folio_escaneado']);
				$this->M_Escaneo->insertReposData($data2);
				$this->sendEmail("Solicito la reposición de los boletos\n");
				$res = 4;
			}
		} elseif ($contadorE == 0) {
			foreach ($contrasenias as $user => $pass) {
				if ($json_php->token === $pass) {
					$data['desbloqueo'] = $user;
					$this->M_Escaneo->insertErrorData($data);
					$res = 1;
					break;
				}
			}
		}

		echo json_encode(["status" => $res]);
	}
	private function getSupervisorTokens()
	{
		$configuredTokens = getenv('SCANNER_OVERRIDE_TOKENS');
		if (!is_string($configuredTokens) || trim($configuredTokens) === '') {
			return array();
		}

		$tokens = array();
		foreach (explode(',', $configuredTokens) as $entry) {
			$parts = explode(':', trim($entry), 2);
			if (count($parts) !== 2) {
				continue;
			}

			$alias = trim($parts[0]);
			$token = trim($parts[1]);
			if ($alias !== '' && preg_match('/^[a-zA-Z0-9_-]{1,50}$/D', $alias) && $token !== '') {
				$tokens[$alias] = $token;
			}
		}

		return $tokens;
	}

	public function getTicketsPerWallet()
	{
		// Leer y decodificar el JSON de la petición
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		// Validar si el JSON es correcto y tiene la propiedad "wallet"
		if (!$json_php || !isset($json_php->wallet)) {
			echo json_encode(["status" => "error", "message" => "Parámetros inválidos"]);
			return;
		}
		$wallet = trim((string) $json_php->wallet);
		if ($wallet === '' || strlen($wallet) > 15) {
			echo json_encode(["status" => "error", "message" => "Cartera inválida"]);
			return;
		}

		$tickets = $this->M_Escaneo->getTicketsPerWallet($wallet);
		if (empty($tickets)) {
			echo json_encode(["status" => "error", "message" => "No se encontró la cartera", "wallet" => $wallet]);
			return;
		}

		$walletComplete = true;
		foreach ($tickets as $ticket) {
			if ($ticket->se_escaneo !== 'SI') {
				$walletComplete = false;
				break;
			}
		}
		if ($walletComplete) {
			echo json_encode(["status" => "success", "message" => "Todos los boletos de la cartera han sido escaneados"]);
			return;
		}

		echo json_encode(["status" => "success", "data" => $tickets]);
	}

	public function scanTicket()
	{
		$request = json_decode($this->input->raw_input_stream, true);
		if (!is_array($request) || !isset($request['wallet'], $request['folio'])) {
			$this->output->set_status_header(400);
			$this->output->set_content_type('application/json')->set_output(json_encode(array('status' => 'invalid_request')));
			return;
		}

		$wallet = trim((string) $request['wallet']);
		$folio = trim((string) $request['folio']);
		if ($wallet === '' || strlen($wallet) > 15 || $folio === '' || strlen($folio) > 15) {
			$this->output->set_status_header(400);
			$this->output->set_content_type('application/json')->set_output(json_encode(array('status' => 'invalid_request')));
			return;
		}

		$result = $this->M_Escaneo->scanNextTicket(
			$wallet,
			$folio,
			$this->session->userdata('uid')
		);
		$this->output->set_content_type('application/json')->set_output(json_encode($result));
	}

	private function sendEmail($mensaje)
	{

		$conteo_repos = $this->M_Escaneo->getCountRepos();

		if ($conteo_repos == 2) {
			$datos_bd = $this->M_Escaneo->getAllRepos();
			$allData = 'control,folio,cartera<br>';
			foreach ($datos_bd as $obj) {
				$allData = $allData . $obj->control . ',' . $obj->folios . ',' . $obj->cartera . '<br />';
			}
			$this->load->config('email');
			$this->load->library('email');
			$from = $this->config->item('smtp_user');
			$this->email->set_newline("\r\n");
			$this->email->from($from, "REPOS TEC");
			$destinatario = getenv('REPOSICIONES_EMAIL_TO') ?: '';
			if ($destinatario === '') {
				return;
			}
			$this->email->to($destinatario);
			$this->email->subject(date("Y/m/d") . " - Solicitud de repocisión");
			$this->email->message($mensaje . '<br>' . $allData);
			if ($this->email->send()) {
				$datos_bd = $this->M_Escaneo->updateSentEmailData();
			}
		}
	}
public function registrarIntentoSalto()
{
    $json = json_decode($this->input->raw_input_stream, true);

    $data = [
        "wallet" => $json['wallet'] ?? '',
        "folio"  => $json['folio'] ?? '',
        "motivo" => $json['motivo'] ?? 'Desconocido',
		"id_usuario" => $this->session->userdata('uid')
    ];


    $this->M_Escaneo->insertSaltoPopup($data);
}
}

    /* End of file  Escaneo.php */
