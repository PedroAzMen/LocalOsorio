<?php
ini_set('display_errors', '0');
require_once(dirname(__DIR__) . '/libraries/rutas.php');
require_once(rutaBase . 'php/libraries/sesion.php');
include_once(rutaBase . 'php/controller/controller_login.php');

function verificar($submodulo)
{
    if (!controller_login::verificarSesion()) {
        header('Location: Login.php', true);
        exit();
    }
    if (!controller_login::verificarLogin($submodulo)) {
        // Con sesion pero sin permiso a esta pagina: se envia a su pagina de inicio
        header('Location: ' . controller_login::paginaInicio(), true);
        exit();
    }
}

function verificarSesion()
{
    if (!controller_login::verificarSesion()) {
        header('Location: Login.php', true);
        exit();
    }
}

function head($title)
{
    ob_start();
?>
    <!DOCTYPE html>
    <html class="no-js" lang="es">

    <head>
        <meta charset="UTF-8">
        <meta http-equiv="x-ua-compatible" content="ie=edge">
        <title><?= htmlspecialchars($title) ?> | Local Osorio</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="img/logo.svg" type="image/svg+xml" />
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Righteous&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css?family=Nunito+Sans:300,400,600,700,800" rel="stylesheet">
        <link rel="stylesheet" href="scripts/plugins/bootstrap/dist/css/bootstrap.min.css">
        <link rel="stylesheet" href="scripts/plugins/fontawesome-free-6.3.0/css/all.min.css">
        <link rel="stylesheet" href="scripts/plugins/ionicons/dist/css/ionicons.min.css">
        <link rel="stylesheet" href="scripts/plugins/icon-kit/dist/css/iconkit.min.css">
        <link rel="stylesheet" href="scripts/plugins/animate/animate.css">
        <!-- datatable  -->
        <link rel="stylesheet" href="scripts/plugins/datatables.net-bs4/css/dataTables.bootstrap4.min.css">
        <link rel="stylesheet" href="scripts/plugins/datatables.net-responsive-bs4/css/responsive.bootstrap4.min.css">
        <!-- FullCalendar -->
        <link rel='stylesheet' href='scripts/plugins/fullcalendar-4.3.1/packages/core/main.min.css'>
        <link rel='stylesheet' href='scripts/plugins/fullcalendar-4.3.1/packages/daygrid/main.css'>
        <link rel='stylesheet' href='scripts/plugins/fullcalendar-4.3.1/packages/timegrid/main.css'>
        <link rel='stylesheet' href='scripts/plugins/fullcalendar-4.3.1/packages/list/main.css'>
        <!-- Select2 -->
        <link rel="stylesheet" href="scripts/plugins/select2/dist/css/select2.min.css">
        <!-- iCheck -->
        <link rel="stylesheet" href="scripts/plugins/iCheck/skins/all.css">
        <!-- Toast -->
        <link rel="stylesheet" href="scripts/plugins/jquery-toast-plugin/dist/jquery.toast.min.css">

        <link rel="stylesheet" href="css/theme.min.css">
        <script src="js/vendor/modernizr-2.8.3.min.js"></script>

        <!-- Estilos Customizados -->
        <link rel="stylesheet" href="css/tooltips.css?v=<?= VERSION_ASSETS ?>">
        <link rel="stylesheet" href="css/overlay.css?v=<?= VERSION_ASSETS ?>">
        <link rel="stylesheet" href="css/custom.css?v=<?= VERSION_ASSETS ?>">
        <link rel="stylesheet" href="css/localosorio.css?v=<?= VERSION_ASSETS ?>">
    </head>

    <body>
    <?php
    return ob_get_clean();
}

function startBody()
{
    ob_start();
    ?>
        <!-- Overlay Cargue -->
        <div class="overlayCargue">
            <h3 class="overlayText">
                <img src="img/logo.svg" id="logoOverlay" alt="Logo">
                <div class="animated infinite pulse"><span id="overlayText"></span></div>
            </h3>
        </div>

        <div class="wrapper">
            <header class="header-top" header-theme="localosorio">
                <div class="container-fluid">
                    <div class="d-flex justify-content-between">
                        <div class="top-menu d-flex align-items-center">
                            <button type="button" class="btn-icon mobile-nav-toggle d-lg-none"><span></span></button>
                        </div>
                        <div class="top-menu d-flex align-items-center">
                            <div class="dropdown">
                                <a class="dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <span class="text-center name-user text-white mr-2"><?= htmlspecialchars(Sesion::GetParametro('usuario')) ?></span>
                                    <img class="avatar" src="img/logo.svg" alt="" />
                                </a>
                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="userDropdown">
                                    <a class="dropdown-item" href="javascript:;" onclick="cambiarContrasenia();"><i class="ik ik-lock dropdown-icon"></i> Cambiar contraseña</a>
                                    <a class="dropdown-item" href="javascript:;" onclick="cerrarSesion();"><i class="ik ik-power dropdown-icon"></i> Cerrar Sesion</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <div class="page-wrap">
                <div class="app-sidebar colored">
                    <div class="sidebar-header">
                        <a class="header-brand" href="Inicio.php">
                            <div class="logo-img">
                                <img class="header-brand-img" src="img/logo.svg" alt="" width="30" />
                            </div>
                            <span class="text" style="font-family: 'Righteous', cursive;">OSORIO</span>
                        </a>
                        <button type="button" class="nav-toggle"><i data-toggle="expanded" class="ik ik-toggle-right toggle-icon"></i></button>
                        <button id="sidebarClose" class="nav-close"><i class="ik ik-x"></i></button>
                    </div>

                    <div class="sidebar-content">
                        <div class="nav-container">
                            <nav id="main-menu-navigation" class="navigation-main">
                                <?= controller_login::menunav(); ?>
                            </nav>
                        </div>
                    </div>
                </div>
                <div class="main-content">
                    <div class="container-fluid">
                    <?php
                    return ob_get_clean();
                }

                function endBody()
                {
                    ob_start();
                    ?>
                    </div>
                </div>
                <footer class="footer">
                    <div class="w-100 clearfix">
                        <span class="text-center text-sm-left d-md-inline-block">Copyright © <?= date('Y') ?> Local Osorio, todos los derechos reservados.</span>
                    </div>
                </footer>
            </div>
        </div>

        <script src="js/vendor/jquery-3.3.1.min.js"></script>
        <script src="scripts/plugins/popper.js/dist/umd/popper.min.js"></script>
        <script src="scripts/plugins/bootstrap/dist/js/bootstrap.min.js"></script>
        <script src="scripts/plugins/screenfull/dist/screenfull.js"></script>
        <script src="scripts/plugins/jquery-toast-plugin/dist/jquery.toast.min.js"></script>
        <!-- Moment -->
        <script src="scripts/plugins/moment/moment_v2.17.js"></script>
        <script src="scripts/plugins/moment/locale/es.js"></script>
        <!-- datatable -->
        <script src="scripts/plugins/datatables.net/js/jquery.dataTables.min.js"></script>
        <script src="scripts/plugins/datatables.net-bs4/js/dataTables.bootstrap4.min.js"></script>
        <script src="scripts/plugins/datatables.net-responsive/js/dataTables.responsive.min.js"></script>
        <!-- FullCalendar -->
        <script src="scripts/plugins/fullcalendar-4.3.1/packages/core/main.min.js"></script>
        <script src="scripts/plugins/fullcalendar-4.3.1/packages/core/locales-all.js"></script>
        <script src="scripts/plugins/fullcalendar-4.3.1/packages/interaction/main.js"></script>
        <script src="scripts/plugins/fullcalendar-4.3.1/packages/daygrid/main.js"></script>
        <script src="scripts/plugins/fullcalendar-4.3.1/packages/timegrid/main.js"></script>
        <script src="scripts/plugins/fullcalendar-4.3.1/packages/list/main.js"></script>
        <!-- Sweet Alert -->
        <script src="scripts/plugins/swalalert/sweetalert2@9.js"></script>
        <!-- MaxLenght -->
        <script src="scripts/plugins/bootstrap-maxlength/bootstrap-maxlength.js"></script>
        <script src="js/theme.js"></script>
        <!-- iCheck -->
        <script src="scripts/plugins/iCheck/icheck.min.js"></script>
        <!-- Select 2 -->
        <script src="scripts/plugins/select2/dist/js/select2.full.min.js"></script>
        <script src="scripts/plugins/select2/dist/js/i18n/es.js"></script>
        <!-- Custom Scripts -->
        <script src="scripts/globales.js?v=<?= VERSION_ASSETS ?>"></script>
        <script src="scripts/utilidades.js?v=<?= VERSION_ASSETS ?>"></script>
        <script src="scripts/conf-notificaciones.js?v=<?= VERSION_ASSETS ?>"></script>
        <script src="scripts/login.js?v=<?= VERSION_ASSETS ?>"></script>
        <script src="scripts/init-select.js?v=<?= VERSION_ASSETS ?>"></script>
        <script src="scripts/validaciones.js?v=<?= VERSION_ASSETS ?>"></script>
        <script src="scripts/conf-bootstrapmaxlenght.js?v=<?= VERSION_ASSETS ?>"></script>
        <script src="scripts/comunes.js?v=<?= VERSION_ASSETS ?>"></script>
    </body>

    </html>
<?php
                    return ob_get_clean();
                }
?>
