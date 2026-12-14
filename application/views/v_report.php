<?php
$pending_wallets = isset($lista_carteras_no_escaneadas) && is_array($lista_carteras_no_escaneadas)
    ? $lista_carteras_no_escaneadas
    : [];
$pending_wallet_count = count($pending_wallets);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Calidad - <?= $this->db->database; ?></title>
    <?php include APPPATH . 'views/elementos/header.php'; ?>

    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/app-redesign.css')) ?>">
</head>

<body class="app-screen screen-report">

    <div class="container scan-container">
        <?php $active_nav = 'reports'; include APPPATH . 'views/elementos/navbar_operacion.php'; ?>
    </div>

    <section class="section">
        <div class="container is-fluid">
            <header class="report-heading">
                <div>
                    <p class="eyebrow">CONTROL DE CALIDAD</p>
                    <h1>Reporte de escaneo</h1>
                    <p>Resumen de avance, operación e incidencias del sorteo.</p>
                </div>
                <div class="report-actions">
                    <a class="button is-primary" href="<?= html_escape($csv_export_url) ?>">
                        <i class="fas fa-file-csv" aria-hidden="true"></i>
                        <span>Exportar CSV</span>
                    </a>
                    <button id="printReport" class="button" type="button">
                        <i class="fas fa-print" aria-hidden="true"></i>
                        <span>Imprimir</span>
                    </button>
                </div>
            </header>
            <p class="print-filter-summary">Filtros del reporte: <?= html_escape($report_filter_summary) ?></p>

            <form class="report-filter-form" method="get" action="<?= html_escape(app_url('Reportes')) ?>">
                <div class="field">
                    <label class="label" for="filterFrom">Desde</label>
                    <div class="control">
                        <input id="filterFrom" class="input" type="date" name="from" max="<?= html_escape($report_max_date) ?>" value="<?= html_escape($report_filters['from']) ?>">
                    </div>
                </div>
                <div class="field">
                    <label class="label" for="filterTo">Hasta</label>
                    <div class="control">
                        <input id="filterTo" class="input" type="date" name="to" max="<?= html_escape($report_max_date) ?>" value="<?= html_escape($report_filters['to']) ?>">
                    </div>
                </div>
                <div class="field">
                    <label class="label" for="filterOperator">Operador</label>
                    <div class="control">
                        <div class="select is-fullwidth">
                            <select id="filterOperator" name="operator">
                                <option value="">Todos los operadores</option>
                                <?php foreach ($report_operators as $operator) { ?>
                                    <option value="<?= html_escape($operator->id_usuario) ?>" <?= (int) $operator->id_usuario === (int) $report_filters['operator'] ? 'selected' : '' ?>><?= html_escape($operator->nombre) ?></option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="report-filter-actions">
                    <button class="button is-primary" type="submit">Aplicar</button>
                    <a class="button" href="<?= html_escape(app_url('Reportes')) ?>">Limpiar</a>
                </div>
            </form>
            <?php if ($report_filter_error !== '') { ?>
                <p class="report-filter-error" role="alert"><?= html_escape($report_filter_error) ?></p>
            <?php } ?>
            <p class="report-filter-note">Periodo y operador filtran escaneos, gráficas e incidencias. El avance general y los faltantes corresponden a toda la campaña.</p>

            <section class="dashboard-card pace-card" aria-labelledby="paceTitle">
                <div class="card-header-modern pace-header">
                    <div>
                        <h2 id="paceTitle" class="card-title-text">Ritmo de escaneo diario</h2>
                        <p>Folios escaneados por día en <?= html_escape($pace_period_label) ?>.</p>
                    </div>
                    <?php if (!empty($daily_chart_limited)) { ?>
                        <span class="pace-window-note">Vista de los últimos 90 días</span>
                    <?php } ?>
                </div>
                <div class="pace-layout">
                    <div class="pace-chart">
                        <?php if (!empty($daily_scan_labels)) { ?>
                            <canvas id="chartEscaneoDiario" aria-label="Folios escaneados por día" role="img"></canvas>
                        <?php } else { ?>
                            <p class="pace-empty">No hay escaneos en <?= html_escape($pace_period_label) ?>.</p>
                        <?php } ?>
                    </div>
                    <aside class="pace-forecast" aria-label="Proyección de cierre de campaña">
                        <span class="pace-forecast-label">Proyección de cierre</span>
                        <?php if ($projection_state === 'estimate') { ?>
                            <strong class="pace-forecast-date"><?= html_escape($projection_date) ?></strong>
                            <p>Promedio de <?= number_format($daily_scan_average, 1) ?> folios por día calendario, calculado sobre <?= number_format($projection_period_days) ?> días.</p>
                            <p>Quedan <?= number_format($projection_pending) ?> boletos por escanear o reponer.</p>
                            <span class="pace-forecast-horizon"><?= number_format($projection_eta_days) ?> días calendario estimados</span>
                        <?php } elseif ($projection_state === 'operator') { ?>
                            <p>Selecciona todos los operadores para estimar el cierre de la campaña.</p>
                        <?php } elseif ($projection_state === 'complete') { ?>
                            <strong class="pace-forecast-date">Campaña al corriente</strong>
                            <p>No hay boletos pendientes de escaneo o reposición.</p>
                        <?php } elseif ($projection_state === 'no_rate') { ?>
                            <p>No hay ritmo de escaneo en <?= html_escape($pace_period_label) ?> para calcular una proyección.</p>
                        <?php } else { ?>
                            <p>La base no contiene boletos para calcular una proyección.</p>
                        <?php } ?>
                    </aside>
                </div>
            </section>

            <section class="dashboard-card operator-day-card" aria-labelledby="operatorDayTitle">
                <div class="card-header-modern operator-day-header">
                    <div>
                        <h2 id="operatorDayTitle" class="card-title-text">Ritmo por operador y jornada</h2>
                        <p>Boletos escaneados por operador en los días con actividad · <?= html_escape($operator_daily_window_label) ?></p>
                    </div>
                    <?php if (!empty($operator_daily_limited)) { ?>
                        <span class="pace-window-note">Últimas 30 jornadas del periodo</span>
                    <?php } ?>
                </div>
                <?php if (!empty($operator_daily_dates) && !empty($operator_daily_operator_ids)) { ?>
                    <p class="operator-day-note">Las celdas ámbar muestran menos del 80% del promedio diario del operador; <strong>0</strong> indica que no registró escaneos en una jornada activa.</p>
                    <div class="operator-day-table-wrap">
                        <table class="table-modern operator-day-table">
                            <thead>
                                <tr>
                                    <th>Jornada</th>
                                    <?php foreach ($operator_daily_operator_ids as $operatorDailyId) { ?>
                                        <th><?= html_escape($operator_daily_names[$operatorDailyId] ?? ('ID ' . $operatorDailyId)) ?></th>
                                    <?php } ?>
                                    <th>Total del día</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($operator_daily_dates as $operatorDailyDate) {
                                    $operatorDayTotal = 0;
                                ?>
                                    <tr>
                                        <th scope="row"><?= html_escape(date('d/m/Y', strtotime($operatorDailyDate))) ?></th>
                                        <?php foreach ($operator_daily_operator_ids as $operatorDailyId) {
                                            $operatorDayCount = (int) ($operator_daily_matrix[$operatorDailyDate][$operatorDailyId] ?? 0);
                                            $operatorDayTotal += $operatorDayCount;
                                            $operatorDayAverage = (float) ($operator_daily_averages[$operatorDailyId] ?? 0);
                                            $isLowOperatorDay = $operatorDayCount === 0 || ($operatorDayAverage > 0 && $operatorDayCount < $operatorDayAverage * 0.8);
                                        ?>
                                            <td class="<?= $isLowOperatorDay ? 'operator-day-low' : '' ?>" title="Promedio del operador: <?= html_escape(number_format($operatorDayAverage, 1)) ?> boletos por jornada">
                                                <?= number_format($operatorDayCount) ?>
                                            </td>
                                        <?php } ?>
                                        <td class="operator-day-total"><?= number_format($operatorDayTotal) ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <p class="operator-day-empty">No hay jornadas con escaneos para estos filtros.</p>
                <?php } ?>
            </section>

            <div class="columns is-variable is-4">

                <div class="column is-9">

                    <?php if ($tiene_actividad_periodo) { ?>

                        <div class="columns is-variable is-4 mb-2">

                            <div class="column is-6">
                                <div class="dashboard-card">
                                    <div class="card-header-modern">
                                        <div class="is-flex is-align-items-center">
                                            <div class="icon-box is-blue"><i class="fas fa-chart-pie"></i></div>
                                            <span class="card-title-text">Rendimiento Operativo</span>
                                        </div>
                                    </div>
                                    <div class="card-body-modern">
                                        <div class="columns is-mobile is-vcentered">
                                            <div class="column is-4 has-text-centered">
                                                <div style="height: 140px; width: 100%;">
                                                    <canvas id="chartEscaneoPorUsuario"></canvas>
                                                </div>
                                            </div>
                                            <div class="column is-8">
                                                <table class="table-modern">
                                                    <thead>
                                                        <tr>
                                                            <th>Operador</th>
                                                            <th style="text-align: right;">Volumen</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php if (!empty($escaneo_x_user)) { foreach ($escaneo_x_user as $empleado) {
                                                            $initial = substr($empleado->usuario, 0, 1);
                                                        ?>
                                                            <tr>
                                                                <td>
                                                                    <span class="user-avatar"><?= strtoupper($initial) ?></span>
                                                                    <strong><?= $empleado->usuario; ?></strong>
                                                                </td>
                                                                <td style="text-align: right;">
                                                                    <?= number_format($empleado->num_carteras); ?> <span class="has-text-grey-light is-size-7">bol</span>
                                                                </td>
                                                            </tr>
                                                        <?php } } else { ?>
                                                            <tr><td colspan="2">Sin escaneos con estos filtros.</td></tr>
                                                        <?php } ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="column is-6">
                                <div class="dashboard-card">
                                    <div class="card-header-modern">
                                        <div class="is-flex is-align-items-center">
                                            <div class="icon-box is-red"><i class="fas fa-shield-alt"></i></div>
                                            <span class="card-title-text">Intentos de omitir el bloqueo</span>
                                        </div>
                                        <span class="tag is-danger is-light is-rounded">Riesgo</span>
                                    </div>
                                    <div class="card-body-modern">
                                        <div class="columns is-mobile is-vcentered">
                                            <div class="column is-6">
                                                <table class="table-modern">
                                                    <thead>
                                                        <tr>
                                                            <th>Usuario</th>
                                                            <th style="text-align: right;">Alertas</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php if (!empty($saltos_popup_x_user)) { foreach ($saltos_popup_x_user as $row) {
                                                             $nombre = !empty($row->nombre) ? $row->nombre : "ID ".$row->id_usuario;
                                                        ?>
                                                            <tr>
                                                                <td><?= $nombre ?></td>
                                                                <td style="text-align: right; font-weight: bold; color: var(--danger);"><?= number_format($row->total_saltos) ?></td>
                                                            </tr>
                                                        <?php } } else { ?>
                                                            <tr><td colspan="2">Sin incidencias con estos filtros.</td></tr>
                                                        <?php } ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="column is-6">
                                                <div style="height: 140px; width: 100%;">
                                                    <canvas id="chartSaltosPopup"></canvas>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="dashboard-card incident-detail-card scan-error-detail-card">
                            <div class="card-header-modern incident-detail-header">
                                <div>
                                    <span class="card-title-text">Errores registrados en escaneo</span>
                                    <p>Incidencias de <code>tb_errores</code> y el alias del token que las autorizó</p>
                                </div>
                                <span class="audit-count"><?= number_format($error_incident_total) ?> registros</span>
                            </div>
                            <div class="error-summary-grid">
                                <section class="error-summary-block" aria-labelledby="errorTypeSummaryTitle">
                                    <h3 id="errorTypeSummaryTitle">Errores por tipo</h3>
                                    <table class="table-modern error-summary-table">
                                        <thead>
                                            <tr><th>Tipo de incidencia</th><th>Casos</th><th>Porcentaje</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($error_incidents_by_type)) { foreach ($error_incidents_by_type as $errorTypeRow) {
                                                $errorTypePercent = $error_incident_total > 0 ? ((int) $errorTypeRow->total * 100 / $error_incident_total) : 0;
                                            ?>
                                                <tr>
                                                    <td><?= html_escape($errorTypeRow->tipo_error) ?></td>
                                                    <td><?= number_format($errorTypeRow->total) ?></td>
                                                    <td><?= number_format($errorTypePercent, 1) ?>%</td>
                                                </tr>
                                            <?php } } else { ?>
                                                <tr><td colspan="3">Sin errores registrados para estos filtros.</td></tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </section>
                                <section class="error-summary-block" aria-labelledby="errorUnlockerSummaryTitle">
                                    <h3 id="errorUnlockerSummaryTitle">Autorizaciones por alias</h3>
                                    <table class="table-modern error-summary-table">
                                        <thead>
                                            <tr><th>Alias del token</th><th>Casos</th><th>Porcentaje</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php if (!empty($error_incidents_by_unlocker)) { foreach ($error_incidents_by_unlocker as $unlockerRow) {
                                                $unlockerPercent = $error_incident_total > 0 ? ((int) $unlockerRow->total * 100 / $error_incident_total) : 0;
                                            ?>
                                                <tr>
                                                    <td><?= html_escape($unlockerRow->autorizador) ?></td>
                                                    <td><?= number_format($unlockerRow->total) ?></td>
                                                    <td><?= number_format($unlockerPercent, 1) ?>%</td>
                                                </tr>
                                            <?php } } else { ?>
                                                <tr><td colspan="3">Sin autorizaciones registradas para estos filtros.</td></tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </section>
                            </div>
                            <div class="incident-table-wrap">
                                <table class="table-modern incident-table scan-error-table">
                                    <thead>
                                        <tr>
                                            <th>Fecha y hora</th>
                                            <th>Operador</th>
                                            <th>Cartera</th>
                                            <th>Folio</th>
                                            <th>Incidencia</th>
                                            <th>Autorizó (alias del token)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($error_incidents)) { foreach ($error_incidents as $errorIncident) {
                                            $errorTimestamp = trim((string) $errorIncident->fecha_error . ' ' . (string) $errorIncident->hora_error);
                                            $errorDateLabel = $errorTimestamp !== '' ? date('d/m/Y H:i:s', strtotime($errorTimestamp)) : '—';
                                            $errorOperatorName = !empty($errorIncident->nombre) ? $errorIncident->nombre : (!empty($errorIncident->id_usuario) ? 'ID ' . $errorIncident->id_usuario : 'Sin asignar');
                                        ?>
                                            <tr>
                                                <td><?= html_escape($errorDateLabel) ?></td>
                                                <td><?= html_escape($errorOperatorName) ?></td>
                                                <td><?= html_escape($errorIncident->wallet ?: '—') ?></td>
                                                <td><?= html_escape($errorIncident->folio ?: '—') ?></td>
                                                <td><span class="scan-error-type"><?= html_escape($errorIncident->tipo_error ?: 'Sin tipo') ?></span></td>
                                                <td><?= html_escape($errorIncident->desbloqueado_por ?: 'Sin dato') ?></td>
                                            </tr>
                                        <?php } } else { ?>
                                            <tr><td colspan="6">No hay errores registrados con estos filtros.</td></tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($error_incident_total > 0) { ?>
                                <nav class="incident-pagination" aria-label="Paginación de errores de escaneo">
                                    <span>Mostrando <?= number_format($error_incident_page_start) ?>–<?= number_format($error_incident_page_end) ?> de <?= number_format($error_incident_total) ?></span>
                                    <div class="incident-pagination-actions">
                                        <?php if ($error_incident_previous_url) { ?>
                                            <a class="button" href="<?= html_escape($error_incident_previous_url) ?>">Anterior</a>
                                        <?php } ?>
                                        <span class="incident-page-count">Página <?= number_format($error_incident_page) ?> de <?= number_format($error_incident_page_count) ?></span>
                                        <?php if ($error_incident_next_url) { ?>
                                            <a class="button" href="<?= html_escape($error_incident_next_url) ?>">Siguiente</a>
                                        <?php } ?>
                                    </div>
                                </nav>
                            <?php } ?>
                        </div>
                        <div class="dashboard-card incident-detail-card">
                            <div class="card-header-modern incident-detail-header">
                                <div>
                                    <span class="card-title-text">Detalle de intentos de omisión</span>
                                    <p>Eventos registrados por el bloqueo de escaneo</p>
                                </div>
                                <span class="audit-count"><?= number_format($incident_total) ?> eventos</span>
                            </div>
                            <div class="incident-table-wrap">
                                <table class="table-modern incident-table">
                                    <thead>
                                        <tr>
                                            <th>Fecha y hora</th>
                                            <th>Operador</th>
                                            <th>Cartera</th>
                                            <th>Folio</th>
                                            <th>Motivo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($incident_details)) { foreach ($incident_details as $incident) {
                                            $incidentDate = !empty($incident->fecha) ? date('d/m/Y H:i:s', strtotime($incident->fecha)) : '—';
                                            $incidentOperator = !empty($incident->nombre) ? $incident->nombre : (!empty($incident->id_usuario) ? 'ID ' . $incident->id_usuario : 'Sin asignar');
                                        ?>
                                            <tr>
                                                <td><?= html_escape($incidentDate) ?></td>
                                                <td><?= html_escape($incidentOperator) ?></td>
                                                <td><?= html_escape($incident->wallet ?: '—') ?></td>
                                                <td><?= html_escape($incident->folio ?: '—') ?></td>
                                                <td><?= html_escape($incident->motivo ?: 'Sin motivo') ?></td>
                                            </tr>
                                        <?php } } else { ?>
                                            <tr><td colspan="5">No hay incidencias con estos filtros.</td></tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if ($incident_total > 0) { ?>
                                <nav class="incident-pagination" aria-label="Paginación de incidencias">
                                    <span>Mostrando <?= number_format($incident_page_start) ?>–<?= number_format($incident_page_end) ?> de <?= number_format($incident_total) ?></span>
                                    <div class="incident-pagination-actions">
                                        <?php if ($incident_previous_url) { ?>
                                            <a class="button" href="<?= html_escape($incident_previous_url) ?>">Anterior</a>
                                        <?php } ?>
                                        <span class="incident-page-count">Página <?= number_format($incident_page) ?> de <?= number_format($incident_page_count) ?></span>
                                        <?php if ($incident_next_url) { ?>
                                            <a class="button" href="<?= html_escape($incident_next_url) ?>">Siguiente</a>
                                        <?php } ?>
                                    </div>
                                </nav>
                            <?php } ?>
                        </div>
                    <?php } ?>
                    <?php if (!$tiene_actividad_periodo) { ?>
                        <div class="report-no-activity">No hay actividad para el periodo y operador seleccionados.</div>
                    <?php } ?>

                    <div class="dashboard-card mt-5 audit-card">
                        <div class="card-header-modern audit-header">
                            <div class="audit-title">
                                <span class="card-title-text">Auditoría de Faltantes</span>
                                <p>Carteras con boletos aún sin escanear (NO)</p>
                            </div>
                            <div class="audit-actions">
                                <span class="audit-count"><?= number_format($pending_wallet_count) ?> pendientes</span>
                                <?php if ($pending_wallet_count > 0) { ?>
                                    <button id="auditDownload" class="button is-primary audit-download" type="button">
                                        <i class="fas fa-download" aria-hidden="true"></i>
                                        <span>Descargar TXT</span>
                                    </button>
                                    <button id="auditToggle" class="button audit-toggle" type="button" aria-expanded="false" aria-controls="auditPanel">
                                        <span>Ver carteras</span>
                                        <i class="fas fa-chevron-down" aria-hidden="true"></i>
                                    </button>
                                <?php } ?>
                            </div>
                        </div>
                        <?php if ($pending_wallet_count > 0) { ?>
                            <div id="auditPanel" class="audit-panel" hidden>
                                <div class="audit-toolbar">
                                    <label for="auditSearch">Buscar cartera</label>
                                    <input id="auditSearch" class="input" type="search" placeholder="Escribe un número de cartera" autocomplete="off">
                                    <p id="auditResults" class="audit-results" role="status" aria-live="polite"></p>
                                </div>
                                <ul id="auditList" class="audit-list" aria-label="Carteras pendientes">
                                    <?php foreach ($pending_wallets as $wallet) { ?>
                                        <li data-wallet="<?= html_escape($wallet) ?>"><?= html_escape($wallet) ?></li>
                                    <?php } ?>
                                </ul>
                                <p id="auditEmpty" class="audit-empty" hidden>No se encontraron carteras con esa búsqueda.</p>
                                <nav id="auditPagination" class="audit-pagination" aria-label="Paginación de carteras pendientes">
                                    <button id="auditPrevious" class="button" type="button">Anterior</button>
                                    <span id="auditPage" aria-live="polite"></span>
                                    <button id="auditNext" class="button" type="button">Siguiente</button>
                                </nav>
                            </div>
                        <?php } else { ?>
                            <div class="audit-clear-state">No hay carteras pendientes de validación.</div>
                        <?php } ?>
                    </div>

                </div>

                <div class="column is-3">
                    <div class="dashboard-card">
                        <div class="card-header-modern">
                            <span class="card-title-text">Métricas Globales</span>
                        </div>
                        <div class="card-body-modern">

                            <div class="mb-5">
                                <div class="is-flex is-justify-content-space-between mb-1">
                                    <span class="kpi-label">Avance de boletos</span>
                                    <span class="has-text-weight-bold has-text-primary"><?= number_format($porcentaje) ?>%</span>
                                </div>
                                <progress class="progress is-primary is-small" value="<?= $porcentaje ?>" max="100" style="border-radius: 10px; height: 8px;"></progress>
                            </div>

                            <div class="is-size-7 has-text-grey mb-5 pb-4" style="border-bottom: 1px dashed #E5E7EB;">
                                <p class="mb-1"><i class="far fa-calendar mr-2"></i>Primer escaneo en selección: <strong><?= $inicio_escaneo ?: 'Sin actividad' ?></strong></p>
                                <p><i class="far fa-clock mr-2"></i>Días activos en selección: <strong><?= $dias_Escaneados ?></strong></p>
                            </div>

                            <div class="kpi-widget">
                                <div class="kpi-label">Boletos procesados en selección</div>
                                <div class="kpi-number"><?= number_format($b_escaneados) ?></div>
                                <div class="kpi-sub">
                                    <span class="has-text-grey">Total de campaña: <?= number_format($total_boletos) ?></span>
                                    <span class="has-text-danger"><?= number_format($b_faltantes) ?> restantes</span>
                                </div>
                            </div>

                            <div class="kpi-widget">
                                <div class="kpi-label">Carteras Completas</div>
                                <div class="kpi-number"><?= number_format($total_carteras - $faltantes) ?></div>
                                <div class="kpi-sub">
                                    <span class="has-text-grey">Total: <?= number_format($total_carteras) ?></span>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script type="text/javascript" src="<?= html_escape(app_url('assets/js/report.js')) ?>"></script>

    <?php if ($tiene_actividad_periodo) { ?>
        <script>
            // Configuración Global de Gráficas para look "Moderno"
            Chart.defaults.font.family = "'IBM Plex Sans', sans-serif";
            Chart.defaults.color = '#60706a';
            Chart.defaults.scale.grid.color = 'transparent'; // Quita las rejillas feas

            document.addEventListener('DOMContentLoaded', () => {
				const dailyScanLabels = <?= json_encode($daily_scan_labels) ?>;
				const dailyScanValues = <?= json_encode($daily_scan_values) ?>;
				const dailyScanAverage = <?= json_encode((float) $daily_scan_average) ?>;
				const dailyScanCanvas = document.getElementById('chartEscaneoDiario');
				if (dailyScanCanvas && dailyScanLabels.length) {
					new Chart(dailyScanCanvas, {
						type: 'bar',
						data: {
							labels: dailyScanLabels,
							datasets: [
								{
									label: 'Folios escaneados',
									data: dailyScanValues,
									backgroundColor: '#1b6c80',
									borderRadius: 3,
									maxBarThickness: 22
								},
								{
									type: 'line',
									label: 'Promedio diario',
									data: dailyScanLabels.map(() => dailyScanAverage),
									borderColor: '#cf9a50',
									borderDash: [5, 4],
									borderWidth: 2,
									pointRadius: 0,
									pointHitRadius: 8
								}
							]
						},
						options: {
							responsive: true,
							maintainAspectRatio: false,
							interaction: { intersect: false, mode: 'index' },
							plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 7 } } },
							scales: {
								x: { grid: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 12, maxRotation: 0 } },
								y: { beginAtZero: true, ticks: { precision: 0 } }
							}
						}
					});
				}

                // 1. Gráfica Dona (Rendimiento)
                const ctx = document.getElementById('chartEscaneoPorUsuario');
                var arrayUsers = []; var arrayScan = [];
                <?php foreach ($escaneo_x_user as $empleado) { ?>
                    arrayUsers.push('<?= $empleado->usuario ?>');
                    arrayScan.push(<?= $empleado->num_carteras ?>);
                <?php } ?>

                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: arrayUsers,
                        datasets: [{
                            data: arrayScan,
                            backgroundColor: ['#1b6c80', '#438b96', '#78a9a9', '#b0ceca', '#c8d8d0'],
                            borderWidth: 0,
                            hoverOffset: 5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '75%', // Dona muy fina, estilo Apple Watch
                        plugins: { legend: { display: false }, tooltip: { cornerRadius: 8, padding: 10 } }
                    }
                });

                // 2. Gráfica Barras (Seguridad)
                const ctxSaltos = document.getElementById('chartSaltosPopup');
                var arrayUsersSaltos = []; var arrayDataSaltos = [];
                <?php foreach ($saltos_popup_x_user as $row) {
                     $nombreJS = !empty($row->nombre) ? $row->nombre : "ID ".$row->id_usuario;
                ?>
                    arrayUsersSaltos.push('<?= $nombreJS ?>');
                    arrayDataSaltos.push(<?= $row->total_saltos ?>);
                <?php } ?>

                new Chart(ctxSaltos, {
                    type: 'bar',
                    data: {
                        labels: arrayUsersSaltos,
                        datasets: [{
                            label: 'Saltos',
                            data: arrayDataSaltos,
                            backgroundColor: '#cf9a50',
                            hoverBackgroundColor: '#a96d27',
                            borderRadius: 4,
                            barThickness: 12
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { display: false },
                            y: { display: false } // Oculta eje Y para que sea puramente visual minimalista
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            });
        </script>
    <?php } ?>
    <?php include APPPATH . 'views/elementos/footer.php'; ?>
</body>
</html>
