<?php
include_once('php/includes/template.php');
?>
<?= verificar('Profesionales') ?>
<?= head('Profesionales') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-8">
            <div class="page-header-title">
                <i class="fa-solid fa-user-tie bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Profesionales</h3>
            </div>
        </div>
        <div class="col-4 text-right">
            <i class="ik ik-plus fa-3x mr-1 cursor-pointer" onclick="showModalRegistro();" data-toggle="tooltip" title="Crear Profesional"></i>
            <i class="ik ik-refresh-ccw fa-3x cursor-pointer" onclick="buscar_registros();" data-toggle="tooltip" title="Actualizar"></i>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <p class="text-muted mb-3">Estilistas, manicuristas y demas personal que atiende citas. El color identifica sus citas en la agenda.</p>
                <table id="dtProfesionales" class="table w-100 ml-0 table-hover"></table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalRegistro" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalRegistro">Crear Profesional</h5>
            </div>
            <div class="modal-body">
                <form id="frmRegistro" onsubmit="return false;">
                    <input type="hidden" name="id_profesionales" id="id_profesionales">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="nombre">Nombre completo *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="nombre" id="nombre" title="Nombre" placeholder="Nombre" minlength="2" maxlength="120">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="especialidad">Especialidad</label>
                                <input type="text" class="form-control maxlength-input" name="especialidad" id="especialidad" title="Especialidad" placeholder="Ej: Colorista, Manicurista" maxlength="100">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-5 form-group">
                            <a class="tooltips">
                                <label for="documento">Documento</label>
                                <input type="text" class="form-control maxlength-input" name="documento" id="documento" title="Documento" placeholder="Documento" maxlength="20" pattern="^[a-zA-Z0-9]+$" data-pattern="Solo letras y numeros" data-pattern-replace="[^a-zA-Z0-9]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-5 form-group">
                            <a class="tooltips">
                                <label for="telefono">Telefono</label>
                                <input type="text" class="form-control maxlength-input" name="telefono" id="telefono" title="Telefono" placeholder="Telefono" maxlength="15" pattern="^[0-9]+$" data-pattern="Solo numeros" data-pattern-replace="[^0-9]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-2 form-group">
                            <label for="color">Color</label>
                            <input type="color" class="swatch-color d-block" name="color" id="color" value="#e85d9a" title="Color en la agenda">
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

<?= endBody(); ?>
<script src="scripts/Profesionales.js?v=<?= VERSION_ASSETS ?>"></script>
