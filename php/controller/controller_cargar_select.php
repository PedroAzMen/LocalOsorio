<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/rutas.php');
require_once(rutaBase . 'php/libraries/sesion.php');
require_once(rutaBase . 'php/libraries/validaciones.php');
require_once(rutaBase . 'php/controller/controller_login.php');
header('Content-Type: application/json; charset=utf-8');

$esAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
if (!$esAjax || !isset($_POST['select'])) {
    echo json_encode(array('status' => '0'));
    exit();
}
if (!controller_login::verificarSesion()) {
    echo json_encode(array('status' => 'sesion'));
    exit();
}

require_once(rutaBase . 'php/model/model_cargar_select.php');
try {
    switch ($_POST['select']) {
        case 'cargarTipoDocumento':
            $respuesta = model_cargar_select::cargarTipoDocumento();
            break;
        case 'cargarCategoriasServicios':
            $respuesta = model_cargar_select::cargarCategoriasServicios();
            break;
        case 'cargarServicios':
            $respuesta = model_cargar_select::cargarServicios();
            break;
        case 'cargarItemsFactura':
            $respuesta = model_cargar_select::cargarItemsFactura();
            break;
        case 'cargarCategoriasProductos':
            $respuesta = model_cargar_select::cargarCategoriasProductos();
            break;
        case 'cargarTiposMovimientoManual':
            $respuesta = model_cargar_select::cargarTiposMovimientoManual();
            break;
        case 'cargarProfesionales':
            $respuesta = model_cargar_select::cargarProfesionales();
            break;
        case 'cargarMetodosPago':
            $respuesta = model_cargar_select::cargarMetodosPago();
            break;
        case 'cargarEstadosCitas':
            $respuesta = model_cargar_select::cargarEstadosCitas();
            break;
        case 'cargarRoles':
            $respuesta = model_cargar_select::cargarRoles();
            break;
        case 'cargarSubModulos':
            $respuesta = model_cargar_select::cargarSubModulos();
            break;
        case 'buscarClientes':
            $texto = isset($_POST['q']) ? trim($_POST['q']) : '';
            $respuesta = Validar::longitud($texto, 2, 60) ? model_cargar_select::buscarClientes($texto) : array('results' => array());
            break;
        case 'clientePorId':
            $id = isset($_POST['id']) ? trim($_POST['id']) : '';
            $respuesta = Validar::entero($id) ? model_cargar_select::clientePorId($id) : array('status' => '0');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    error_log('[LocalOsorio] ' . $e->getMessage());
    $respuesta = array('status' => '0');
}
echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
