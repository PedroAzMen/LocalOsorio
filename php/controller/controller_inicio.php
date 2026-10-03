<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("Inicio");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_inicio.php');

try {
    switch ($peticion) {
        case "indicadores":
            $respuesta = ModelInicio::indicadores();
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
