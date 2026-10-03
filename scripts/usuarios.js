var CONTROLADOR = "controller_usuarios";

$(document).ready(function () {
  cargar_select("ModalRegistro", false, "selectRoles", "cargarRoles", "Seleccione el rol");
  $("#selectHome").select2({ language: "es", dropdownParent: $("#ModalPermisos .modal-content") });
  buscar_registros();

  $("#contenedorPermisos").on("change", ".chk-submodulo", actualizarSelectHome);
  $("#contenedorPermisos").on("change", ".chk-modulo", function () {
    $(this).closest(".card").find(".chk-submodulo").prop("checked", this.checked);
    actualizarSelectHome();
  });
});

iniciarTabla("#dtUsuarios", [
  { title: "NOMBRE", data: "nombre", render: escaparHtml, responsivePriority: 1 },
  { title: "DOCUMENTO", data: "documento" },
  { title: "CORREO", data: "correo", render: escaparHtml },
  { title: "TELEFONO", data: "telefono" },
  { title: "ROL", data: "rol", render: escaparHtml },
  { title: "INICIO", data: "home", render: escaparHtml },
  {
    title: "ESTADO",
    data: "id_estado",
    className: "text-center",
    render: function (estado) {
      return estado == 1 ? '<span class="badge badge-success">ACTIVO</span>' : '<span class="badge badge-danger">INACTIVO</span>';
    },
  },
  {
    title: "ACCIONES",
    data: "id_usuarios",
    className: "text-center text-nowrap",
    orderable: false,
    responsivePriority: 2,
    render: function (id) {
      return (
        '<i class="ik ik-edit-2 fa-lg cursor-pointer ml-1" title="Editar" onclick="ShowEditar(' + id + ');"></i>' +
        '<i class="ik ik-grid fa-lg cursor-pointer ml-2" title="Modulos / Permisos" onclick="ShowPermisos(' + id + ');"></i>' +
        '<i class="ik ik-lock fa-lg cursor-pointer ml-2" title="Restablecer contraseña" onclick="RestablecerContrasenia(' + id + ');"></i>' +
        '<i class="ik ik-repeat fa-lg cursor-pointer ml-2" title="Activar/Desactivar" onclick="ConfirmarCambiarEstado(' + id + ');"></i>'
      );
    },
  },
]);

function buscar_registros() {
  peticionAjax(CONTROLADOR, "buscarUsuarios", {}).done(function (result) {
    recargarTabla("#dtUsuarios", result.datos);
  });
}

function showModalRegistro() {
  limpiarcampos("#frmRegistro");
  limpiarValidaciones("#frmRegistro");
  $("#id_usuarios").val("");
  $("#filaPasswords").show();
  $("#tituloModalRegistro").text("Crear Usuario");
  $("#ModalRegistro").modal("show");
}

function ShowEditar(id) {
  peticionAjax(CONTROLADOR, "datosUsuario", { id: id }).done(function (result) {
    if (result.status != "1") return alertaError();
    showModalRegistro();
    var u = result.datos;
    $("#tituloModalRegistro").text("Editar Usuario");
    $("#filaPasswords").hide();
    $("#id_usuarios").val(u.id_usuarios);
    $("#nombre").val(u.nombre);
    $("#apellido").val(u.apellido);
    $("#documento").val(u.documento);
    $("#telefono").val(u.telefono);
    $("#correo").val(u.correo);
    $("#selectRoles").val(u.id_roles).trigger("change");
  });
}

function Guardar(form) {
  if (!validarcampos("#" + form)) return;
  if ($("#id_usuarios").val() == "" && $("#password").val() != $("#password1").val()) {
    return marcarCampo("#password1", "Las contraseñas no coinciden");
  }
  peticionAjax(CONTROLADOR, "guardarUsuario", new FormData(document.getElementById(form))).done(function (result) {
    if (result.status == "1") {
      $("#ModalRegistro").modal("hide");
      buscar_registros();
      alertaExito("Guardado", result.mensaje);
      if (result.nuevo) ShowPermisos(result.id);
    } else {
      alertaError(result.mensaje);
    }
  });
}

function ConfirmarCambiarEstado(id) {
  confirmar("¿Desea cambiar el estado?", "Un usuario inactivo no podra ingresar al sistema").then(function () {
    peticionAjax(CONTROLADOR, "cambiarEstado", { id: id }).done(function (result) {
      if (result.status == "1") {
        toastAviso("Estado cambiado con exito", "success");
        buscar_registros();
      } else {
        alertaError(result.mensaje);
      }
    });
  });
}

function RestablecerContrasenia(id) {
  Swal.fire({
    title: "Restablecer contraseña",
    input: "password",
    inputPlaceholder: "Nueva contraseña (minimo 6 caracteres)",
    inputAttributes: { autocomplete: "new-password" },
    showCancelButton: true,
    confirmButtonText: "Restablecer",
    cancelButtonText: "Cancelar",
    confirmButtonColor: "#7d2a6b",
    inputValidator: function (valor) {
      if (!valor || valor.length < 6) return "Minimo 6 caracteres";
    },
  }).then(function (result) {
    if (!result.value) return;
    peticionAjax(CONTROLADOR, "restablecerContrasenia", { id: id, password: result.value }).done(function (r) {
      r.status == "1" ? alertaExito("Listo", r.mensaje) : alertaError(r.mensaje);
    });
  });
}

function ShowPermisos(id) {
  peticionAjax(CONTROLADOR, "cargarAsignacion", { id: id }).done(function (result) {
    if (result.status != "1") return alertaError();
    var modulos = {};
    result.datos.forEach(function (f) {
      if (!modulos[f.id_modulo]) modulos[f.id_modulo] = { nombre: f.modulo, icono: f.icono, submodulos: [] };
      modulos[f.id_modulo].submodulos.push(f);
    });
    var html = "";
    Object.keys(modulos).forEach(function (idModulo) {
      var m = modulos[idModulo];
      var todos = m.submodulos.every(function (s) {
        return s.asignado == 1;
      });
      html +=
        '<div class="col-md-6"><div class="card mb-3"><div class="card-header py-2"><label class="mb-0 font-weight-bold cursor-pointer"><input type="checkbox" class="chk-modulo mr-2"' +
        (todos ? " checked" : "") + '><i class="' + escaparHtml(m.icono) + ' mr-1"></i>' + escaparHtml(m.nombre) + '</label></div><div class="card-body py-2">';
      m.submodulos.forEach(function (s) {
        html +=
          '<label class="d-block mb-1 cursor-pointer"><input type="checkbox" class="chk-submodulo mr-2" name="submodulos[]" value="' + s.id_submodulo + '" data-texto="' +
          escaparHtml(s.submodulo) + '"' + (s.asignado == 1 ? " checked" : "") + ">" + escaparHtml(s.submodulo) + "</label>";
      });
      html += "</div></div></div>";
    });
    $("#contenedorPermisos").html(html);
    $("#idUsuarioPermisos").val(id);
    $("#tituloModalPermisos").text("Modulos de " + result.nombre);
    actualizarSelectHome(result.home);
    $("#ModalPermisos").modal("show");
  });
}

// La pagina de inicio solo puede ser uno de los submodulos marcados
function actualizarSelectHome(seleccionado) {
  var actual = typeof seleccionado === "string" || typeof seleccionado === "number" ? seleccionado : $("#selectHome").val();
  var html = "";
  $(".chk-submodulo:checked").each(function () {
    html += '<option value="' + this.value + '">' + $(this).data("texto") + "</option>";
  });
  $("#selectHome").html(html);
  if (actual && $("#selectHome option[value='" + actual + "']").length) {
    $("#selectHome").val(actual);
  }
  $("#selectHome").trigger("change");
}

function GuardarPermisos() {
  if ($(".chk-submodulo:checked").length == 0) return toastAviso("Seleccione al menos un submodulo", "error");
  peticionAjax(CONTROLADOR, "asignarSubmodulos", new FormData(document.getElementById("frmPermisos"))).done(function (result) {
    if (result.status == "1") {
      $("#ModalPermisos").modal("hide");
      alertaExito("Permisos", result.mensaje);
      buscar_registros();
    } else {
      alertaError(result.mensaje);
    }
  });
}
