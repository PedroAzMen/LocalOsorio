<?php
require_once(rutaBase . 'php' . DS . 'conexion' . DS . 'conexion.php');
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_log.php');
require_once(rutaBase . 'php' . DS . 'libraries' . DS . 'utilidades.php');

class ModelUsuarios
{
    public static function buscar()
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT U.id_usuarios, U.documento, CONCAT(U.nombre, ' ', IFNULL(U.apellido, '')) AS nombre, U.correo, U.telefono,
        U.id_estado, R.nombre AS rol, S.descripcion AS home
        FROM usuarios U
        LEFT JOIN roles R ON R.id_roles = U.id_roles
        LEFT JOIN submodulos S ON S.id_submodulo = U.home
        ORDER BY U.nombre";
        $filas = conexion::consultar($mysqli, $sql);
        $mysqli->close();
        return array('status' => '1', 'datos' => $filas);
    }

    public static function datos($id)
    {
        $mysqli = conexion::conectar();
        $fila = conexion::consultarUno($mysqli, "SELECT id_usuarios, nombre, apellido, documento, telefono, correo, id_roles FROM usuarios WHERE id_usuarios = ?", "i", array($id));
        $mysqli->close();
        return $fila ? array('status' => '1', 'datos' => $fila) : array('status' => '2');
    }

    public static function guardar($datos)
    {
        $mysqli = conexion::conectar();
        $fechaHoraActual = date('Y-m-d H:i:s');
        $idUsuario = $datos['id_usuarios'] === '' ? 0 : (int)$datos['id_usuarios'];
        $apellido = $datos['apellido'] === '' ? null : $datos['apellido'];

        $existe = conexion::consultarUno($mysqli, "SELECT id_usuarios FROM usuarios WHERE (correo = ? OR documento = ?) AND id_usuarios <> ?", "ssi", array($datos['correo'], $datos['documento'], $idUsuario));
        if ($existe) {
            $mysqli->close();
            return array('status' => '2', 'mensaje' => 'Ya existe un usuario con ese correo o documento');
        }

        if ($idUsuario == 0) {
            $sql = "INSERT INTO usuarios (nombre, apellido, documento, telefono, correo, contrasenia, id_roles, id_estado, usuario_creacion, fecha_creacion)
            VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?, ?);";
            $parametros = array($datos['nombre'], $apellido, $datos['documento'], $datos['telefono'], $datos['correo'], Utilidades::Hash($datos['password']), $datos['id_roles'], Sesion::GetParametro('usuario'), $fechaHoraActual);
            $idUsuario = conexion::ejecutar($mysqli, $sql, "ssssssiss", $parametros);
            $parametros[5] = '[OCULTA]';
            ModelLog::log($mysqli, 'usuarios', $idUsuario, $sql, ModelLog::CREAR, $parametros);
            $mensaje = "Usuario creado. Ahora asignele los modulos que puede usar.";
        } else {
            $sql = "UPDATE usuarios SET nombre = ?, apellido = ?, documento = ?, telefono = ?, correo = ?, id_roles = ?, fecha_actualizacion = ?
            WHERE id_usuarios = ?;";
            $parametros = array($datos['nombre'], $apellido, $datos['documento'], $datos['telefono'], $datos['correo'], $datos['id_roles'], $fechaHoraActual, $idUsuario);
            conexion::ejecutar($mysqli, $sql, "sssssisi", $parametros);
            ModelLog::log($mysqli, 'usuarios', $idUsuario, $sql, ModelLog::EDITAR, $parametros);
            $mensaje = "Usuario editado con exito";
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => $mensaje, 'id' => $idUsuario, 'nuevo' => $datos['id_usuarios'] === '');
    }

    public static function cambiarEstado($id)
    {
        $mysqli = conexion::conectar();
        $sql = "UPDATE usuarios SET id_estado = IF(id_estado = 1, 2, 1), fecha_actualizacion = ? WHERE id_usuarios = ?;";
        conexion::ejecutar($mysqli, $sql, "si", array(date('Y-m-d H:i:s'), $id));
        ModelLog::log($mysqli, 'usuarios', $id, $sql, ModelLog::EDITAR);
        $mysqli->close();
        return array('status' => '1');
    }

    public static function restablecerContrasenia($id, $password)
    {
        $mysqli = conexion::conectar();
        conexion::ejecutar($mysqli, "UPDATE usuarios SET contrasenia = ?, fecha_actualizacion = ? WHERE id_usuarios = ?", "ssi", array(Utilidades::Hash($password), date('Y-m-d H:i:s'), $id));
        ModelLog::log($mysqli, 'usuarios', $id, "UPDATE usuarios SET contrasenia = [OCULTA]", ModelLog::EDITAR);
        $mysqli->close();
        return array('status' => '1', 'mensaje' => 'Contraseña restablecida');
    }

    public static function cargarAsignacion($id)
    {
        $mysqli = conexion::conectar();
        $sql = "SELECT M.id_modulo, M.descripcion AS modulo, M.icono, S.id_submodulo, S.descripcion AS submodulo,
        IF(US.id_usuario IS NULL, 0, 1) AS asignado
        FROM modulos M
        JOIN submodulos S ON S.id_modulo = M.id_modulo AND S.id_estado = 1
        LEFT JOIN usuarios_has_submodulos US ON US.id_submodulo = S.id_submodulo AND US.id_usuario = ?
        WHERE M.id_estado = 1
        ORDER BY M.orden, S.id_submodulo";
        $filas = conexion::consultar($mysqli, $sql, "i", array($id));
        $usuario = conexion::consultarUno($mysqli, "SELECT home, CONCAT(nombre, ' ', IFNULL(apellido, '')) AS nombre FROM usuarios WHERE id_usuarios = ?", "i", array($id));
        $mysqli->close();
        return array('status' => '1', 'datos' => $filas, 'home' => $usuario['home'], 'nombre' => $usuario['nombre']);
    }

    public static function asignarSubmodulos($id, $home, $submodulos)
    {
        $mysqli = conexion::conectar();
        $fechaHoraActual = date('Y-m-d H:i:s');
        $mysqli->begin_transaction();
        try {
            conexion::ejecutar($mysqli, "DELETE FROM usuarios_has_submodulos WHERE id_usuario = ?", "i", array($id));
            foreach (array_unique($submodulos) as $idSubmodulo) {
                conexion::ejecutar(
                    $mysqli,
                    "INSERT INTO usuarios_has_submodulos (id_usuario, id_submodulo, usuario_creacion, fecha_creacion) VALUES (?, ?, ?, ?)",
                    "iiis",
                    array($id, $idSubmodulo, Sesion::GetParametro('id'), $fechaHoraActual)
                );
            }
            conexion::ejecutar($mysqli, "UPDATE usuarios SET home = ? WHERE id_usuarios = ?", "ii", array($home, $id));
            ModelLog::log($mysqli, 'usuarios_has_submodulos', $id, "ASIGNACION SUBMODULOS", ModelLog::EDITAR, array('home' => $home, 'submodulos' => $submodulos));
            $mysqli->commit();
        } catch (Throwable $e) {
            $mysqli->rollback();
            $mysqli->close();
            throw $e;
        }
        $mysqli->close();
        return array('status' => '1', 'mensaje' => 'Permisos asignados. El usuario debe volver a iniciar sesion para verlos.');
    }
}
