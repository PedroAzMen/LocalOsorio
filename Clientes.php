<?php
include_once('php/includes/template.php');
?>
<?= verificar('Clientes') ?>
<?= head('Clientes') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-8">
            <div class="page-header-title">
                <i class="fa-solid fa-users bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Clientes</h3>
            </div>
        </div>
        <div class="col-4 text-right">
            <i class="ik ik-plus fa-3x mr-1 cursor-pointer" onclick="showModalRegistro();" data-toggle="tooltip" data-placement="top" title="Crear Cliente"></i>
            <i class="ik ik-refresh-ccw fa-3x cursor-pointer" onclick="buscar_registros();" data-toggle="tooltip" data-placement="top" title="Actualizar"></i>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <div class="btn-group btn-group-toggle mb-3" data-toggle="buttons">
                    <label class="btn btn-outline-secondary active"><input type="radio" name="filtroEstado" value="1" checked> Activos</label>
                    <label class="btn btn-outline-secondary"><input type="radio" name="filtroEstado" value="2"> Inactivos</label>
                    <label class="btn btn-outline-secondary"><input type="radio" name="filtroEstado" value="0"> Todos</label>
                </div>
                <table id="dtClientes" class="table w-100 ml-0 table-hover"></table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalRegistro" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalRegistro">Crear Cliente</h5>
            </div>
            <div class="modal-body">
                <form id="frmRegistro" onsubmit="return false;">
                    <input type="hidden" name="id_clientes" id="id_clientes">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="nombre">Nombres *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="nombre" id="nombre" title="Nombres" placeholder="Nombres" minlength="2" maxlength="80">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="apellido">Apellidos</label>
                                <input type="text" class="form-control maxlength-input" name="apellido" id="apellido" title="Apellidos" placeholder="Apellidos" maxlength="80">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="telefono">Telefono / Celular *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="telefono" id="telefono" title="Telefono (solo numeros, minimo 7)" placeholder="Telefono" minlength="7" maxlength="15" pattern="^[0-9]+$" data-pattern="Solo se permiten numeros" data-pattern-replace="[^0-9]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="correo">Correo</label>
                                <input type="email" class="form-control maxlength-input" name="correo" id="correo" title="Correo" placeholder="Correo" maxlength="100">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="selectTipoDocumento">Tipo Documento</label>
                                <select class="form-control w-100" name="selectTipoDocumento" id="selectTipoDocumento" title="Tipo Documento"></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="documento">Documento</label>
                                <input type="text" class="form-control maxlength-input" name="documento" id="documento" title="Documento" placeholder="Documento" maxlength="20" pattern="^[a-zA-Z0-9]+$" data-pattern="Solo letras y numeros" data-pattern-replace="[^a-zA-Z0-9]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                                <input type="date" class="form-control" name="fecha_nacimiento" id="fecha_nacimiento" title="Fecha de nacimiento" max="<?= date('Y-m-d') ?>">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="direccion">Direccion</label>
                                <input type="text" class="form-control maxlength-input" name="direccion" id="direccion" title="Direccion" placeholder="Direccion" maxlength="150">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-12 form-group">
                            <a class="tooltips">
                                <label for="observaciones">Observaciones (alergias, preferencias, tipo de cabello, tintes usados...)</label>
                                <textarea class="form-control" name="observaciones" id="observaciones" rows="3" maxlength="2000" title="Observaciones"></textarea>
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

<div class="modal fade" id="ModalHistorial" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloHistorial">Historial</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row mb-3" id="resumenHistorial"></div>
                <div class="row">
                    <div class="col-lg-7">
                        <h6 class="font-weight-bold">Citas</h6>
                        <div class="table-responsive"><table class="table table-sm table-hover" id="tablaHistorialCitas"></table></div>
                    </div>
                    <div class="col-lg-5">
                        <h6 class="font-weight-bold">Facturas</h6>
                        <div class="table-responsive"><table class="table table-sm table-hover" id="tablaHistorialFacturas"></table></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= endBody(); ?>
<script src="scripts/Clientes.js?v=<?= VERSION_ASSETS ?>"></script>
