<!DOCTYPE html>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Iniciar sesión | EscaneoSorteos</title>
	<?php include APPPATH . 'views/elementos/header.php'; ?>
	<link rel="stylesheet" href="<?= html_escape(app_url('assets/css/app-redesign.css')) ?>">
</head>

<body class="app-screen screen-login">
	<main class="login-layout">
		<section class="login-aside" aria-label="EscaneoSorteos">
			<a class="login-brand" href="<?= html_escape(app_url()) ?>" aria-label="EscaneoSorteos, inicio">
				<span class="login-brand-mark" aria-hidden="true">
					<svg viewBox="0 0 40 40" focusable="false">
						<path d="M7 9h26v22H7zM12 14v12m4-12v12m4-12v12m4-12v12m4-12v12" />
					</svg>
				</span>
				<span class="login-brand-name">EscaneoSorteos</span>
			</a>

			<div class="login-aside-copy">
				<p class="login-kicker">ESTACIÓN DE OPERACIÓN</p>
				<h2>Cada folio<br>en su lugar.</h2>
				<p>Accede a la estación para registrar boletos y consultar el avance del sorteo.</p>
			</div>

			<div class="folio-sample" aria-hidden="true">
				<div class="folio-sample-top"><span>FOLIO DE BOLETO</span><span>EJEMPLO</span></div>
				<div class="folio-sample-number">000<span>042</span></div>
				<div class="folio-bars"></div>
				<div class="folio-sample-bottom"><span>CONTROL DE ESCANEO</span><span>ES · 042</span></div>
			</div>
			<p class="login-aside-foot">Registro claro. Seguimiento confiable.</p>
		</section>

		<section class="login-main" aria-labelledby="login-title">
			<div class="login-panel">
				<p class="login-kicker login-kicker-light">ACCESO AL SISTEMA</p>
				<div class="login-heading">
					<h1 id="login-title">Bienvenido</h1>
					<p>Ingresa con tu cuenta de operador para continuar.</p>
				</div>

				<div class="field">
					<label class="label" for="user">Usuario</label>
					<div class="control login-input-wrap">
						<svg class="login-field-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"></circle><path d="M5 20c.5-3.2 3.1-5 7-5s6.5 1.8 7 5"></path></svg>
						<input id="user" class="input" type="text" placeholder="Tu usuario" autocomplete="username" autocapitalize="none" spellcheck="false" aria-label="Usuario">
					</div>
				</div>

				<div class="field">
					<label class="label" for="pass">Contraseña</label>
					<div class="control login-input-wrap">
						<svg class="login-field-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10" width="14" height="10" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
						<input id="pass" class="input" type="password" placeholder="Tu contraseña" autocomplete="current-password" aria-label="Contraseña">
					</div>
				</div>

				<button
					id="loguear"
					class="button is-primary"
					data-login-url="<?= html_escape(app_url('loguear')) ?>"
					data-dashboard-url="<?= html_escape(app_url('Dashboard')) ?>"
				>Entrar al sistema <span aria-hidden="true">→</span></button>
				<div id="mensaje" class="notification" role="status" aria-live="polite"></div>
				<p class="login-access-note"><span aria-hidden="true"></span> Acceso exclusivo para personal autorizado</p>
			</div>
		</section>
	</main>
	<?php include APPPATH . 'views/elementos/footer.php'; ?>
	<script src="<?= html_escape(app_url('assets/js/login.js')) ?>"></script>
</body>

</html>
