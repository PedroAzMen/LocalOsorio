<?php
ini_set('display_errors', 0);
require_once(dirname(__DIR__) . '/libraries/controlador.php');
$peticion = Controlador::iniciar("usuarios");
require_once(rutaBase . 'php' . DS . 'model' . DS . 'model_usuarios.php');

try {
    switch ($peticion) {
        case "buscarUsuarios":
            $respuesta = ModelUsuarios::buscar();
            break;
        case "datosUsuario":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelUsuarios::datos($id) : array('status' => '0');
            break;
        case "guardarUsuario":
            $datos = array(
                'id_usuarios' => Controlador::post('id_usuarios'),
                'nombre' => Controlador::post('nombre', true),
                'apellido' => Controlador::post('apellido', true),
                'documento' => Controlador::post('documento'),
                'telefono' => Controlador::post('telefono'),
                'correo' => Controlador::post('correo', true),
                'id_roles' => Controlador::post('selectRoles'),
                'password' => Controlador::post('password'),
            );
            $nuevo = $datos['id_usuarios'] === '';
            $valido = Validar::letras($datos['nombre']) && Validar::longitud($datos['nombre'], 2, 50)
                && ($datos['apellido'] === '' || (Validar::letras($datos['apellido']) && Validar::longitud($datos['apellido'], 2, 50)))
                && Validar::patronnumeros($datos['documento']) && Validar::longitud($datos['documento'], 5, 15)
                && Validar::patronnumeros($datos['telefono']) && Validar::longitud($datos['telefono'], 7, 15)
                && Validar::correo($datos['correo'])
                && Validar::entero($datos['id_roles'])
                && ($nuevo ? Validar::longitud($datos['password'], 6, 100) : Validar::entero($datos['id_usuarios']));
            $respuesta = $valido ? ModelUsuarios::guardar($datos) : array('status' => '0', 'mensaje' => 'Datos invalidos, verifique el formulario');
            break;
        case "cambiarEstado":
            $id = Controlador::post('id');
            if (Validar::entero($id) && $id == Sesion::GetParametro('id')) {
                $respuesta = array('status' => '2', 'mensaje' => 'No puede desactivar su propio usuario');
            } else {
                $respuesta = Validar::entero($id) ? ModelUsuarios::cambiarEstado($id) : array('status' => '0');
            }
            break;
        case "restablecerContrasenia":
            $id = Controlador::post('id');
            $password = Controlador::post('password');
            $valido = Validar::entero($id) && Validar::longitud($password, 6, 100);
            $respuesta = $valido ? ModelUsuarios::restablecerContrasenia($id, $password) : array('status' => '0', 'mensaje' => 'La contraseña debe tener minimo 6 caracteres');
            break;
        case "cargarAsignacion":
            $id = Controlador::post('id');
            $respuesta = Validar::entero($id) ? ModelUsuarios::cargarAsignacion($id) : array('status' => '0');
            break;
        case "asignarSubmodulos":
            $id = Controlador::post('id');
            $home = Controlador::post('selectHome');
            $submodulos = Controlador::postArray('submodulos');
            $valido = Validar::entero($id) && Validar::entero($home) && count($submodulos) > 0 && Validar::array_numerico($submodulos) && in_array($home, $submodulos);
            $respuesta = $valido ? ModelUsuarios::asignarSubmodulos($id, $home, $submodulos) : array('status' => '0', 'mensaje' => 'Seleccione al menos un submodulo; la pagina de inicio debe estar entre los asignados');
            break;
        default:
            $respuesta = array('status' => '0');
            break;
    }
} catch (Throwable $e) {
    Controlador::error($e);
}
Controlador::responder($respuesta);
