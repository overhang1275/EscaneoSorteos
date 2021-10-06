//DOM HTML
const btn_logout = document.getElementById("logout");
const div_tabla = document.getElementById("data_table");
const div_filas = document.getElementById("dabasase_row");
const lock_screen = document.getElementById("lock");
const input_wallet = document.getElementById("wallet");
const input_folio_number = document.getElementById("folio_number");
//focus
input_wallet.focus();
//modal
const pass_super = document.getElementById("pass_super");
const type_error = document.getElementById("type_error");
//css
input_folio_number.disabled = true;
div_tabla.style.display = "none";
//eventos para manimular DOMContentLoaded
function limpiarFolioNumber() {
	input_folio_number.value = "";
	input_folio_number.focus();
}
function limpiarWallet() {
	input_wallet.value = "";
	input_wallet.focus();
}
function lockScreen(mensaje) {
	pass_super.focus();
	pass_super.value = "";
	type_error.value = "";
	modal_title_error.innerText = mensaje;
	input_folio_number.disabled = true;
	lock_screen.style.display = "block";
	pass_super.focus();
}
//eventos click y keypress
input_wallet.addEventListener("keypress", (e) => {
	if (e.key === "Enter") {
		// code for enter
		//alert("esto es el enter");
		getTicketsPerWallet();
		limpiarFolioNumber();
	}
});

input_folio_number.addEventListener("keypress", (e) => {
	if (e.key === "Enter") {
		// code for enter
		//alert("actualizando tabla");
		//getTicketsPerWallet();
		input_folio_number.disabled = true;
		validateScannedTickets();
		input_folio_number.disabled = false;
		input_folio_number.focus();
	}
});
btn_logout.addEventListener("click", async () => {
	const res = await axios.post("logout");
	if (res.data.includes("Saliendo")) {
		window.location.replace("https://computerforms.com.mx/EscaneoSorteos");
	}
});
pass_super.addEventListener("keypress", (tecla) => {
	if (tecla.key === "Enter") {
		type_error.focus();
	}
});
type_error.addEventListener("keypress", async (tecla) => {
	if (tecla.key === "Enter") {
		const res = await axios.post(
			"C_Escaneo/unlockScreen",
			JSON.stringify({
				token: pass_super.value,
				error: type_error.value,
				ticket: input_folio_number.value,
				wallet: input_wallet.value,
			})
		);
		let datos = res.data;
		if (datos === 1) {
			lock_screen.style.display = "none";
			input_folio_number.disabled = false;
			getTicketsPerWallet();
			limpiarFolioNumber();
		}
		if (datos === 3) {
			alert("Hubo un error | Ingresa un tipo de error valido");
			type_error.focus();
		}
		if (datos == 2) {
			alert("Hubo un error | El token no es valido");
			pass_super.focus();
		}
		if (datos == 4) {
			alert(
				"Advertencia | La cartera: " +
					input_wallet.value +
					" se solicito como reposicion."
			);
			limpiarFolioNumber();
			limpiarWallet();
			input_wallet.disabled = false;
			div_tabla.style.display = "none";
			lock_screen.style.display = "none";
			input_folio_number.disabled = true;
		}
	}
});
//evento menu burger
document.addEventListener("DOMContentLoaded", () => {
	// Get all "navbar-burger" elements
	const $navbarBurgers = Array.prototype.slice.call(
		document.querySelectorAll(".navbar-burger"),
		0
	);
	// Check if there are any navbar burgers
	if ($navbarBurgers.length > 0) {
		// Add a click event on each of them
		$navbarBurgers.forEach((el) => {
			el.addEventListener("click", () => {
				// Get the target from the "data-target" attribute
				const target = el.dataset.target;
				const $target = document.getElementById(target);

				// Toggle the "is-active" class on both the "navbar-burger" and the "navbar-menu"
				el.classList.toggle("is-active");
				$target.classList.toggle("is-active");
			});
		});
	}
});
// funciones que recuperan informacion de la base de datos.
async function getTicketsPerWallet() {
	// do something
	let rowTableHtml = "";
	const res = await axios.post(
		"C_Escaneo/getTicketsPerWallet",
		JSON.stringify({
			wallet: input_wallet.value,
		})
	);
	const json = res.data;
	if (json.includes("wallet completed")) {
		alert("Cartera completa | no puedes escanearla de nuevo");
		limpiarFolioNumber();
		input_wallet.disabled = false;
		input_folio_number.disabled = true;
		limpiarWallet();
		div_tabla.style.display = "none";
	}
	if (!json.includes("No se encontro la cartera")) {
		json.forEach((item, index) => {
			var color = ``;
			if (json[index].se_escaneo == "SI") {
				color = `class='has-text-centered has-text-primary-light has-background-primary'`;
			} else if (json[index].se_escaneo == "REPO") {
				color = `class='has-text-centered has-text-link-dark has-background-warning'`;
			} else {
				color = `class='has-text-centered has-text-danger-light has-background-danger'`;
			}
			rowTableHtml += `
				<tr>
					<th>${json[index].control}</th>
					<td>${json[index].folios}<strong></strong></td>
					<td>${json[index].cartera}</td>
					<td ${color}>${json[index].se_escaneo}</td>
					<td>${json[index].fecha_escaneado}</td>
					<td>${json[index].hora_escaneado}</td>
					<td>${json[index].id_usuario}</td>
				</tr>
			`;
		});
		input_wallet.disabled = true;
		input_folio_number.disabled = false;
		div_filas.innerHTML = rowTableHtml;
		div_tabla.style.display = "block";
		input_folio_number.focus();
	} else {
		//alert(json);
		input_wallet.disabled = false;
		input_folio_number.disabled = true;
	}
}

async function validateScannedTickets() {
	const modal_title_error = document.getElementById("modal_title_error");
	const res = await axios.post(
		"C_Escaneo/validateScannedTickets",
		JSON.stringify({
			escaneado: input_folio_number.value,
			wallet: input_wallet.value,
		})
	);
	const json = res.data;
	if (!json.includes("no found")) {
		let resultado = "";
		json.forEach((item, index) => {
			resultado = json[index].se_escaneo;
		});
		if (resultado.includes("SI")) {
			//alert("Ya se habia escaneado con anterioridad este folio | Revisa armado");
			lockScreen("Boleto escaneado con anterioridad");
		}
		if (resultado.includes("NO")) {
			updateScannedTickets();
		}
	} else {
		lockScreen("Boleto no se encuentra en esta cartera");
		console.log(input_wallet.value);
		console.log(input_folio_number.value);
	}
}

async function updateScannedTickets() {
	const _MINCONTROL = await axios.post(
		"C_Escaneo/getMinControlTicket",
		JSON.stringify({
			wallet: input_wallet.value,
		})
	);
	const _CONTROL = await axios.post(
		"C_Escaneo/getControlTicket",
		JSON.stringify({
			folio: input_folio_number.value,
		})
	);

	if (
		parseInt(_MINCONTROL.data) < parseInt(_CONTROL.data) ||
		parseInt(_MINCONTROL.data) > parseInt(_CONTROL.data)
	) {
		//alert("Hubo un error | Verifica el armado de tu cartera, debes escanear en orden");
		lockScreen(
			"Hubo un error | Verifica el armado de tu cartera\ndebes escanear en orden"
		);
	} else if (parseInt(_MINCONTROL.data) == parseInt(_CONTROL.data)) {
		const res = await axios.post("C_Escaneo/updateScannedTickets", {
			folio: input_folio_number.value,
		});
		limpiarFolioNumber();
		getTicketsPerWallet();
	}
}
