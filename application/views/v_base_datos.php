<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Base de boletos</title>
    <?php include APPPATH . 'views/elementos/header.php'; ?>
    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/app-redesign.css')) ?>">
</head>
<body class="app-screen screen-database">
    <main class="container scan-container">
        <?php include APPPATH . 'views/elementos/navbar_operacion.php'; ?>

        <header class="report-heading database-heading">
            <div>
                <p class="eyebrow">ADMINISTRACIÓN</p>
                <h1>Base de boletos</h1>
                <p>Descarga un respaldo y prepara el CSV de la siguiente campaña.</p>
            </div>
            <span class="database-count"><strong><?= number_format((int) $ticket_count) ?></strong> boletos actuales</span>
        </header>

        <?php if (!empty($message)): ?>
            <div class="notification is-<?= html_escape($message_type) ?> database-notice" role="status"><?= html_escape($message) ?></div>
        <?php endif; ?>

        <section class="database-card">
            <div class="database-step-number">01</div>
            <div class="database-card-content">
                <h2>Respalda la base completa</h2>
                <p>Descarga estructura y datos de todas las tablas, incluida <code>tb_usuarios</code>. Debes generar este respaldo antes de preparar una carga.</p>
                <form method="post" action="<?= html_escape(app_url('C_BaseDatos/downloadBackup')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= html_escape($csrf_token) ?>">
                    <button class="button is-primary" type="submit">
                        <span class="icon"><i class="fas fa-download"></i></span>
                        <span>Descargar respaldo completo</span>
                    </button>
                    <?php if ($backup_ready): ?>
                        <span class="database-ready"><i class="fas fa-check-circle"></i> Respaldo generado; puedes continuar durante las próximas 2 horas.</span>
                    <?php endif; ?>
                </form>
            </div>
        </section>

        <section class="database-card">
            <div class="database-step-number">02</div>
            <div class="database-card-content">
                <h2>Prepara el CSV de DuckDB</h2>
                <p>Sube un CSV con encabezados. El sistema detecta coincidencias y te permite asignar cada columna obligatoria antes de modificar la base.</p>
                <?php if (!$backup_ready): ?>
                    <p class="database-lock-note"><i class="fas fa-lock"></i> Primero descarga el respaldo completo.</p>
                <?php else: ?>
                    <form method="post" action="<?= html_escape(app_url('C_BaseDatos/previewCsv')) ?>" enctype="multipart/form-data" class="database-upload-form">
                        <input type="hidden" name="csrf_token" value="<?= html_escape($csrf_token) ?>">
                        <label class="database-file-label" for="ticket_csv">Archivo CSV</label>
                        <div class="database-upload-controls">
                            <input id="ticket_csv" name="ticket_csv" type="file" accept=".csv,text/csv" required>
                            <button class="button" type="submit">Leer columnas</button>
                        </div>
                        <small>Máximo 50 MB y 250,000 filas.</small>
                    </form>
                    <div class="database-clear-block">
                        <p>Si necesitas dejar el espacio listo sin cargar todavía un CSV, puedes vaciar los boletos y su historial.</p>
                        <form method="post" action="<?= html_escape(app_url('C_BaseDatos/clearTickets')) ?>" onsubmit="return confirm('Se eliminarán todos los boletos, incidencias, saltos y reposiciones. La tabla tb_usuarios permanecerá intacta. ¿Descargaste el respaldo y confirmas el vaciado?');">
                            <input type="hidden" name="csrf_token" value="<?= html_escape($csrf_token) ?>">
                            <button class="button is-danger" type="submit">Vaciar boletos e historial</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if (!empty($stage_columns)): ?>
            <section class="database-card database-mapping-card">
                <div class="database-step-number">03</div>
                <div class="database-card-content">
                    <h2>Relaciona las columnas</h2>
                    <p>Archivo preparado: <strong><?= html_escape($stage_name) ?></strong> · <?= number_format((int) $stage_rows) ?> filas. Asigna una columna distinta a cada campo requerido.</p>

                    <form method="post" action="<?= html_escape(app_url('C_BaseDatos/replaceTickets')) ?>" onsubmit="return confirm('Se reemplazarán los boletos actuales y se borrarán incidencias, saltos y reposiciones. ¿Confirmas que ya descargaste el respaldo?');">
                        <input type="hidden" name="csrf_token" value="<?= html_escape($csrf_token) ?>">
                        <div class="database-mapping-grid">
                            <?php foreach (array('folios' => 'Folios', 'boleto' => 'Boleto', 'cantidad' => 'Cantidad', 'cartera' => 'Cartera', 'control' => 'Control') as $field => $label): ?>
                                <div class="field">
                                    <label class="label" for="mapping_<?= html_escape($field) ?>"><?= html_escape($label) ?> <span>obligatorio</span></label>
                                    <div class="control select is-fullwidth">
                                        <select id="mapping_<?= html_escape($field) ?>" name="mapping[<?= html_escape($field) ?>]" required>
                                            <option value="">Selecciona una columna</option>
                                            <?php foreach ($stage_columns as $index => $column): ?>
                                                <option value="<?= (int) $index ?>" <?= isset($stage_mapping[$field]) && (string) $stage_mapping[$field] === (string) $index ? 'selected' : '' ?>><?= html_escape($column !== '' ? $column : 'Columna ' . ($index + 1)) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="database-defaults">
                            <strong>Campos automáticos para cada boleto</strong>
                            <span><code>se_escaneo</code> = NO</span>
                            <span><code>id_usuario</code> = 0000</span>
                            <span><code>fecha_escaneado</code> = 0000-00-00</span>
                            <span><code>hora_escaneado</code> = 00:00:00</span>
                        </div>

                        <?php if (!empty($stage_preview)): ?>
                            <div class="database-preview-wrap">
                                <h3>Vista previa</h3>
                                <div class="database-preview-scroll">
                                    <table class="table">
                                        <thead><tr><?php foreach ($stage_columns as $columnIndex => $column): ?><th><?= html_escape($column !== '' ? $column : 'Columna ' . ($columnIndex + 1)) ?></th><?php endforeach; ?></tr></thead>
                                        <tbody>
                                            <?php foreach ($stage_preview as $row): ?>
                                                <tr><?php foreach ($stage_columns as $columnIndex => $column): ?><td><?= html_escape(isset($row[$columnIndex]) ? $row[$columnIndex] : '') ?></td><?php endforeach; ?></tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="database-warning">
                            <strong>Se reemplazará el contenido de <code>tb_tickets</code>.</strong>
                            <span>También se limpiarán incidencias, saltos y reposiciones. <code>tb_usuarios</code> no se modifica.</span>
                        </div>
                        <button class="button is-primary" type="submit">Validar y reemplazar la base de boletos</button>
                    </form>
                </div>
            </section>
        <?php endif; ?>
    </main>
    <?php include APPPATH . 'views/elementos/footer.php'; ?>
</body>
</html>
