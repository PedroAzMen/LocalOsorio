<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("Clientes");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_clientes.php');

try {
    switch ($peticion) {
        case "buscarClientes":
            $filtro = Controlador::post('filtroEstado');
            $respuesta = Validar::valorenvalores($filtro, '0,1,2') ? ModelClientes::buscar($filtro) : array('status' => '0');
            break;
        case "datosCliente":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelClientes::datos($id) : array('status' => '0');
            break;
        case "guardarCliente":
            $datos = array(
                'id_clientes' => Controlador::post('id_clientes'),
                'nombre' => Controlador::post('nombre', true),
                'apellido' => Controlador::post('apellido', true),
                'id_tipo_documentos' => Controlador::post('selectTipoDocumento'),
                'documento' => Controlador::post('documento', true),
                'telefono' => Controlador::post('telefono'),
                'correo' => Controlador::post('correo', true),
                'fecha_nacimiento' => Controlador::post('fecha_nacimiento'),
                'direccion' => Controlador::post('direccion', true),
                'observaciones' => Controlador::post('observaciones'),
            );
            $respuesta = ModelClientes::validar($datos) ? ModelClientes::guardar($datos) : array('status' => '0', 'mensaje' => 'Datos invalidos, verifique el formulario');
            break;
        case "cambiarEstado":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelClientes::cambiarEstado($id) : array('status' => '0');
            break;
        case "historialCliente":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelClientes::historial($id) : array('status' => '0');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
