<?php

defined('BASEPATH') or exit('No direct script access allowed');

class C_Escaneo extends CI_Controller
{
	private $incidenceTypes = array();

	function __construct()
	{
		parent::__construct();
		$this->config->load('scanner');
		$this->incidenceTypes = $this->config->item('scanner_incidents') ?: array();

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
		$this->load->view('v_dashboard', array('scanner_incidents' => $this->incidenceTypes));
	}

	function unlockScreen()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		if (!$json_php) {
			echo json_encode(["status" => "error", "message" => "Datos inválidos"]);
			return;
		}

		$type = trim((string) ($json_php->error ?? ''));
		$wallet = trim((string) ($json_php->wallet ?? ''));
		$folio = trim((string) ($json_php->ticket ?? ''));
		if (!array_key_exists($type, $this->incidenceTypes)) {
			echo json_encode(array('status' => 3, 'message' => 'Tipo de incidencia inválido'));
			return;
		}
		if ($wallet === '' || strlen($wallet) > 15 || $folio === '' || strlen($folio) > 15) {
			echo json_encode(array('status' => 3, 'message' => 'Faltan datos obligatorios'));
			return;
		}

		$alias = $this->findSupervisorAlias($this->getSupervisorTokens(), (string) ($json_php->token ?? ''));
		if ($alias === NULL) {
			echo json_encode(array('status' => 2, 'message' => 'Token inválido'));
			return;
		}

		$data = array(
			'tipo_error' => $type,
			'id_usuario' => $this->session->userdata('uid'),
			'cartera_escaneada' => $wallet,
			'folio_escaneado' => $folio,
			'desbloqueo' => $alias
		);
		$ticketCount = $this->M_Escaneo->existFolioinWallet($folio, $wallet);
		$status = 3;

		if ($ticketCount === 10 || $ticketCount === 0) {
			$this->M_Escaneo->insertErrorData($data);
			$status = 1;
		}

		// El daño físico sí genera reposición; las otras incidencias solo se registran.
		if ($ticketCount === 10 && $type === 'Daño') {
			$replacement = array(
				'id_usuario' => $data['id_usuario'],
				'cartera_solicitada' => $wallet,
				'folio_disparador' => $folio
			);
			$this->M_Escaneo->updateFail($wallet, $folio);
			$this->M_Escaneo->insertReposData($replacement);
			$this->sendEmail("Solicito la reposición de los boletos\n");
			$status = 4;
		}

		echo json_encode(array('status' => $status));
	}
	private function findSupervisorAlias($tokens, $providedToken)
	{
		if ($providedToken === '') {
			return NULL;
		}
		foreach ($tokens as $alias => $token) {
			if (hash_equals((string) $token, $providedToken)) {
				return $alias;
			}
		}
		return NULL;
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
