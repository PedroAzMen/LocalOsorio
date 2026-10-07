<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("Inventario");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_inventario.php');

function rangoFechasValido($fechaInicial, $fechaFinal)
{
    return Validar::fecha($fechaInicial, '-', 'amd') && Validar::fecha($fechaFinal, '-', 'amd') && $fechaInicial <= $fechaFinal;
}

try {
    switch ($peticion) {
        case "buscarProductos":
            $fechaInicial = Controlador::post('fecha_inicial');
            $fechaFinal = Controlador::post('fecha_final');
            $respuesta = rangoFechasValido($fechaInicial, $fechaFinal) ? ModelInventario::buscar($fechaInicial, $fechaFinal) : array('status' => '0', 'mensaje' => 'Rango de fechas invalido');
            break;
        case "datosProducto":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelInventario::datos($id) : array('status' => '0');
            break;
        case "guardarProducto":
            $datos = array(
                'id_productos' => Controlador::post('id_productos'),
                'id_categorias_productos' => Controlador::post('selectCategoria'),
                'codigo' => Controlador::post('codigo', true),
                'nombre' => Controlador::post('nombre', true),
                'marca' => Controlador::post('marca', true),
                'descripcion' => Controlador::post('descripcion'),
                'costo' => Controlador::post('costo'),
                'precio_venta' => Controlador::post('precio_venta'),
                'stock_minimo' => Controlador::post('stock_minimo'),
                'stock_inicial' => Controlador::post('stock_inicial'),
            );
            $nuevo = $datos['id_productos'] === '';
            $valido = Validar::entero($datos['id_categorias_productos'])
                && Validar::longitud($datos['nombre'], 2, 120)
                && ($datos['codigo'] === '' || preg_match('/^[A-Z0-9\-]{1,40}$/', (string)$datos['codigo']))
                && Validar::longitud((string)$datos['marca'], 0, 80)
                && Validar::longitud((string)$datos['descripcion'], 0, 500)
                && Validar::patronnumeros($datos['costo'])
                && Validar::patronnumeros($datos['precio_venta'])
                && Validar::numeroenrango($datos['stock_minimo'], 0, 100000)
                && ($nuevo ? Validar::numeroenrango($datos['stock_inicial'], 0, 100000) : Validar::entero($datos['id_productos']));
            $respuesta = $valido ? ModelInventario::guardar($datos) : array('status' => '0', 'mensaje' => 'Datos invalidos, verifique el formulario');
            break;
        case "cambiarEstado":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelInventario::cambiarEstado($id) : array('status' => '0');
            break;
        case "registrarMovimiento":
            $id = Controlador::post('id_productos');
            $tipo = Controlador::post('selectTipoMovimiento');
            $cantidad = Controlador::post('cantidad');
            $costo = Controlador::post('costo_unitario');
            $observaciones = Controlador::post('observaciones', true);
            $esCompra = $tipo == ModelInventario::ENTRADA_COMPRA;
            $valido = Validar::entero($id)
                && Validar::valorenvalores($tipo, ModelInventario::TIPOS_MANUALES)
                && Validar::numeroenrango($cantidad, 1, 100000)
                && ($esCompra ? Validar::patronnumeros($costo) : true)
                // Los ajustes y consumos deben explicar el motivo
                && ($esCompra ? Validar::longitud((string)$observaciones, 0, 500) : Validar::longitud((string)$observaciones, 5, 500));
            $respuesta = $valido
                ? ModelInventario::movimientoManual((int)$id, (int)$tipo, (int)$cantidad, $esCompra ? (float)$costo : null, $observaciones === '' ? null : $observaciones)
                : array('status' => '0', 'mensaje' => 'Datos invalidos: la cantidad debe ser mayor a 0 y los ajustes requieren un motivo (minimo 5 caracteres)');
            break;
        case "kardex":
            $id = Controlador::post('id');
            $fechaInicial = Controlador::post('fecha_inicial');
            $fechaFinal = Controlador::post('fecha_final');
            $respuesta = Validar::entero($id) && rangoFechasValido($fechaInicial, $fechaFinal) ? ModelInventario::kardex($id, $fechaInicial, $fechaFinal) : array('status' => '0');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
