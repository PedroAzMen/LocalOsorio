<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("Agenda");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_agenda.php');

function fechaHoraValida($valor)
{
    $fecha = DateTime::createFromFormat('Y-m-d H:i:s', (string)$valor);
    return $fecha !== false && $fecha->format('Y-m-d H:i:s') === $valor;
}

try {
    switch ($peticion) {
        case "eventosCalendario":
            $inicio = Controlador::post('inicio');
            $fin = Controlador::post('fin');
            $profesional = Controlador::post('profesional');
            $valido = fechaHoraValida($inicio) && fechaHoraValida($fin) && Validar::patronnumeros($profesional);
            $respuesta = $valido ? ModelAgenda::eventos($inicio, $fin, (int)$profesional) : array('status' => '0');
            break;
        case "datosCita":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelAgenda::datos($id) : array('status' => '0');
            break;
        case "guardarCita":
            $fecha = Controlador::post('fecha');
            $datos = array(
                'id_citas' => Controlador::post('id_citas'),
                'id_clientes' => Controlador::post('selectCliente'),
                'id_profesionales' => Controlador::post('selectProfesional'),
                'fecha_inicio' => $fecha . ' ' . Controlador::post('hora_inicio') . ':00',
                'fecha_fin' => $fecha . ' ' . Controlador::post('hora_fin') . ':00',
                'servicios' => Controlador::postArray('selectServicios'),
                'observaciones' => Controlador::post('observaciones'),
            );
            $valido = Validar::entero($datos['id_clientes'])
                && Validar::entero($datos['id_profesionales'])
                && fechaHoraValida($datos['fecha_inicio'])
                && fechaHoraValida($datos['fecha_fin'])
                && $datos['fecha_fin'] > $datos['fecha_inicio']
                && count($datos['servicios']) > 0 && count($datos['servicios']) <= 20
                && Validar::array_numerico($datos['servicios'])
                && Validar::longitud((string)$datos['observaciones'], 0, 500)
                && ($datos['id_citas'] === '' || Validar::entero($datos['id_citas']));
            $respuesta = $valido ? ModelAgenda::guardar($datos) : array('status' => '0', 'mensaje' => 'Datos invalidos: verifique cliente, profesional, servicios y que la hora final sea mayor a la inicial');
            break;
        case "moverCita":
            $id = Controlador::post('id');
            $inicio = Controlador::post('inicio');
            $fin = Controlador::post('fin');
            $valido = Validar::entero($id) && fechaHoraValida($inicio) && fechaHoraValida($fin) && $fin > $inicio;
            $respuesta = $valido ? ModelAgenda::mover($id, $inicio, $fin) : array('status' => '0');
            break;
        case "cambiarEstadoCita":
            $id = Controlador::post('id');
            $estado = Controlador::post('estado');
            $valido = Validar::entero($id) && Validar::valorenvalores($estado, '1,2,3,4,5');
            $respuesta = $valido ? ModelAgenda::cambiarEstado($id, (int)$estado) : array('status' => '0');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
