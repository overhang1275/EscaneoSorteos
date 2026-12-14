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



window.addEventListener("beforeunload", () => {
    // Si el lock screen está visible al momento de recargar, se registra
    if (lock_screen.style.display === "block") {
        navigator.sendBeacon("C_Escaneo/registrarIntentoSalto", JSON.stringify({
            wallet: input_wallet.value || null,
            folio: input_folio_number.value || null,
            motivo: "Intentó recargar con el popup activo"
        }));
    }
});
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
    pass_super.value = "";
    type_error.value = "";
    modal_title_error.innerText = mensaje;
    input_folio_number.disabled = true;
    lock_screen.style.display = "block";
    setTimeout(() => pass_super.focus(), 100); // Agregar pequeño delay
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
	const res = await axios.post(btn_logout.dataset.logoutUrl);
	if (res.data.includes("Saliendo")) {
			window.location.replace(btn_logout.dataset.loginUrl);
	}
});
pass_super.addEventListener("keypress", (tecla) => {
	if (tecla.key === "Enter") {
		if (type_error.value.trim()) {
			submitScanError();
		} else {
			type_error.focus();
		}
	}
});

const errorChoiceButtons = Array.from(document.querySelectorAll(".scanner-error-choice"));
const submitScanErrorButton = document.getElementById("submit_scan_error");
submitScanErrorButton.addEventListener("click", submitScanError);

function setSelectedError(value) {
	type_error.value = value;
	errorChoiceButtons.forEach((button) => {
		button.setAttribute("aria-pressed", String(button.dataset.errorValue === value));
	});
}

errorChoiceButtons.forEach((button) => {
	button.addEventListener("click", () => {
		setSelectedError(button.dataset.errorValue);
		pass_super.focus();
	});
});

type_error.addEventListener("input", () => {
	const value = type_error.value.trim();
	errorChoiceButtons.forEach((button) => {
		button.setAttribute("aria-pressed", String(button.dataset.errorValue === value));
	});
});

type_error.addEventListener("keypress", (tecla) => {
	if (tecla.key === "Enter") submitScanError();
});

async function submitScanError() {
	if (!pass_super.value.trim() || !type_error.value.trim() || !input_folio_number.value.trim() || !input_wallet.value.trim()) {
		alert("Completa el token del supervisor y selecciona el tipo de incidencia.");
		if (!type_error.value.trim()) type_error.focus();
		else pass_super.focus();
		return;
	}

	try {
		const res = await axios.post("C_Escaneo/unlockScreen", {
			token: pass_super.value.trim(),
			error: type_error.value.trim(),
			ticket: input_folio_number.value.trim(),
			wallet: input_wallet.value.trim(),
		});

		switch (res.data?.status) {
			case 1:
				lock_screen.style.display = "none";
				input_folio_number.disabled = false;
				getTicketsPerWallet();
				limpiarFolioNumber();
				break;

			case 2:
				alert("Hubo un error | El token no es válido");
				pass_super.focus();
				break;

			case 3:
				alert("Hubo un error | Ingresa un tipo de error válido");
				type_error.focus();
				break;

			case 4:
				alert(`Advertencia | La cartera: ${input_wallet.value} se solicitó como reposición.`);
				limpiarFolioNumber();
				limpiarWallet();
				input_wallet.disabled = false;
				div_tabla.style.display = "none";
				lock_screen.style.display = "none";
				input_folio_number.disabled = true;
				break;

			default:
				alert("Error desconocido. Intenta nuevamente.");
		}
	} catch (error) {
		console.error("Error en la solicitud:", error);
		alert("Error de conexión con el servidor. Inténtalo de nuevo.");
	}
}

/*type_error.addEventListener("keypress", async (tecla) => {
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
});*/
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
    let colorHex = "";
    try {
        const res = await axios.post(
            "C_Escaneo/getTicketsPerWallet",
            JSON.stringify({ wallet: input_wallet.value })
        );
        const json = res.data;

       // console.log(json);

        // Verificar si la cartera está completa
        if (json.status === "success" && json.message === "Todos los boletos de la cartera han sido escaneados") {
            limpiarFolioNumber();
            input_wallet.disabled = false;
            input_folio_number.disabled = true;
            limpiarWallet();
            div_tabla.style.display = "none";
            alert("Cartera completa | no puedes escanearla de nuevo");
            return;
        }

        // Verificar si la cartera no existe
        if (json.status === "error" && json.message === "No se encontró la cartera") {
            alert(`No se encontró la cartera: ${json.wallet}`);
            input_wallet.disabled = false;
            input_folio_number.disabled = true;
            return;
        }

        // Si hay datos, generamos las filas de la tabla eficientemente
        if (json.status === "success" && Array.isArray(json.data) && json.data.length > 0) {
            const fragment = document.createDocumentFragment(); // Fragmento para optimizar el DOM
            json.data.forEach((item) => {
                const row = document.createElement("tr");

                let colorClass = "has-text-danger-light has-background-danger"; // Por defecto
                if (item.se_escaneo === "SI") {
                    colorClass = "has-text-primary-light has-background-primary";
                } else if (item.se_escaneo === "REPO") {
                    colorClass = "has-text-link-dark has-background-warning";
                }

                row.innerHTML = `
                    <th>${item.control}</th>
                    <td>${item.folios}<strong></strong></td>
                    <td>${item.cartera}</td>
                    <td class="${colorClass}">${item.se_escaneo}</td>
                    <td>${item.fecha_escaneado}</td>
                    <td>${item.hora_escaneado}</td>
                    <td>${item.id_usuario}</td>
                `;

                fragment.appendChild(row);
                colorHex = item.color; // Se guarda el color solo una vez
            });

            div_filas.innerHTML = ""; // Limpiar contenido antes de insertar
            div_filas.appendChild(fragment); // Insertar fragmento optimizado
            div_filas.insertAdjacentHTML("beforeend", `<style> #color-boleto{ background-color: ${colorHex}; }</style>`);

            input_wallet.disabled = true;
            input_folio_number.disabled = false;
            div_tabla.style.display = "block";
            input_folio_number.focus();
        } else {
            alert("No hay boletos en la cartera.");
            input_wallet.disabled = false;
            input_folio_number.disabled = true;
        }
    } catch (error) {
        console.error("Error al obtener los tickets:", error);
        alert("Hubo un error al procesar la solicitud.");
    }
}


/*async function getTicketsPerWallet() {
	// do something
	let rowTableHtml = "";
	let colorHex="";
	const res = await axios.post(
		"C_Escaneo/getTicketsPerWallet",
		JSON.stringify({
			wallet: input_wallet.value,
		})
	);
	const json = res.data;

	console.log(json);
	console.log(typeof json);


	if (json.includes("wallet completed successfully")) {
		//lockScreen("Cartera completa | no puedes escanearla de nuevo");
		limpiarFolioNumber();
		input_wallet.disabled = false;
		input_folio_number.disabled = true;
		limpiarWallet();
		div_tabla.style.display = "none";
		alert("Cartera completa | no puedes escanearla de nuevo");
	}


	if (!json.includes("NO EXISTE CARTERA")) {
		json.forEach((item, index) => {
			var colorr = ``;
			if (json[index].se_escaneo == "SI") {
				colorr = `class='has-text-centered has-text-primary-light has-background-primary'`;
			} else if (json[index].se_escaneo == "REPO") {
				colorr = `class='has-text-centered has-text-link-dark has-background-warning'`;
			} else {
				colorr = `class='has-text-centered has-text-danger-light has-background-danger'`;
			}
			rowTableHtml += `
				<tr>
					<th>${json[index].control}</th>
					<td>${json[index].folios}<strong></strong></td>
					<td>${json[index].cartera}</td>
					<td ${colorr}>${json[index].se_escaneo}</td>
					<td>${json[index].fecha_escaneado}</td>
					<td>${json[index].hora_escaneado}</td>
					<td>${json[index].id_usuario}</td>

				</tr>
			`;
			colorHex=json[index].color;
		});
		input_wallet.disabled = true;
		input_folio_number.disabled = false;
		div_filas.innerHTML = rowTableHtml+`<style> #color-boleto{ background-color: ${colorHex}; }</style>`;
		div_tabla.style.display = "block";
		input_folio_number.focus();
	} else {
		//alert(json);
		input_wallet.disabled = false;
		input_folio_number.disabled = true;
	}
}*/
async function validateScannedTickets() {
    try {
        const res = await axios.post("C_Escaneo/validateScannedTickets", {
            escaneado: input_folio_number.value,
            wallet: input_wallet.value
        });

        const json = res.data;

        // Verificar si la respuesta es un error
        if (json.status === "error") {
            lockScreen("Boleto no se encuentra en esta cartera");
            console.log("Cartera:", input_wallet.value);
            console.log("Folio:", input_folio_number.value);
            return;
        }

        // Extraer el estado del escaneo
        const resultado = json[0]?.se_escaneo || "NO"; // Si no hay datos, asumimos "NO"

        if (resultado === "SI") {
            lockScreen("Boleto escaneado con anterioridad");
        } else if (resultado === "NO") {
            updateScannedTickets();
        }
    } catch (error) {
        console.error("Error al validar boleto:", error);
        lockScreen("Hubo un error al validar el boleto");
    }
}
/*async function validateScannedTickets() {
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
}*/



async function updateScannedTickets() {
	try {
		const wallet = input_wallet.value;
		const folio = input_folio_number.value;

		// Obtener los datos en paralelo para mejorar el rendimiento
		const [_MINCONTROL, _CONTROL] = await Promise.all([
			axios.post("C_Escaneo/getMinControlTicket", JSON.stringify({ wallet })),
			axios.post("C_Escaneo/getControlTicket", JSON.stringify({ folio }))
		]);

		// Convertir los valores a enteros solo una vez
		const minControl = parseInt(_MINCONTROL.data);
		const control = parseInt(_CONTROL.data);

		// Verificar el orden del escaneo
		if (minControl !== control) {
			return lockScreen("Hubo un error | Verifica el armado de tu cartera\ndebes escanear en orden");
		}

		// Si el escaneo es correcto, actualizar el ticket y limpiar campos
		await axios.post("C_Escaneo/updateScannedTickets", { folio });
		limpiarFolioNumber();
		getTicketsPerWallet();
	} catch (error) {
		console.error("Error en updateScannedTickets:", error);
		alert("Ocurrió un error al procesar el ticket. Inténtalo de nuevo.");
	}
}

window.onbeforeunload = function () {
    return "No puedes recargar la página mientras estés escaneando.";
};
