<?php
include_once('php/includes/template.php');
?>
<?= verificar('usuarios') ?>
<?= head('Usuarios') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-8">
            <div class="page-header-title">
                <i class="fas fa-user bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Usuarios</h3>
            </div>
        </div>
        <div class="col-4 text-right">
            <i class="ik ik-plus fa-3x mr-1 cursor-pointer" onclick="showModalRegistro();" data-toggle="tooltip" title="Crear Usuario"></i>
            <i class="ik ik-refresh-ccw fa-3x cursor-pointer" onclick="buscar_registros();" data-toggle="tooltip" title="Actualizar"></i>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <table id="dtUsuarios" class="table ml-0 w-100 table-hover"></table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalRegistro" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalRegistro">Crear Usuario</h5>
            </div>
            <div class="modal-body">
                <form id="frmRegistro" onsubmit="return false;">
                    <input type="hidden" name="id_usuarios" id="id_usuarios">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="nombre">Nombres *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="nombre" id="nombre" title="Nombres (solo letras)" placeholder="Nombres" minlength="2" maxlength="50" pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$" data-pattern="Solo se permiten letras" data-pattern-replace="[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="apellido">Apellidos</label>
                                <input type="text" class="form-control maxlength-input" name="apellido" id="apellido" title="Apellidos (solo letras)" placeholder="Apellidos" maxlength="50" pattern="^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$" data-pattern="Solo se permiten letras" data-pattern-replace="[^a-zA-ZáéíóúÁÉÍÓÚñÑ\s]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="documento">Documento *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="documento" id="documento" title="Documento (5 a 15 numeros)" placeholder="Documento" minlength="5" maxlength="15" pattern="^[0-9]+$" data-pattern="Solo se permiten numeros" data-pattern-replace="[^0-9]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="telefono">Telefono *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="telefono" id="telefono" title="Telefono (7 a 15 numeros)" placeholder="Telefono" minlength="7" maxlength="15" pattern="^[0-9]+$" data-pattern="Solo se permiten numeros" data-pattern-replace="[^0-9]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="correo">Correo (usuario de ingreso) *</label>
                                <input type="email" class="form-control requerido maxlength-input" name="correo" id="correo" title="Correo valido" placeholder="Correo" maxlength="100">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="selectRoles">Rol *</label>
                                <select class="form-control requerido w-100" name="selectRoles" id="selectRoles" title="Seleccione el rol"></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                    </div>
                    <div class="row" id="filaPasswords">
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="password">Contraseña *</label>
                                <input type="password" class="form-control requerido" name="password" id="password" title="Contraseña (minimo 6 caracteres)" minlength="6" maxlength="100" autocomplete="new-password">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="password1">Confirmar Contraseña *</label>
                                <input type="password" class="form-control requerido" id="password1" title="Confirmar contraseña" minlength="6" maxlength="100" autocomplete="new-password">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-success" onclick="Guardar('frmRegistro');">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalPermisos" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalPermisos">Modulos</h5>
            </div>
            <div class="modal-body">
                <form id="frmPermisos" onsubmit="return false;">
                    <input type="hidden" name="id" id="idUsuarioPermisos">
                    <div class="row" id="contenedorPermisos"></div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label for="selectHome">Pagina de inicio al ingresar *</label>
                            <select class="form-control w-100" name="selectHome" id="selectHome"></select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-success" onclick="GuardarPermisos();">Guardar</button>
            </div>
        </div>
    </div>
</div>

<?= endBody(); ?>
<script src="scripts/usuarios.js?v=<?= VERSION_ASSETS ?>"></script>
