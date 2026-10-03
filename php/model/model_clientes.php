<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');

class ModelClientes
{
    public static function buscar($filtroEstado)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT
        C.id_clientes,
        CONCAT(C.nombre, ' ', IFNULL(C.apellido, '')) AS nombre,
        IFNULL(CONCAT(TD.abreviatura, ' ', C.documento), '') AS documento,
        C.telefono,
        IFNULL(C.correo, '') AS correo,
        C.fecha_nacimiento,
        C.id_estados,
        C.fecha_creacion,
        (SELECT MAX(CI.fecha_inicio) FROM citas CI WHERE CI.id_clientes = C.id_clientes AND CI.id_estados_citas = 3) AS ultima_visita
        FROM clientes C
        LEFT JOIN tipo_documentos TD ON TD.id_tipo_documentos = C.id_tipo_documentos
        WHERE (? = 0 OR C.id_estados = ?)
        ORDER BY C.nombre, C.apellido";
        $filas = conexion::consultar($mysqli, $sql, "ii", array($filtroEstado, $filtroEstado));
        $mysqli->close();
        return array('status' => count($filas) > 0 ? '1' : '2', 'datos' => $filas);
    }

    public static function datos($id)
    {
        $mysqli = conexion::conectar();
        $fila = conexion::consultarUno($mysqli, "SELECT * FROM clientes WHERE id_clientes = ?", "i", array($id));
        $mysqli->close();
        return $fila ? array('status' => '1', 'datos' => $fila) : array('status' => '2');
    }

    public static function validar(&$datos)
    {
        foreach ($datos as $campo => $valor) {
            if ($valor === '') {
                $datos[$campo] = null;
            }
        }
        if ($datos['documento'] === null) {
            $datos['id_tipo_documentos'] = null;
        }
        return Validar::longitud($datos['nombre'], 2, 80)
            && ($datos['apellido'] === null || Validar::longitud($datos['apellido'], 1, 80))
            && Validar::patronnumeros($datos['telefono']) && Validar::longitud($datos['telefono'], 7, 15)
            && ($datos['documento'] === null || (Validar::patroncedulas($datos['documento']) && Validar::longitud($datos['documento'], 4, 20) && Validar::entero($datos['id_tipo_documentos'])))
            && ($datos['correo'] === null || Validar::correo($datos['correo']))
            && ($datos['fecha_nacimiento'] === null || (Validar::fecha($datos['fecha_nacimiento'], '-', 'amd') && $datos['fecha_nacimiento'] <= date('Y-m-d')))
            && ($datos['direccion'] === null || Validar::longitud($datos['direccion'], 1, 150))
            && ($datos['observaciones'] === null || Validar::longitud($datos['observaciones'], 1, 2000))
            && ($datos['id_clientes'] === null || Validar::entero($datos['id_clientes']));
    }

    public static function guardar($datos)
    {
        $mysqli = conexion::conectar();
        $fechaHoraActual = date('Y-m-d H:i:s');
        $idCliente = $datos['id_clientes'] === null ? 0 : (int)$datos['id_clientes'];

        if ($datos['documento'] !== null) {
            $existe = conexion::consultarUno($mysqli, "SELECT id_clientes FROM clientes WHERE documento = ? AND id_clientes <> ?", "si", array($datos['documento'], $idCliente));
            if ($existe) {
                $mysqli->close();
                return array('status' => '2', 'mensaje' => 'Ya existe un cliente con ese documento');
            }
        }

        $parametros = array(
            $datos['nombre'], $datos['apellido'], $datos['id_tipo_documentos'], $datos['documento'], $datos['telefono'],
            $datos['correo'], $datos['fecha_nacimiento'], $datos['direccion'], $datos['observaciones'], $fechaHoraActual
        );
        if ($idCliente == 0) {
            $sql = "INSERT INTO clientes (nombre, apellido, id_tipo_documentos, documento, telefono, correo, fecha_nacimiento, direccion, observaciones, fecha_creacion, id_estados, id_usuarios_creacion)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?);";
            $parametros[] = Sesion::GetParametro('id');
            $idCliente = conexion::ejecutar($mysqli, $sql, "ssisssssssi", $parametros);
            ModelLog::log($mysqli, 'clientes', $idCliente, $sql, ModelLog::CREAR, $parametros);
            $mensaje = "Cliente creado con exito";
        } else {
            $sql = "UPDATE clientes SET nombre = ?, apellido = ?, id_tipo_documentos = ?, documento = ?, telefono = ?, correo = ?,
            fecha_nacimiento = ?, direccion = ?, observaciones = ?, fecha_actualizacion = ?
            WHERE id_clientes = ?;";
            $parametros[] = $idCliente;
            conexion::ejecutar($mysqli, $sql, "ssisssssssi", $parametros);
            ModelLog::log($mysqli, 'clientes', $idCliente, $sql, ModelLog::EDITAR, $parametros);
            $mensaje = "Cliente editado con exito";
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => $mensaje, 'id' => $idCliente);
    }

    public static function cambiarEstado($id)
    {
        $mysqli = conexion::conectar();
        $sql = "UPDATE clientes SET id_estados = IF(id_estados = 1, 2, 1), fecha_actualizacion = ? WHERE id_clientes = ?;";
        conexion::ejecutar($mysqli, $sql, "si", array(date('Y-m-d H:i:s'), $id));
        ModelLog::log($mysqli, 'clientes', $id, $sql, ModelLog::EDITAR);
        $mysqli->close();
        return array('status' => '1');
    }

    public static function historial($id)
    {
        $mysqli = conexion::conectar();
        $sqlCitas = "SELECT C.fecha_inicio, P.nombre AS profesional, EC.nombre AS estado, EC.color,
        GROUP_CONCAT(S.nombre ORDER BY S.nombre SEPARATOR ', ') AS servicios
        FROM citas C
        JOIN profesionales P ON P.id_profesionales = C.id_profesionales
        JOIN estados_citas EC ON EC.id_estados_citas = C.id_estados_citas
        LEFT JOIN citas_has_servicios CS ON CS.id_citas = C.id_citas
        LEFT JOIN servicios S ON S.id_servicios = CS.id_servicios
        WHERE C.id_clientes = ?
        GROUP BY C.id_citas
        ORDER BY C.fecha_inicio DESC
        LIMIT 50";
        $sqlFacturas = "SELECT F.id_facturas, F.numero, F.fecha, F.total, F.id_estados
        FROM facturas F
        WHERE F.id_clientes = ?
        ORDER BY F.fecha DESC
        LIMIT 50";
        $sqlResumen = "SELECT COUNT(*) AS cantidad, IFNULL(SUM(total), 0) AS total FROM facturas WHERE id_clientes = ? AND id_estados = 1";
        $respuesta = array(
            'status' => '1',
            'citas' => conexion::consultar($mysqli, $sqlCitas, "i", array($id)),
            'facturas' => conexion::consultar($mysqli, $sqlFacturas, "i", array($id)),
            'resumen' => conexion::consultarUno($mysqli, $sqlResumen, "i", array($id)),
        );
        $mysqli->close();
        return $respuesta;
    }
}
