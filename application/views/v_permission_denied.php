<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acceso restringido | EscaneoSorteos</title>
    <?php include APPPATH . 'views/elementos/header.php'; ?>
    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/app-redesign.css')) ?>">
</head>
<body class="app-screen screen-denied">
    <?php
        $role = $this->session->userdata('tipo');
        $returnRoute = $role === 'supervisor' ? 'Reportes' : 'Dashboard';
        $returnLabel = $role === 'supervisor' ? 'Volver a reportes' : 'Volver a escaneo';
    ?>
    <header class="container denied-container">
        <?php $active_nav = ''; include APPPATH . 'views/elementos/navbar_operacion.php'; ?>
    </header>

    <main class="container denied-container denied-main">
        <section class="denied-panel" aria-labelledby="denied-title">
            <div class="denied-content">
                <p class="denied-code">403 · ACCESO RESTRINGIDO</p>
                <h1 id="denied-title">Esta sección no está disponible para tu cuenta.</h1>
                <p class="subtitle">Tu sesión sigue activa, pero tu rol no tiene permiso para abrir esta página. Si necesitas acceso, consulta con una persona administradora.</p>
                <a class="button is-primary" href="<?= html_escape(app_url($returnRoute)) ?>"><?= html_escape($returnLabel) ?> <span aria-hidden="true">→</span></a>
            </div>
        </section>
    </main>

    <?php include APPPATH . 'views/elementos/footer.php'; ?>
    <script src="<?= html_escape(app_url('assets/js/dashboard.js')) ?>"></script>
</body>
</html>
