<?php
include_once('php/includes/template.php');
?>
<?= verificar('Inicio') ?>
<?= head('Inicio') ?>
<?= startBody() ?>
<div class="page-header">
    <div class="row align-items-center">
        <div class="col-8">
            <div class="page-header-title">
                <i class="fa-solid fa-house bg-blue mr-2 float-sm-left float-none"></i>
                <h3 style="line-height:1.5;">Hola, <?= htmlspecialchars(explode(' ', Sesion::GetParametro('usuario'))[0]) ?></h3>
            </div>
        </div>
        <div class="col-4 text-right">
            <span class="text-muted" id="fechaHoy"></span>
            <i class="ik ik-refresh-ccw fa-2x cursor-pointer ml-2" onclick="cargarIndicadores();" title="Actualizar"></i>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-6 col-xl-3">
        <div class="card card-indicador"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="etiqueta">Citas hoy</div><div class="valor" id="indCitas">-</div><small class="text-muted" id="indCitasDetalle"></small></div>
            <i class="fa-solid fa-calendar-check"></i>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-indicador"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="etiqueta">Ventas hoy</div><div class="valor" id="indVentasHoy">-</div><small class="text-muted" id="indVentasHoyDetalle"></small></div>
            <i class="fa-solid fa-cash-register"></i>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-indicador"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="etiqueta">Ventas del mes</div><div class="valor" id="indVentasMes">-</div><small class="text-muted" id="indVentasMesDetalle"></small></div>
            <i class="fa-solid fa-sack-dollar"></i>
        </div></div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card card-indicador"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="etiqueta">Clientes activos</div><div class="valor" id="indClientes">-</div><small class="text-muted" id="indClientesDetalle"></small></div>
            <i class="fa-solid fa-users"></i>
        </div></div>
    </div>
</div>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between"><h3>Agenda de hoy</h3><a href="Agenda.php" class="btn btn-sm btn-theme-lion">Ir a la agenda</a></div>
            <div class="card-body p-0">
                <div class="table-responsive"><table class="table table-hover mb-0" id="tablaAgendaHoy"></table></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3><i class="fa-solid fa-cake-candles mr-1"></i> Cumpleaños (7 dias)</h3></div>
            <div class="card-body p-0"><ul class="list-group list-group-flush" id="listaCumpleanios"></ul></div>
        </div>
        <div class="card">
            <div class="card-header"><h3>Mas vendidos del mes</h3></div>
            <div class="card-body p-0"><ul class="list-group list-group-flush" id="listaTopServicios"></ul></div>
        </div>
        <div class="card">
            <div class="card-header"><h3><i class="fa-solid fa-triangle-exclamation mr-1 text-warning"></i> Productos por agotarse</h3></div>
            <div class="card-body p-0"><ul class="list-group list-group-flush" id="listaStockBajo"></ul></div>
        </div>
    </div>
</div>
<?= endBody(); ?>
<script src="scripts/Inicio.js?v=<?= VERSION_ASSETS ?>"></script>
