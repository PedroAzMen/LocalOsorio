<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("Profesionales");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_profesionales.php');

try {
    switch ($peticion) {
        case "buscarProfesionales":
            $respuesta = ModelProfesionales::buscar();
            break;
        case "datosProfesional":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelProfesionales::datos($id) : array('status' => '0');
            break;
        case "guardarProfesional":
            $datos = array(
                'id_profesionales' => Controlador::post('id_profesionales'),
                'nombre' => Controlador::post('nombre', true),
                'documento' => Controlador::post('documento'),
                'telefono' => Controlador::post('telefono'),
                'especialidad' => Controlador::post('especialidad', true),
                'color' => Controlador::post('color'),
            );
            $valido = Validar::longitud($datos['nombre'], 2, 120)
                && ($datos['documento'] === '' || (Validar::patroncedulas($datos['documento']) && Validar::longitud($datos['documento'], 4, 20)))
                && ($datos['telefono'] === '' || (Validar::patronnumeros($datos['telefono']) && Validar::longitud($datos['telefono'], 7, 15)))
                && Validar::longitud((string)$datos['especialidad'], 0, 100)
                && preg_match('/^#[0-9a-fA-F]{6}$/', (string)$datos['color'])
                && ($datos['id_profesionales'] === '' || Validar::entero($datos['id_profesionales']));
            $respuesta = $valido ? ModelProfesionales::guardar($datos) : array('status' => '0', 'mensaje' => 'Datos invalidos, verifique el formulario');
            break;
        case "cambiarEstado":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelProfesionales::cambiarEstado($id) : array('status' => '0');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
