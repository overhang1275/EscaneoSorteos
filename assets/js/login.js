//const loading = document.getElementById('loading');
//Div donde vamos a mostrar las alertas.
const mensaje = document.getElementById('mensaje');
//Son objetos del formulario.
const user = document.getElementById('user');
const pass = document.getElementById('pass');
const boton = document.getElementById('loguear');
//estamos creando el button cerrar
const close_button = document.createElement('button');
close_button.className = "delete";
var texto_notificacion;
mensaje.style.display = 'none';

//funciones click
close_button.addEventListener('click',() =>{
	mensaje.style.display = 'none';
});

boton.addEventListener('click', async () => {
	if (user.value.length > 0 && pass.value.length > 0) {
		const res = await axios.post('loguear',{user:user.value,pass:pass.value});
		if(res.data.includes('Redireccionando')){
			notificationSucces(res.data);
			window.location.replace('https://computerforms.com.mx/EscaneoSorteos/Dashboard');
		}else{
			notificationDanger(res.data);
		}
		//console.log(res.data);
	} else {
		notificationDanger("Debes llenar todos los campos de texto");
	}

});

function notificationDanger(texto) {
	mensaje.style.display = 'block';
	mensaje.innerText = "";
	mensaje.className = "notification is-danger";
	mensaje.appendChild(close_button);
	texto_notificacion = document.createTextNode(texto);
	mensaje.appendChild(texto_notificacion);
}
function notificationSucces(texto) {
	mensaje.style.display = 'block';
	mensaje.innerText = "";
	mensaje.className = "notification is-success";
	mensaje.appendChild(close_button);
	texto_notificacion = document.createTextNode(texto);
	mensaje.appendChild(texto_notificacion);
}
function notificationHTML(texto) {
	mensaje.style.display = 'block';
	mensaje.innerText = "";
	mensaje.innerHTML = texto;
	mensaje.className = "notification is-success";
	//mensaje.appendChild(close_button);
}