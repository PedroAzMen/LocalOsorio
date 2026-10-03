var CONTROLADOR = "controller_facturas";
var opcionesServicios = "";
var opcionesProfesionales = "";

$(document).ready(function () {
  cargar_select("ModalFactura", false, "selectMetodoPago", "cargarMetodosPago", "Seleccione el metodo de pago");
  iniciarSelectClientes("selectCliente", "ModalFactura");
  buscar_registros();

  // Opciones de servicios y profesionales para las lineas del detalle
  $.when(
    $.post(urlBase + "php/controller/controller_cargar_select.php", { select: "cargarServicios" }, null, "json"),
    $.post(urlBase + "php/controller/controller_cargar_select.php", { select: "cargarProfesionales" }, null, "json")
  ).done(function (servicios, profesionales) {
    opcionesServicios = servicios[0].html || "";
    opcionesProfesionales = profesionales[0].html || "";
    if (!opcionesServicios) toastAviso("Registre servicios en Parametros > Servicios para poder facturar", "warning");

    var idCita = $_GET("cita");
    var idFactura = $_GET("factura");
    if (idCita) cargarDesdeCita(idCita);
    if (idFactura) VerPdf(idFactura);
  });

  $("#detalleFactura").on("change", ".linea-servicio", function () {
    var precio = $(this).find(":selected").data("precio");
    $(this).closest("tr").find(".linea-valor").val(Math.round(precio || 0));
    calcularTotales();
  });
  $("#detalleFactura").on("input change", ".linea-cantidad, .linea-valor", calcularTotales);
  $("#descuento").on("input change", calcularTotales);
});

iniciarTabla("#dtFacturas", [
  { title: "NUMERO", data: "numero", className: "text-nowrap font-weight-bold", responsivePriority: 1 },
  {
    title: "FECHA",
    data: "fecha",
    className: "text-nowrap",
    render: function (fecha, type) {
      return type === "display" ? moment(fecha).format("DD/MM/YYYY h:mm a") : fecha;
    },
  },
  { title: "CLIENTE", data: "cliente", render: escaparHtml, responsivePriority: 1 },
  { title: "METODO<br>PAGO", data: "metodo_pago" },
  {
    title: "DESCUENTO",
    data: "descuento",
    className: "text-right text-nowrap",
    render: function (v, type) {
      return type === "display" ? formatoMoneda(v) : parseFloat(v);
    },
  },
  {
    title: "TOTAL",
    data: "total",
    className: "text-right text-nowrap font-weight-bold",
    responsivePriority: 1,
    render: function (v, type) {
      return type === "display" ? formatoMoneda(v) : parseFloat(v);
    },
  },
  {
    title: "ESTADO",
    data: "id_estados",
    className: "text-center",
    render: function (estado, type, fila) {
      return estado == 1
        ? '<span class="badge badge-success">ACTIVA</span>'
        : '<span class="badge badge-danger" title="' + escaparHtml(fila.motivo_anulacion) + '">ANULADA</span>';
    },
  },
  { title: "USUARIO", data: "usuario", render: escaparHtml },
  {
    title: "ACCIONES",
    data: "id_facturas",
    className: "text-center text-nowrap",
    orderable: false,
    responsivePriority: 2,
    render: function (id, type, fila) {
      var html = '<i class="ik ik-printer fa-lg cursor-pointer ml-1" title="Ver / Imprimir" onclick="VerPdf(' + id + ');"></i>';
      if (fila.id_estados == 1) {
        html += '<i class="ik ik-slash fa-lg cursor-pointer ml-2 text-danger" title="Anular" onclick="AnularFactura(' + id + ", '" + fila.numero + "');\"></i>";
      }
      return html;
    },
  },
]);

function buscar_registros() {
  peticionAjax(CONTROLADOR, "buscarFacturas", {
    fecha_inicial: $("#fecha_inicial").val(),
    fecha_final: $("#fecha_final").val(),
  }).done(function (result) {
    if (result.status == "0") return alertaError(result.mensaje);
    recargarTabla("#dtFacturas", result.datos);
    pintarResumen(result.resumen || []);
    if (result.status == "2") toastAviso("No hay facturas en el rango seleccionado");
  });
}

function pintarResumen(resumen) {
  var total = 0;
  var cantidad = 0;
  var html = "";
  resumen.forEach(function (r) {
    total += parseFloat(r.total);
    cantidad += parseInt(r.cantidad);
    html +=
      '<div class="col-6 col-md-3 col-xl-2 mb-2"><div class="card card-indicador mb-0"><div class="card-body py-2"><div class="etiqueta">' + escaparHtml(r.metodo_pago) +
      " (" + r.cantidad + ')</div><div class="valor" style="font-size:1.1rem">' + formatoMoneda(r.total) + "</div></div></div></div>";
  });
  html =
    '<div class="col-6 col-md-3 col-xl-2 mb-2"><div class="card card-indicador mb-0" style="border-left-color:#5b1a4f"><div class="card-body py-2"><div class="etiqueta">Total vendido (' + cantidad +
    ')</div><div class="valor" style="font-size:1.1rem">' + formatoMoneda(total) + "</div></div></div></div>" + html;
  $("#resumenVentas").html(html);
}

function showModalFactura() {
  limpiarValidaciones("#frmFactura");
  $("#id_citas, #observaciones").val("");
  $("#descuento").val(0);
  $("#selectCliente").val(null).trigger("change").prop("disabled", false);
  $("#selectMetodoPago").val(null).trigger("change");
  $("#infoCita").addClass("d-none");
  $("#detalleFactura").empty();
  agregarLinea();
  $("#tituloModalFactura").text("Nueva Factura");
  $("#ModalFactura").modal("show");
}

function agregarLinea(idServicio, idProfesional, precio) {
  var fila = $(
    "<tr>" +
      '<td><select class="form-control linea-servicio" name="servicio[]"><option></option>' + opcionesServicios + "</select></td>" +
      '<td><select class="form-control linea-profesional" name="profesional[]"><option value="">Sin asignar</option>' + opcionesProfesionales + "</select></td>" +
      '<td><input type="number" class="form-control linea-cantidad" name="cantidad[]" min="1" max="99" value="1"></td>' +
      '<td><input type="number" class="form-control linea-valor text-right" name="valor_unitario[]" min="0" step="100" value="0"></td>' +
      '<td class="text-right font-weight-bold linea-total">$ 0</td>' +
      '<td><i class="ik ik-trash-2 text-danger cursor-pointer" title="Quitar" onclick="quitarLinea(this);"></i></td>' +
      "</tr>"
  );
  $("#detalleFactura").append(fila);
  var padre = $("#ModalFactura .modal-content");
  fila.find(".linea-servicio").select2({ language: "es", dropdownParent: padre, placeholder: "Seleccione el servicio" });
  fila.find(".linea-profesional").select2({ language: "es", dropdownParent: padre });
  if (idServicio) {
    fila.find(".linea-servicio").val(idServicio).trigger("change");
    // Respeta el precio pactado al agendar
    if (precio !== undefined) fila.find(".linea-valor").val(Math.round(precio));
  }
  if (idProfesional) fila.find(".linea-profesional").val(idProfesional).trigger("change");
  calcularTotales();
}

function quitarLinea(boton) {
  if ($("#detalleFactura tr").length == 1) return toastAviso("La factura debe tener al menos un servicio", "warning");
  $(boton).closest("tr").remove();
  calcularTotales();
}

function calcularTotales() {
  var subtotal = 0;
  $("#detalleFactura tr").each(function () {
    var cantidad = parseInt($(this).find(".linea-cantidad").val()) || 0;
    var valor = parseFloat($(this).find(".linea-valor").val()) || 0;
    $(this).find(".linea-total").text(formatoMoneda(cantidad * valor));
    subtotal += cantidad * valor;
  });
  var descuento = parseFloat($("#descuento").val()) || 0;
  $("#txtSubtotal").text(formatoMoneda(subtotal));
  $("#txtTotal").text(formatoMoneda(subtotal - descuento));
  return { subtotal: subtotal, descuento: descuento };
}

function cargarDesdeCita(idCita) {
  peticionAjax(CONTROLADOR, "datosCita", { id: idCita }).done(function (result) {
    if (result.status != "1") return alertaError(result.mensaje);
    var c = result.datos;
    showModalFactura();
    $("#detalleFactura").empty();
    $("#tituloModalFactura").text("Facturar cita #" + c.id_citas);
    $("#id_citas").val(c.id_citas);
    $("#selectCliente").append(new Option(c.cliente, c.id_clientes, true, true)).trigger("change").prop("disabled", true);
    $("#infoCita").text("Al generar la factura la cita quedara marcada como ATENDIDA.").removeClass("d-none");
    c.servicios.forEach(function (s) {
      agregarLinea(s.id_servicios, c.id_profesionales, s.precio);
    });
    if (c.servicios.length == 0) agregarLinea();
  });
}

function GuardarFactura(form) {
  if (!validarcampos("#" + form)) return;
  var lineasValidas = true;
  $("#detalleFactura tr").each(function () {
    var cantidad = parseInt($(this).find(".linea-cantidad").val());
    if (!$(this).find(".linea-servicio").val() || !(cantidad >= 1 && cantidad <= 99) || $(this).find(".linea-valor").val() === "" || parseFloat($(this).find(".linea-valor").val()) < 0) {
      lineasValidas = false;
    }
  });
  if (!lineasValidas) return toastAviso("Complete el servicio, cantidad (1-99) y valor de cada linea", "error");
  var totales = calcularTotales();
  if (totales.descuento > totales.subtotal) return toastAviso("El descuento no puede ser mayor al subtotal", "error");

  // El select del cliente puede estar deshabilitado (factura desde cita): se habilita para que viaje en el FormData
  var selectCliente = $("#selectCliente");
  var deshabilitado = selectCliente.prop("disabled");
  selectCliente.prop("disabled", false);
  var datos = new FormData(document.getElementById(form));
  selectCliente.prop("disabled", deshabilitado);

  confirmar("¿Generar la factura?", "Total a cobrar: " + formatoMoneda(totales.subtotal - totales.descuento)).then(function () {
    peticionAjax(CONTROLADOR, "crearFactura", datos).done(function (result) {
      if (result.status == "1") {
        $("#ModalFactura").modal("hide");
        history.replaceState(null, "", "Facturas.php");
        buscar_registros();
        Swal.fire({
          icon: "success",
          title: "Factura " + escaparHtml(result.numero),
          html: "<h5>La factura se genero con exito</h5>",
          showCancelButton: true,
          confirmButtonText: '<i class="ik ik-printer"></i> Imprimir',
          cancelButtonText: "Cerrar",
          confirmButtonColor: "#7d2a6b",
        }).then(function (r) {
          if (r.value) VerPdf(result.id);
        });
      } else {
        alertaError(result.mensaje);
      }
    });
  });
}

function VerPdf(id) {
  peticionAjax(CONTROLADOR, "pdfFactura", { id: id }).done(function (result) {
    if (result.status == "1") {
      abrirPdfBase64(result.base64);
    } else {
      alertaError(result.mensaje);
    }
  });
}

function AnularFactura(id, numero) {
  Swal.fire({
    title: "Anular factura " + numero,
    input: "textarea",
    inputPlaceholder: "Motivo de la anulacion",
    inputAttributes: { maxlength: 500 },
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Anular",
    cancelButtonText: "Cancelar",
    confirmButtonColor: "#d33",
    inputValidator: function (valor) {
      if (!valor || valor.trim().length < 5) return "Indique el motivo (minimo 5 caracteres)";
    },
  }).then(function (result) {
    if (!result.value) return;
    peticionAjax(CONTROLADOR, "anularFactura", { id: id, motivo: result.value }).done(function (r) {
      if (r.status == "1") {
        toastAviso(r.mensaje, "success");
        buscar_registros();
      } else {
        alertaError(r.mensaje);
      }
    });
  });
}
