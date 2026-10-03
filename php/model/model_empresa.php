<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');

class ModelEmpresa
{
    const ID_EMPRESA = 1;

    public static function datos()
    {
        $mysqli = conexion::conectar();
        $fila = conexion::consultarUno($mysqli, "SELECT * FROM configuracion_empresa WHERE id_configuracion_empresa = ?", "i", array(self::ID_EMPRESA));
        $mysqli->close();
        return array('status' => '1', 'datos' => $fila);
    }

    public static function guardar($datos)
    {
        $mysqli = conexion::conectar();
        foreach ($datos as $campo => $valor) {
            $datos[$campo] = $valor === '' ? null : $valor;
        }
        $sql = "UPDATE configuracion_empresa SET nombre = ?, nit = ?, direccion = ?, telefono = ?, correo = ?, prefijo_factura = ?, mensaje_pie = ?, fecha_actualizacion = ?
        WHERE id_configuracion_empresa = ?;";
        $parametros = array_merge(array_values($datos), array(date('Y-m-d H:i:s'), self::ID_EMPRESA));
        conexion::ejecutar($mysqli, $sql, "ssssssssi", $parametros);
        ModelLog::log($mysqli, 'configuracion_empresa', self::ID_EMPRESA, $sql, ModelLog::EDITAR, $parametros);
        $mysqli->close();
        return array('status' => '1', 'mensaje' => 'Datos del local actualizados');
    }
}
