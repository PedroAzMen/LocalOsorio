var CONTROLADOR = "controller_clientes";

$(document).ready(function () {
  cargar_select("ModalRegistro", false, "selectTipoDocumento", "cargarTipoDocumento", "Seleccione el tipo de documento");
  buscar_registros();
  $("input[name=filtroEstado]").on("change", buscar_registros);
});

iniciarTabla("#dtClientes", [
  { title: "NOMBRE", data: "nombre", render: escaparHtml, responsivePriority: 1 },
  { title: "TELEFONO", data: "telefono", className: "text-nowrap", responsivePriority: 1 },
  { title: "DOCUMENTO", data: "documento", className: "text-nowrap", render: escaparHtml },
  { title: "CORREO", data: "correo", render: escaparHtml },
  {
    title: "CUMPLEAÑOS",
    data: "fecha_nacimiento",
    className: "text-center text-nowrap",
    render: function (fecha) {
      return fecha ? moment(fecha).format("DD [de] MMMM") : "";
    },
  },
  {
    title: "ULTIMA<br>VISITA",
    data: "ultima_visita",
    className: "text-center text-nowrap",
    render: function (fecha, type) {
      if (type === "sort") return fecha || "";
      return fecha ? moment(fecha).format("DD/MM/YYYY") : "";
    },
  },
  {
    title: "ESTADO",
    data: "id_estados",
    className: "text-center",
    render: function (estado) {
      return estado == 1 ? '<span class="badge badge-success">ACTIVO</span>' : '<span class="badge badge-danger">INACTIVO</span>';
    },
  },
  {
    title: "ACCIONES",
    data: "id_clientes",
    className: "text-center text-nowrap",
    orderable: false,
    responsivePriority: 2,
    render: function (id, type, fila) {
      return (
        '<i class="ik ik-edit-2 fa-lg cursor-pointer ml-1" title="Editar" onclick="ShowEditar(' + id + ');"></i>' +
        '<i class="ik ik-clock fa-lg cursor-pointer ml-2" title="Historial" onclick="VerHistorial(' + id + ');"></i>' +
        '<a href="Agenda.php?cliente=' + id + '" class="ml-2 text-dark" title="Agendar cita"><i class="ik ik-calendar fa-lg"></i></a>' +
        '<i class="ik ik-repeat fa-lg cursor-pointer ml-2" title="Activar/Desactivar" onclick="ConfirmarCambiarEstado(' + id + ');"></i>'
      );
    },
  },
]);

function buscar_registros() {
  peticionAjax(CONTROLADOR, "buscarClientes", { filtroEstado: $("input[name=filtroEstado]:checked").val() }).done(function (result) {
    recargarTabla("#dtClientes", result.datos);
    if (result.status == "2") toastAviso("Sin registros");
  });
}

function showModalRegistro() {
  limpiarcampos("#frmRegistro");
  limpiarValidaciones("#frmRegistro");
  $("#id_clientes, #observaciones").val("");
  $("#tituloModalRegistro").text("Crear Cliente");
  $("#ModalRegistro").modal("show");
}

function ShowEditar(id) {
  peticionAjax(CONTROLADOR, "datosCliente", { id: id }).done(function (result) {
    if (result.status != "1") return alertaError();
    showModalRegistro();
    var c = result.datos;
    $("#tituloModalRegistro").text("Editar Cliente");
    $("#id_clientes").val(c.id_clientes);
    $("#nombre").val(c.nombre);
    $("#apellido").val(c.apellido);
    $("#telefono").val(c.telefono);
    $("#correo").val(c.correo);
    $("#selectTipoDocumento").val(c.id_tipo_documentos).trigger("change");
    $("#documento").val(c.documento);
    $("#fecha_nacimiento").val(c.fecha_nacimiento);
    $("#direccion").val(c.direccion);
    $("#observaciones").val(c.observaciones);
  });
}

function Guardar(form) {
  if (!validarcampos("#" + form)) return;
  if ($("#documento").val() != "" && !$("#selectTipoDocumento").val()) {
    return toastAviso("Seleccione el tipo de documento", "error");
  }
  peticionAjax(CONTROLADOR, "guardarCliente", new FormData(document.getElementById(form))).done(function (result) {
    switch (result.status) {
      case "1":
        alertaExito("Guardado", result.mensaje);
        $("#ModalRegistro").modal("hide");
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
  confirmar("¿Desea cambiar el estado?", "El cliente inactivo no aparecera en la agenda ni en la facturacion").then(function () {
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

function VerHistorial(id) {
  var fila = $("#dtClientes").DataTable().rows().data().toArray().find(function (f) {
    return f.id_clientes == id;
  });
  peticionAjax(CONTROLADOR, "historialCliente", { id: id }).done(function (result) {
    if (result.status != "1") return alertaError();
    $("#tituloHistorial").text("Historial de " + (fila ? fila.nombre : "cliente"));
    $("#resumenHistorial").html(
      '<div class="col-md-4"><div class="card card-indicador mb-0"><div class="card-body py-2"><div class="etiqueta">Citas</div><div class="valor">' + result.citas.length + "</div></div></div></div>" +
        '<div class="col-md-4"><div class="card card-indicador mb-0"><div class="card-body py-2"><div class="etiqueta">Facturas activas</div><div class="valor">' + result.resumen.cantidad + "</div></div></div></div>" +
        '<div class="col-md-4"><div class="card card-indicador mb-0"><div class="card-body py-2"><div class="etiqueta">Total consumido</div><div class="valor">' + formatoMoneda(result.resumen.total) + "</div></div></div></div>"
    );
    var htmlCitas = "<thead><tr><th>Fecha</th><th>Servicios</th><th>Profesional</th><th>Estado</th></tr></thead><tbody>";
    result.citas.forEach(function (c) {
      htmlCitas +=
        "<tr><td class='text-nowrap'>" + moment(c.fecha_inicio).format("DD/MM/YYYY h:mm a") + "</td><td>" + escaparHtml(c.servicios) + "</td><td>" + escaparHtml(c.profesional) +
        '</td><td><span class="badge text-white" style="background:' + c.color + '">' + c.estado + "</span></td></tr>";
    });
    if (result.citas.length == 0) htmlCitas += '<tr><td colspan="4" class="text-center text-muted">Sin citas</td></tr>';
    $("#tablaHistorialCitas").html(htmlCitas + "</tbody>");

    var htmlFacturas = "<thead><tr><th>Numero</th><th>Fecha</th><th class='text-right'>Total</th><th></th></tr></thead><tbody>";
    result.facturas.forEach(function (f) {
      htmlFacturas +=
        "<tr" + (f.id_estados == 3 ? ' class="text-muted" style="text-decoration:line-through"' : "") + "><td>" + escaparHtml(f.numero) + "</td><td>" + moment(f.fecha).format("DD/MM/YYYY") +
        "</td><td class='text-right'>" + formatoMoneda(f.total) + '</td><td><i class="ik ik-printer cursor-pointer" title="Ver PDF" onclick="VerPdfFactura(' + f.id_facturas + ')"></i></td></tr>';
    });
    if (result.facturas.length == 0) htmlFacturas += '<tr><td colspan="4" class="text-center text-muted">Sin facturas</td></tr>';
    $("#tablaHistorialFacturas").html(htmlFacturas + "</tbody>");
    $("#ModalHistorial").modal("show");
  });
}

function VerPdfFactura(id) {
  peticionAjax("controller_facturas", "pdfFactura", { id: id }).done(function (result) {
    if (result.status == "1") {
      abrirPdfBase64(result.base64);
    } else {
      alertaError(result.mensaje);
    }
  });
}
