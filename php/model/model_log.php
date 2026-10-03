<?php
require_once(rutaBase . 'php/conexion/conexion.php');

class ModelLog
{
    const CREAR = 1;
    const EDITAR = 2;
    const ELIMINAR = 3;

    /**
     * Registra la operacion en sistema_log usando la misma conexion
     * para que quede dentro de la transaccion del modelo que la llama.
     */
    public static function log($mysqli, $tabla, $tablaId, $sqlOperacion, $sistemaLogAccionId, $parametros = array())
    {
        $usuarioId = Sesion::GetParametro('id');
        $fechaHoraActual = date('Y-m-d H:i:s');
        if (count($parametros) > 0) {
            $sqlOperacion .= "\n-- PARAMETROS: " . json_encode($parametros, JSON_UNESCAPED_UNICODE);
        }

        $sql = "INSERT INTO sistema_log (fecha_creacion, tabla, tabla_id, sql_operacion, sistema_log_accion_id, usuario_id)
        VALUES (?, ?, ?, ?, ?, ?);";
        conexion::ejecutar($mysqli, $sql, "ssisii", array($fechaHoraActual, $tabla, $tablaId, $sqlOperacion, $sistemaLogAccionId, $usuarioId));
    }
}
