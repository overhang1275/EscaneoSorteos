<?php

defined('BASEPATH') or exit('No direct script access allowed');

class M_Escaneo extends CI_Model
{

	//UPDATE tb_tickets SET se_escaneo  = ? WHERE folios = ? AND se_escaneo = ?
	public function updateScannedTickets($data, $where)
	{
		$this->db->set('fecha_escaneado', 'NOW()', FALSE);
		$this->db->set('hora_escaneado', 'NOW()', FALSE);
		$this->db->where('se_escaneo', 'NO');
		$this->db->where('folios', $where);
		return $this->db->update('tb_tickets', $data);
	}
	public function updateFail($cartera, $folio)
	{
		$data['se_escaneo'] = "REPO";
		$this->db->where('cartera', $cartera);
		$this->db->where('folios', $folio);
		return $this->db->update('tb_tickets', $data);
	}
	//SELECT * FROM tb_tickets WHERE cartera = ? ORDER BY control ASC
	public function getTicketsPerWallet($where)
	{
		$this->db->where('cartera', $where);
		$this->db->order_by('control', "ASC");
		$query = $this->db->get('tb_tickets');
		return $query->result();
	}
	public function getCountTicketsPerWalletScan($where)
	{
		$this->db->select('COUNT(se_escaneo) as scan');
		$this->db->where('se_escaneo', "SI");
		$this->db->where('cartera', $where);
		$this->db->order_by('boleto', "ASC");
		$query = $this->db->get('tb_tickets')->row()->scan;
		return intval($query);
	}

	public function existFolioinWallet($boleto, $cartera)
	{
		$this->db->select('COUNT(boleto) as existe');
		$this->db->where('boleto', $boleto);
		$this->db->where('cartera', $cartera);
		$query = $this->db->get('tb_tickets')->row()->existe;
		return intval($query);
	}
	public function getCountTicketsPerWallet($where)
	{
		$this->db->select('COUNT(se_escaneo) as scan');
		$this->db->where('cartera', $where);
		$this->db->order_by('boleto', "ASC");
		$query = $this->db->get('tb_tickets')->row()->scan;
		return intval($query);
	}

	//SELECT se_escaneo FROM tb_tickets WHERE folios =?
	//validar que sea con folio y cartera
	public function validateScannedTickets($folio, $wallet)
	{
		$this->db->where('folios', $folio);
		$this->db->where('cartera', $wallet);
		$this->db->select('se_escaneo');
		$query = $this->db->get('tb_tickets');
		return $query->result();
	}
	//SELECT COUNT(se_escaneo) FROM tb_tickets WHERE se_escaneo =? AND cartera = ?
	public function countScannedTickets($where)
	{
		$this->db->where('cartera', $where);
		$this->db->where('se_escaneo', 'SI');
		$this->db->select('count(se_escaneo) as scan');
		$query = $this->db->get('tb_tickets')->row()->scan;
		return intval($query);
	}
	//SELECT folios FROM tb_tickets WHERE control = ?
	public function validateConsecutiveTicket($where)
	{
		$this->db->where('control', $where);
		$this->db->select('folios');
		$query = $this->db->get('tb_tickets');
		return $query;
	}
	//SELECT control FROM tb_tickets WHERE folios = ?
	public function getControlTicket($where)
	{
		$this->db->where('folios', $where);
		$this->db->select('control');
		$query = $this->db->get('tb_tickets')->row()->control;
		return $query;
	}
	//SELECT min(control) FROM tb_tickets WHERE cartera = ? and se_escaneo = ?
	public function getMinControlTicket($where)
	{
		$this->db->where('cartera', $where);
		$this->db->where('se_escaneo', 'NO');
		$this->db->select('min(control) as control');
		$query = $this->db->get('tb_tickets')->row()->control;
		return intval($query);
	}
	public function insertErrorData($data)
	{
		$this->db->set('hora_error', 'NOW()', FALSE);
		$this->db->set('fecha_error', 'NOW()', FALSE);
		$this->db->insert('tb_errores', $data);
	}
	public function insertReposData($data)
	{
		$this->db->set('fecha_solicitud', 'NOW()', FALSE);
		$this->db->set('hora_solicitud', 'NOW()', FALSE);
		$this->db->insert('tb_repos', $data);
	}

	public function getCountRepos()
	{
		$this->db->select('COUNT(se_escaneo) as scan');
		$this->db->from('tb_tickets');
		$this->db->join('tb_repos', 'tb_repos.folio_disparador=tb_tickets.folios', 'inner');
		$this->db->where('se_escaneo', "REPO");
		$this->db->where('tb_repos.status', "ESPERA");
		$query = $this->db->get()->row()->scan;
		return intval($query);
	}
	public function getAllRepos()
	{
		$this->db->select('control,folios,cartera');
		$this->db->from('tb_tickets');
		$this->db->join('tb_repos', 'tb_repos.folio_disparador=tb_tickets.folios', 'inner');
		$this->db->where('se_escaneo', "REPO");
		$this->db->where('tb_repos.status', "ESPERA");
		$query = $this->db->get()->result();
		return $query;
	}
	public function updateSentEmailData()
	{
		$data['status'] = 'EMAIL';
		$this->db->where('status', "ESPERA");
		return $this->db->update('tb_repos', $data);
	}

	public function getTotalWallet()
	{
		$this->db->select('count( DISTINCT(cartera)) as total');
		$this->db->from('tb_tickets');
		$query = $this->db->get()->row()->total;
		return intval($query);
	}

	public function getTotalTickets()
	{
		$this->db->select('COUNT(folios) AS total')->from('tb_tickets');
		return (int) $this->db->get()->row()->total;
	}

	public function getTotalWalletScan($status)
	{
		//$this->db->call_function('walletcount',$status);
		//$this->db->query("call walletcount('".$status."')");
		$this->db->select('COUNT(DISTINCT cartera) as Carteras_Escaneadas');
		$this->db->from('tb_tickets');
		$this->db->where('se_escaneo', $status);
		$query = $this->db->get()->row()->Carteras_Escaneadas;
		return intval($query);
	}

	public function getTotalPendingWallets()
	{
		$this->db->select('COUNT(DISTINCT cartera) AS total')
			->from('tb_tickets')
			->where_in('se_escaneo', array('NO', 'REPO'));

		return (int) $this->db->get()->row()->total;
	}

	public function getTotalTicketsScan($status)
	{
		//$this->db->call_function('walletcount',$status);
		//$this->db->query("call walletcount('".$status."')");
		$this->db->select('COUNT(folios) as Boletos_Escaneados');
		$this->db->from('tb_tickets');
		$this->db->where('se_escaneo', $status);
		$query = $this->db->get()->row()->Boletos_Escaneados;
		return intval($query);
	}

	public function getReportOperators()
	{
		return $this->db->distinct()
			->select('u.id_usuario, u.user AS nombre')
			->from('tb_tickets t')
			->join('tb_usuarios u', 'u.id_usuario = t.id_usuario', 'inner')
			->where('t.se_escaneo', 'SI')
			->where('u.role !=', 'no_scan')
			->order_by('u.user', 'ASC')
			->get()
			->result();
	}

	public function getScannedTicketsForReport($filters = array())
	{
		$this->db->select('COUNT(t.folios) AS total')
			->from('tb_tickets t')
			->where('t.se_escaneo', 'SI');
		$this->applyReportFilters($filters, 't.fecha_escaneado', 't.id_usuario');

		return intval($this->db->get()->row()->total);
	}

	public function getDailyScansForReport($filters = array())
	{
		$this->db->select('DATE(t.fecha_escaneado) AS dia, COUNT(t.folios) AS total')
			->from('tb_tickets t')
			->where('t.se_escaneo', 'SI')
			->where('t.fecha_escaneado >', '0000-01-01');
		$this->applyReportFilters($filters, 't.fecha_escaneado', 't.id_usuario');

		return $this->db->group_by('dia')->order_by('dia', 'ASC')->get()->result();
	}

	public function getDailyScansByOperator($filters = array())
	{
		$this->db->select('DATE(t.fecha_escaneado) AS dia, u.id_usuario, u.user AS operador, COUNT(t.folios) AS total')
			->from('tb_tickets t')
			->join('tb_usuarios u', 'u.id_usuario = t.id_usuario', 'inner')
			->where('t.se_escaneo', 'SI')
			->where('t.fecha_escaneado >', '0000-01-01')
			->where('u.role !=', 'no_scan');
		$this->applyReportFilters($filters, 't.fecha_escaneado', 't.id_usuario');

		return $this->db->group_by(array('dia', 'u.id_usuario', 'u.user'))
			->order_by('dia', 'DESC')
			->order_by('u.user', 'ASC')
			->get()
			->result();
	}

	public function getActiveScanDaysForOperators($filters = array())
	{
		$this->db->distinct()
			->select('DATE(t.fecha_escaneado) AS dia')
			->from('tb_tickets t')
			->join('tb_usuarios u', 'u.id_usuario = t.id_usuario', 'inner')
			->where('t.se_escaneo', 'SI')
			->where('t.fecha_escaneado >', '0000-01-01')
			->where('u.role !=', 'no_scan');
		$this->applyReportFilters($filters, 't.fecha_escaneado', NULL);

		return $this->db->order_by('dia', 'DESC')->get()->result();
	}

	public function getPendingTicketsForProjection()
	{
		$this->db->select('COUNT(folios) AS total')
			->from('tb_tickets')
			->where_in('se_escaneo', array('NO', 'REPO'));

		return intval($this->db->get()->row()->total);
	}

	public function getTotalDaysScan($filters = array())
	{
		$this->db->select('COUNT(DISTINCT(t.fecha_escaneado)) AS dias_Escaneados');
		$this->db->from('tb_tickets t');
		$this->db->where('t.se_escaneo', 'SI');
		$this->db->where('t.fecha_escaneado >', '0000-01-01');
		$this->applyReportFilters($filters, 't.fecha_escaneado', 't.id_usuario');
		$query = $this->db->get()->row()->dias_Escaneados;
		return intval($query);
	}

	public function getInitDayScan($filters = array())
	{
		$this->db->select('MIN(t.fecha_escaneado) AS inicio_escaneo');
		$this->db->from('tb_tickets t');
		$this->db->where('t.se_escaneo', 'SI');
		$this->db->where('t.fecha_escaneado >', '0000-01-01');
		$this->applyReportFilters($filters, 't.fecha_escaneado', 't.id_usuario');
		$query = $this->db->get()->row()->inicio_escaneo;
		return $query;
	}

	public function getFinishDayScan($filters = array())
	{
		$this->db->select('MAX(t.fecha_escaneado) AS fin_escaneo');
		$this->db->from('tb_tickets t');
		$this->db->where('t.se_escaneo', 'SI');
		$this->db->where('t.fecha_escaneado >', '0000-01-01');
		$this->applyReportFilters($filters, 't.fecha_escaneado', 't.id_usuario');
		$query = $this->db->get()->row()->fin_escaneo;
		return $query;
	}

	/*public function getTicketsScanPerUser()
	{
		$this->db->select('tb_usuarios.user AS usuario, COUNT(DISTINCT(cartera)) as num_carteras');
		$this->db->from('tb_tickets');
		$this->db->join('tb_usuarios', 'tb_tickets.id_usuario = tb_usuarios.id_usuario', 'inner');
		//$this->db->join('tb_errores', 'tb_errores.id_usuario = tb_usuarios.id_usuario', 'inner');
		$this->db->where('se_escaneo', "si");
		$this->db->group_by('tb_usuarios.user');
		//$this->db->order_by('num_carteras');
		$query = $this->db->get()->result();
		return $query;
	}*/

	public function getTicketsScanPerUser($filters = array())
	{
		$this->db->select('u.user AS usuario, COUNT(t.folios) as num_carteras');
		$this->db->from('tb_tickets t');
		$this->db->join('tb_usuarios u', 't.id_usuario = u.id_usuario', 'inner');
		//$this->db->join('tb_errores', 'tb_errores.id_usuario = tb_usuarios.id_usuario', 'inner');
		$this->db->where('t.se_escaneo', "si");
		$this->db->where('u.role !=', 'no_scan');
		$this->applyReportFilters($filters, 't.fecha_escaneado', 't.id_usuario');
		$this->db->group_by('u.user');
		//$this->db->order_by('num_carteras');
		$query = $this->db->get()->result();
		return $query;
	}
	public function getWalletNoScan()
	{
		$this->db->select('DISTINCT(cartera)');
		$this->db->from('tb_tickets');
		$this->db->where('se_escaneo', "no");
		$this->db->order_by('cartera');
		$query = $this->db->get()->result();
		return $query;
	}

	public function insertSaltoPopup($data)
	{
		$this->ensureSaltoPopupTable();

		$uniqueId = time(); // id basado en timestamp
		$this->db->set('id', $uniqueId);

		$this->db->set('fecha', 'NOW()', FALSE);
		$this->db->insert('tb_salto_popup', $data);

		return $uniqueId;
	}

	public function getErrorIncidents($filters, $limit, $offset)
	{
		$this->db->select('e.id_error, e.fecha_error, e.hora_error, e.id_usuario, u.user AS nombre, e.cartera_escaneada AS wallet, e.folio_escaneado AS folio, e.tipo_error, e.desbloqueo AS desbloqueado_por')
			->from('tb_errores e')
			->join('tb_usuarios u', 'u.id_usuario = e.id_usuario', 'left');
		$this->applyReportFilters($filters, 'e.fecha_error', 'e.id_usuario');
		$this->db->order_by('e.fecha_error', 'DESC')->order_by('e.hora_error', 'DESC')->order_by('e.id_error', 'DESC');
		if ($limit !== NULL) {
			$this->db->limit($limit, $offset);
		}

		return $this->db->get()->result();
	}

	public function getErrorIncidentsByType($filters = array())
	{
		return $this->getErrorIncidentBreakdown('e.tipo_error', 'tipo_error', $filters);
	}

	public function getErrorIncidentsByUnlocker($filters = array())
	{
		return $this->getErrorIncidentBreakdown('e.desbloqueo', 'autorizador', $filters);
	}

	private function getErrorIncidentBreakdown($column, $label, $filters)
	{
		$groupExpression = "COALESCE(NULLIF(TRIM($column), ''), 'Sin dato')";
		$this->db->select($groupExpression . ' AS ' . $label . ', COUNT(*) AS total', FALSE)
			->from('tb_errores e');
		$this->applyReportFilters($filters, 'e.fecha_error', 'e.id_usuario');
		$this->db->group_by($groupExpression, FALSE)->order_by('total', 'DESC')->order_by($label, 'ASC');

		return $this->db->get()->result();
	}

	public function getTotalErrorIncidents($filters = array())
	{
		$this->db->select('COUNT(*) AS total')->from('tb_errores e');
		$this->applyReportFilters($filters, 'e.fecha_error', 'e.id_usuario');
		return (int) $this->db->get()->row()->total;
	}

public function getSaltosPopupPorUsuario($filters = array())
	{
		$this->ensureSaltoPopupTable();

		$this->db->select('u.user AS nombre, s.id_usuario, COUNT(*) AS total_saltos')
			->from('tb_salto_popup s')
			->join('tb_usuarios u', 'u.id_usuario = s.id_usuario', 'left')
			->group_by('s.id_usuario');
		$this->applySaltoPopupFilters($filters);

		return $this->db->get()->result();
	}

	public function getSaltosPopupDetalle($filters, $limit, $offset)
	{
		$this->ensureSaltoPopupTable();
		$this->db->select('s.fecha, s.id_usuario, s.wallet, s.folio, s.motivo, u.user AS nombre')
			->from('tb_salto_popup s')
			->join('tb_usuarios u', 'u.id_usuario = s.id_usuario', 'left');
		$this->applySaltoPopupFilters($filters);

		$this->db->order_by('s.fecha', 'DESC')->order_by('s.id', 'DESC');
		if ($limit !== NULL) {
			$this->db->limit($limit, $offset);
		}

		return $this->db->get()->result();
	}

	public function getTotalSaltosPopup($filters = array())
	{
		$this->ensureSaltoPopupTable();
		$this->db->select('COUNT(*) AS total')->from('tb_salto_popup s');
		$this->applySaltoPopupFilters($filters);

		return intval($this->db->get()->row()->total);
	}

	private function applySaltoPopupFilters($filters)
	{
		$eventFilters = $filters;
		if (!empty($eventFilters['to'])) {
			$eventFilters['to'] .= ' 23:59:59';
		}
		$this->applyReportFilters($eventFilters, 's.fecha', 's.id_usuario');
	}

	private function applyReportFilters($filters, $dateColumn, $operatorColumn)
	{
		if (!empty($filters['from'])) {
			$this->db->where($dateColumn . ' >=', $filters['from']);
		}
		if (!empty($filters['to'])) {
			$this->db->where($dateColumn . ' <=', $filters['to']);
		}
		if ($operatorColumn !== NULL && !empty($filters['operator_id'])) {
			$this->db->where($operatorColumn, $filters['operator_id']);
		}
	}

	private function ensureSaltoPopupTable()
	{
		if (!$this->db->table_exists('tb_salto_popup')) {
			$this->db->query("CREATE TABLE IF NOT EXISTS tb_salto_popup (
				id INT NOT NULL AUTO_INCREMENT,
				wallet CHAR(50) DEFAULT NULL,
				folio CHAR(50) DEFAULT NULL,
				motivo CHAR(50) DEFAULT NULL,
				fecha TIMESTAMP NULL DEFAULT NULL,
				id_usuario INT(4) UNSIGNED ZEROFILL DEFAULT NULL,
				PRIMARY KEY (id)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
		}
	}



}

/* End of file M_Escaneo.php */
 //SELECT MIN(fecha_escaneado) FROM tb_tickets WHERE fecha_escaneado>0000-00-00; INICIO DEL ESCANEO
    //SELECT MAX(fecha_escaneado) FROM tb_tickets WHERE fecha_escaneado>0000-00-00; FIN DEL ESCANEO
    //SELECT COUNT(DISTINCT(FECHA_ESCANEADO)) AS diasEscaneados FROM tb_tickets WHERE fecha_escaneado>0000-00-00;  OBETENER DIAS
