<?php

mb_internal_encoding("UTF-8");
if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}

$rutaBase = substr(dirname(__DIR__), 0, -3);

if (!defined('rutaBase')) {
    define('rutaBase', $rutaBase);
}
define('VERSION_ASSETS', '1.0.0');
