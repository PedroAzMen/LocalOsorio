<?php
require_once('php/libraries/rutas.php');
require_once('php/libraries/sesion.php');
require_once('php/controller/controller_login.php');
// Si ya tiene sesion activa no se muestra el login
if (controller_login::verificarSesion()) {
    header('Location: ' . controller_login::paginaInicio(), true);
    exit();
}
?>
<!DOCTYPE html>
<html class="no-js" lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <title>Iniciar Sesion | Local Osorio</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="img/logo.svg" type="image/svg+xml" />
    <link href="https://fonts.googleapis.com/css?family=Nunito+Sans:300,400,600,700,800" rel="stylesheet">
    <link rel="stylesheet" href="scripts/plugins/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="scripts/plugins/fontawesome-free-6.3.0/css/all.min.css">
    <link rel="stylesheet" href="scripts/plugins/icon-kit/dist/css/iconkit.min.css">
    <link rel="stylesheet" href="scripts/plugins/jquery-toast-plugin/dist/jquery.toast.min.css">
    <link rel="stylesheet" href="scripts/plugins/animate/animate.css">
    <link rel="stylesheet" href="css/theme.min.css">
    <script src="js/vendor/modernizr-2.8.3.min.js"></script>
    <link rel="stylesheet" href="css/tooltips.css?v=<?= VERSION_ASSETS ?>">
    <link rel="stylesheet" href="css/overlay.css?v=<?= VERSION_ASSETS ?>">
    <link rel="stylesheet" href="css/custom.css?v=<?= VERSION_ASSETS ?>">
    <link rel="stylesheet" href="css/localosorio.css?v=<?= VERSION_ASSETS ?>">
</head>

<body>
    <div class="overlayCargue">
        <h3 class="overlayText">
            <img src="img/logo.svg" id="logoOverlay" alt="Logo">
            <div class="animated infinite pulse"><span id="overlayText"></span></div>
        </h3>
    </div>
    <div class="auth-wrapper">
        <div class="container-fluid h-100">
            <div class="row flex-row h-100 bg-white container-login">
                <div class="col-xl-4 col-lg-6 col-md-7 my-auto p-0 container-auth d-flex align-items-center">
                    <div class="authentication-form mx-auto">
                        <div class="logo-centered w-auto text-center">
                            <img src="img/logo.svg" alt="Logo" id="login-logo" width="110">
                        </div>
                        <h3 class="text-center mt-4">Local Osorio</h3>
                        <p class="text-center text-muted">Iniciar sesión</p>
                        <form id="frmLogin" onsubmit="return false;">
                            <div class="form-group">
                                <a class="tooltips">
                                    <input type="email" class="form-control requerido" name="usuarioLogin" id="usuarioLogin" placeholder="Correo del Usuario" title="Correo del usuario" autocomplete="username" onkeydown="pulsaenter(event,this.id)">
                                    <i class="ik ik-user"></i>
                                    <span class="spanValidacion spanValidacionLogin"></span>
                                </a>
                            </div>
                            <div class="form-group">
                                <a class="tooltips">
                                    <input type="password" class="form-control requerido" name="contraseniaLogin" id="contraseniaLogin" placeholder="Contraseña del Usuario" title="Contraseña del Usuario" autocomplete="current-password" onkeydown="pulsaenter(event,this.id)">
                                    <i class="ik ik-lock"></i>
                                    <span class="spanValidacion spanValidacionLogin"></span>
                                </a>
                            </div>
                            <div class="sign-btn text-center">
                                <a class="btn btn-theme-lion" id="btnLoginIngresar" onclick="Login('frmLogin');">Iniciar Sesion</a>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-xl-8 col-lg-6 col-md-5 p-0 d-md-block d-lg-block d-sm-none">
                    <div class="lavalite-bg" style="background-image: url('img/auth/login-bg.png')">
                        <div class="lavalite-overlay"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/vendor/jquery-3.3.1.min.js"></script>
    <script src="scripts/plugins/popper.js/dist/umd/popper.min.js"></script>
    <script src="scripts/plugins/bootstrap/dist/js/bootstrap.min.js"></script>
    <script src="scripts/plugins/jquery-toast-plugin/dist/jquery.toast.min.js"></script>
    <script src="scripts/plugins/swalalert/sweetalert2@9.js"></script>
    <script src="scripts/globales.js?v=<?= VERSION_ASSETS ?>"></script>
    <script src="scripts/utilidades.js?v=<?= VERSION_ASSETS ?>"></script>
    <script src="scripts/validaciones.js?v=<?= VERSION_ASSETS ?>"></script>
    <script src="scripts/comunes.js?v=<?= VERSION_ASSETS ?>"></script>
    <script src="scripts/login.js?v=<?= VERSION_ASSETS ?>"></script>
</body>

</html>
