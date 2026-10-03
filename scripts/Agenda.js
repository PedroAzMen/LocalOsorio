var CONTROLADOR = "controller_agenda";
var calendario;
var citaActual = null;

$(document).ready(function () {
  cargar_select("ModalCita", false, "selectProfesional", "cargarProfesionales", "Seleccione el profesional");
  cargar_select("ModalCita", true, "selectServicios", "cargarServicios", "Seleccione los servicios");
  iniciarSelectClientes("selectCliente", "ModalCita");
  cargarFiltroProfesionales();
  cargarLeyendaEstados();
  iniciarCalendario();

  $("#selectServicios").on("change", function () {
    recalcularValorYHoraFin();
  });
  $("#hora_inicio").on("change", function () {
    recalcularValorYHoraFin();
  });
  $("#selectCliente").on("select2:select", function () {
    $("#alertaObservacionesCliente").addClass("d-none");
  });

  // Viene desde Clientes: abrir nueva cita con el cliente cargado
  var idCliente = $_GET("cliente");
  if (idCliente) {
    $.post(urlBase + "php/controller/controller_cargar_select.php", { select: "clientePorId", id: idCliente }, null, "json").done(function (result) {
      if (result.status == "1") {
        showModalCita();
        $("#selectCliente").append(new Option(result.cliente.text, result.cliente.id, true, true)).trigger("change");
      }
    });
  }
});

function cargarFiltroProfesionales() {
  $.post(urlBase + "php/controller/controller_cargar_select.php", { select: "cargarProfesionales" }, null, "json").done(function (result) {
    $("#filtroProfesional").html('<option value="0">Todos los profesionales</option>' + (result.html || ""));
    $("#filtroProfesional").select2({ language: "es" });
    $("#filtroProfesional").on("change", function () {
      calendario.refetchEvents();
    });
    if (result.status != "1") {
      toastAviso("Registre los profesionales en Parametros > Profesionales para poder agendar", "warning");
    }
  });
}

function cargarLeyendaEstados() {
  $.post(urlBase + "php/controller/controller_cargar_select.php", { select: "cargarEstadosCitas" }, null, "json").done(function (result) {
    var html = "";
    $("<select>" + (result.html || "") + "</select>")
      .find("option")
      .each(function () {
        html += '<span class="mr-3"><span class="leyenda-estado" style="border:3px solid ' + $(this).data("color") + '"></span>' + $(this).text() + "</span>";
      });
    $("#leyendaEstados").html("<b>Borde segun estado:</b> " + html);
  });
}

function iniciarCalendario() {
  calendario = new FullCalendar.Calendar(document.getElementById("calendario"), {
    plugins: ["interaction", "dayGrid", "timeGrid", "list"],
    header: {
      left: "prev,next today",
      center: "title",
      right: "timeGridDay,timeGridWeek,dayGridMonth,listWeek",
    },
    defaultView: window.innerWidth < 768 ? "listWeek" : "timeGridWeek",
    locale: "es",
    firstDay: 1,
    allDaySlot: false,
    minTime: "07:00:00",
    maxTime: "21:00:00",
    slotDuration: "00:15:00",
    slotLabelInterval: "01:00",
    nowIndicator: true,
    selectable: true,
    selectMirror: true,
    editable: true,
    eventLimit: true,
    height: "auto",
    events: function (fetchInfo, successCallback, failureCallback) {
      peticionAjax(
        CONTROLADOR,
        "eventosCalendario",
        {
          inicio: moment(fetchInfo.start).format("YYYY-MM-DD HH:mm:ss"),
          fin: moment(fetchInfo.end).format("YYYY-MM-DD HH:mm:ss"),
          profesional: $("#filtroProfesional").val() || 0,
        },
        { overlay: false }
      )
        .done(function (result) {
          successCallback(result.eventos || []);
        })
        .fail(function () {
          failureCallback([]);
        });
    },
    eventRender: function (info) {
      var p = info.event.extendedProps;
      $(info.el).attr("title", p.profesional + " | " + p.estado + (p.factura ? " | Factura " + p.factura : ""));
      if (info.event.borderColor) {
        $(info.el).css("border-left", "5px solid " + info.event.borderColor);
      }
    },
    select: function (info) {
      showModalCita();
      $("#fecha").val(moment(info.start).format("YYYY-MM-DD"));
      if (info.view.type !== "dayGridMonth") {
        $("#hora_inicio").val(moment(info.start).format("HH:mm"));
        $("#hora_fin").val(moment(info.end).format("HH:mm"));
      }
      var profesional = $("#filtroProfesional").val();
      if (profesional && profesional != "0") {
        $("#selectProfesional").val(profesional).trigger("change");
      }
      calendario.unselect();
    },
    eventClick: function (info) {
      ShowEditarCita(info.event.id);
    },
    eventDrop: function (info) {
      moverCita(info);
    },
    eventResize: function (info) {
      moverCita(info);
    },
  });
  calendario.render();
}

function moverCita(info) {
  peticionAjax(CONTROLADOR, "moverCita", {
    id: info.event.id,
    inicio: moment(info.event.start).format("YYYY-MM-DD HH:mm:ss"),
    fin: moment(info.event.end).format("YYYY-MM-DD HH:mm:ss"),
  })
    .done(function (result) {
      if (result.status == "1") {
        toastAviso(result.mensaje, "success");
      } else {
        info.revert();
        alertaError(result.mensaje);
      }
    })
    .fail(function () {
      info.revert();
    });
}

function showModalCita() {
  citaActual = null;
  limpiarValidaciones("#frmCita");
  $("#id_citas, #observaciones, #hora_inicio, #hora_fin").val("");
  $("#fecha").val(moment().format("YYYY-MM-DD"));
  $("#selectCliente").val(null).trigger("change");
  $("#selectServicios, #selectProfesional").val(null).trigger("change");
  $("#tituloModalCita").text("Nueva Cita");
  $("#badgeEstadoCita, #accionesCita, #btnFacturar, #alertaObservacionesCliente").addClass("d-none");
  habilitarFormularioCita(true);
  $("#valorEstimado").text(formatoMoneda(0));
  $("#ModalCita").modal("show");
}

function ShowEditarCita(id) {
  peticionAjax(CONTROLADOR, "datosCita", { id: id }).done(function (result) {
    if (result.status != "1") return alertaError("La cita no existe");
    showModalCita();
    var c = (citaActual = result.datos);
    $("#tituloModalCita").text("Cita #" + c.id_citas);
    $("#badgeEstadoCita").text(c.estado).css("background", c.color_estado).removeClass("d-none");
    $("#id_citas").val(c.id_citas);
    $("#selectCliente").append(new Option(c.cliente, c.id_clientes, true, true)).trigger("change");
    $("#selectProfesional").val(c.id_profesionales).trigger("change");
    $("#selectServicios").val(c.servicios).trigger("change");
    $("#fecha").val(moment(c.fecha_inicio).format("YYYY-MM-DD"));
    $("#hora_inicio").val(moment(c.fecha_inicio).format("HH:mm"));
    $("#hora_fin").val(moment(c.fecha_fin).format("HH:mm"));
    $("#observaciones").val(c.observaciones);
    if (c.observaciones_cliente) {
      $("#alertaObservacionesCliente").html("<b>Notas del cliente:</b> " + escaparHtml(c.observaciones_cliente)).removeClass("d-none");
    }

    var cerrada = c.id_estados_citas == 4 || c.id_estados_citas == 5;
    var facturada = c.factura != null;
    habilitarFormularioCita(!facturada && !cerrada);
    $("#accionesCita").removeClass("d-none");
    $("#accionesCita button").toggleClass("d-none", facturada);
    $("#btnReactivar").toggleClass("d-none", !cerrada || facturada);
    $("#accionesCita button:not(#btnReactivar)").toggleClass("d-none", cerrada || facturada);

    if (facturada) {
      $("#btnFacturar").removeClass("d-none").attr("href", "Facturas.php?factura=" + c.factura.id_facturas).html('<i class="ik ik-printer"></i> Ver factura ' + escaparHtml(c.factura.numero));
    } else if (!cerrada) {
      $("#btnFacturar").removeClass("d-none").attr("href", "Facturas.php?cita=" + c.id_citas).html('<i class="fa-solid fa-file-invoice-dollar"></i> Facturar');
    }

    var mensaje =
      "Hola " + c.cliente.split(" - ")[0].trim() + ", te recordamos tu cita el " + moment(c.fecha_inicio).format("dddd D [de] MMMM [a las] h:mm a") + ". ¡Te esperamos!";
    $("#btnWhatsapp").attr("href", "https://wa.me/57" + c.telefono + "?text=" + encodeURIComponent(mensaje)).toggleClass("d-none", cerrada || facturada);
  });
}

function habilitarFormularioCita(habilitar) {
  $("#frmCita").find("input, select, textarea").prop("disabled", !habilitar);
  $("#btnGuardarCita").toggleClass("d-none", !habilitar);
}

// Suma precios y duraciones de los servicios seleccionados para proponer la hora fin
function recalcularValorYHoraFin() {
  var total = 0;
  var minutos = 0;
  $("#selectServicios option:selected").each(function () {
    total += parseFloat($(this).data("precio")) || 0;
    minutos += parseInt($(this).data("duracion")) || 0;
  });
  $("#valorEstimado").text(formatoMoneda(total));
  var inicio = $("#hora_inicio").val();
  if (inicio && minutos > 0 && !$("#hora_inicio").prop("disabled")) {
    $("#hora_fin").val(moment(inicio, "HH:mm").add(minutos, "minutes").format("HH:mm"));
  }
}

function GuardarCita(form) {
  if (!validarcampos("#" + form)) return;
  if ($("#hora_fin").val() <= $("#hora_inicio").val()) {
    return marcarCampo("#hora_fin", "La hora fin debe ser mayor a la hora de inicio");
  }
  peticionAjax(CONTROLADOR, "guardarCita", new FormData(document.getElementById(form))).done(function (result) {
    switch (result.status) {
      case "1":
        alertaExito("Agenda", result.mensaje);
        $("#ModalCita").modal("hide");
        calendario.refetchEvents();
        break;
      case "3":
        alertaError("<b>Horario no disponible.</b><br>" + escaparHtml(result.mensaje));
        break;
      default:
        alertaError(result.mensaje);
    }
  });
}

function cambiarEstadoCita(estado) {
  if (!citaActual) return;
  var textos = { 1: "reactivar", 2: "marcar como confirmada", 3: "marcar como atendida", 4: "cancelar", 5: "marcar como no asistio" };
  confirmar("¿Desea " + textos[estado] + " la cita?", "").then(function () {
    peticionAjax(CONTROLADOR, "cambiarEstadoCita", { id: citaActual.id_citas, estado: estado }).done(function (result) {
      if (result.status == "1") {
        toastAviso(result.mensaje, "success");
        calendario.refetchEvents();
        if (estado == 3) {
          // Atendida: ofrecer pasar directo a facturar
          confirmar("Cita atendida", "¿Desea generar la factura ahora?")
            .then(function () {
              window.location = "Facturas.php?cita=" + citaActual.id_citas;
            })
            .fail(function () {
              $("#ModalCita").modal("hide");
            });
        } else {
          $("#ModalCita").modal("hide");
        }
      } else {
        alertaError(result.mensaje);
      }
    });
  });
}

function crearClienteRapido() {
  Swal.fire({
    title: "Nuevo cliente",
    html:
      '<input id="swalNombre" class="form-control mb-2" placeholder="Nombres *" maxlength="80">' +
      '<input id="swalApellido" class="form-control mb-2" placeholder="Apellidos" maxlength="80">' +
      '<input id="swalTelefono" class="form-control" placeholder="Telefono *" maxlength="15" inputmode="numeric">',
    showCancelButton: true,
    confirmButtonText: "Registrar",
    cancelButtonText: "Cancelar",
    confirmButtonColor: "#7d2a6b",
    focusConfirm: false,
    preConfirm: function () {
      var nombre = $("#swalNombre").val().trim();
      var telefono = $("#swalTelefono").val().trim();
      if (nombre.length < 2) return Swal.showValidationMessage("Ingrese el nombre");
      if (!/^[0-9]{7,15}$/.test(telefono)) return Swal.showValidationMessage("Telefono invalido (7 a 15 numeros)");
      return { nombre: nombre, apellido: $("#swalApellido").val().trim(), telefono: telefono };
    },
  }).then(function (result) {
    if (!result.value) return;
    peticionAjax("controller_clientes", "guardarCliente", result.value).done(function (r) {
      if (r.status == "1") {
        var texto = (result.value.nombre + " " + result.value.apellido).toUpperCase().trim() + " - " + result.value.telefono;
        $("#selectCliente").append(new Option(texto, r.id, true, true)).trigger("change");
        toastAviso("Cliente registrado", "success");
      } else {
        alertaError(r.mensaje);
      }
    });
  });
}
