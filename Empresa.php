<?php
include_once('php/includes/template.php');
?>
<?= verificar('Empresa') ?>
<?= head('Datos del Local') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-12">
            <div class="page-header-title">
                <i class="fa-solid fa-store bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Datos del Local</h3>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-lg-8">
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <p class="text-muted">Esta informacion aparece en el encabezado y pie de las facturas.</p>
                <form id="frmEmpresa" onsubmit="return false;">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <a class="tooltips">
                                <label for="nombre">Nombre del local *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="nombre" id="nombre" title="Nombre del local" minlength="2" maxlength="120">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-4 form-group">
                            <a class="tooltips">
                                <label for="nit">NIT / Documento</label>
                                <input type="text" class="form-control maxlength-input" name="nit" id="nit" title="NIT" maxlength="30">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-8 form-group">
                            <a class="tooltips">
                                <label for="direccion">Direccion</label>
                                <input type="text" class="form-control maxlength-input" name="direccion" id="direccion" title="Direccion" maxlength="150">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-4 form-group">
                            <a class="tooltips">
                                <label for="telefono">Telefono</label>
                                <input type="text" class="form-control maxlength-input" name="telefono" id="telefono" title="Telefono" maxlength="50">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-8 form-group">
                            <a class="tooltips">
                                <label for="correo">Correo</label>
                                <input type="email" class="form-control maxlength-input" name="correo" id="correo" title="Correo" maxlength="100">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-4 form-group">
                            <a class="tooltips">
                                <label for="prefijo_factura">Prefijo factura *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="prefijo_factura" id="prefijo_factura" title="Prefijo (letras y numeros, max 10)" minlength="1" maxlength="10" pattern="^[a-zA-Z0-9]+$" data-pattern="Solo letras y numeros" data-pattern-replace="[^a-zA-Z0-9]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-12 form-group">
                            <a class="tooltips">
                                <label for="mensaje_pie">Mensaje al pie de la factura</label>
                                <textarea class="form-control" name="mensaje_pie" id="mensaje_pie" rows="2" maxlength="500" title="Mensaje"></textarea>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted">Ultima factura emitida: <b id="consecutivoActual">-</b></small>
                        <button type="button" class="btn btn-success" onclick="Guardar('frmEmpresa');">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= endBody(); ?>
<script>
    var CONTROLADOR = "controller_empresa";
    $(document).ready(cargarDatos);

    function cargarDatos() {
        peticionAjax(CONTROLADOR, "datosEmpresa", {}).done(function(result) {
            var e = result.datos;
            ["nombre", "nit", "direccion", "telefono", "correo", "prefijo_factura", "mensaje_pie"].forEach(function(campo) {
                $("#" + campo).val(e[campo]);
            });
            $("#consecutivoActual").text(e.consecutivo_factura > 0 ? e.prefijo_factura + "-" + String(e.consecutivo_factura).padStart(6, "0") : "ninguna");
        });
    }

    function Guardar(form) {
        if (!validarcampos("#" + form)) return;
        peticionAjax(CONTROLADOR, "guardarEmpresa", new FormData(document.getElementById(form))).done(function(result) {
            if (result.status == "1") {
                alertaExito("Guardado", result.mensaje);
                cargarDatos();
            } else {
                alertaError(result.mensaje);
            }
        });
    }
</script>
