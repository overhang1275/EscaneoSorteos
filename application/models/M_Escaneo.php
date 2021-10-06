<?php 

defined('BASEPATH') OR exit('No direct script access allowed');
                        
class M_Escaneo extends CI_Model {
                        
//UPDATE tb_tickets SET se_escaneo  = ? WHERE folios = ? AND se_escaneo = ?
public function updateScannedTickets($data,$where){
	$this->db->set('fecha_escaneado', 'NOW()', FALSE);
	$this->db->set('hora_escaneado', 'NOW()', FALSE);
	$this->db->where('se_escaneo','NO');
	$this->db->where('folios',$where);
	return $this->db->update('tb_tickets',$data);                        
}
public function updateFail($cartera,$folio){
	$data['se_escaneo']="REPO";
	$this->db->where('cartera',$cartera);
	$this->db->where('folios',$folio);
	return $this->db->update('tb_tickets',$data);                        
}
//SELECT * FROM tb_tickets WHERE cartera = ? ORDER BY control ASC
public function getTicketsPerWallet($where){
	$this->db->where('cartera', $where);
	$this->db->order_by('boleto', "ASC");
	$query = $this->db->get('tb_tickets');
	return $query->result();
}
public function getCountTicketsPerWalletScan($where){
	$this->db->select('COUNT(se_escaneo) as scan');
	$this->db->where('se_escaneo', "SI");
	$this->db->where('cartera', $where);
	$this->db->order_by('boleto', "ASC");
	$query = $this->db->get('tb_tickets')->row()->scan;
	return intval($query);
}

public function existFolioinWallet($boleto,$cartera){
	$this->db->select('COUNT(boleto) as existe');
	$this->db->where('boleto', $boleto);
	$this->db->where('cartera', $cartera);
	$query = $this->db->get('tb_tickets')->row()->existe;
	return intval($query);
}
public function getCountTicketsPerWallet($where){
	$this->db->select('COUNT(se_escaneo) as scan');
	$this->db->where('cartera', $where);
	$this->db->order_by('boleto', "ASC");
	$query = $this->db->get('tb_tickets')->row()->scan;
	return intval($query);
}

//SELECT se_escaneo FROM tb_tickets WHERE folios =?       
//validar que sea con folio y cartera               
public function validateScannedTickets($folio,$wallet){
	$this->db->where('folios',$folio);
	$this->db->where('cartera',$wallet);
	$this->db->select('se_escaneo');
	$query = $this->db->get('tb_tickets');
	return $query->result();
}
//SELECT COUNT(se_escaneo) FROM tb_tickets WHERE se_escaneo =? AND cartera = ? 
public function countScannedTickets($where){
	$this->db->where('cartera',$where);
	$this->db->where('se_escaneo','SI');
	$this->db->select('count(se_escaneo) as scan');
	$query = $this->db->get('tb_tickets')->row()->scan;
	return intval($query);
}
//SELECT folios FROM tb_tickets WHERE control = ? 
public function validateConsecutiveTicket($where){
	$this->db->where('control',$where);
	$this->db->select('folios');
	$query = $this->db->get('tb_tickets');
	return $query;
}
//SELECT control FROM tb_tickets WHERE folios = ?
public function getControlTicket($where){
	$this->db->where('folios',$where);
	$this->db->select('control');
	$query = $this->db->get('tb_tickets')->row()->control;
	return $query;
}
//SELECT min(control) FROM tb_tickets WHERE cartera = ? and se_escaneo = ?
public function getMinControlTicket($where){
	$this->db->where('cartera',$where);
	$this->db->where('se_escaneo','NO');
	$this->db->select('min(control) as control');
	$query = $this->db->get('tb_tickets')->row()->control;
	return intval($query);
}
public function insertErrorData($data){
	$this->db->set('hora_error', 'NOW()', FALSE);
	$this->db->set('fecha_error', 'NOW()', FALSE);
	$this->db->insert('tb_errores', $data);
}
public function insertReposData($data){
	$this->db->set('fecha_solicitud', 'NOW()', FALSE);
	$this->db->set('hora_solicitud', 'NOW()', FALSE);
	$this->db->insert('tb_repos', $data);
}

public function getCountRepos(){
	$this->db->select('COUNT(se_escaneo) as scan');
	$this->db->from('tb_tickets');
	$this->db->join('tb_repos','tb_repos.folio_disparador=tb_tickets.folios','inner');
	$this->db->where('se_escaneo',"REPO");
	$this->db->where('tb_repos.status',"ESPERA");
	$query = $this->db->get()->row()->scan;
	return intval($query);
}
public function getAllRepos(){
	$this->db->select('control,folios,cartera');
	$this->db->from('tb_tickets');
	$this->db->join('tb_repos','tb_repos.folio_disparador=tb_tickets.folios','inner');
	$this->db->where('se_escaneo',"REPO");
	$this->db->where('tb_repos.status',"ESPERA");
	$query = $this->db->get()->result();
	return $query;
}
public function updateSentEmailData(){
	$data['status']='EMAIL';
	$this->db->where('status',"ESPERA");
	return $this->db->update('tb_repos',$data); 
}
}
                        
/* End of file M_Escaneo.php */
    
                        