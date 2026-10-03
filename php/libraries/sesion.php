<?php

/**
 * clase sesion para manejar el inicio, cierre, comprobacion de la sesion del usuario
 */
if (session_status() === PHP_SESSION_NONE) {
    // 43200 segundos - 12 horas (una jornada del local)
    ini_set("session.cookie_lifetime", "43200");
    ini_set("session.gc_maxlifetime", "43200");
    ini_set("session.cookie_httponly", "1");
    ini_set("session.use_strict_mode", "1");
    session_name('LOCALOSORIO');
    session_start();
}

class sesion
{
    public static function setparametro($parametro, $valor)
    {
        $_SESSION[$parametro] = $valor;
    }

    public static function crearsesion($parametros)
    {
        //nuevo id al autenticar para evitar fijacion de sesion
        session_regenerate_id(true);
        foreach ($parametros as $key => $value) {
            $_SESSION[$key] = $value;
        }
    }

    public static function getparametro($parametro)
    {
        if (isset($_SESSION[$parametro])) {
            return $_SESSION[$parametro];
        } else {
            return false;
        }
    }

    public static function cerrarsesion()
    {
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        $_SESSION = array();
        session_destroy();

        $respuesta['status'] = "1";

        return $respuesta;
    }
}
