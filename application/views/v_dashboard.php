<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escaneo</title>
    <?php include APPPATH . 'views/elementos/header.php'; ?>
    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/app-redesign.css')) ?>">
</head>
<body class="app-screen screen-scan">
    <!-- Lock screen modal -->
    <div id="lock" class="lock_scren">
        <div class="modal is-active">
            <div class="modal-background"></div>
            <div class="modal-card">
                <header class="modal-card-head">
                    <p id="modal_title_error" class="modal-card-title">El Boleto ya se escaneo</p>
                </header>
                <section class="modal-card-body">
                    <div class="field">
                        <label class="label">Token del supervisor</label>
                        <div class="control">
                            <input id="pass_super" class="input" type="password" placeholder="********">
                        </div>
                    </div>

                    <div class="field">
                        <label class="label" for="type_error">Tipo de incidencia</label>
                        <div class="control">
                            <input id="type_error" class="input" type="text" autocomplete="off" placeholder="Escanea una etiqueta o elige abajo">
                        </div>
                        <p class="scanner-error-hint">Elige el motivo que describa lo ocurrido o escanea su etiqueta.</p>
                        <div class="scanner-error-choices" role="group" aria-label="Selecciona el tipo de incidencia">
                            <?php foreach ($scanner_incidents as $errorType => $description) { ?>
                                <button type="button" class="scanner-error-choice" data-error-value="<?= html_escape($errorType) ?>" aria-pressed="false">
                                    <?= html_escape($errorType) ?>
                                    <span class="scanner-error-choice-description"><?= html_escape($description) ?></span>
                                </button>
                            <?php } ?>
                        </div>
                    </div>
                    <button id="submit_scan_error" class="button is-primary is-fullwidth" type="button">Registrar incidencia</button>
                </section>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <div class="container scan-container">
        <?php $active_nav = 'scan'; include APPPATH . 'views/elementos/navbar_operacion.php'; ?>
        <header class="scan-heading">
            <div>
                <p class="eyebrow">CONTROL OPERATIVO</p>
                <h1>Estación de escaneo</h1>
                <p>Selecciona una cartera y lee sus folios en orden.</p>
            </div>
            <span class="scan-step">01 / ESCANEO</span>
        </header>
        <div class="columns is-desktop is-mobile">
            <div class="column">
                <div class="field">
                    <label class="label">Cartera</label>
                    <div class="control">
                        <input id="wallet" class="input" type="text" placeholder="Escanea la cartera" onkeypress='return event.charCode >= 48 && event.charCode <= 57'>
                    </div>
                </div>
            </div>
            <div class="column">
                <div class="field">
                    <label class="label">Folio</label>
                    <div class="control">
                        <input id="folio_number" class="input" type="text" placeholder="Escanea el folio del boleto">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container scan-results">
        <div class="columns is-desktop is-mobile">
            <div class="column">
                <section id="color-boleto" class="hero is-primary">
                    <div class="hero-body">
                        <p class="title">Consulta de cartera</p>
                        <p class="subtitle">Los boletos y su estado se muestran en la tabla.</p>
                    </div>
                </section>
            </div>

            <div class="column">
                <div id="data_table" class="container is-centered">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><abbr title="control">N° Control</abbr></th>
                                <th><abbr title="Folio">Folio</abbr></th>
                                <th><abbr title="Cartera">Cartera</abbr></th>
                                <th><abbr title="Escaneado">Escaneado</abbr></th>
                                <th><abbr title="Fecha">Fecha</abbr></th>
                                <th><abbr title="Hora">Hora</abbr></th>
                                <th><abbr title="Usuario">Usuario</abbr></th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr>
                                <th><abbr title="control">N° Control</abbr></th>
                                <th><abbr title="Folio">Folio</abbr></th>
                                <th><abbr title="Cartera">Cartera</abbr></th>
                                <th><abbr title="Escaneado">Escaneado</abbr></th>
                                <th><abbr title="Fecha">Fecha</abbr></th>
                                <th><abbr title="Hora">Hora</abbr></th>
                                <th><abbr title="Usuario">Usuario</abbr></th>
                            </tr>
                        </tfoot>
                        <tbody id="dabasase_row">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php include APPPATH . 'views/elementos/footer.php'; ?>

    <!-- Script at the bottom -->
    <script type="text/javascript" src="<?= html_escape(app_url('assets/js/dashboard.js')) ?>"></script>
</body>
</html>
