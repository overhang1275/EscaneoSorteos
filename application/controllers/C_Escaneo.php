<?php

defined('BASEPATH') or exit('No direct script access allowed');

class C_Escaneo extends CI_Controller
{

	function __construct()
	{
		parent::__construct();

		if (!$this->session->userdata('login')) {
			//redirect(app_url());
			redirect(app_url());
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
			foreach ($contrasenias as $user => $pass) {
				if ($json_php->token === $pass) {
					$data['desbloqueo'] = $user;
					$this->M_Escaneo->insertErrorData($data);
					$res = 1;
					break;
				}
			}

			// Si es error de "Daño", se actualizan registros
			if ($data['tipo_error'] === 'Daño') {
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
	/*function unlockScreen()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		$res = null;
		$contrasenias = $this->getSupervisorTokens();


		$data['tipo_error'] = $json_php->{'error'};
		$data['id_usuario'] = $this->session->userdata('uid');
		$data['cartera_escaneada'] = $json_php->{'wallet'};
		$data['folio_escaneado'] = $json_php->ticket;
		//validar que folio existe en cartera

		$contadorE = $this->M_Escaneo->existFolioinWallet($data['folio_escaneado'], $data['cartera_escaneada']);

		if ($contadorE == 10) {
			if ($data['tipo_error'] == 'Daño' || $data['tipo_error'] == 'Acomodo' || $data['tipo_error'] == 'VDuplicado' || $data['tipo_error'] == 'FDuplicado') {

				foreach ($contrasenias as $user => $pass) {
					if ($json_php->{'token'} == $pass) {
						$res = 1;
						$data['desbloqueo'] = $user;
						$this->M_Escaneo->insertErrorData($data);

						break;
					} else {
						$res = 2;
					}
				}


				//si error = daño registrar eb tb_repo y actuatlizar tb_tickets
				if ($data['tipo_error'] == 'Daño') {
					$data2['id_usuario'] = $data['id_usuario'];
					$data2['cartera_solicitada'] = $data['cartera_escaneada'];
					$data2['folio_disparador'] = $data['folio_escaneado'];
					$this->M_Escaneo->updateFail($data['cartera_escaneada'], $data['folio_escaneado']);
					$this->M_Escaneo->insertReposData($data2);
					$res = 4;
					$this->sendEmail("Solicito la reposiciones de los boletos\n");
				}
			} else {
				$res = 3;
			}
		} else if ($contadorE == 0) {
			foreach ($contrasenias as $user => $pass) {
				if ($json_php->{'token'} == $pass) {
					$data['desbloqueo'] = $user;
					$res = 1;
					$this->M_Escaneo->insertErrorData($data);
				} else {
					$res = 2;
				}
			}
		}


		echo $res;
	}*/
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
		$wallet = $json_php->wallet;
		// Obtener la cantidad de boletos escaneados y totales
		$total_ticket_scan = $this->M_Escaneo->getCountTicketsPerWalletScan($wallet);
		$total_tickets = $this->M_Escaneo->getCountTicketsPerWallet($wallet);

		// Si no hay boletos en la cartera, significa que no existe
		if ($total_tickets === 0) {
			echo json_encode(["status" => "error", "message" => "No se encontró la cartera", "wallet" => $wallet]);
			return;
		}

		// Si todos los boletos han sido escaneados, mostrar mensaje de éxito
		if ($total_ticket_scan == $total_tickets) {
			echo json_encode(["status" => "success", "message" => "Todos los boletos de la cartera han sido escaneados"]);
			return;
		}

		// Obtener los tickets pendientes
		$query = $this->M_Escaneo->getTicketsPerWallet($wallet);

		// Si hay tickets pendientes, devolverlos en formato JSON
		if (!empty($query)) {
			echo json_encode(["status" => "success", "data" => $query]);
		} else {
			echo json_encode(["status" => "error", "message" => "No hay boletos pendientes en la cartera", "wallet" => $wallet]);
		}
	}

	function validateScannedTickets()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		$se_escaneo = $this->M_Escaneo->validateScannedTickets(
			$json_php->escaneado,
			$json_php->wallet
		);

		if (!empty($se_escaneo)) {
			echo json_encode($se_escaneo);
		} else {
			echo json_encode(["status" => "error", "message" => "no found"]);
		}
	}
	function sendEmail($mensaje)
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
	function dsgfkhgs()
	{
		$datos_bd = $this->M_Escaneo->getAllRepos();

		$allData = 'control,folio,cartera<br>';
		foreach ($datos_bd as $obj) {
			$allData = $allData . str_pad($obj->control, 5, "0", STR_PAD_LEFT) . ',' . $obj->folios . ',' . $obj->cartera . '<br />';
		}

		/*  foreach($datos_bd as $key=>$value){
				 $allData+= $key->control.','.$key->folios.','.$key->cartera.'<br>';
			  }  */
		echo $allData;
	}

	function updateScannedTickets()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		$data['se_escaneo'] = 'SI';
		$data['id_usuario'] = $this->session->userdata('uid');
		$this->M_Escaneo->updateScannedTickets($data, $json_php->{'folio'});
	}
	function getMinControlTicket()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);
		echo $this->M_Escaneo->getMinControlTicket($json_php->{'wallet'});
	}
	function getControlTicket()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);
		echo $this->M_Escaneo->getControlTicket($json_php->{'folio'});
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
