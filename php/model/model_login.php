<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');
require_once(rutaBase . 'php' . DS . 'libraries' . DS . 'utilidades.php');
require_once(rutaBase . 'php' . DS . 'controller' . DS . 'controller_login.php');

class modellogin
{
	public static function login($usuario, $contrasenia)
	{
		$mysqli = conexion::conectar();

		$sql = "SELECT
		U.id_usuarios,
		CONCAT(U.nombre,' ',IFNULL(U.apellido,'')) AS nombre,
		U.contrasenia,
		U.id_estado,
		U.correo,
		U.home,
		U.id_roles
		FROM usuarios U
		WHERE U.correo = ?;";
		$data = conexion::consultarUno($mysqli, $sql, "s", array($usuario));

		if ($data == null) {
			$respuesta['status'] = "2"; //usuario no existe
		} else if ($data['id_estado'] != 1) {
			$respuesta['status'] = "3"; // usuario no activo
		} else if (!Utilidades::VerificarHash($contrasenia, $data['contrasenia'])) {
			$respuesta['status'] = "4"; //contraseña erronea
		} else {
			$permisos = self::PermisosUsuario($mysqli, $data['id_usuarios']);
			if ($permisos) {
				$home = conexion::consultarUno($mysqli, "SELECT url FROM submodulos WHERE id_submodulo = ?", "i", array((int)$data['home']));
				Sesion::CrearSesion(array(
					'id' => $data['id_usuarios'],
					'home' => $home ? $home['url'] : '',
					'usuario' => trim($data['nombre']),
					'correo' => $data['correo'],
					'permisos' => $permisos,
					'timeout' => time(),
					'token' => TOKEN_SESION,
					'Rol' => $data['id_roles'],
				));
				$respuesta['status'] = "1";
				$respuesta['url'] = controller_login::paginaInicio();
			} else {
				$respuesta['status'] = "5"; // sin permisos asignados
			}
		}
		$mysqli->close();
		return $respuesta;
	}

	public static function PermisosUsuario($mysqli, $idUsuario)
	{
		//modulos y submodulos activos asignados al usuario
		$sql = "SELECT
		M.id_modulo,
		M.descripcion AS modulo,
		M.icono,
		S.submodulo,
		S.descripcion,
		S.url
		FROM usuarios_has_submodulos US
		JOIN submodulos S ON S.id_submodulo = US.id_submodulo AND S.id_estado = 1
		JOIN modulos M ON M.id_modulo = S.id_modulo AND M.id_estado = 1
		WHERE US.id_usuario = ?
		ORDER BY M.orden, M.id_modulo, S.id_submodulo;";
		$filas = conexion::consultar($mysqli, $sql, "i", array($idUsuario));

		$arrayPermisos = array();
		foreach ($filas as $fila) {
			$idModulo = $fila['id_modulo'];
			if (!isset($arrayPermisos[$idModulo])) {
				$arrayPermisos[$idModulo] = array("modulo" => $fila['modulo'], "icono" => $fila['icono'], "submodulos" => array());
			}
			$arrayPermisos[$idModulo]["submodulos"][] = array(
				"submodulo" => $fila['submodulo'],
				"descripcion" => $fila['descripcion'],
				"url" => $fila['url'],
			);
		}
		return count($arrayPermisos) > 0 ? array_values($arrayPermisos) : false;
	}

	public static function UpdatePassword($password)
	{
		$mysqli = conexion::conectar();
		$idUsuario = Sesion::GetParametro('id');

		$sql = "UPDATE usuarios SET contrasenia = ?, fecha_actualizacion = ? WHERE id_usuarios = ?;";
		conexion::ejecutar($mysqli, $sql, "ssi", array(Utilidades::Hash($password), date('Y-m-d H:i:s'), $idUsuario));
		ModelLog::log($mysqli, 'usuarios', $idUsuario, "UPDATE usuarios SET contrasenia = [OCULTA]", ModelLog::EDITAR);

		$mysqli->close();
		return array('status' => '1');
	}
}
