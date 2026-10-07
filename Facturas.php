<?php
include_once('php/includes/template.php');
?>
<?= verificar('Facturas') ?>
<?= head('Facturas') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-8">
            <div class="page-header-title">
                <i class="fa-solid fa-file-invoice-dollar bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Facturas</h3>
            </div>
        </div>
        <div class="col-4 text-right">
            <i class="ik ik-plus fa-3x mr-1 cursor-pointer" onclick="showModalFactura();" data-toggle="tooltip" title="Nueva Factura"></i>
            <i class="ik ik-refresh-ccw fa-3x cursor-pointer" onclick="buscar_registros();" data-toggle="tooltip" title="Actualizar"></i>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12">
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-3 form-group">
                        <label for="fecha_inicial">Desde</label>
                        <input type="date" class="form-control" id="fecha_inicial" value="<?= date('Y-m-01') ?>">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="fecha_final">Hasta</label>
                        <input type="date" class="form-control" id="fecha_final" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-2 form-group">
                        <button type="button" class="btn btn-theme-lion btn-block" onclick="buscar_registros();"><i class="ik ik-search"></i> Buscar</button>
                    </div>
                </div>
                <div class="row" id="resumenVentas"></div>
            </div>
        </div>
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <table id="dtFacturas" class="table w-100 ml-0 table-hover"></table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalFactura" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalFactura">Nueva Factura</h5>
            </div>
            <div class="modal-body">
                <form id="frmFactura" onsubmit="return false;">
                    <input type="hidden" name="id_citas" id="id_citas">
                    <div class="row">
                        <div class="col-md-7 form-group">
                            <a class="tooltips">
                                <label for="selectCliente">Cliente *</label>
                                <select class="form-control requerido w-100" name="selectCliente" id="selectCliente" title="Seleccione el cliente"></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-5 form-group">
                            <a class="tooltips">
                                <label for="selectMetodoPago">Metodo de pago *</label>
                                <select class="form-control requerido w-100" name="selectMetodoPago" id="selectMetodoPago" title="Seleccione el metodo de pago"></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                    </div>
                    <div class="alert alert-info py-2 d-none" id="infoCita"></div>
                    <div class="table-responsive">
                        <table class="table table-sm tabla-detalle-factura">
                            <thead>
                                <tr>
                                    <th style="width:38%">Servicio / Producto</th>
                                    <th style="width:22%">Profesional</th>
                                    <th style="width:10%">Cant.</th>
                                    <th style="width:14%">Valor unitario</th>
                                    <th style="width:13%" class="text-right">Total</th>
                                    <th style="width:3%"></th>
                                </tr>
                            </thead>
                            <tbody id="detalleFactura"></tbody>
                        </table>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" onclick="agregarLinea();"><i class="ik ik-plus"></i> Agregar servicio o producto</button>
                    <div class="row">
                        <div class="col-md-7 form-group">
                            <label for="observaciones">Observaciones</label>
                            <textarea class="form-control" name="observaciones" id="observaciones" rows="3" maxlength="500"></textarea>
                        </div>
                        <div class="col-md-5 totales-factura">
                            <div class="d-flex justify-content-between mb-2"><span>Subtotal</span><b id="txtSubtotal">$ 0</b></div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label for="descuento" class="mb-0">Descuento</label>
                                <input type="number" class="form-control text-right w-50" name="descuento" id="descuento" min="0" step="100" value="0">
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2"><span class="total">TOTAL</span><span class="total" id="txtTotal">$ 0</span></div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-success" onclick="GuardarFactura('frmFactura');"><i class="ik ik-save"></i> Generar factura</button>
            </div>
        </div>
    </div>
</div>

<?= endBody(); ?>
<script src="scripts/Facturas.js?v=<?= VERSION_ASSETS ?>"></script>
