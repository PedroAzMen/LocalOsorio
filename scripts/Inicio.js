$(document).ready(function () {
  $("#fechaHoy").text(moment().format("dddd D [de] MMMM [de] YYYY"));
  cargarIndicadores();
});

function cargarIndicadores() {
  peticionAjax("controller_inicio", "indicadores", {}).done(function (r) {
    if (r.status != "1") return alertaError();
    $("#indCitas").text(r.citasHoy.total);
    $("#indCitasDetalle").text((r.citasHoy.pendientes || 0) + " pendientes, " + (r.citasHoy.atendidas || 0) + " atendidas");
    $("#indVentasHoy").text(formatoMoneda(r.ventasHoy.total));
    $("#indVentasHoyDetalle").text(r.ventasHoy.cantidad + " facturas");
    $("#indVentasMes").text(formatoMoneda(r.ventasMes.total));
    $("#indVentasMesDetalle").text(r.ventasMes.cantidad + " facturas");
    $("#indClientes").text(r.clientes.total);
    $("#indClientesDetalle").text((r.clientes.nuevos_mes || 0) + " nuevos este mes");

    var html = "<thead><tr><th>Hora</th><th>Cliente</th><th>Servicios</th><th>Profesional</th><th>Estado</th></tr></thead><tbody>";
    r.agendaHoy.forEach(function (c) {
      html +=
        "<tr><td class='text-nowrap'>" + moment(c.fecha_inicio).format("h:mm a") + " - " + moment(c.fecha_fin).format("h:mm a") + "</td><td>" + escaparHtml(c.cliente) +
        "<br><small class='text-muted'>" + escaparHtml(c.telefono) + "</small></td><td>" + escaparHtml(c.servicios) + '</td><td><span class="leyenda-estado" style="background:' +
        c.color + '"></span>' + escaparHtml(c.profesional) + '</td><td><span class="badge text-white" style="background:' + c.color_estado + '">' + c.estado + "</span></td></tr>";
    });
    if (r.agendaHoy.length == 0) html += '<tr><td colspan="5" class="text-center text-muted py-4">No hay citas para hoy</td></tr>';
    $("#tablaAgendaHoy").html(html + "</tbody>");

    var cumple = "";
    r.cumpleanios.forEach(function (c) {
      var cuando = c.dias == 0 ? '<span class="badge badge-pill" style="background:#e85d9a;color:#fff">HOY</span>' : "en " + c.dias + " dia" + (c.dias == 1 ? "" : "s");
      cumple += '<li class="list-group-item d-flex justify-content-between"><span>' + escaparHtml(c.cliente) + "<br><small class='text-muted'>" + moment(c.fecha_nacimiento).format("D [de] MMMM") + "</small></span><span>" + cuando + "</span></li>";
    });
    $("#listaCumpleanios").html(cumple || '<li class="list-group-item text-muted">Sin cumpleaños proximos</li>');

    var top = "";
    r.topServicios.forEach(function (s) {
      top += '<li class="list-group-item d-flex justify-content-between"><span>' + escaparHtml(s.servicio) + ' <small class="text-muted">x' + s.cantidad + "</small></span><b>" + formatoMoneda(s.total) + "</b></li>";
    });
    $("#listaTopServicios").html(top || '<li class="list-group-item text-muted">Sin ventas este mes</li>');

    var stock = "";
    r.stockBajo.forEach(function (p) {
      var color = p.stock == 0 ? "badge-danger" : "badge-warning";
      stock += '<li class="list-group-item d-flex justify-content-between"><span>' + escaparHtml(p.nombre) + ' <small class="text-muted">(min. ' + p.stock_minimo + ')</small></span><span class="badge ' + color + '">' + (p.stock == 0 ? "AGOTADO" : p.stock + " und") + "</span></li>";
    });
    $("#listaStockBajo").html(stock || '<li class="list-group-item text-muted">Todos los productos tienen stock suficiente</li>');
  });
}
