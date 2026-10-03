<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');

class ModelServicios
{
    public static function buscar()
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT S.id_servicios, S.nombre, IFNULL(S.descripcion, '') AS descripcion, C.nombre AS categoria,
        S.precio, S.duracion_minutos, S.id_estados
        FROM servicios S
        JOIN categorias_servicios C ON C.id_categorias_servicios = S.id_categorias_servicios
        ORDER BY C.nombre, S.nombre";
        $filas = conexion::consultar($mysqli, $sql);
        $mysqli->close();
        return array('status' => count($filas) > 0 ? '1' : '2', 'datos' => $filas);
    }

    public static function datos($id)
    {
        $mysqli = conexion::conectar();
        $fila = conexion::consultarUno($mysqli, "SELECT * FROM servicios WHERE id_servicios = ?", "i", array($id));
        $mysqli->close();
        return $fila ? array('status' => '1', 'datos' => $fila) : array('status' => '2');
    }

    public static function guardar($datos)
    {
        $mysqli = conexion::conectar();
        $fechaHoraActual = date('Y-m-d H:i:s');
        $idServicio = $datos['id_servicios'] === '' ? 0 : (int)$datos['id_servicios'];
        $descripcion = $datos['descripcion'] === '' ? null : $datos['descripcion'];

        $existe = conexion::consultarUno($mysqli, "SELECT id_servicios FROM servicios WHERE nombre = ? AND id_servicios <> ?", "si", array($datos['nombre'], $idServicio));
        if ($existe) {
            $mysqli->close();
            return array('status' => '2', 'mensaje' => 'Ya existe un servicio con ese nombre');
        }

        $parametros = array($datos['id_categorias_servicios'], $datos['nombre'], $descripcion, $datos['precio'], $datos['duracion_minutos'], $fechaHoraActual);
        if ($idServicio == 0) {
            $sql = "INSERT INTO servicios (id_categorias_servicios, nombre, descripcion, precio, duracion_minutos, fecha_creacion, id_estados, id_usuarios_creacion)
            VALUES (?, ?, ?, ?, ?, ?, 1, ?);";
            $parametros[] = Sesion::GetParametro('id');
            $idServicio = conexion::ejecutar($mysqli, $sql, "issdisi", $parametros);
            ModelLog::log($mysqli, 'servicios', $idServicio, $sql, ModelLog::CREAR, $parametros);
            $mensaje = "Servicio creado con exito";
        } else {
            $sql = "UPDATE servicios SET id_categorias_servicios = ?, nombre = ?, descripcion = ?, precio = ?, duracion_minutos = ?, fecha_actualizacion = ?
            WHERE id_servicios = ?;";
            $parametros[] = $idServicio;
            conexion::ejecutar($mysqli, $sql, "issdisi", $parametros);
            ModelLog::log($mysqli, 'servicios', $idServicio, $sql, ModelLog::EDITAR, $parametros);
            $mensaje = "Servicio editado con exito";
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => $mensaje);
    }

    public static function cambiarEstado($id)
    {
        $mysqli = conexion::conectar();
        $sql = "UPDATE servicios SET id_estados = IF(id_estados = 1, 2, 1), fecha_actualizacion = ? WHERE id_servicios = ?;";
        conexion::ejecutar($mysqli, $sql, "si", array(date('Y-m-d H:i:s'), $id));
        ModelLog::log($mysqli, 'servicios', $id, $sql, ModelLog::EDITAR);
        $mysqli->close();
        return array('status' => '1');
    }
}
