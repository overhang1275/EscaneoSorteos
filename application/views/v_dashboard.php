<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Escaneo</title>
	<?php include APPPATH . 'views/elementos/header.php'; ?>
	<link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css') ?>">
</head>

<body>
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
						<label class="label">Tipo de error</label>
						<div class="control">
							<input id="type_error" class="input" type="text" placeholder="Daño|Acomodo|VDuplicado|FDuplicado">
						</div>
					</div>

					
				</section>

			</div>
		</div>
	</div>

	<div class="container">
		<nav class="navbar" role="navigation" aria-label="main navigation">
			<div class="navbar-brand">
				<a class="navbar-item" href="<?= base_url('Dashboard') ?>">
					<img src="https://computerforms.mx/wp-content/uploads/2021/05/computerforms-logo-azul-vector.svg" width="250">
				</a>

				<a id="navbarBurger" role="button" class="navbar-burger" data-target="navMenu" aria-label="menu" aria-expanded="false">
					<span aria-hidden="true"></span>
					<span aria-hidden="true"></span>
					<span aria-hidden="true"></span>
				</a>

			</div>

			<div id="navMenu" class="navbar-menu">
				<div class="navbar-start">
					<a class="navbar-item">
						<span class="icon has-text-success">
							<i class="fas fa-qrcode"></i>
						</span>
						<span>Escanear</span>
					</a>
					<a class="navbar-item">
						<span class="icon has-text-danger">
							<i class="fas fa-bug"></i>
						</span>
						<span>Reportes</span>
					</a>

				</div>

				<div class="navbar-end">
					<div class="navbar-item">
						<div class="buttons">
							<a id="logout" class="button is-primary">
								<strong>Cerrar sesión</strong>
							</a>
						</div>
					</div>
				</div>
			</div>
		</nav>
		<br><br>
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
						<input id="folio_number" class="input" type="text" placeholder="Escanea el folio del boleto" onkeypress='return event.charCode >= 48 && event.charCode <= 57'>
					</div>
				</div>
			</div>

		</div>
	</div>
	<div class="container">
		<div class="columns is-desktop is-mobile">
			<div class="column">
				<section class="hero is-primary">
					<div class="hero-body">
						<p class="title">
							Por escanear: 10
						</p>
						<p class="subtitle">
							Escaneados: 1
						</p>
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

	<!-- <footer class="footer">
		<div class="content has-text-centered">
			<p>
				<strong>ComputerForms | Ticket Scan  </strong> by <a href="https://github.com/AnthonyTepach">Anthony Tepach</a>. The source code is licensed
				<a href="http://opensource.org/licenses/mit-license.php">MIT</a>. The website content
				is licensed <a href="http://creativecommons.org/licenses/by-nc-sa/4.0/">CC BY NC SA 4.0</a>.
			</p>
		</div>
	</footer> -->

</body>
<script type="text/javascript" src="<?= base_url('assets/js/dashboard.js') ?>"></script>

</html>