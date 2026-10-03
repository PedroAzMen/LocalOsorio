var CONTROLADOR = "controller_servicios";

$(document).ready(function () {
  cargar_select("ModalRegistro", false, "selectCategoria", "cargarCategoriasServicios", "Seleccione la categoria");
  buscar_registros();
});

iniciarTabla("#dtServicios", [
  { title: "SERVICIO", data: "nombre", render: escaparHtml, responsivePriority: 1 },
  { title: "CATEGORIA", data: "categoria", render: escaparHtml },
  {
    title: "PRECIO",
    data: "precio",
    className: "text-right text-nowrap",
    responsivePriority: 1,
    render: function (precio, type) {
      return type === "display" ? formatoMoneda(precio) : parseFloat(precio);
    },
  },
  { title: "DURACION", data: "duracion_minutos", className: "text-center", render: function (m) { return m + " min"; } },
  { title: "DESCRIPCION", data: "descripcion", render: escaparHtml },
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
    data: "id_servicios",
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
  peticionAjax(CONTROLADOR, "buscarServicios", {}).done(function (result) {
    recargarTabla("#dtServicios", result.datos);
    if (result.status == "2") toastAviso("Aun no hay servicios registrados");
  });
}

function showModalRegistro() {
  limpiarcampos("#frmRegistro");
  limpiarValidaciones("#frmRegistro");
  $("#id_servicios, #descripcion").val("");
  $("#duracion_minutos").val(30);
  $("#tituloModalRegistro").text("Crear Servicio");
  $("#ModalRegistro").modal("show");
}

function ShowEditar(id) {
  peticionAjax(CONTROLADOR, "datosServicio", { id: id }).done(function (result) {
    if (result.status != "1") return alertaError();
    showModalRegistro();
    var s = result.datos;
    $("#tituloModalRegistro").text("Editar Servicio");
    $("#id_servicios").val(s.id_servicios);
    $("#nombre").val(s.nombre);
    $("#selectCategoria").val(s.id_categorias_servicios).trigger("change");
    $("#precio").val(Math.round(s.precio));
    $("#duracion_minutos").val(s.duracion_minutos);
    $("#descripcion").val(s.descripcion);
  });
}

function Guardar(form) {
  if (!validarcampos("#" + form)) return;
  peticionAjax(CONTROLADOR, "guardarServicio", new FormData(document.getElementById(form))).done(function (result) {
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
  confirmar("¿Desea cambiar el estado?", "Un servicio inactivo no se podra agendar ni facturar").then(function () {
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
