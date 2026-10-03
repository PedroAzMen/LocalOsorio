<?php
include_once('php/includes/template.php');
?>
<?= verificar('Servicios') ?>
<?= head('Servicios') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-8">
            <div class="page-header-title">
                <i class="fa-solid fa-scissors bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Servicios</h3>
            </div>
        </div>
        <div class="col-4 text-right">
            <i class="ik ik-plus fa-3x mr-1 cursor-pointer" onclick="showModalRegistro();" data-toggle="tooltip" title="Crear Servicio"></i>
            <i class="ik ik-refresh-ccw fa-3x cursor-pointer" onclick="buscar_registros();" data-toggle="tooltip" title="Actualizar"></i>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12">
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <table id="dtServicios" class="table w-100 ml-0 table-hover"></table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalRegistro" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalRegistro">Crear Servicio</h5>
            </div>
            <div class="modal-body">
                <form id="frmRegistro" onsubmit="return false;">
                    <input type="hidden" name="id_servicios" id="id_servicios">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="nombre">Nombre *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="nombre" id="nombre" title="Nombre del servicio" placeholder="Ej: Corte dama" minlength="2" maxlength="120">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="selectCategoria">Categoria *</label>
                                <select class="form-control requerido w-100" name="selectCategoria" id="selectCategoria" title="Categoria"></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="precio">Precio *</label>
                                <input type="number" class="form-control requerido" name="precio" id="precio" title="Precio (sin decimales)" placeholder="0" min="0" step="100">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="duracion_minutos">Duracion (minutos) *</label>
                                <input type="number" class="form-control requerido" name="duracion_minutos" id="duracion_minutos" title="Duracion entre 5 y 600 minutos" placeholder="30" min="5" max="600" step="5">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-12 form-group">
                            <a class="tooltips">
                                <label for="descripcion">Descripcion</label>
                                <textarea class="form-control" name="descripcion" id="descripcion" rows="2" maxlength="500" title="Descripcion"></textarea>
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

<?= endBody(); ?>
<script src="scripts/Servicios.js?v=<?= VERSION_ASSETS ?>"></script>
