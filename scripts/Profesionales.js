var CONTROLADOR = "controller_profesionales";
var COLORES_SUGERIDOS = ["#e85d9a", "#7d2a6b", "#3b82f6", "#16a34a", "#f59e0b", "#0ea5e9", "#ef4444", "#8b5cf6"];

$(document).ready(function () {
  buscar_registros();
});

iniciarTabla("#dtProfesionales", [
  {
    title: "",
    data: "color",
    orderable: false,
    className: "text-center",
    render: function (color) {
      return '<span class="leyenda-estado" style="background:' + escaparHtml(color) + '"></span>';
    },
  },
  { title: "NOMBRE", data: "nombre", render: escaparHtml, responsivePriority: 1 },
  { title: "ESPECIALIDAD", data: "especialidad", render: escaparHtml },
  { title: "DOCUMENTO", data: "documento", render: escaparHtml },
  { title: "TELEFONO", data: "telefono" },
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
    data: "id_profesionales",
    className: "text-center text-nowrap",
    orderable: false,
    responsivePriority: 2,
    render: function (id) {
      return (
        '<i class="ik ik-edit-2 fa-lg cursor-pointer ml-1" title="Editar" onclick="ShowEditar(' + id + ');"></i>' +
        '<i class="ik ik-repeat fa-lg cursor-pointer ml-2" title="Activar/Desactivar" onclick="ConfirmarCambiarEstado(' + id + ');"></i>'
      );
    },
  },
]);

function buscar_registros() {
  peticionAjax(CONTROLADOR, "buscarProfesionales", {}).done(function (result) {
    recargarTabla("#dtProfesionales", result.datos);
    if (result.status == "2") toastAviso("Aun no hay profesionales registrados");
  });
}

function showModalRegistro() {
  limpiarcampos("#frmRegistro");
  limpiarValidaciones("#frmRegistro");
  $("#id_profesionales").val("");
  var cantidad = $("#dtProfesionales").DataTable().rows().count();
  $("#color").val(COLORES_SUGERIDOS[cantidad % COLORES_SUGERIDOS.length]);
  $("#tituloModalRegistro").text("Crear Profesional");
  $("#ModalRegistro").modal("show");
}

function ShowEditar(id) {
  peticionAjax(CONTROLADOR, "datosProfesional", { id: id }).done(function (result) {
    if (result.status != "1") return alertaError();
    showModalRegistro();
    var p = result.datos;
    $("#tituloModalRegistro").text("Editar Profesional");
    $("#id_profesionales").val(p.id_profesionales);
    $("#nombre").val(p.nombre);
    $("#especialidad").val(p.especialidad);
    $("#documento").val(p.documento);
    $("#telefono").val(p.telefono);
    $("#color").val(p.color);
  });
}

function Guardar(form) {
  if (!validarcampos("#" + form)) return;
  peticionAjax(CONTROLADOR, "guardarProfesional", new FormData(document.getElementById(form))).done(function (result) {
    if (result.status == "1") {
      alertaExito("Guardado", result.mensaje);
      $("#ModalRegistro").modal("hide");
      buscar_registros();
    } else {
      alertaError(result.mensaje);
    }
  });
}

function ConfirmarCambiarEstado(id) {
  confirmar("¿Desea cambiar el estado?", "Un profesional inactivo no aparecera en la agenda").then(function () {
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
