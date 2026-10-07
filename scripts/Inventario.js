var CONTROLADOR = "controller_inventario";
var TIPO_ENTRADA_COMPRA = "2";

$(document).ready(function () {
  cargar_select("ModalProducto", false, "selectCategoria", "cargarCategoriasProductos", "Seleccione la categoria");
  cargar_select("ModalMovimiento", false, "selectTipoMovimiento", "cargarTiposMovimientoManual", "Seleccione el tipo de movimiento");
  buscar_registros();

  $("input[name=filtroStock]").on("change", function () {
    $("#dtInventario").DataTable().draw();
  });
  $("#selectTipoMovimiento").on("change", configurarFormularioMovimiento);
  $("#cantidad").on("input", previsualizarMovimiento);
  $("#costo, #precio_venta").on("input", mostrarMargen);
});

// Filtro de la tabla: activos, por agotarse o inactivos
$.fn.dataTable.ext.search.push(function (settings, datos, indice, fila) {
  if (settings.nTable.id !== "dtInventario") return true;
  switch ($("input[name=filtroStock]:checked").val()) {
    case "bajo":
      return fila.id_estados == 1 && fila.stock <= fila.stock_minimo;
    case "inactivos":
      return fila.id_estados != 1;
    default:
      return fila.id_estados == 1;
  }
});

function renderMoneda(valor, type) {
  return type === "display" ? formatoMoneda(valor) : parseFloat(valor);
}

iniciarTabla("#dtInventario", [
  { title: "CODIGO", data: "codigo", className: "text-nowrap", render: escaparHtml },
  {
    title: "PRODUCTO",
    data: "nombre",
    responsivePriority: 1,
    render: function (nombre, type, fila) {
      if (type !== "display") return nombre;
      return escaparHtml(nombre) + (fila.marca ? '<br><small class="text-muted">' + escaparHtml(fila.marca) + "</small>" : "");
    },
  },
  { title: "CATEGORIA", data: "categoria", render: escaparHtml },
  { title: "PRECIO<br>VENTA", data: "precio_venta", className: "text-right text-nowrap", render: renderMoneda },
  { title: "COSTO", data: "costo", className: "text-right text-nowrap", render: renderMoneda },
  { title: "ENTRADAS", data: "entradas", className: "text-center" },
  {
    title: "VENDIDOS",
    data: "vendidos",
    className: "text-center font-weight-bold",
    responsivePriority: 1,
  },
  {
    title: "STOCK",
    data: "stock",
    className: "text-center",
    responsivePriority: 1,
    render: function (stock, type, fila) {
      if (type !== "display") return stock;
      var clase = stock == 0 ? "badge-danger" : stock <= fila.stock_minimo ? "badge-warning" : "badge-success";
      return '<span class="badge ' + clase + '" style="font-size:.9rem" title="Minimo: ' + fila.stock_minimo + '">' + stock + "</span>";
    },
  },
  {
    title: "ACCIONES",
    data: "id_productos",
    className: "text-center text-nowrap",
    orderable: false,
    responsivePriority: 2,
    render: function (id, type, fila) {
      return (
        '<i class="ik ik-edit-2 fa-lg cursor-pointer ml-1" title="Editar" onclick="ShowEditarProducto(' + id + ');"></i>' +
        (fila.id_estados == 1 ? '<i class="ik ik-plus-square fa-lg cursor-pointer ml-2 text-success" title="Entrada / Ajuste" onclick="ShowMovimiento(' + id + ');"></i>' : "") +
        '<i class="ik ik-list fa-lg cursor-pointer ml-2" title="Kardex (movimientos)" onclick="VerKardex(' + id + ');"></i>' +
        '<i class="ik ik-repeat fa-lg cursor-pointer ml-2" title="Activar/Desactivar" onclick="ConfirmarCambiarEstado(' + id + ');"></i>'
      );
    },
  },
]);

function buscar_registros() {
  peticionAjax(CONTROLADOR, "buscarProductos", {
    fecha_inicial: $("#fecha_inicial").val(),
    fecha_final: $("#fecha_final").val(),
  }).done(function (result) {
    if (result.status == "0") return alertaError(result.mensaje);
    recargarTabla("#dtInventario", result.datos);
    pintarResumen(result.resumen);
    if (result.status == "2") toastAviso("Aun no hay productos registrados");
  });
}

function pintarResumen(r) {
  var tarjetas = [
    ["Productos activos", r.productos],
    ["Unidades en stock", r.unidades],
    ["Valor del inventario (costo)", formatoMoneda(r.valor_costo)],
    ["Por agotarse", r.bajo_minimo],
    ["Unidades vendidas", r.unidades_vendidas],
    ["Total vendido en productos", formatoMoneda(r.total_vendido)],
  ];
  var html = "";
  tarjetas.forEach(function (t) {
    html +=
      '<div class="col-6 col-md-4 col-xl-2 mb-2"><div class="card card-indicador mb-0"><div class="card-body py-2"><div class="etiqueta">' + t[0] +
      '</div><div class="valor" style="font-size:1.1rem">' + t[1] + "</div></div></div></div>";
  });
  $("#resumenInventario").html(html);
}

function showModalProducto() {
  limpiarcampos("#frmProducto");
  limpiarValidaciones("#frmProducto");
  $("#id_productos, #descripcion").val("");
  $("#costo, #stock_inicial").val(0);
  $("#stock_minimo").val(2);
  $("#grupoStockInicial").show();
  $("#margenProducto").text("");
  $("#tituloModalProducto").text("Crear Producto");
  $("#ModalProducto").modal("show");
}

function ShowEditarProducto(id) {
  peticionAjax(CONTROLADOR, "datosProducto", { id: id }).done(function (result) {
    if (result.status != "1") return alertaError();
    showModalProducto();
    var p = result.datos;
    $("#tituloModalProducto").text("Editar Producto (stock actual: " + p.stock + ")");
    // El stock solo cambia con movimientos, no desde la edicion
    $("#grupoStockInicial").hide();
    $("#id_productos").val(p.id_productos);
    $("#nombre").val(p.nombre);
    $("#codigo").val(p.codigo);
    $("#selectCategoria").val(p.id_categorias_productos).trigger("change");
    $("#marca").val(p.marca);
    $("#costo").val(Math.round(p.costo));
    $("#precio_venta").val(Math.round(p.precio_venta));
    $("#stock_minimo").val(p.stock_minimo);
    $("#descripcion").val(p.descripcion);
    mostrarMargen();
  });
}

function mostrarMargen() {
  var costo = parseFloat($("#costo").val()) || 0;
  var precio = parseFloat($("#precio_venta").val()) || 0;
  if (precio <= 0) return $("#margenProducto").text("");
  var margen = precio - costo;
  $("#margenProducto").text("Ganancia por unidad: " + formatoMoneda(margen) + " (" + Math.round((margen / precio) * 100) + "% del precio)");
}

function GuardarProducto(form) {
  if (!validarcampos("#" + form)) return;
  peticionAjax(CONTROLADOR, "guardarProducto", new FormData(document.getElementById(form))).done(function (result) {
    switch (result.status) {
      case "1":
        alertaExito("Guardado", result.mensaje);
        $("#ModalProducto").modal("hide");
        buscar_registros();
        break;
      case "2":
        toastAviso(result.mensaje, "error");
        break;
      default:
        alertaError(result.mensaje);
    }
  });
}

function ConfirmarCambiarEstado(id) {
  confirmar("¿Desea cambiar el estado?", "Un producto inactivo no se puede vender ni mover").then(function () {
    peticionAjax(CONTROLADOR, "cambiarEstado", { id: id }).done(function (result) {
      if (result.status == "1") {
        toastAviso("Estado cambiado con exito", "success");
        buscar_registros();
      } else {
        alertaError();
      }
    });
  });
}

function filaProducto(id) {
  return $("#dtInventario")
    .DataTable()
    .rows()
    .data()
    .toArray()
    .find(function (f) {
      return f.id_productos == id;
    });
}

function ShowMovimiento(id) {
  var p = filaProducto(id);
  limpiarValidaciones("#frmMovimiento");
  $("#id_productos_movimiento").val(id);
  $("#cantidad, #observacionesMovimiento").val("");
  $("#costo_unitario").val(Math.round(p.costo));
  $("#selectTipoMovimiento").val(TIPO_ENTRADA_COMPRA).trigger("change");
  $("#tituloModalMovimiento").text(p.nombre);
  $("#infoStockMovimiento").html("Stock actual: <b>" + p.stock + "</b> unidades").data("stock", p.stock);
  $("#ModalMovimiento").modal("show");
}

// El costo solo aplica a compras; los demas movimientos exigen motivo
function configurarFormularioMovimiento() {
  var esCompra = $("#selectTipoMovimiento").val() == TIPO_ENTRADA_COMPRA;
  $("#grupoCostoMovimiento").toggle(esCompra);
  $("#labelObservacionesMovimiento").text(esCompra ? "Observaciones (proveedor, factura de compra...)" : "Motivo * (minimo 5 caracteres)");
  previsualizarMovimiento();
}

function esSalida() {
  var tipo = $("#selectTipoMovimiento").val();
  return tipo == "6" || tipo == "7";
}

function previsualizarMovimiento() {
  var stock = parseInt($("#infoStockMovimiento").data("stock")) || 0;
  var cantidad = parseInt($("#cantidad").val()) || 0;
  if (!cantidad) return $("#resultadoMovimiento").text("");
  var nuevo = esSalida() ? stock - cantidad : stock + cantidad;
  $("#resultadoMovimiento").html("Stock despues del movimiento: <b" + (nuevo < 0 ? ' class="text-danger"' : "") + ">" + nuevo + "</b>");
}

function GuardarMovimiento(form) {
  if (!validarcampos("#" + form)) return;
  var stock = parseInt($("#infoStockMovimiento").data("stock")) || 0;
  if (esSalida() && parseInt($("#cantidad").val()) > stock) {
    return marcarCampo("#cantidad", "No puede sacar mas de " + stock + " unidades");
  }
  if (!($("#selectTipoMovimiento").val() == TIPO_ENTRADA_COMPRA) && $("#observacionesMovimiento").val().trim().length < 5) {
    return toastAviso("Indique el motivo del movimiento (minimo 5 caracteres)", "error");
  }
  peticionAjax(CONTROLADOR, "registrarMovimiento", new FormData(document.getElementById(form))).done(function (result) {
    if (result.status == "1") {
      alertaExito("Inventario", result.mensaje);
      $("#ModalMovimiento").modal("hide");
      buscar_registros();
    } else {
      alertaError(result.mensaje);
    }
  });
}

function VerKardex(id) {
  var fechaInicial = $("#fecha_inicial").val();
  var fechaFinal = $("#fecha_final").val();
  peticionAjax(CONTROLADOR, "kardex", { id: id, fecha_inicial: fechaInicial, fecha_final: fechaFinal }).done(function (result) {
    if (result.status != "1") return alertaError();
    $("#tituloKardex").text("Kardex - " + result.producto.nombre);
    $("#subtituloKardex").text(
      "Movimientos del " + moment(fechaInicial).format("DD/MM/YYYY") + " al " + moment(fechaFinal).format("DD/MM/YYYY") + ". Stock actual: " + result.producto.stock + " unidades."
    );
    var html =
      "<thead><tr><th>Fecha</th><th>Movimiento</th><th class='text-center'>Cantidad</th><th class='text-center'>Stock anterior</th><th class='text-center'>Stock nuevo</th><th class='text-right'>Costo unit.</th><th>Factura</th><th>Observaciones</th><th>Usuario</th></tr></thead><tbody>";
    result.datos.forEach(function (m) {
      var signo = m.signo > 0 ? '<span class="text-success">+' : '<span class="text-danger">-';
      html +=
        "<tr><td class='text-nowrap'>" + moment(m.fecha_creacion).format("DD/MM/YYYY h:mm a") + "</td><td>" + escaparHtml(m.tipo) + "</td><td class='text-center font-weight-bold'>" + signo + m.cantidad +
        "</span></td><td class='text-center'>" + m.stock_anterior + "</td><td class='text-center'>" + m.stock_nuevo + "</td><td class='text-right'>" +
        (m.costo_unitario !== null ? formatoMoneda(m.costo_unitario) : "") + "</td><td>" + escaparHtml(m.factura) + "</td><td>" + escaparHtml(m.observaciones) + "</td><td>" + escaparHtml(m.usuario) + "</td></tr>";
    });
    if (result.datos.length == 0) html += '<tr><td colspan="9" class="text-center text-muted">Sin movimientos en el rango de fechas</td></tr>';
    $("#tablaKardex").html(html + "</tbody>");
    $("#ModalKardex").modal("show");
  });
}
