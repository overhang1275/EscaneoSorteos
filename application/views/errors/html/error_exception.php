<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Error de aplicación | EscaneoSorteos</title>
	<link rel="stylesheet" href="<?= html_escape(app_url('assets/css/normalize.min.css')) ?>">
	<link rel="stylesheet" href="<?= html_escape(app_url('assets/css/bulma.min.css')) ?>">
	<link rel="stylesheet" href="<?= html_escape(app_url('assets/css/app-redesign.css')) ?>">
</head>
<body class="app-screen ci-error-screen">
	<main class="ci-error-shell">
		<a class="ci-error-brand" href="<?= html_escape(app_url()) ?>"><span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40"><path d="M7 9h26v22H7zM12 14v12m4-12v12m4-12v12m4-12v12m4-12v12" /></svg></span><span>EscaneoSorteos</span></a>
		<section class="ci-error-panel">
			<p class="ci-error-code">ERROR DE APLICACIÓN</p>
			<h1>Ocurrió un error interno.</h1>
			<div class="ci-error-message">
				<p><strong>Tipo:</strong> <?= html_escape(get_class($exception)) ?></p>
				<p><strong>Mensaje:</strong> <?= html_escape($message) ?></p>
				<p><strong>Archivo:</strong> <code><?= html_escape($exception->getFile()) ?></code></p>
				<p><strong>Línea:</strong> <?= (int) $exception->getLine() ?></p>
				<?php if (defined('SHOW_DEBUG_BACKTRACE') && SHOW_DEBUG_BACKTRACE === TRUE): ?>
					<details class="ci-error-trace">
						<summary>Ver detalle técnico</summary>
						<?php foreach ($exception->getTrace() as $error): ?>
							<?php if (isset($error['file']) && strpos($error['file'], realpath(BASEPATH)) !== 0): ?>
								<p><code><?= html_escape($error['file']) ?>:<?= (int) ($error['line'] ?? 0) ?></code> · <?= html_escape($error['function'] ?? '') ?></p>
							<?php endif; ?>
						<?php endforeach; ?>
					</details>
				<?php endif; ?>
			</div>
			<a class="button is-primary" href="<?= html_escape(app_url()) ?>">Volver al inicio <span aria-hidden="true">→</span></a>
		</section>
		<p class="ci-error-footer">EscaneoSorteos · Sistema de control de folios</p>
	</main>
</body>
</html>
