<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("Facturas");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_facturas.php');

try {
    switch ($peticion) {
        case "buscarFacturas":
            $fechaInicial = Controlador::post('fecha_inicial');
            $fechaFinal = Controlador::post('fecha_final');
            $valido = Validar::fecha($fechaInicial, '-', 'amd') && Validar::fecha($fechaFinal, '-', 'amd') && $fechaInicial <= $fechaFinal;
            $respuesta = $valido ? ModelFacturas::buscar($fechaInicial, $fechaFinal) : array('status' => '0', 'mensaje' => 'Rango de fechas invalido');
            break;
        case "datosCita":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelFacturas::datosCita($id) : array('status' => '0');
            break;
        case "crearFactura":
            $datos = array(
                'id_clientes' => Controlador::post('selectCliente'),
                'id_citas' => Controlador::post('id_citas'),
                'id_metodos_pago' => Controlador::post('selectMetodoPago'),
                'descuento' => Controlador::post('descuento'),
                'observaciones' => Controlador::post('observaciones'),
                // Cada item llega como S<id> (servicio) o P<id> (producto)
                'items' => Controlador::postArray('item'),
                'profesionales' => Controlador::postArray('profesional'),
                'cantidades' => Controlador::postArray('cantidad'),
                'valores' => Controlador::postArray('valor_unitario'),
            );
            $respuesta = ModelFacturas::validar($datos) ? ModelFacturas::crear($datos) : array('status' => '0', 'mensaje' => 'Datos invalidos, verifique el detalle de la factura');
            break;
        case "anularFactura":
            $id = Controlador::post('id');
            $motivo = Controlador::post('motivo', true);
            $valido = Validar::entero($id) && Validar::longitud((string)$motivo, 5, 500);
            $respuesta = $valido ? ModelFacturas::anular($id, $motivo) : array('status' => '0', 'mensaje' => 'Indique el motivo de la anulacion (minimo 5 caracteres)');
            break;
        case "pdfFactura":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelFacturas::pdf($id) : array('status' => '0');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
