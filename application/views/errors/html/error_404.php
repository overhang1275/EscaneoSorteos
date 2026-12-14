<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Página no encontrada | EscaneoSorteos</title>
    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/normalize.min.css')) ?>">
    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/bulma.min.css')) ?>">
    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/app-redesign.css')) ?>">
</head>
<body class="app-screen ci-error-screen">
    <main class="ci-error-shell">
        <a class="ci-error-brand" href="<?= html_escape(app_url()) ?>"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M7 9h26v22H7zM12 14v12m4-12v12m4-12v12m4-12v12m4-12v12" /></svg></span><span>EscaneoSorteos</span></a>
        <section class="ci-error-panel">
            <p class="ci-error-code">404 · PÁGINA NO ENCONTRADA</p>
            <h1><?php echo $heading; ?></h1>
            <div class="ci-error-message"><?php echo $message; ?></div>
            <a class="button is-primary" href="<?= html_escape(app_url()) ?>">Volver al inicio <span aria-hidden="true">→</span></a>
        </section>
        <p class="ci-error-footer">EscaneoSorteos · Sistema de control de folios</p>
    </main>
</body>
</html>
