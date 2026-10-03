<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("Servicios");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_servicios.php');

try {
    switch ($peticion) {
        case "buscarServicios":
            $respuesta = ModelServicios::buscar();
            break;
        case "datosServicio":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelServicios::datos($id) : array('status' => '0');
            break;
        case "guardarServicio":
            $datos = array(
                'id_servicios' => Controlador::post('id_servicios'),
                'id_categorias_servicios' => Controlador::post('selectCategoria'),
                'nombre' => Controlador::post('nombre', true),
                'descripcion' => Controlador::post('descripcion'),
                'precio' => Controlador::post('precio'),
                'duracion_minutos' => Controlador::post('duracion_minutos'),
            );
            $valido = Validar::entero($datos['id_categorias_servicios'])
                && Validar::longitud($datos['nombre'], 2, 120)
                && Validar::longitud((string)$datos['descripcion'], 0, 500)
                && Validar::patronnumeros($datos['precio'])
                && Validar::numeroenrango($datos['duracion_minutos'], 5, 600)
                && ($datos['id_servicios'] === '' || Validar::entero($datos['id_servicios']));
            $respuesta = $valido ? ModelServicios::guardar($datos) : array('status' => '0', 'mensaje' => 'Datos invalidos, verifique el formulario');
            break;
        case "cambiarEstado":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelServicios::cambiarEstado($id) : array('status' => '0');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
