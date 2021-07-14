<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Login | Escanear</title>
	<?php include APPPATH . 'views/elementos/header.php'; ?>
	<link rel="stylesheet" href="<?= base_url('assets/css/login.css') ?>">
</head>

<body>



	<div class="center_data">
		<section class="hero is-primary">
			<div class="hero-body">
				<p class="title">
					<img src="<?=base_url('assets/img/logo-computerforms-blanco.png')?>" alt="logo-computer-forms" width="300">
				</p>
				<p class="subtitle">
				Inicia sesión
				</p>
			</div>
		</section>
		<div class="box">
			<div class="field">
				<label class="label">Usuario</label>
				<div class="control">
					<input id="user" class="input" type="text" placeholder="example">
				</div>
			</div>

			<div class="field">
				<label class="label">Contraseña</label>
				<div class="control">
					<input id="pass" class="input" type="password" placeholder="********">
				</div>
			</div>

			<button id="loguear" class="button is-primary">Entrar</button>
			<hr>
			<div id="mensaje" class="notification "></div>
		</div>
	</div>
</body>

<script src="<?= base_url('assets/js/login.js') ?>"></script>

</html>