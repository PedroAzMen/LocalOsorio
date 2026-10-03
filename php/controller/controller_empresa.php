<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("Empresa");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_empresa.php');

try {
    switch ($peticion) {
        case "datosEmpresa":
            $respuesta = ModelEmpresa::datos();
            break;
        case "guardarEmpresa":
            $datos = array(
                'nombre' => Controlador::post('nombre', true),
                'nit' => Controlador::post('nit', true),
                'direccion' => Controlador::post('direccion', true),
                'telefono' => Controlador::post('telefono'),
                'correo' => Controlador::post('correo', true),
                'prefijo_factura' => Controlador::post('prefijo_factura', true),
                'mensaje_pie' => Controlador::post('mensaje_pie', true),
            );
            $valido = Validar::longitud($datos['nombre'], 2, 120)
                && Validar::longitud((string)$datos['nit'], 0, 30)
                && Validar::longitud((string)$datos['direccion'], 0, 150)
                && Validar::longitud((string)$datos['telefono'], 0, 50)
                && ($datos['correo'] === '' || Validar::correo($datos['correo']))
                && preg_match('/^[A-Z0-9]{1,10}$/', (string)$datos['prefijo_factura'])
                && Validar::longitud((string)$datos['mensaje_pie'], 0, 500);
            $respuesta = $valido ? ModelEmpresa::guardar($datos) : array('status' => '0', 'mensaje' => 'Datos invalidos, verifique el formulario');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
