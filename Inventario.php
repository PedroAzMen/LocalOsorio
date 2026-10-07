<?php
include_once('php/includes/template.php');
?>
<?= verificar('Inventario') ?>
<?= head('Inventario') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-8">
            <div class="page-header-title">
                <i class="fa-solid fa-boxes-stacked bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Inventario de Productos</h3>
            </div>
        </div>
        <div class="col-4 text-right">
            <i class="ik ik-plus fa-3x mr-1 cursor-pointer" onclick="showModalProducto();" data-toggle="tooltip" title="Crear Producto"></i>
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
                        <label for="fecha_inicial">Movimientos desde</label>
                        <input type="date" class="form-control" id="fecha_inicial" value="<?= date('Y-m-01') ?>">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="fecha_final">Hasta</label>
                        <input type="date" class="form-control" id="fecha_final" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-2 form-group">
                        <button type="button" class="btn btn-theme-lion btn-block" onclick="buscar_registros();"><i class="ik ik-search"></i> Buscar</button>
                    </div>
                    <div class="col-md-4 form-group text-md-right">
                        <div class="btn-group btn-group-toggle" data-toggle="buttons">
                            <label class="btn btn-outline-secondary active"><input type="radio" name="filtroStock" value="activos" checked> Activos</label>
                            <label class="btn btn-outline-secondary"><input type="radio" name="filtroStock" value="bajo"> Por agotarse</label>
                            <label class="btn btn-outline-secondary"><input type="radio" name="filtroStock" value="inactivos"> Inactivos</label>
                        </div>
                    </div>
                </div>
                <div class="row" id="resumenInventario"></div>
            </div>
        </div>
        <div class="card card-state card-state-primary">
            <div class="card-body">
                <p class="text-muted small mb-2">Las columnas <b>Entradas</b> y <b>Vendidos</b> corresponden al rango de fechas; <b>Stock</b> es lo que queda hoy.</p>
                <table id="dtInventario" class="table w-100 ml-0 table-hover"></table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalProducto" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalProducto">Crear Producto</h5>
            </div>
            <div class="modal-body">
                <form id="frmProducto" onsubmit="return false;">
                    <input type="hidden" name="id_productos" id="id_productos">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <a class="tooltips">
                                <label for="nombre">Nombre *</label>
                                <input type="text" class="form-control requerido maxlength-input" name="nombre" id="nombre" title="Nombre del producto" placeholder="Ej: Shampoo hidratante 500ml" minlength="2" maxlength="120">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-4 form-group">
                            <a class="tooltips">
                                <label for="codigo">Codigo / Cod. barras</label>
                                <input type="text" class="form-control maxlength-input" name="codigo" id="codigo" title="Codigo (letras, numeros y guion)" maxlength="40" pattern="^[a-zA-Z0-9\-]+$" data-pattern="Solo letras, numeros y guion" data-pattern-replace="[^a-zA-Z0-9\-]" oninput="limitecaracteres(this);">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="selectCategoria">Categoria *</label>
                                <select class="form-control requerido w-100" name="selectCategoria" id="selectCategoria" title="Seleccione la categoria"></select>
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-6 form-group">
                            <a class="tooltips">
                                <label for="marca">Marca</label>
                                <input type="text" class="form-control maxlength-input" name="marca" id="marca" title="Marca" maxlength="80">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-3 form-group">
                            <a class="tooltips">
                                <label for="costo">Costo unitario *</label>
                                <input type="number" class="form-control requerido" name="costo" id="costo" title="Costo de compra (sin decimales)" min="0" step="100" value="0">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-3 form-group">
                            <a class="tooltips">
                                <label for="precio_venta">Precio de venta *</label>
                                <input type="number" class="form-control requerido" name="precio_venta" id="precio_venta" title="Precio de venta (sin decimales)" min="0" step="100">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-3 form-group">
                            <a class="tooltips">
                                <label for="stock_minimo">Stock minimo *</label>
                                <input type="number" class="form-control requerido" name="stock_minimo" id="stock_minimo" title="Cantidad para alertar que se esta agotando" min="0" value="2">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-3 form-group" id="grupoStockInicial">
                            <a class="tooltips">
                                <label for="stock_inicial">Stock inicial *</label>
                                <input type="number" class="form-control requerido" name="stock_inicial" id="stock_inicial" title="Unidades disponibles hoy" min="0" value="0">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-md-12 form-group">
                            <label for="descripcion">Descripcion</label>
                            <textarea class="form-control" name="descripcion" id="descripcion" rows="2" maxlength="500"></textarea>
                        </div>
                        <div class="col-12"><small class="text-muted" id="margenProducto"></small></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-success" onclick="GuardarProducto('frmProducto');">Guardar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalMovimiento" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalMovimiento">Movimiento de inventario</h5>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2" id="infoStockMovimiento"></div>
                <form id="frmMovimiento" onsubmit="return false;">
                    <input type="hidden" name="id_productos" id="id_productos_movimiento">
                    <div class="form-group">
                        <a class="tooltips">
                            <label for="selectTipoMovimiento">Tipo de movimiento *</label>
                            <select class="form-control requerido w-100" name="selectTipoMovimiento" id="selectTipoMovimiento" title="Seleccione el tipo"></select>
                            <span class="spanValidacion"></span>
                        </a>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <a class="tooltips">
                                <label for="cantidad">Cantidad *</label>
                                <input type="number" class="form-control requerido" name="cantidad" id="cantidad" title="Cantidad mayor a 0" min="1">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                        <div class="col-6 form-group" id="grupoCostoMovimiento">
                            <a class="tooltips">
                                <label for="costo_unitario">Costo unitario *</label>
                                <input type="number" class="form-control requerido" name="costo_unitario" id="costo_unitario" title="Costo de compra por unidad" min="0" step="100">
                                <span class="spanValidacion"></span>
                            </a>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="observacionesMovimiento" id="labelObservacionesMovimiento">Observaciones</label>
                        <textarea class="form-control" name="observaciones" id="observacionesMovimiento" rows="2" maxlength="500" placeholder="Ej: Factura proveedor 123 / Producto dañado / Usado en servicio"></textarea>
                    </div>
                    <div class="text-muted small" id="resultadoMovimiento"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-success" onclick="GuardarMovimiento('frmMovimiento');">Registrar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="ModalKardex" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloKardex">Kardex</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small" id="subtituloKardex"></p>
                <div class="table-responsive"><table class="table table-sm table-hover" id="tablaKardex"></table></div>
            </div>
        </div>
    </div>
</div>

<?= endBody(); ?>
<script src="scripts/Inventario.js?v=<?= VERSION_ASSETS ?>"></script>
