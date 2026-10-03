<?php
include_once('php/includes/template.php');
?>
<?= verificar('Agenda') ?>
<?= head('Agenda') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-md-5">
            <div class="page-header-title">
                <i class="fa-solid fa-calendar-days bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Agenda</h3>
            </div>
        </div>
        <div class="col-md-5 mt-2 mt-md-0">
            <select class="form-control" id="filtroProfesional"></select>
        </div>
        <div class="col-md-2 text-right">
            <i class="ik ik-plus fa-3x mr-1 cursor-pointer" onclick="showModalCita();" data-toggle="tooltip" title="Nueva Cita"></i>
            <i class="ik ik-refresh-ccw fa-3x cursor-pointer" onclick="calendario.refetchEvents();" data-toggle="tooltip" title="Actualizar"></i>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12">
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <div class="mb-3 small" id="leyendaEstados"></div>
                <div id="calendario"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalCita" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalCita">Nueva Cita</h5>
                <span class="badge text-white d-none" id="badgeEstadoCita"></span>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning py-2 d-none" id="alertaObservacionesCliente"></div>
                <form id="frmCita" onsubmit="return false;">
                    <input type="hidden" name="id_citas" id="id_citas">
                    <div class="row">
                        <div class="col-md-10 form-group">
                            <a class="tooltips">
                                <label for="selectCliente">Cliente *</label>
                                <select class="form-control requerido w-100" name="selectCliente" id="selectCliente" title="Seleccione el cliente"></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-2 form-group d-flex align-items-end">
                            <button type="button" class="btn btn-outline-secondary btn-block" onclick="crearClienteRapido();" title="Registrar cliente nuevo"><i class="ik ik-user-plus"></i> Nuevo</button>
                        </div>
                        <div class="col-md-12 form-group">
                            <a class="tooltips">
                                <label for="selectServicios">Servicios *</label>
                                <select class="form-control requerido w-100" name="selectServicios[]" id="selectServicios" title="Seleccione al menos un servicio" multiple></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="selectProfesional">Profesional *</label>
                                <select class="form-control requerido w-100" name="selectProfesional" id="selectProfesional" title="Seleccione el profesional"></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="fecha">Fecha *</label>
                                <input type="date" class="form-control requerido" name="fecha" id="fecha" title="Fecha">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-4 form-group">
                            <a class="tooltips">
                                <label for="hora_inicio">Hora inicio *</label>
                                <input type="time" class="form-control requerido" name="hora_inicio" id="hora_inicio" title="Hora de inicio" step="300">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-4 form-group">
                            <a class="tooltips">
                                <label for="hora_fin">Hora fin *</label>
                                <input type="time" class="form-control requerido" name="hora_fin" id="hora_fin" title="Hora de fin" step="300">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Valor estimado</label>
                            <div class="form-control-plaintext font-weight-bold" id="valorEstimado">$ 0</div>
                        </div>
                        <div class="col-md-12 form-group">
                            <label for="observaciones">Observaciones</label>
                            <textarea class="form-control" name="observaciones" id="observaciones" rows="2" maxlength="500"></textarea>
                        </div>
                    </div>
                </form>
                <div class="border-top pt-3 d-none" id="accionesCita">
                    <span class="font-weight-bold mr-2">Estado:</span>
                    <button type="button" class="btn btn-sm btn-outline-primary mb-1" onclick="cambiarEstadoCita(2);"><i class="ik ik-check"></i> Confirmada</button>
                    <button type="button" class="btn btn-sm btn-outline-success mb-1" onclick="cambiarEstadoCita(3);"><i class="ik ik-check-circle"></i> Atendida</button>
                    <button type="button" class="btn btn-sm btn-outline-danger mb-1" onclick="cambiarEstadoCita(5);"><i class="ik ik-user-x"></i> No asistio</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-1" onclick="cambiarEstadoCita(4);"><i class="ik ik-x"></i> Cancelar cita</button>
                    <button type="button" class="btn btn-sm btn-outline-info mb-1 d-none" id="btnReactivar" onclick="cambiarEstadoCita(1);"><i class="ik ik-rotate-ccw"></i> Reactivar</button>
                    <a href="#" target="_blank" class="btn btn-sm btn-success mb-1" id="btnWhatsapp"><i class="fa-brands fa-whatsapp"></i> Recordatorio</a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <a href="#" class="btn btn-warning d-none" id="btnFacturar"><i class="fa-solid fa-file-invoice-dollar"></i> Facturar</a>
                <button type="button" class="btn btn-success" id="btnGuardarCita" onclick="GuardarCita('frmCita');">Guardar</button>
            </div>
        </div>
    </div>
</div>

<style>
    .cita-inactiva .fc-title { text-decoration: line-through; }
</style>
<?= endBody(); ?>
<script src="scripts/Agenda.js?v=<?= VERSION_ASSETS ?>"></script>
