<?php
// Copiar este archivo como params.php y ajustar los valores de cada entorno.
// params.php NO se versiona (ver .gitignore).

define('PRODUCCION', FALSE);
define('HOST_DB', 'localhost');
define('USER_DB', 'root');
define('PASSWORD_DB', '');
define('NAME_DB', 'local_osorio');

// Token de sesion: cadena aleatoria larga y unica por instalacion
define('TOKEN_SESION', 'cambiar-por-una-cadena-aleatoria');

define('ZONA_HORARIA', 'America/Bogota');
