<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');

class ModelProfesionales
{
    public static function buscar()
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT id_profesionales, nombre, IFNULL(documento, '') AS documento, IFNULL(telefono, '') AS telefono,
        IFNULL(especialidad, '') AS especialidad, color, id_estados
        FROM profesionales
        ORDER BY nombre";
        $filas = conexion::consultar($mysqli, $sql);
        $mysqli->close();
        return array('status' => count($filas) > 0 ? '1' : '2', 'datos' => $filas);
    }

    public static function datos($id)
    {
        $mysqli = conexion::conectar();
        $fila = conexion::consultarUno($mysqli, "SELECT * FROM profesionales WHERE id_profesionales = ?", "i", array($id));
        $mysqli->close();
        return $fila ? array('status' => '1', 'datos' => $fila) : array('status' => '2');
    }

    public static function guardar($datos)
    {
        $mysqli = conexion::conectar();
        $fechaHoraActual = date('Y-m-d H:i:s');
        $idProfesional = $datos['id_profesionales'] === '' ? 0 : (int)$datos['id_profesionales'];
        foreach (array('documento', 'telefono', 'especialidad') as $campo) {
            $datos[$campo] = $datos[$campo] === '' ? null : $datos[$campo];
        }

        $parametros = array($datos['nombre'], $datos['documento'], $datos['telefono'], $datos['especialidad'], $datos['color'], $fechaHoraActual);
        if ($idProfesional == 0) {
            $sql = "INSERT INTO profesionales (nombre, documento, telefono, especialidad, color, fecha_creacion, id_estados, id_usuarios_creacion)
            VALUES (?, ?, ?, ?, ?, ?, 1, ?);";
            $parametros[] = Sesion::GetParametro('id');
            $idProfesional = conexion::ejecutar($mysqli, $sql, "ssssssi", $parametros);
            ModelLog::log($mysqli, 'profesionales', $idProfesional, $sql, ModelLog::CREAR, $parametros);
            $mensaje = "Profesional creado con exito";
        } else {
            $sql = "UPDATE profesionales SET nombre = ?, documento = ?, telefono = ?, especialidad = ?, color = ?, fecha_actualizacion = ?
            WHERE id_profesionales = ?;";
            $parametros[] = $idProfesional;
            conexion::ejecutar($mysqli, $sql, "ssssssi", $parametros);
            ModelLog::log($mysqli, 'profesionales', $idProfesional, $sql, ModelLog::EDITAR, $parametros);
            $mensaje = "Profesional editado con exito";
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => $mensaje);
    }

    public static function cambiarEstado($id)
    {
        $mysqli = conexion::conectar();
        $sql = "UPDATE profesionales SET id_estados = IF(id_estados = 1, 2, 1), fecha_actualizacion = ? WHERE id_profesionales = ?;";
        conexion::ejecutar($mysqli, $sql, "si", array(date('Y-m-d H:i:s'), $id));
        ModelLog::log($mysqli, 'profesionales', $id, $sql, ModelLog::EDITAR);
        $mysqli->close();
        return array('status' => '1');
    }
}
