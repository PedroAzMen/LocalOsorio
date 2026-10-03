<?php

/**
 * Arranque comun de los controladores AJAX:
 * valida peticion ajax, sesion y permiso al submodulo; retorna la peticion solicitada.
 */
require_once(__DIR__ . '/rutas.php');
require_once(rutaBase . 'php' . DS . 'libraries' . DS . 'sesion.php');
require_once(rutaBase . 'php' . DS . 'libraries' . DS . 'validaciones.php');
require_once(rutaBase . 'php' . DS . 'controller' . DS . 'controller_login.php');

class Controlador
{
    public static function iniciar($submodulo)
    {
        header('Content-Type: application/json; charset=utf-8');
        $esAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
        if (!$esAjax || !isset($_POST['peticion'])) {
            self::responder(array('status' => '0', 'mensaje' => 'Sin peticion'));
        }
        if (!controller_login::verificarSesion()) {
            self::responder(array('status' => 'sesion', 'mensaje' => 'Sesion finalizada'));
        }
        if (!controller_login::verificarLogin($submodulo)) {
            self::responder(array('status' => 'permiso', 'mensaje' => 'No tiene permisos para esta accion'));
        }
        return trim($_POST['peticion']);
    }

    public static function post($campo, $mayusculas = false)
    {
        if (!isset($_POST[$campo]) || is_array($_POST[$campo])) {
            return null;
        }
        $valor = trim($_POST[$campo]);
        return $mayusculas ? mb_strtoupper($valor, 'UTF-8') : $valor;
    }

    public static function postArray($campo)
    {
        return isset($_POST[$campo]) && is_array($_POST[$campo]) ? $_POST[$campo] : array();
    }

    public static function responder($respuesta)
    {
        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
        exit();
    }

    public static function error($e)
    {
        error_log('[LocalOsorio] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
        self::responder(array('status' => '0', 'mensaje' => 'Se ha presentado un error, por favor informar al area de Sistemas.'));
    }
}
