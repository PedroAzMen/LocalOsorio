<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');

class ModelAgenda
{
    const PROGRAMADA = 1;
    const CONFIRMADA = 2;
    const ATENDIDA = 3;
    const CANCELADA = 4;
    const NO_ASISTIO = 5;
    // Estados que ocupan el horario del profesional
    const ESTADOS_OCUPAN = '1,2,3';

    public static function eventos($inicio, $fin, $idProfesional)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT
        C.id_citas,
        C.fecha_inicio,
        C.fecha_fin,
        C.id_estados_citas,
        EC.nombre AS estado,
        EC.color AS color_estado,
        P.nombre AS profesional,
        P.color,
        CONCAT(CL.nombre, ' ', IFNULL(CL.apellido, '')) AS cliente,
        GROUP_CONCAT(S.nombre ORDER BY S.nombre SEPARATOR ', ') AS servicios,
        (SELECT F.numero FROM facturas F WHERE F.id_citas = C.id_citas AND F.id_estados = 1 LIMIT 1) AS factura
        FROM citas C
        JOIN profesionales P ON P.id_profesionales = C.id_profesionales
        JOIN clientes CL ON CL.id_clientes = C.id_clientes
        JOIN estados_citas EC ON EC.id_estados_citas = C.id_estados_citas
        LEFT JOIN citas_has_servicios CS ON CS.id_citas = C.id_citas
        LEFT JOIN servicios S ON S.id_servicios = CS.id_servicios
        WHERE C.fecha_inicio < ? AND C.fecha_fin > ?
        AND (? = 0 OR C.id_profesionales = ?)
        GROUP BY C.id_citas
        ORDER BY C.fecha_inicio";
        $filas = conexion::consultar($mysqli, $sql, "ssii", array($fin, $inicio, $idProfesional, $idProfesional));
        $mysqli->close();

        $eventos = array();
        foreach ($filas as $fila) {
            $inactiva = in_array($fila['id_estados_citas'], array(self::CANCELADA, self::NO_ASISTIO));
            $eventos[] = array(
                'id' => $fila['id_citas'],
                'title' => trim($fila['cliente']) . ' - ' . $fila['servicios'],
                'start' => $fila['fecha_inicio'],
                'end' => $fila['fecha_fin'],
                'backgroundColor' => $inactiva ? '#d1d5db' : $fila['color'],
                'borderColor' => $fila['color_estado'],
                'textColor' => $inactiva ? '#4b5563' : '#ffffff',
                // Las citas cerradas o facturadas no se arrastran
                'editable' => !$inactiva && $fila['factura'] === null && $fila['id_estados_citas'] != self::ATENDIDA,
                'classNames' => $inactiva ? array('cita-inactiva') : array(),
                'extendedProps' => array(
                    'estado' => $fila['estado'],
                    'colorEstado' => $fila['color_estado'],
                    'profesional' => $fila['profesional'],
                    'factura' => $fila['factura'],
                ),
            );
        }
        return array('status' => '1', 'eventos' => $eventos);
    }

    public static function datos($id)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT C.*, CONCAT(CL.nombre, ' ', IFNULL(CL.apellido, ''), ' - ', CL.telefono) AS cliente,
        CL.telefono, CL.observaciones AS observaciones_cliente, EC.nombre AS estado, EC.color AS color_estado
        FROM citas C
        JOIN clientes CL ON CL.id_clientes = C.id_clientes
        JOIN estados_citas EC ON EC.id_estados_citas = C.id_estados_citas
        WHERE C.id_citas = ?";
        $cita = conexion::consultarUno($mysqli, $sql, "i", array($id));
        if (!$cita) {
            $mysqli->close();
            return array('status' => '2');
        }
        $servicios = conexion::consultar($mysqli, "SELECT id_servicios FROM citas_has_servicios WHERE id_citas = ?", "i", array($id));
        $cita['servicios'] = array_column($servicios, 'id_servicios');
        $factura = conexion::consultarUno($mysqli, "SELECT id_facturas, numero FROM facturas WHERE id_citas = ? AND id_estados = 1", "i", array($id));
        $cita['factura'] = $factura;
        $mysqli->close();
        return array('status' => '1', 'datos' => $cita);
    }

    public static function guardar($datos)
    {
        $mysqli = conexion::conectar();
        $idCita = $datos['id_citas'] === '' ? 0 : (int)$datos['id_citas'];
        $observaciones = $datos['observaciones'] === '' ? null : $datos['observaciones'];
        $fechaHoraActual = date('Y-m-d H:i:s');

        $mysqli->begin_transaction();
        try {
            $validacion = self::validarDisponibilidad($mysqli, $idCita, $datos['id_profesionales'], $datos['fecha_inicio'], $datos['fecha_fin']);
            if ($validacion !== true) {
                $mysqli->rollback();
                $mysqli->close();
                return $validacion;
            }

            $cliente = conexion::consultarUno($mysqli, "SELECT id_clientes FROM clientes WHERE id_clientes = ? AND id_estados = 1", "i", array($datos['id_clientes']));
            $marcadores = implode(',', array_fill(0, count($datos['servicios']), '?'));
            $servicios = conexion::consultar(
                $mysqli,
                "SELECT id_servicios, precio FROM servicios WHERE id_estados = 1 AND id_servicios IN ($marcadores)",
                str_repeat('i', count($datos['servicios'])),
                array_map('intval', $datos['servicios'])
            );
            if (!$cliente || count($servicios) != count(array_unique($datos['servicios']))) {
                $mysqli->rollback();
                $mysqli->close();
                return array('status' => '0', 'mensaje' => 'El cliente o alguno de los servicios no existe o esta inactivo');
            }

            if ($idCita == 0) {
                $sql = "INSERT INTO citas (id_clientes, id_profesionales, fecha_inicio, fecha_fin, id_estados_citas, observaciones, id_usuarios_creacion, fecha_creacion)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?);";
                $parametros = array($datos['id_clientes'], $datos['id_profesionales'], $datos['fecha_inicio'], $datos['fecha_fin'], self::PROGRAMADA, $observaciones, Sesion::GetParametro('id'), $fechaHoraActual);
                $idCita = conexion::ejecutar($mysqli, $sql, "iissisis", $parametros);
                ModelLog::log($mysqli, 'citas', $idCita, $sql, ModelLog::CREAR, $parametros);
                $mensaje = "Cita agendada con exito";
            } else {
                $cita = conexion::consultarUno($mysqli, "SELECT id_estados_citas FROM citas WHERE id_citas = ?", "i", array($idCita));
                if (!$cita || self::estaFacturada($mysqli, $idCita)) {
                    $mysqli->rollback();
                    $mysqli->close();
                    return array('status' => '2', 'mensaje' => 'La cita ya fue facturada y no se puede modificar');
                }
                $sql = "UPDATE citas SET id_clientes = ?, id_profesionales = ?, fecha_inicio = ?, fecha_fin = ?, observaciones = ?, fecha_actualizacion = ?
                WHERE id_citas = ?;";
                $parametros = array($datos['id_clientes'], $datos['id_profesionales'], $datos['fecha_inicio'], $datos['fecha_fin'], $observaciones, $fechaHoraActual, $idCita);
                conexion::ejecutar($mysqli, $sql, "iissssi", $parametros);
                ModelLog::log($mysqli, 'citas', $idCita, $sql, ModelLog::EDITAR, $parametros);
                conexion::ejecutar($mysqli, "DELETE FROM citas_has_servicios WHERE id_citas = ?", "i", array($idCita));
                $mensaje = "Cita actualizada con exito";
            }

            foreach ($servicios as $servicio) {
                conexion::ejecutar(
                    $mysqli,
                    "INSERT INTO citas_has_servicios (id_citas, id_servicios, precio) VALUES (?, ?, ?)",
                    "iid",
                    array($idCita, $servicio['id_servicios'], $servicio['precio'])
                );
            }
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            $mysqli->close();
            throw $e;
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => $mensaje, 'id' => $idCita);
    }

    public static function mover($id, $inicio, $fin)
    {
        $mysqli = conexion::conectar();
        $mysqli->begin_transaction();
        try {
            $cita = conexion::consultarUno($mysqli, "SELECT id_profesionales, id_estados_citas FROM citas WHERE id_citas = ?", "i", array($id));
            if (!$cita || !in_array($cita['id_estados_citas'], array(self::PROGRAMADA, self::CONFIRMADA)) || self::estaFacturada($mysqli, $id)) {
                $mysqli->rollback();
                $mysqli->close();
                return array('status' => '2', 'mensaje' => 'Solo se pueden mover citas programadas o confirmadas');
            }
            $validacion = self::validarDisponibilidad($mysqli, $id, $cita['id_profesionales'], $inicio, $fin);
            if ($validacion !== true) {
                $mysqli->rollback();
                $mysqli->close();
                return $validacion;
            }
            $sql = "UPDATE citas SET fecha_inicio = ?, fecha_fin = ?, fecha_actualizacion = ? WHERE id_citas = ?;";
            $parametros = array($inicio, $fin, date('Y-m-d H:i:s'), $id);
            conexion::ejecutar($mysqli, $sql, "sssi", $parametros);
            ModelLog::log($mysqli, 'citas', $id, $sql, ModelLog::EDITAR, $parametros);
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            $mysqli->close();
            throw $e;
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => 'Cita reprogramada');
    }

    public static function cambiarEstado($id, $estado)
    {
        $mysqli = conexion::conectar();
        $mysqli->begin_transaction();
        try {
            $cita = conexion::consultarUno($mysqli, "SELECT id_profesionales, fecha_inicio, fecha_fin, id_estados_citas FROM citas WHERE id_citas = ? FOR UPDATE", "i", array($id));
            if (!$cita) {
                $mysqli->rollback();
                $mysqli->close();
                return array('status' => '2', 'mensaje' => 'La cita no existe');
            }
            if (self::estaFacturada($mysqli, $id) && $estado != self::ATENDIDA) {
                $mysqli->rollback();
                $mysqli->close();
                return array('status' => '2', 'mensaje' => 'La cita tiene una factura activa; anule la factura antes de cambiar su estado');
            }
            // Reactivar una cita cancelada vuelve a ocupar el horario: validar cruce
            $estadosOcupan = explode(',', self::ESTADOS_OCUPAN);
            if (in_array($estado, $estadosOcupan) && !in_array($cita['id_estados_citas'], $estadosOcupan)) {
                $validacion = self::validarDisponibilidad($mysqli, $id, $cita['id_profesionales'], $cita['fecha_inicio'], $cita['fecha_fin']);
                if ($validacion !== true) {
                    $mysqli->rollback();
                    $mysqli->close();
                    return $validacion;
                }
            }
            $sql = "UPDATE citas SET id_estados_citas = ?, fecha_actualizacion = ? WHERE id_citas = ?;";
            $parametros = array($estado, date('Y-m-d H:i:s'), $id);
            conexion::ejecutar($mysqli, $sql, "isi", $parametros);
            ModelLog::log($mysqli, 'citas', $id, $sql, ModelLog::EDITAR, $parametros);
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            $mysqli->close();
            throw $e;
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => 'Estado actualizado');
    }

    /**
     * Verifica que el profesional este activo y libre en el rango.
     * Bloquea la fila del profesional (FOR UPDATE) para que dos recepcionistas
     * no agenden el mismo horario al mismo tiempo. Debe llamarse dentro de una transaccion.
     */
    private static function validarDisponibilidad($mysqli, $idCita, $idProfesional, $inicio, $fin)
    {
        $profesional = conexion::consultarUno($mysqli, "SELECT id_profesionales, id_estados FROM profesionales WHERE id_profesionales = ? FOR UPDATE", "i", array($idProfesional));
        if (!$profesional || $profesional['id_estados'] != 1) {
            return array('status' => '0', 'mensaje' => 'El profesional no existe o esta inactivo');
        }
        $sql = "SELECT C.fecha_inicio, C.fecha_fin, CONCAT(CL.nombre, ' ', IFNULL(CL.apellido, '')) AS cliente
        FROM citas C
        JOIN clientes CL ON CL.id_clientes = C.id_clientes
        WHERE C.id_profesionales = ?
        AND C.id_citas <> ?
        AND C.id_estados_citas IN (" . self::ESTADOS_OCUPAN . ")
        AND C.fecha_inicio < ? AND C.fecha_fin > ?
        LIMIT 1";
        $cruce = conexion::consultarUno($mysqli, $sql, "iiss", array($idProfesional, $idCita, $fin, $inicio));
        if ($cruce) {
            return array(
                'status' => '3',
                'mensaje' => 'El profesional ya tiene una cita de ' . date('g:i a', strtotime($cruce['fecha_inicio'])) . ' a ' . date('g:i a', strtotime($cruce['fecha_fin'])) . ' con ' . trim($cruce['cliente'])
            );
        }
        return true;
    }

    private static function estaFacturada($mysqli, $idCita)
    {
        return conexion::consultarUno($mysqli, "SELECT id_facturas FROM facturas WHERE id_citas = ? AND id_estados = 1", "i", array($idCita)) !== null;
    }
}
