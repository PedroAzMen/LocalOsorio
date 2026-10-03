// URL base del proyecto (carpeta de la pagina actual), incluye el puerto si lo hay
var urlBase = rutaActual();
function rutaActual() {
	var ruta = window.location.pathname;
	return window.location.origin + ruta.substring(0, ruta.lastIndexOf("/") + 1);
}
