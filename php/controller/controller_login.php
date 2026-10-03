<?php
ini_set('display_errors', 0);
//validamos la peticion ajax
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' && isset($_POST['peticion']) && basename($_SERVER['SCRIPT_FILENAME']) == 'controller_login.php') {
    header('Content-Type: application/json; charset=utf-8');
    $peticion = trim($_POST['peticion']);
    require_once(dirname(__DIR__) . '/libraries/rutas.php');
    require_once(rutaBase . 'php/libraries/sesion.php');
    require_once(rutaBase . 'php/libraries/validaciones.php');
    require_once(rutaBase . 'php/model/model_login.php');
    try {
        switch ($peticion) {
            case 'login':
                $usuario = isset($_POST['usuarioLogin']) ? trim(mb_strtoupper($_POST['usuarioLogin'], "UTF-8")) : null;
                $contrasenia = isset($_POST['contraseniaLogin']) ? trim($_POST['contraseniaLogin']) : null;

                if (validar::requerido($usuario) && validar::requerido($contrasenia)) {
                    $respuesta = modellogin::login($usuario, $contrasenia);
                } else {
                    $respuesta['status'] = "0";
                }
                echo json_encode($respuesta);
                break;
            case 'logout':
                echo json_encode(sesion::cerrarsesion());
                break;
            case 'updatePassword':
                $password = isset($_POST['password']) ? trim($_POST['password']) : null;
                if (sesion::getparametro('id') && Validar::longitud($password, 6, 100)) {
                    $respuesta = modellogin::UpdatePassword($password);
                } else {
                    $respuesta['status'] = "0";
                }
                echo json_encode($respuesta);
                break;
            default:
                echo json_encode(array('status' => '0'));
                break;
        }
    } catch (Throwable $e) {
        error_log('[LocalOsorio] ' . $e->getMessage());
        echo json_encode(array('status' => '0'));
    }
}

class controller_login
{
    private static function tokenValido()
    {
        require_once(dirname(__DIR__) . '/libraries/rutas.php');
        require_once(rutaBase . 'php/libraries/sesion.php');
        require_once(rutaBase . 'php/conexion/params.php');
        $token = sesion::getparametro('token');
        return $token !== false && hash_equals(TOKEN_SESION, $token);
    }

    public static function verificarLogin($submoduloPermitido)
    {
        $arrayPermisos = sesion::getparametro('permisos');
        if ($arrayPermisos && self::tokenValido()) {
            foreach ($arrayPermisos as $permiso) {
                foreach ($permiso["submodulos"] as $submodulo) {
                    if ($submodulo["submodulo"] == $submoduloPermitido) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    public static function verificarSesion()
    {
        $arrayPermisos = sesion::getparametro('permisos');
        return $arrayPermisos && self::tokenValido() && count($arrayPermisos) > 0;
    }

    // Pagina a la que se envia al usuario autenticado (su home, o el primer submodulo permitido)
    public static function paginaInicio()
    {
        $permisos = sesion::getparametro('permisos');
        $home = sesion::getparametro('home');
        $urls = array();
        foreach ($permisos ? $permisos : array() as $permiso) {
            foreach ($permiso["submodulos"] as $submodulo) {
                $urls[] = $submodulo["url"];
            }
        }
        if ($home && in_array($home, $urls)) {
            return $home;
        }
        return count($urls) > 0 ? $urls[0] : 'Login.php';
    }

    public static function menunav()
    {
        $html = "";
        if (!self::tokenValido()) {
            return $html;
        }
        $paginaActual = basename($_SERVER['SCRIPT_NAME']);
        foreach (sesion::getparametro('permisos') as $permiso) {
            $abierto = false;
            $htmlSubmodulos = '';
            foreach ($permiso["submodulos"] as $submodulo) {
                $activo = $submodulo["url"] == $paginaActual ? ' active' : '';
                $abierto = $abierto || $activo != '';
                $htmlSubmodulos .= '<div class="submenu-content"><a href="' . htmlspecialchars($submodulo["url"]) . '" class="menu-item' . $activo . '"><i class="ik ik-corner-down-right nav-icon"></i>' . htmlspecialchars($submodulo["descripcion"]) . '</a></div>';
            }
            $html .= '<div class="nav-item has-sub text-capitalize' . ($abierto ? ' open' : '') . '"><a class="cursor-pointer"><i class="' . htmlspecialchars($permiso["icono"]) . '"></i><span>' . htmlspecialchars($permiso["modulo"]) . '</span></a>';
            $html .= $htmlSubmodulos . '</div>';
        }
        return $html;
    }
}
