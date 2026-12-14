<?php

defined('BASEPATH') or exit('No direct script access allowed');

class C_Reporte extends CI_Controller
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

        if (in_array($this->session->userdata('tipo'), array('Admin', 'supervisor'), true)) {
            //redirect(app_url());
            $filterState = $this->getReportFilterState();
            $operators = $filterState['operators'];
            $filters = $filterState['filters'];
            $from = $filterState['values']['from'];
            $to = $filterState['values']['to'];
            $operator = $filterState['values']['operator'];
            $operatorId = $filters['operator_id'];
            $filterError = $filterState['error'];
            $today = $filterState['today'];
            $selectedOperatorName = 'Todos los operadores';
            foreach ($operators as $item) {
                if ($operatorId !== NULL && (int) $item->id_usuario === (int) $operatorId) {
                    $selectedOperatorName = $item->nombre;
                    break;
                }
            }
            $data['report_filters'] = array('from' => $from, 'to' => $to, 'operator' => $operator);
            $data['report_operators'] = $operators;
            $data['report_filter_error'] = $filterError;
            $data['report_max_date'] = $today;
            $periodSummary = $from !== '' || $to !== ''
                ? trim(($from !== '' ? 'Desde ' . $from : '') . ' ' . ($to !== '' ? 'hasta ' . $to : ''))
                : 'Todo el historial';
            $data['report_filter_summary'] = $periodSummary . ' · ' . $selectedOperatorName;
            $exportParams = array();
            if ($from !== '') $exportParams['from'] = $from;
            if ($to !== '') $exportParams['to'] = $to;
            if ($operator !== '') $exportParams['operator'] = $operator;
            $data['csv_export_url'] = app_url('Reportes/exportCsv');
            if (!empty($exportParams)) {
                $data['csv_export_url'] .= '?' . http_build_query($exportParams);
            }

            $data['total_carteras'] = $this->M_Escaneo->getTotalWallet();
            $data['total_boletos'] = $this->M_Escaneo->getTotalTickets();
            $data['total_boletos_escaneados'] = $this->M_Escaneo->getTotalTicketsScan('SI');
            $data['faltantes'] = $this->M_Escaneo->getTotalPendingWallets();
            $data['b_escaneados'] = $this->M_Escaneo->getScannedTicketsForReport($filters);
            $data['projection_pending'] = $this->M_Escaneo->getPendingTicketsForProjection();
            $data['b_faltantes'] = $data['projection_pending'];
            $data['saltos_popup_x_user'] = $this->M_Escaneo->getSaltosPopupPorUsuario($filters);
            $data['incident_total'] = $this->M_Escaneo->getTotalSaltosPopup($filters);
            $incidentPageSize = 25;
            $requestedIncidentPage = $this->input->get('incident_page', TRUE);
            $requestedIncidentPage = is_string($requestedIncidentPage) && preg_match('/^[0-9]+$/D', $requestedIncidentPage)
                ? max(1, (int) $requestedIncidentPage)
                : 1;
            $data['incident_page_count'] = max(1, (int) ceil($data['incident_total'] / $incidentPageSize));
            $data['incident_page'] = min($requestedIncidentPage, $data['incident_page_count']);
            $incidentOffset = ($data['incident_page'] - 1) * $incidentPageSize;
            $data['incident_details'] = $this->M_Escaneo->getSaltosPopupDetalle($filters, $incidentPageSize, $incidentOffset);
            $data['incident_page_start'] = $data['incident_total'] > 0 ? $incidentOffset + 1 : 0;
            $data['incident_page_end'] = min($incidentOffset + $incidentPageSize, $data['incident_total']);

            $incidentPageParams = array();
            if ($from !== '') {
                $incidentPageParams['from'] = $from;
            }
            if ($to !== '') {
                $incidentPageParams['to'] = $to;
            }
            if ($operator !== '') {
                $incidentPageParams['operator'] = $operator;
            }
            $data['incident_previous_url'] = NULL;
            $data['incident_next_url'] = NULL;
            if ($data['incident_page'] > 1) {
                $previousParams = $incidentPageParams;
                $previousParams['incident_page'] = $data['incident_page'] - 1;
                $data['incident_previous_url'] = app_url('Reportes') . '?' . http_build_query($previousParams);
            }
            if ($data['incident_page'] < $data['incident_page_count']) {
                $nextParams = $incidentPageParams;
                $nextParams['incident_page'] = $data['incident_page'] + 1;
                $data['incident_next_url'] = app_url('Reportes') . '?' . http_build_query($nextParams);
            }

            $data['error_incident_total'] = $this->M_Escaneo->getTotalErrorIncidents($filters);
            $data['error_incidents_by_type'] = $this->M_Escaneo->getErrorIncidentsByType($filters);
            $data['error_incidents_by_unlocker'] = $this->M_Escaneo->getErrorIncidentsByUnlocker($filters);
            $errorPageSize = 25;
            $requestedErrorPage = $this->input->get('error_page', TRUE);
            $requestedErrorPage = is_string($requestedErrorPage) && preg_match('/^[0-9]+$/D', $requestedErrorPage)
                ? max(1, (int) $requestedErrorPage)
                : 1;
            $data['error_incident_page_count'] = max(1, (int) ceil($data['error_incident_total'] / $errorPageSize));
            $data['error_incident_page'] = min($requestedErrorPage, $data['error_incident_page_count']);
            $errorIncidentOffset = ($data['error_incident_page'] - 1) * $errorPageSize;
            $data['error_incidents'] = $this->M_Escaneo->getErrorIncidents($filters, $errorPageSize, $errorIncidentOffset);
            $data['error_incident_page_start'] = $data['error_incident_total'] > 0 ? $errorIncidentOffset + 1 : 0;
            $data['error_incident_page_end'] = min($errorIncidentOffset + $errorPageSize, $data['error_incident_total']);
            $data['error_incident_previous_url'] = NULL;
            $data['error_incident_next_url'] = NULL;
            if ($data['error_incident_page'] > 1) {
                $errorPreviousParams = $incidentPageParams;
                $errorPreviousParams['error_page'] = $data['error_incident_page'] - 1;
                $data['error_incident_previous_url'] = app_url('Reportes') . '?' . http_build_query($errorPreviousParams);
            }
            if ($data['error_incident_page'] < $data['error_incident_page_count']) {
                $errorNextParams = $incidentPageParams;
                $errorNextParams['error_page'] = $data['error_incident_page'] + 1;
                $data['error_incident_next_url'] = app_url('Reportes') . '?' . http_build_query($errorNextParams);
            }

            $data['porcentaje'] = $data['total_boletos'] > 0
                ? intval(($data['total_boletos_escaneados'] * 100) / $data['total_boletos'])
                : 0;

            $data['dias_Escaneados'] = $this->M_Escaneo->getTotalDaysScan($filters);

            $data['inicio_escaneo'] = $this->M_Escaneo->getInitDayScan($filters);
            $data['fin_escaneo'] = $this->M_Escaneo->getFinishDayScan($filters);

            $paceFilters = $filters;
            $data['pace_default_recent'] = empty($filters['from']) && empty($filters['to']);
            if ($data['pace_default_recent']) {
                $paceStart = new DateTime($today);
                $paceStart->modify('-29 days');
                $paceFilters['from'] = $paceStart->format('Y-m-d');
            }
            $data['daily_scan_rows'] = $this->M_Escaneo->getDailyScansForReport($paceFilters);
            $data['daily_chart_limited'] = FALSE;
            $dailyCounts = array();
            $paceScanCount = 0;
            foreach ($data['daily_scan_rows'] as $dailyRow) {
                $dailyCounts[$dailyRow->dia] = (int) $dailyRow->total;
                $paceScanCount += (int) $dailyRow->total;
            }

            $periodStart = $paceFilters['from'] ?: (!empty($data['daily_scan_rows']) ? $data['daily_scan_rows'][0]->dia : NULL);
            $periodEnd = $paceFilters['to'] ?: $today;
            $data['projection_period_days'] = 0;
            if ($periodStart && $periodStart <= $periodEnd) {
                $periodStartDate = new DateTime($periodStart);
                $periodEndDate = new DateTime($periodEnd);
                $data['projection_period_days'] = (int) $periodStartDate->diff($periodEndDate)->format('%a') + 1;
            }
            $data['daily_scan_average'] = $data['projection_period_days'] > 0
                ? $paceScanCount / $data['projection_period_days']
                : 0;
            $data['projection_state'] = 'no_data';
            $data['projection_date'] = NULL;
            $data['projection_eta_days'] = 0;
            if ($data['total_carteras'] > 0 && $data['projection_pending'] === 0) {
                $data['projection_state'] = 'complete';
            } elseif ($operatorId !== NULL) {
                $data['projection_state'] = 'operator';
            } elseif ($data['daily_scan_average'] > 0) {
                $data['projection_state'] = 'estimate';
                $data['projection_eta_days'] = (int) ceil($data['projection_pending'] / $data['daily_scan_average']);
                $finishDate = new DateTime($today);
                $finishDate->modify('+' . $data['projection_eta_days'] . ' days');
                $data['projection_date'] = $finishDate->format('d/m/Y');
            } elseif ($data['total_carteras'] > 0) {
                $data['projection_state'] = 'no_rate';
            }

            $data['daily_scan_labels'] = array();
            $data['daily_scan_values'] = array();
            $data['pace_period_label'] = $data['pace_default_recent'] ? 'los últimos 30 días' : 'el periodo seleccionado';
            if (!empty($data['daily_scan_rows'])) {
                $chartStart = $paceFilters['from'] ?: $data['daily_scan_rows'][0]->dia;
                $chartEnd = $paceFilters['to'] ?: $today;
                $chartStartDate = new DateTime($chartStart);
                $chartEndDate = new DateTime($chartEnd);
                if ($chartStartDate <= $chartEndDate) {
                    $chartRangeDays = (int) $chartStartDate->diff($chartEndDate)->format('%a') + 1;
                    if ($chartRangeDays > 90) {
                        $chartStartDate = clone $chartEndDate;
                        $chartStartDate->modify('-89 days');
                        $data['daily_chart_limited'] = TRUE;
                    } else {
                        $data['daily_chart_limited'] = FALSE;
                    }
                    $cursor = clone $chartStartDate;
                    while ($cursor <= $chartEndDate) {
                        $day = $cursor->format('Y-m-d');
                        $data['daily_scan_labels'][] = $cursor->format('d/m');
                        $data['daily_scan_values'][] = isset($dailyCounts[$day]) ? $dailyCounts[$day] : 0;
                        $cursor->modify('+1 day');
                    }
                }
            }

            $operatorDailyEnd = $filters['to'] ?: $today;
            $operatorDailyEndDate = new DateTime($operatorDailyEnd);
            $operatorDailyStartDate = clone $operatorDailyEndDate;
            $operatorDailyStartDate->modify('-29 days');
            $operatorDailyStart = $operatorDailyStartDate->format('Y-m-d');
            if (!empty($filters['from']) && $filters['from'] > $operatorDailyStart) {
                $operatorDailyStart = $filters['from'];
            }
            $data['operator_daily_limited'] = !empty($filters['from']) && $filters['from'] < $operatorDailyStart;
            $operatorDailyFilters = $filters;
            $operatorDailyFilters['from'] = $operatorDailyStart;
            $operatorDailyFilters['to'] = $operatorDailyEnd;
            $operatorDayFilters = $operatorDailyFilters;
            $operatorDayFilters['operator_id'] = NULL;
            $data['operator_daily_dates'] = array_map(function ($row) {
                return $row->dia;
            }, $this->M_Escaneo->getActiveScanDaysForOperators($operatorDayFilters));
            $dailyOperatorRows = $this->M_Escaneo->getDailyScansByOperator($operatorDailyFilters);
            $operatorDailyMatrix = array();
            $operatorDailyTotals = array();
            $operatorDailyNames = array();
            foreach ($dailyOperatorRows as $dailyOperatorRow) {
                $operatorIdKey = (int) $dailyOperatorRow->id_usuario;
                $operatorDailyMatrix[$dailyOperatorRow->dia][$operatorIdKey] = (int) $dailyOperatorRow->total;
                $operatorDailyTotals[$operatorIdKey] = ($operatorDailyTotals[$operatorIdKey] ?? 0) + (int) $dailyOperatorRow->total;
                $operatorDailyNames[$operatorIdKey] = $dailyOperatorRow->operador;
            }
            if ($operatorId !== NULL) {
                foreach ($operators as $reportOperator) {
                    if ((int) $reportOperator->id_usuario === (int) $operatorId) {
                        $operatorDailyNames[(int) $operatorId] = $reportOperator->nombre;
                        $operatorDailyTotals[(int) $operatorId] = $operatorDailyTotals[(int) $operatorId] ?? 0;
                        break;
                    }
                }
            }
            arsort($operatorDailyTotals);
            $data['operator_daily_matrix'] = $operatorDailyMatrix;
            $data['operator_daily_operator_ids'] = array_keys($operatorDailyTotals);
            $data['operator_daily_names'] = $operatorDailyNames;
            $data['operator_daily_averages'] = array();
            $activeOperatorDayCount = count($data['operator_daily_dates']);
            foreach ($operatorDailyTotals as $dailyOperatorId => $dailyOperatorTotal) {
                $data['operator_daily_averages'][$dailyOperatorId] = $activeOperatorDayCount > 0
                    ? $dailyOperatorTotal / $activeOperatorDayCount
                    : 0;
            }
            $data['operator_daily_window_label'] = date('d/m/Y', strtotime($operatorDailyStart)) . ' – ' . date('d/m/Y', strtotime($operatorDailyEnd));

            $data["escaneo_x_user"] = $this->M_Escaneo->getTicketsScanPerUser($filters);
            $data['tiene_actividad_periodo'] = $data['b_escaneados'] > 0
                || !empty($data['saltos_popup_x_user'])
                || $data['error_incident_total'] > 0;

            $lista_carteras_no_escaneadas = $this->M_Escaneo->getWalletNoScan();

            $data["lista_carteras_no_escaneadas"] = [];
            foreach ($lista_carteras_no_escaneadas as $wallet) {
                $data["lista_carteras_no_escaneadas"][] = $wallet->cartera;
            }
            /*if (intval($data['porcentaje']) >= 0 or intval($data['porcentaje']) <= 30) {
                $css = "is-danger";
            } else if (intval($data['porcentaje']) >= 31 or intval($data['porcentaje']) <= 80) {
                $css = "is-warning";
            } else {
                $css = "is-primary";
            }*/
            $css = "is-primary";
            $data['clase_css'] = $css;
            $this->load->view('v_report', $data);
        } else {
            $this->output->set_status_header(403);
            $this->load->view('v_permission_denied');
        }
    }

    public function exportCsv()
    {
        if (!$this->session->userdata('login')) {
            redirect(app_url());
            return;
        }
        if (!in_array($this->session->userdata('tipo'), array('Admin', 'supervisor'), true)) {
            $this->output->set_status_header(403);
            $this->load->view('v_permission_denied');
            return;
        }

        $state = $this->getReportFilterState();
        $filters = $state['filters'];
        $from = $state['values']['from'];
        $to = $state['values']['to'];
        $operatorId = $filters['operator_id'];
        $operatorName = 'Todos los operadores';
        foreach ($state['operators'] as $item) {
            if ((int) $item->id_usuario === (int) $operatorId && $operatorId !== NULL) {
                $operatorName = $item->nombre;
                break;
            }
        }

        $totalWallets = $this->M_Escaneo->getTotalWallet();
        $totalTickets = $this->M_Escaneo->getTotalTickets();
        $totalScannedTickets = $this->M_Escaneo->getTotalTicketsScan('SI');
        $pendingWallets = $this->M_Escaneo->getTotalPendingWallets();
        $scannedTickets = $this->M_Escaneo->getScannedTicketsForReport($filters);
        $activeDays = $this->M_Escaneo->getTotalDaysScan($filters);
        $startDate = $this->M_Escaneo->getInitDayScan($filters);
        $pendingForProjection = $this->M_Escaneo->getPendingTicketsForProjection();
        $dailyRows = $this->M_Escaneo->getDailyScansForReport($filters);
        $dailyOperatorRows = $this->M_Escaneo->getDailyScansByOperator($filters);
        $scanByOperator = $this->M_Escaneo->getTicketsScanPerUser($filters);
        $incidentsByOperator = $this->M_Escaneo->getSaltosPopupPorUsuario($filters);
        $incidents = $this->M_Escaneo->getSaltosPopupDetalle($filters, NULL, 0);
        $errorIncidents = $this->M_Escaneo->getErrorIncidents($filters, NULL, 0);
        $pendingWalletRows = $this->M_Escaneo->getWalletNoScan();
        $incidentTotal = $this->M_Escaneo->getTotalSaltosPopup($filters);
        $errorIncidentTotal = $this->M_Escaneo->getTotalErrorIncidents($filters);
        $errorIncidentsByType = $this->M_Escaneo->getErrorIncidentsByType($filters);
        $errorIncidentsByUnlocker = $this->M_Escaneo->getErrorIncidentsByUnlocker($filters);

        $paceFilters = $filters;
        if (empty($paceFilters['from']) && empty($paceFilters['to'])) {
            $paceStart = new DateTime($state['today']);
            $paceStart->modify('-29 days');
            $paceFilters['from'] = $paceStart->format('Y-m-d');
        }
        $paceRows = $this->M_Escaneo->getDailyScansForReport($paceFilters);
        $paceCount = 0;
        foreach ($paceRows as $row) {
            $paceCount += (int) $row->total;
        }
        $paceStartDate = $paceFilters['from'] ?: (!empty($paceRows) ? $paceRows[0]->dia : NULL);
        $paceEndDate = $paceFilters['to'] ?: $state['today'];
        $paceDays = 0;
        if ($paceStartDate && $paceStartDate <= $paceEndDate) {
            $paceDays = (int) (new DateTime($paceStartDate))->diff(new DateTime($paceEndDate))->format('%a') + 1;
        }
        $averagePerDay = $paceDays > 0 ? $paceCount / $paceDays : 0;
        $projectedDate = '';
        if ($operatorId === NULL && $totalWallets > 0 && $pendingForProjection === 0) {
            $projectedDate = 'Campaña al corriente';
        } elseif ($operatorId === NULL && $averagePerDay > 0) {
            $etaDays = (int) ceil($pendingForProjection / $averagePerDay);
            $finishDate = new DateTime($state['today']);
            $finishDate->modify('+' . $etaDays . ' days');
            $projectedDate = $finishDate->format('d/m/Y');
        } elseif ($operatorId !== NULL) {
            $projectedDate = 'No disponible al filtrar por operador';
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, array('Tipo', 'Desde', 'Hasta', 'Operador del filtro', 'Fecha y hora', 'Operador', 'Cartera', 'Folio', 'Motivo / incidencia', 'Desbloqueó', 'Métrica', 'Valor'));
        $writeRow = function ($type, $date, $name, $wallet, $folio, $reason, $metric, $value, $unlockedBy = '') use ($stream, $from, $to, $operatorName) {
            $row = array($type, $from, $to, $operatorName, $date, $name, $wallet, $folio, $reason, $unlockedBy, $metric, $value);
            foreach ($row as &$cell) {
                if (is_string($cell) && preg_match('/^[\s]*[=+@-]/u', $cell)) {
                    $cell = "'" . $cell;
                }
            }
            unset($cell);
            fputcsv($stream, $row);
        };

        $completedWallets = max(0, $totalWallets - $pendingWallets);
        $progress = $totalTickets > 0 ? (int) (($totalScannedTickets * 100) / $totalTickets) : 0;
        $writeRow('RESUMEN', '', '', '', '', '', 'Carteras totales', $totalWallets);
        $writeRow('RESUMEN', '', '', '', '', '', 'Carteras completas', $completedWallets);
        $writeRow('RESUMEN', '', '', '', '', '', 'Carteras pendientes', $pendingWallets);
        $writeRow('RESUMEN', '', '', '', '', '', 'Boletos totales en campaña', $totalTickets);
        $writeRow('RESUMEN', '', '', '', '', '', 'Boletos escaneados en campaña', $totalScannedTickets);
        $writeRow('RESUMEN', '', '', '', '', '', 'Progreso de campaña por boletos (%)', $progress);
        $writeRow('RESUMEN', '', '', '', '', '', 'Boletos escaneados en selección', $scannedTickets);
        $writeRow('RESUMEN', '', '', '', '', '', 'Boletos pendientes de escaneo o reposición', $pendingForProjection);
        $writeRow('RESUMEN', '', '', '', '', '', 'Días activos en selección', $activeDays);
        $writeRow('RESUMEN', '', '', '', '', '', 'Primer escaneo en selección', $startDate ?: 'Sin actividad');
        $writeRow('RESUMEN', '', '', '', '', '', 'Promedio diario observado', number_format($averagePerDay, 2, '.', ''));
        $writeRow('RESUMEN', '', '', '', '', '', 'Días usados para el promedio', $paceDays);
        $writeRow('RESUMEN', '', '', '', '', '', 'Fecha estimada de cierre', $projectedDate ?: 'Sin ritmo suficiente');
        $writeRow('RESUMEN', '', '', '', '', '', 'Total de incidencias en selección', $incidentTotal);
        $writeRow('RESUMEN', '', '', '', '', '', 'Errores registrados en tb_errores', $errorIncidentTotal);

        foreach ($dailyRows as $row) {
            $writeRow('RITMO_DIARIO', $row->dia, '', '', '', '', 'Folios escaneados', (int) $row->total);
        }
        foreach ($dailyOperatorRows as $row) {
            $writeRow('RITMO_POR_OPERADOR', $row->dia, $row->operador, '', '', '', 'Folios escaneados', (int) $row->total);
        }
        foreach ($scanByOperator as $row) {
            $writeRow('ESCANEOS_POR_OPERADOR', '', $row->usuario, '', '', '', 'Folios escaneados', (int) $row->num_carteras);
        }
        foreach ($incidentsByOperator as $row) {
            $incidentOperatorName = !empty($row->nombre) ? $row->nombre : (!empty($row->id_usuario) ? 'ID ' . $row->id_usuario : 'Sin asignar');
            $writeRow('INCIDENCIAS_POR_OPERADOR', '', $incidentOperatorName, '', '', '', 'Incidencias de seguridad', (int) $row->total_saltos);
        }
        foreach ($incidents as $incident) {
            $incidentDate = !empty($incident->fecha) ? date('d/m/Y H:i:s', strtotime($incident->fecha)) : '';
            $incidentName = !empty($incident->nombre) ? $incident->nombre : (!empty($incident->id_usuario) ? 'ID ' . $incident->id_usuario : 'Sin asignar');
            $writeRow('INCIDENCIA', $incidentDate, $incidentName, $incident->wallet, $incident->folio, $incident->motivo, '', '');
        }
        foreach ($errorIncidents as $errorIncident) {
            $rawDate = trim((string) $errorIncident->fecha_error . ' ' . (string) $errorIncident->hora_error);
            $errorDate = $rawDate !== '' ? date('d/m/Y H:i:s', strtotime($rawDate)) : '';
            $errorOperator = !empty($errorIncident->nombre) ? $errorIncident->nombre : (!empty($errorIncident->id_usuario) ? 'ID ' . $errorIncident->id_usuario : 'Sin asignar');
            $writeRow('ERROR_ESCANEO', $errorDate, $errorOperator, $errorIncident->wallet, $errorIncident->folio, $errorIncident->tipo_error, '', '', $errorIncident->desbloqueado_por);
        }
        foreach ($errorIncidentsByType as $row) {
            $writeRow('ERRORES_POR_TIPO', '', '', '', '', $row->tipo_error, 'Incidencias registradas', (int) $row->total);
        }
        foreach ($errorIncidentsByUnlocker as $row) {
            $writeRow('ERRORES_POR_AUTORIZADOR', '', $row->autorizador, '', '', '', 'Incidencias autorizadas', (int) $row->total);
        }
        foreach ($pendingWalletRows as $row) {
            $writeRow('FALTANTE', '', '', $row->cartera, '', '', 'Cartera pendiente', $row->cartera);
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        $this->output
            ->set_content_type('text/csv', 'UTF-8')
            ->set_header('Content-Disposition: attachment; filename="reporte-escaneo.csv"')
            ->set_output($csv);
    }

    private function getReportFilterState()
    {
        $operators = $this->M_Escaneo->getReportOperators();
        $from = $this->input->get('from', TRUE);
        $to = $this->input->get('to', TRUE);
        $operator = $this->input->get('operator', TRUE);
        $from = is_string($from) ? trim($from) : '';
        $to = is_string($to) ? trim($to) : '';
        $operator = is_string($operator) ? trim($operator) : '';
        $error = '';
        $today = date('Y-m-d');

        if ($from !== '' && !$this->isValidReportDate($from)) {
            $from = '';
            $error = 'La fecha inicial no es válida.';
        }
        if ($to !== '' && !$this->isValidReportDate($to)) {
            $to = '';
            $error = 'La fecha final no es válida.';
        }
        if ($from > $today || $to > $today) {
            $from = '';
            $to = '';
            $error = 'El periodo no puede incluir fechas futuras.';
        }
        if ($from !== '' && $to !== '' && $from > $to) {
            $from = '';
            $to = '';
            $error = 'La fecha inicial debe ser anterior o igual a la fecha final.';
        }

        $operatorIds = array_map(function ($item) {
            return (int) $item->id_usuario;
        }, $operators);
        $operatorId = NULL;
        if ($operator !== '') {
            if (preg_match('/^[0-9]+$/D', $operator) && (int) $operator > 0 && in_array((int) $operator, $operatorIds, TRUE)) {
                $operatorId = (int) $operator;
            } else {
                $operator = '';
                $error = 'El operador seleccionado no es válido.';
            }
        }

        return array(
            'operators' => $operators,
            'filters' => array(
                'from' => $from !== '' ? $from : NULL,
                'to' => $to !== '' ? $to : NULL,
                'operator_id' => $operatorId
            ),
            'values' => array('from' => $from, 'to' => $to, 'operator' => $operator),
            'error' => $error,
            'today' => $today
        );
    }

    private function isValidReportDate($value)
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return FALSE;
        }

        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== FALSE && $date->format('Y-m-d') === $value;
    }
}


/* End of file  Escaneo.php */
