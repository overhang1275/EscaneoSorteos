<?php

defined('BASEPATH') or exit('No direct script access allowed');

class C_Escaneo extends CI_Controller
{

	function __construct()
	{
		parent::__construct();

		if (!$this->session->userdata('login')) {
			//redirect(base_url());
			redirect(base_url());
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

		$res = null;
		$contrasenias = array(
			"Eddy" => "123",
			"Victor.a" => "aLbM4R4Vnz4drxtJG5vj77SZHYaErx"
		);


		$data['tipo_error'] = $json_php->{'error'};
		$data['id_usuario'] = $this->session->userdata('uid');
		$data['cartera_escaneada'] = $json_php->{'wallet'};
		$data['folio_escaneado'] = $json_php->ticket;
		//validar que folio existe en cartera

		$contadorE=$this->M_Escaneo->existFolioinWallet($data['folio_escaneado'],$data['cartera_escaneada']);

		if($contadorE==10){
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
		}else if($contadorE ==0){
			foreach ($contrasenias as $user => $pass) {
				if ($json_php->{'token'} == $pass) {
					$data['desbloqueo'] = $user;
					$res=1;
					$this->M_Escaneo->insertErrorData($data);
				}
				else {
					$res = 2;
				}
			}
			
			
		}
		

		echo $res;
	}
	public function getTicketsPerWallet()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		$total_ticket_scan = $this->M_Escaneo->getCountTicketsPerWalletScan($json_php->{'wallet'});
		$total_tickets = $this->M_Escaneo->getCountTicketsPerWallet($json_php->{'wallet'});
		if ($total_ticket_scan == $total_tickets) {
			echo "wallet completed successfully";
		} else {
			$query = $this->M_Escaneo->getTicketsPerWallet($json_php->{'wallet'}); //04791
			//$query = ['1','2','3','4','5','6','7','8','9'];
			//foreach($query -> result() as $row){}
			if (count($query) != 0) {
				echo json_encode($query);
				//{d1:1,d2:2}
			} else {
				echo "No se encontro la cartera: " . $json_php->{'wallet'}; //04791
			}
		}
	}

	function validateScannedTickets()
	{
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);
		$se_escaneo = $this->M_Escaneo->validateScannedTickets($json_php->{'escaneado'}, $json_php->{'wallet'});
		if (count($se_escaneo) != 0) {
			echo json_encode($se_escaneo);
			//{d1:1,d2:2}
		} else {
			echo "no found";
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
			$this->email->to('sistemas@computerforms.com.mx');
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
			$allData = $allData . str_pad($obj->control,5,"0",STR_PAD_LEFT) . ',' . $obj->folios . ',' . $obj->cartera . '<br />';
		}

		/*  foreach($datos_bd as $key=>$value){
				 $allData+= $key->control.','.$key->folios.','.$key->cartera.'<br>';
			  }  */
		echo $allData;
	}

	function updateScannedTickets(){
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);

		$data['se_escaneo'] = 'SI';
		$data['id_usuario'] = $this->session->userdata('uid');
		$this->M_Escaneo->updateScannedTickets($data,$json_php->{'folio'});

	}
	function getMinControlTicket(){
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);
		echo $this->M_Escaneo->getMinControlTicket($json_php->{'wallet'});
	}
	function getControlTicket(){
		$json_raw = file_get_contents('php://input');
		$json_php = json_decode($json_raw);
		echo $this->M_Escaneo->getControlTicket($json_php->{'folio'});
	}
}
        
    /* End of file  Escaneo.php */
