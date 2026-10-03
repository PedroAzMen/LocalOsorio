<?php

class conexion
{
	public static function conectar()
	{
		require_once(dirname(__DIR__) . "/conexion/params.php");
		date_default_timezone_set(ZONA_HORARIA);

		//Errores de mysqli como excepciones, se capturan en el controlador
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
		$mysqli = new mysqli(HOST_DB, USER_DB, PASSWORD_DB, NAME_DB);
		$mysqli->set_charset("utf8mb4");
		$mysqli->query("SET time_zone = '" . date('P') . "'");

		return $mysqli;
	}

	/**
	 * Ejecuta un SELECT preparado y retorna todas las filas como arreglo asociativo.
	 * $tipos sigue la convencion de bind_param: i (entero), d (decimal), s (texto)
	 */
	public static function consultar($mysqli, $sql, $tipos = "", $parametros = array())
	{
		$stmt = self::preparar($mysqli, $sql, $tipos, $parametros);
		$resultado = $stmt->get_result();
		$filas = $resultado->fetch_all(MYSQLI_ASSOC);
		$stmt->close();
		return $filas;
	}

	public static function consultarUno($mysqli, $sql, $tipos = "", $parametros = array())
	{
		$filas = self::consultar($mysqli, $sql, $tipos, $parametros);
		return count($filas) > 0 ? $filas[0] : null;
	}

	/**
	 * Ejecuta INSERT/UPDATE/DELETE preparado.
	 * Retorna el id insertado (INSERT) o el numero de filas afectadas.
	 */
	public static function ejecutar($mysqli, $sql, $tipos = "", $parametros = array())
	{
		$stmt = self::preparar($mysqli, $sql, $tipos, $parametros);
		$id = $stmt->insert_id;
		$afectadas = $stmt->affected_rows;
		$stmt->close();
		return $id > 0 ? $id : $afectadas;
	}

	private static function preparar($mysqli, $sql, $tipos, $parametros)
	{
		$stmt = $mysqli->prepare($sql);
		if ($tipos !== "") {
			$stmt->bind_param($tipos, ...$parametros);
		}
		$stmt->execute();
		return $stmt;
	}
}
