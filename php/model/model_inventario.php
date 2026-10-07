<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');

class ModelInventario
{
    // tipos_movimientos_inventario
    const INVENTARIO_INICIAL = 1;
    const ENTRADA_COMPRA = 2;
    const VENTA = 3;
    const ANULACION_VENTA = 4;
    const AJUSTE_ENTRADA = 5;
    const AJUSTE_SALIDA = 6;
    const CONSUMO_INTERNO = 7;

    // Tipos que el usuario puede registrar manualmente desde el modulo
    const TIPOS_MANUALES = '2,5,6,7';

    /**
     * Unico punto donde cambia el stock de un producto.
     * Bloquea la fila del producto (FOR UPDATE), valida que no quede negativo,
     * actualiza el stock y deja el movimiento en el kardex.
     * Debe llamarse dentro de una transaccion abierta por quien la invoca.
     *
     * Retorna el arreglo del movimiento o un string con el mensaje de error.
     */
    public static function registrarMovimiento($mysqli, $idProducto, $idTipo, $cantidad, $costoUnitario = null, $idFactura = null, $observaciones = null)
    {
        $producto = conexion::consultarUno($mysqli, "SELECT nombre, stock FROM productos WHERE id_productos = ? FOR UPDATE", "i", array($idProducto));
        if (!$producto) {
            return 'El producto no existe';
        }
        $tipo = conexion::consultarUno($mysqli, "SELECT signo FROM tipos_movimientos_inventario WHERE id_tipos_movimientos_inventario = ?", "i", array($idTipo));
        $stockAnterior = (int)$producto['stock'];
        $stockNuevo = $stockAnterior + ((int)$tipo['signo'] * (int)$cantidad);
        if ($stockNuevo < 0) {
            return 'Stock insuficiente de ' . $producto['nombre'] . ': disponible ' . $stockAnterior . ', solicitado ' . $cantidad;
        }

        $fechaHoraActual = date('Y-m-d H:i:s');
        conexion::ejecutar($mysqli, "UPDATE productos SET stock = ?, fecha_actualizacion = ? WHERE id_productos = ?", "isi", array($stockNuevo, $fechaHoraActual, $idProducto));
        if ($idTipo == self::ENTRADA_COMPRA && $costoUnitario !== null) {
            conexion::ejecutar($mysqli, "UPDATE productos SET costo = ? WHERE id_productos = ?", "di", array($costoUnitario, $idProducto));
        }

        $sql = "INSERT INTO movimientos_inventario (id_productos, id_tipos_movimientos_inventario, cantidad, stock_anterior, stock_nuevo, costo_unitario, id_facturas, observaciones, id_usuarios_creacion, fecha_creacion)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?);";
        $parametros = array($idProducto, $idTipo, $cantidad, $stockAnterior, $stockNuevo, $costoUnitario, $idFactura, $observaciones, Sesion::GetParametro('id'), $fechaHoraActual);
        $idMovimiento = conexion::ejecutar($mysqli, $sql, "iiiiidisis", $parametros);
        ModelLog::log($mysqli, 'movimientos_inventario', $idMovimiento, $sql, ModelLog::CREAR, $parametros);

        return array('id' => $idMovimiento, 'stock_anterior' => $stockAnterior, 'stock_nuevo' => $stockNuevo);
    }

    /**
     * Listado con lo vendido y lo que entro en el rango de fechas, y el stock actual.
     */
    public static function buscar($fechaInicial, $fechaFinal)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT
        P.id_productos,
        IFNULL(P.codigo, '') AS codigo,
        P.nombre,
        IFNULL(P.marca, '') AS marca,
        C.nombre AS categoria,
        P.costo,
        P.precio_venta,
        P.stock,
        P.stock_minimo,
        P.id_estados,
        IFNULL(SUM(CASE WHEN M.id_tipos_movimientos_inventario = 3 THEN M.cantidad
                        WHEN M.id_tipos_movimientos_inventario = 4 THEN -M.cantidad END), 0) AS vendidos,
        IFNULL(SUM(CASE WHEN M.id_tipos_movimientos_inventario IN (1, 2, 5) THEN M.cantidad END), 0) AS entradas,
        IFNULL(SUM(CASE WHEN M.id_tipos_movimientos_inventario IN (6, 7) THEN M.cantidad END), 0) AS otras_salidas
        FROM productos P
        JOIN categorias_productos C ON C.id_categorias_productos = P.id_categorias_productos
        LEFT JOIN movimientos_inventario M ON M.id_productos = P.id_productos
            AND M.fecha_creacion >= ? AND M.fecha_creacion < DATE_ADD(?, INTERVAL 1 DAY)
        GROUP BY P.id_productos
        ORDER BY P.nombre";
        $filas = conexion::consultar($mysqli, $sql, "ss", array($fechaInicial, $fechaFinal));

        // Ventas en dinero del rango (facturas activas)
        $ventas = conexion::consultarUno($mysqli, "SELECT IFNULL(SUM(FD.cantidad), 0) AS unidades, IFNULL(SUM(FD.valor_total), 0) AS total
        FROM facturas_detalle FD
        JOIN facturas F ON F.id_facturas = FD.id_facturas
        WHERE FD.id_productos IS NOT NULL AND F.id_estados = 1
        AND F.fecha >= ? AND F.fecha < DATE_ADD(?, INTERVAL 1 DAY)", "ss", array($fechaInicial, $fechaFinal));
        $mysqli->close();

        $resumen = array('productos' => 0, 'unidades' => 0, 'valor_costo' => 0, 'bajo_minimo' => 0, 'unidades_vendidas' => (int)$ventas['unidades'], 'total_vendido' => (float)$ventas['total']);
        foreach ($filas as $fila) {
            if ($fila['id_estados'] != 1) {
                continue;
            }
            $resumen['productos']++;
            $resumen['unidades'] += $fila['stock'];
            $resumen['valor_costo'] += $fila['stock'] * $fila['costo'];
            if ($fila['stock'] <= $fila['stock_minimo']) {
                $resumen['bajo_minimo']++;
            }
        }
        return array('status' => count($filas) > 0 ? '1' : '2', 'datos' => $filas, 'resumen' => $resumen);
    }

    public static function datos($id)
    {
        $mysqli = conexion::conectar();
        $fila = conexion::consultarUno($mysqli, "SELECT * FROM productos WHERE id_productos = ?", "i", array($id));
        $mysqli->close();
        return $fila ? array('status' => '1', 'datos' => $fila) : array('status' => '2');
    }

    public static function guardar($datos)
    {
        $mysqli = conexion::conectar();
        $fechaHoraActual = date('Y-m-d H:i:s');
        $idProducto = $datos['id_productos'] === '' ? 0 : (int)$datos['id_productos'];
        foreach (array('codigo', 'marca', 'descripcion') as $campo) {
            $datos[$campo] = $datos[$campo] === '' ? null : $datos[$campo];
        }

        $existe = conexion::consultarUno(
            $mysqli,
            "SELECT nombre, codigo FROM productos WHERE (nombre = ? OR (codigo IS NOT NULL AND codigo = ?)) AND id_productos <> ?",
            "ssi",
            array($datos['nombre'], (string)$datos['codigo'], $idProducto)
        );
        if ($existe) {
            $mysqli->close();
            return array('status' => '2', 'mensaje' => 'Ya existe un producto con ese nombre o codigo');
        }

        $mysqli->begin_transaction();
        try {
            $parametros = array($datos['id_categorias_productos'], $datos['codigo'], $datos['nombre'], $datos['marca'], $datos['descripcion'], $datos['costo'], $datos['precio_venta'], $datos['stock_minimo'], $fechaHoraActual);
            if ($idProducto == 0) {
                // El stock arranca en 0 y el inicial entra como movimiento para que quede en el kardex
                $sql = "INSERT INTO productos (id_categorias_productos, codigo, nombre, marca, descripcion, costo, precio_venta, stock_minimo, fecha_creacion, stock, id_estados, id_usuarios_creacion)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 1, ?);";
                $parametros[] = Sesion::GetParametro('id');
                $idProducto = conexion::ejecutar($mysqli, $sql, "issssddisi", $parametros);
                ModelLog::log($mysqli, 'productos', $idProducto, $sql, ModelLog::CREAR, $parametros);
                if ((int)$datos['stock_inicial'] > 0) {
                    self::registrarMovimiento($mysqli, $idProducto, self::INVENTARIO_INICIAL, (int)$datos['stock_inicial'], $datos['costo'], null, 'INVENTARIO INICIAL');
                }
                $mensaje = "Producto creado con exito";
            } else {
                // El stock no se edita aqui: solo con entradas, ajustes o ventas
                $sql = "UPDATE productos SET id_categorias_productos = ?, codigo = ?, nombre = ?, marca = ?, descripcion = ?, costo = ?, precio_venta = ?, stock_minimo = ?, fecha_actualizacion = ?
                WHERE id_productos = ?;";
                $parametros[] = $idProducto;
                conexion::ejecutar($mysqli, $sql, "issssddisi", $parametros);
                ModelLog::log($mysqli, 'productos', $idProducto, $sql, ModelLog::EDITAR, $parametros);
                $mensaje = "Producto editado con exito";
            }
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            $mysqli->close();
            throw $e;
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => $mensaje);
    }

    public static function cambiarEstado($id)
    {
        $mysqli = conexion::conectar();
        $sql = "UPDATE productos SET id_estados = IF(id_estados = 1, 2, 1), fecha_actualizacion = ? WHERE id_productos = ?;";
        conexion::ejecutar($mysqli, $sql, "si", array(date('Y-m-d H:i:s'), $id));
        ModelLog::log($mysqli, 'productos', $id, $sql, ModelLog::EDITAR);
        $mysqli->close();
        return array('status' => '1');
    }

    // Entradas por compra, ajustes y consumo interno registrados manualmente
    public static function movimientoManual($idProducto, $idTipo, $cantidad, $costo, $observaciones)
    {
        $mysqli = conexion::conectar();
        $mysqli->begin_transaction();
        try {
            $resultado = self::registrarMovimiento($mysqli, $idProducto, $idTipo, $cantidad, $costo, null, $observaciones);
            if (is_string($resultado)) {
                $mysqli->rollback();
                $mysqli->close();
                return array('status' => '2', 'mensaje' => $resultado);
            }
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            $mysqli->close();
            throw $e;
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => 'Movimiento registrado. Stock actual: ' . $resultado['stock_nuevo']);
    }

    public static function kardex($idProducto, $fechaInicial, $fechaFinal)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT M.fecha_creacion, T.nombre AS tipo, T.signo, M.cantidad, M.stock_anterior, M.stock_nuevo, M.costo_unitario,
        IFNULL(F.numero, '') AS factura, IFNULL(M.observaciones, '') AS observaciones,
        CONCAT(U.nombre, ' ', IFNULL(U.apellido, '')) AS usuario
        FROM movimientos_inventario M
        JOIN tipos_movimientos_inventario T ON T.id_tipos_movimientos_inventario = M.id_tipos_movimientos_inventario
        LEFT JOIN facturas F ON F.id_facturas = M.id_facturas
        LEFT JOIN usuarios U ON U.id_usuarios = M.id_usuarios_creacion
        WHERE M.id_productos = ? AND M.fecha_creacion >= ? AND M.fecha_creacion < DATE_ADD(?, INTERVAL 1 DAY)
        ORDER BY M.id_movimientos_inventario DESC";
        $filas = conexion::consultar($mysqli, $sql, "iss", array($idProducto, $fechaInicial, $fechaFinal));
        $producto = conexion::consultarUno($mysqli, "SELECT nombre, stock FROM productos WHERE id_productos = ?", "i", array($idProducto));
        $mysqli->close();
        return array('status' => '1', 'datos' => $filas, 'producto' => $producto);
    }
}
