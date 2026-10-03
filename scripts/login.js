$(document).ready(function () {
  Swal.close();
});

function Login(form) {
  if (!validarcampos("#" + form)) return;
  $("#btnLoginIngresar").addClass("disabled");
  $("#overlayText").text("Iniciando Sesion...");
  peticionAjax("controller_login", "login", new FormData(document.getElementById(form)))
    .done(function (result) {
      switch (result.status) {
        case "1":
          window.location.replace(urlBase + result.url);
          break;
        case "2":
          marcarCampo("#usuarioLogin", "Usuario incorrecto");
          break;
        case "3":
          alertaError("El usuario se encuentra inactivo, comuniquese con el administrador.");
          break;
        case "4":
          marcarCampo("#contraseniaLogin", "Contraseña errada");
          break;
        case "5":
          alertaError("El usuario no tiene modulos asignados, comuniquese con el administrador.");
          break;
        default:
          alertaError("Se ha presentado un error validando el inicio de sesión.");
          break;
      }
    })
    .always(function () {
      $("#btnLoginIngresar").removeClass("disabled");
    });
}

function cerrarSesion() {
  $("#overlayText").text("Cerrando Sesión...");
  peticionAjax("controller_login", "logout", {}).done(function () {
    window.location.replace(urlBase + "Login.php");
  });
}

function cambiarContrasenia() {
  let htmlInputs = `<label class="negrita" for="passwordOne">Digite la contraseña nueva</label>
  <input type="password" class="form-control mb-3" maxlength="100" id="passwordOne">
  <label class="negrita" for="passwordTwo">Repita la contraseña</label>
  <input type="password" class="form-control" maxlength="100" id="passwordTwo">`;
  Swal.fire({
    position: "top",
    title: "<strong>Cambiar contraseña</strong>",
    html: htmlInputs,
    showCancelButton: true,
    confirmButtonText: "Cambiar",
    confirmButtonColor: "#7d2a6b",
    cancelButtonText: "Cancelar",
    cancelButtonColor: "#f5365c",
    allowOutsideClick: false,
    preConfirm: function () {
      var uno = document.getElementById("passwordOne").value;
      var dos = document.getElementById("passwordTwo").value;
      if (uno.length < 6) {
        Swal.showValidationMessage("La contraseña no puede ser menor a 6 caracteres");
      } else if (uno != dos) {
        Swal.showValidationMessage("Las contraseñas no son las mismas");
      } else {
        return uno;
      }
    },
  }).then((result) => {
    if (result.value) {
      $("#overlayText").text("Actualizando Contraseña...");
      peticionAjax("controller_login", "updatePassword", { password: result.value }).done(function (r) {
        if (r.status == "1") {
          alertaExito("Contraseña actualizada", "Se ha actualizado con éxito la contraseña");
        } else {
          alertaError();
        }
      });
    }
  });
}
