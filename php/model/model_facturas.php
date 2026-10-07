<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_inventario.php');

class ModelFacturas
{
    const ACTIVA = 1;
    const ANULADA = 3;
    const CITA_ATENDIDA = 3;
    const ID_EMPRESA = 1;

    public static function buscar($fechaInicial, $fechaFinal)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT F.id_facturas, F.numero, F.fecha,
        CONCAT(C.nombre, ' ', IFNULL(C.apellido, '')) AS cliente,
        F.subtotal, F.descuento, F.total, MP.nombre AS metodo_pago, F.id_estados, IFNULL(F.motivo_anulacion, '') AS motivo_anulacion,
        CONCAT(U.nombre, ' ', IFNULL(U.apellido, '')) AS usuario
        FROM facturas F
        JOIN clientes C ON C.id_clientes = F.id_clientes
        JOIN metodos_pago MP ON MP.id_metodos_pago = F.id_metodos_pago
        LEFT JOIN usuarios U ON U.id_usuarios = F.id_usuarios_creacion
        WHERE F.fecha >= ? AND F.fecha < DATE_ADD(?, INTERVAL 1 DAY)
        ORDER BY F.consecutivo DESC";
        $filas = conexion::consultar($mysqli, $sql, "ss", array($fechaInicial, $fechaFinal));

        $sqlResumen = "SELECT MP.nombre AS metodo_pago, COUNT(*) AS cantidad, SUM(F.total) AS total
        FROM facturas F
        JOIN metodos_pago MP ON MP.id_metodos_pago = F.id_metodos_pago
        WHERE F.id_estados = ? AND F.fecha >= ? AND F.fecha < DATE_ADD(?, INTERVAL 1 DAY)
        GROUP BY MP.id_metodos_pago
        ORDER BY total DESC";
        $resumen = conexion::consultar($mysqli, $sqlResumen, "iss", array(self::ACTIVA, $fechaInicial, $fechaFinal));
        $mysqli->close();
        return array('status' => count($filas) > 0 ? '1' : '2', 'datos' => $filas, 'resumen' => $resumen);
    }

    // Datos de una cita para precargar la factura
    public static function datosCita($idCita)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT C.id_citas, C.id_clientes, C.id_profesionales, C.id_estados_citas,
        CONCAT(CL.nombre, ' ', IFNULL(CL.apellido, ''), ' - ', CL.telefono) AS cliente
        FROM citas C
        JOIN clientes CL ON CL.id_clientes = C.id_clientes
        WHERE C.id_citas = ?";
        $cita = conexion::consultarUno($mysqli, $sql, "i", array($idCita));
        if (!$cita) {
            $mysqli->close();
            return array('status' => '2', 'mensaje' => 'La cita no existe');
        }
        $factura = conexion::consultarUno($mysqli, "SELECT numero FROM facturas WHERE id_citas = ? AND id_estados = ?", "ii", array($idCita, self::ACTIVA));
        if ($factura) {
            $mysqli->close();
            return array('status' => '3', 'mensaje' => 'La cita ya tiene la factura ' . $factura['numero']);
        }
        $cita['servicios'] = conexion::consultar($mysqli, "SELECT id_servicios, precio FROM citas_has_servicios WHERE id_citas = ?", "i", array($idCita));
        $mysqli->close();
        return array('status' => '1', 'datos' => $cita);
    }

    public static function validar(&$datos)
    {
        $datos['id_citas'] = $datos['id_citas'] === '' ? null : $datos['id_citas'];
        $datos['observaciones'] = $datos['observaciones'] === '' ? null : $datos['observaciones'];
        $datos['descuento'] = $datos['descuento'] === '' || $datos['descuento'] === null ? '0' : $datos['descuento'];

        $lineas = count($datos['items']);
        if (
            !Validar::entero($datos['id_clientes']) || !Validar::entero($datos['id_metodos_pago'])
            || ($datos['id_citas'] !== null && !Validar::entero($datos['id_citas']))
            || !Validar::patronnumeros($datos['descuento'])
            || Validar::longitud((string)$datos['observaciones'], 0, 500) === false
            || $lineas == 0 || $lineas > 50
            || count($datos['profesionales']) != $lineas || count($datos['cantidades']) != $lineas || count($datos['valores']) != $lineas
        ) {
            return false;
        }
        for ($i = 0; $i < $lineas; $i++) {
            if (
                !preg_match('/^[SP][1-9][0-9]*$/', (string)$datos['items'][$i])
                || ($datos['profesionales'][$i] !== '' && !Validar::entero($datos['profesionales'][$i]))
                || !Validar::numeroenrango($datos['cantidades'][$i], 1, 99)
                || !Validar::patronnumeros($datos['valores'][$i])
            ) {
                return false;
            }
        }
        return true;
    }

    public static function crear($datos)
    {
        $mysqli = conexion::conectar();
        $fechaHoraActual = date('Y-m-d H:i:s');
        $idUsuario = Sesion::GetParametro('id');

        $mysqli->begin_transaction();
        try {
            $cliente = conexion::consultarUno($mysqli, "SELECT id_clientes FROM clientes WHERE id_clientes = ? AND id_estados = 1", "i", array($datos['id_clientes']));
            if (!$cliente) {
                return self::cancelar($mysqli, 'El cliente no existe o esta inactivo');
            }

            if ($datos['id_citas'] !== null) {
                $cita = conexion::consultarUno($mysqli, "SELECT id_clientes FROM citas WHERE id_citas = ? FOR UPDATE", "i", array($datos['id_citas']));
                if (!$cita || $cita['id_clientes'] != $datos['id_clientes']) {
                    return self::cancelar($mysqli, 'La cita no corresponde al cliente seleccionado');
                }
                $facturaCita = conexion::consultarUno($mysqli, "SELECT numero FROM facturas WHERE id_citas = ? AND id_estados = ?", "ii", array($datos['id_citas'], self::ACTIVA));
                if ($facturaCita) {
                    return self::cancelar($mysqli, 'La cita ya fue facturada con el numero ' . $facturaCita['numero']);
                }
            }

            // Se arma el detalle con los nombres oficiales de servicios y productos; los totales se calculan aqui, nunca en el navegador
            $detalle = array();
            $subtotal = 0;
            foreach ($datos['items'] as $i => $item) {
                $esProducto = $item[0] == 'P';
                $idItem = (int)substr($item, 1);
                if ($esProducto) {
                    $registro = conexion::consultarUno($mysqli, "SELECT nombre FROM productos WHERE id_productos = ? AND id_estados = 1", "i", array($idItem));
                } else {
                    $registro = conexion::consultarUno($mysqli, "SELECT nombre FROM servicios WHERE id_servicios = ? AND id_estados = 1", "i", array($idItem));
                }
                if (!$registro) {
                    return self::cancelar($mysqli, 'Alguno de los servicios o productos no existe o esta inactivo');
                }
                $idProfesional = $datos['profesionales'][$i] === '' ? null : (int)$datos['profesionales'][$i];
                $cantidad = (int)$datos['cantidades'][$i];
                $valorUnitario = (float)$datos['valores'][$i];
                $valorTotal = $cantidad * $valorUnitario;
                $subtotal += $valorTotal;
                $detalle[] = array($esProducto ? null : $idItem, $esProducto ? $idItem : null, $idProfesional, $registro['nombre'], $cantidad, $valorUnitario, $valorTotal);
            }
            $descuento = (float)$datos['descuento'];
            if ($descuento > $subtotal) {
                return self::cancelar($mysqli, 'El descuento no puede ser mayor al subtotal');
            }
            $total = $subtotal - $descuento;

            // Consecutivo: bloqueo de la fila de configuracion para que no se repitan numeros
            $empresa = conexion::consultarUno($mysqli, "SELECT prefijo_factura, consecutivo_factura FROM configuracion_empresa WHERE id_configuracion_empresa = ? FOR UPDATE", "i", array(self::ID_EMPRESA));
            $consecutivo = (int)$empresa['consecutivo_factura'] + 1;
            $numero = $empresa['prefijo_factura'] . '-' . str_pad($consecutivo, 6, '0', STR_PAD_LEFT);
            conexion::ejecutar($mysqli, "UPDATE configuracion_empresa SET consecutivo_factura = ? WHERE id_configuracion_empresa = ?", "ii", array($consecutivo, self::ID_EMPRESA));

            $sql = "INSERT INTO facturas (numero, consecutivo, id_clientes, id_citas, fecha, subtotal, descuento, total, id_metodos_pago, observaciones, id_estados, id_usuarios_creacion, fecha_creacion)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?);";
            $parametros = array($numero, $consecutivo, $datos['id_clientes'], $datos['id_citas'], $fechaHoraActual, $subtotal, $descuento, $total, $datos['id_metodos_pago'], $datos['observaciones'], self::ACTIVA, $idUsuario, $fechaHoraActual);
            $idFactura = conexion::ejecutar($mysqli, $sql, "siiisdddisiis", $parametros);
            ModelLog::log($mysqli, 'facturas', $idFactura, $sql, ModelLog::CREAR, $parametros);

            $sqlDetalle = "INSERT INTO facturas_detalle (id_facturas, id_servicios, id_productos, id_profesionales, descripcion, cantidad, valor_unitario, valor_total)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?);";
            foreach ($detalle as $linea) {
                conexion::ejecutar($mysqli, $sqlDetalle, "iiiisidd", array_merge(array($idFactura), $linea));
                // Los productos descuentan inventario; si no hay stock se cancela toda la factura
                if ($linea[1] !== null) {
                    $movimiento = ModelInventario::registrarMovimiento($mysqli, $linea[1], ModelInventario::VENTA, $linea[4], null, $idFactura, 'VENTA ' . $numero);
                    if (is_string($movimiento)) {
                        return self::cancelar($mysqli, $movimiento);
                    }
                }
            }

            if ($datos['id_citas'] !== null) {
                conexion::ejecutar($mysqli, "UPDATE citas SET id_estados_citas = ?, fecha_actualizacion = ? WHERE id_citas = ?", "isi", array(self::CITA_ATENDIDA, $fechaHoraActual, $datos['id_citas']));
            }
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            $mysqli->close();
            throw $e;
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => 'Factura ' . $numero . ' creada con exito', 'id' => $idFactura, 'numero' => $numero);
    }

    private static function cancelar($mysqli, $mensaje)
    {
        $mysqli->rollback();
        $mysqli->close();
        return array('status' => '2', 'mensaje' => $mensaje);
    }

    public static function anular($id, $motivo)
    {
        $mysqli = conexion::conectar();
        $mysqli->begin_transaction();
        try {
            $sql = "UPDATE facturas SET id_estados = ?, motivo_anulacion = ?, id_usuarios_anulacion = ?, fecha_anulacion = ?
            WHERE id_facturas = ? AND id_estados = ?;";
            $parametros = array(self::ANULADA, $motivo, Sesion::GetParametro('id'), date('Y-m-d H:i:s'), $id, self::ACTIVA);
            $afectadas = conexion::ejecutar($mysqli, $sql, "isisii", $parametros);
            if ($afectadas == 0) {
                return self::cancelar($mysqli, 'La factura no existe o ya estaba anulada');
            }
            ModelLog::log($mysqli, 'facturas', $id, $sql, ModelLog::EDITAR, $parametros);

            // Los productos vendidos regresan al inventario
            $factura = conexion::consultarUno($mysqli, "SELECT numero FROM facturas WHERE id_facturas = ?", "i", array($id));
            $productos = conexion::consultar($mysqli, "SELECT id_productos, SUM(cantidad) AS cantidad FROM facturas_detalle WHERE id_facturas = ? AND id_productos IS NOT NULL GROUP BY id_productos", "i", array($id));
            foreach ($productos as $producto) {
                ModelInventario::registrarMovimiento($mysqli, $producto['id_productos'], ModelInventario::ANULACION_VENTA, (int)$producto['cantidad'], null, $id, 'ANULACION ' . $factura['numero']);
            }
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            $mysqli->close();
            throw $e;
        }
        $mysqli->close();
        $mensaje = count($productos) > 0 ? 'Factura anulada. Los productos regresaron al inventario' : 'Factura anulada';
        return array('status' => '1', 'mensaje' => $mensaje);
    }

    public static function pdf($id)
    {
        require_once(rutaBase . 'php' . DS . 'libraries' . DS . 'factura_pdf.php');
        $mysqli = conexion::conectar();
        $sql = "SELECT F.*, MP.nombre AS metodo_pago,
        CONCAT(C.nombre, ' ', IFNULL(C.apellido, '')) AS cliente, C.telefono, C.correo,
        IFNULL(CONCAT(TD.abreviatura, ' ', C.documento), '') AS documento,
        CONCAT(U.nombre, ' ', IFNULL(U.apellido, '')) AS usuario
        FROM facturas F
        JOIN clientes C ON C.id_clientes = F.id_clientes
        LEFT JOIN tipo_documentos TD ON TD.id_tipo_documentos = C.id_tipo_documentos
        JOIN metodos_pago MP ON MP.id_metodos_pago = F.id_metodos_pago
        LEFT JOIN usuarios U ON U.id_usuarios = F.id_usuarios_creacion
        WHERE F.id_facturas = ?";
        $factura = conexion::consultarUno($mysqli, $sql, "i", array($id));
        if (!$factura) {
            $mysqli->close();
            return array('status' => '2', 'mensaje' => 'La factura no existe');
        }
        $detalle = conexion::consultar($mysqli, "SELECT FD.descripcion, FD.cantidad, FD.valor_unitario, FD.valor_total, IFNULL(P.nombre, '') AS profesional
        FROM facturas_detalle FD
        LEFT JOIN profesionales P ON P.id_profesionales = FD.id_profesionales
        WHERE FD.id_facturas = ?
        ORDER BY FD.id_facturas_detalle", "i", array($id));
        $empresa = conexion::consultarUno($mysqli, "SELECT * FROM configuracion_empresa WHERE id_configuracion_empresa = ?", "i", array(self::ID_EMPRESA));
        $mysqli->close();

        $contenido = FacturaPdf::generar($empresa, $factura, $detalle);
        return array(
            'status' => '1',
            'base64' => 'data:application/pdf;base64,' . base64_encode($contenido),
            'nombre' => 'Factura_' . $factura['numero'] . '.pdf',
        );
    }
}
