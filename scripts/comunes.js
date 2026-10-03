/**
 * Utilidades comunes de Local Osorio.
 * Centraliza el patron AJAX + overlay + alertas que se repite en cada modulo.
 */

// Ejecuta una peticion POST al controlador indicado y retorna una promesa con el resultado.
// datos puede ser un objeto plano o un FormData.
function peticionAjax(controlador, peticion, datos, opciones) {
  opciones = $.extend({ overlay: true }, opciones || {});
  var esFormData = datos instanceof FormData;
  if (esFormData) {
    datos.append("peticion", peticion);
  } else {
    datos = $.extend({ peticion: peticion }, datos || {});
  }
  return $.ajax({
    url: urlBase + "php/controller/" + controlador + ".php",
    type: "POST",
    dataType: "json",
    data: datos,
    cache: false,
    contentType: esFormData ? false : "application/x-www-form-urlencoded; charset=UTF-8",
    processData: !esFormData,
    beforeSend: function () {
      if (opciones.overlay) $(".overlayCargue").fadeIn("fast");
    },
    complete: function () {
      if (opciones.overlay) $(".overlayCargue").fadeOut("fast");
    },
  })
    .then(function (result) {
      if (result && result.status === "sesion") {
        window.location.replace(urlBase + "Login.php");
        return $.Deferred().reject(result).promise();
      }
      if (result && result.status === "permiso") {
        alertaError(result.mensaje);
        return $.Deferred().reject(result).promise();
      }
      return result;
    })
    .fail(function (xhr) {
      // Solo errores HTTP reales (jqXHR); los rechazos de sesion/permiso ya se notificaron
      if (xhr && xhr.readyState !== undefined) {
        console.log(xhr);
        alertaError();
      }
    });
}

function alertaError(mensaje) {
  Swal.fire({
    icon: "error",
    title: "<strong>Error!</strong>",
    html: "<h5>" + (mensaje || "Se ha presentado un error, por favor informar al area de Sistemas.") + "</h5>",
    showConfirmButton: false,
    showCancelButton: true,
    cancelButtonText: "Cerrar",
    cancelButtonColor: "#dc3545",
  });
}

function alertaExito(titulo, mensaje) {
  Swal.fire({
    icon: "success",
    title: "<strong>" + titulo + "</strong>",
    html: "<h5>" + (mensaje || "") + "</h5>",
    confirmButtonText: "Aceptar",
    confirmButtonColor: "#7d2a6b",
    timer: 2500,
  });
}

function toastAviso(texto, icono) {
  $.toast({
    heading: icono == "error" ? "Error!" : "Información!",
    text: texto,
    showHideTransition: "slide",
    icon: icono || "info",
    position: "top-right",
  });
}

// Retorna una promesa (jQuery) que se resuelve solo si el usuario confirma
function confirmar(titulo, texto) {
  var respuesta = $.Deferred();
  Swal.fire({
    title: titulo,
    text: texto,
    icon: "warning",
    showCancelButton: true,
    confirmButtonColor: "#7d2a6b",
    cancelButtonColor: "#d33",
    confirmButtonText: "Si",
    cancelButtonText: "No",
  }).then(function (result) {
    // sweetalert2@9 retorna result.value al confirmar
    if (result.value || result.isConfirmed) {
      respuesta.resolve();
    } else {
      respuesta.reject();
    }
  });
  return respuesta.promise();
}

function formatoMoneda(valor) {
  var numero = Math.round(parseFloat(valor) || 0);
  return "$ " + numero.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function escaparHtml(texto) {
  return $("<div>").text(texto == null ? "" : texto).html();
}

// Inicializa un DataTable con la configuracion estandar del proyecto
function iniciarTabla(selector, columnas, opciones) {
  return $(selector).DataTable(
    $.extend(
      {
        data: [],
        columns: columnas,
        responsive: true,
        autoWidth: false,
        order: [],
        lengthMenu: [
          [10, 25, 50, 100, -1],
          [10, 25, 50, 100, "Todos"],
        ],
        language: { url: urlBase + "scripts/plugins/datatable/language/Spanish.json" },
      },
      opciones || {}
    )
  );
}

function recargarTabla(selector, datos) {
  var tabla = $(selector).DataTable();
  tabla.clear();
  if (datos && datos.length) tabla.rows.add(datos);
  tabla.draw();
  tabla.responsive.recalc();
}

// Abre un PDF recibido en base64 (data URI) en una pestaña nueva
function abrirPdfBase64(dataUri) {
  var base64 = dataUri.split(",")[1];
  var binario = atob(base64);
  var bytes = new Uint8Array(binario.length);
  for (var i = 0; i < binario.length; i++) bytes[i] = binario.charCodeAt(i);
  var url = URL.createObjectURL(new Blob([bytes], { type: "application/pdf" }));
  var ventana = window.open(url, "_blank");
  if (!ventana) {
    toastAviso("Habilite las ventanas emergentes para ver el PDF", "warning");
  }
}

// Select2 con busqueda remota de clientes (reutilizado en Agenda y Facturas)
function iniciarSelectClientes(idSelect, modalID) {
  $("#" + idSelect).select2({
    language: "es",
    dropdownParent: modalID ? $("#" + modalID + " .modal-content") : $(document.body),
    placeholder: "Buscar cliente por nombre, documento o telefono",
    minimumInputLength: 2,
    ajax: {
      url: urlBase + "php/controller/controller_cargar_select.php",
      type: "POST",
      dataType: "json",
      delay: 300,
      data: function (params) {
        return { select: "buscarClientes", q: params.term };
      },
      processResults: function (data) {
        return { results: data.results || [] };
      },
    },
  });
}

function limpiarValidaciones(contenedor) {
  $(contenedor).find(".required").removeClass("required");
  $(contenedor).find(".spanValidacion").hide();
}

// Marca un campo con mensaje de validacion (mismo estilo de validaciones.js)
function marcarCampo(selector, mensaje) {
  var campo = $(selector);
  campo.addClass("required");
  campo.parents(".tooltips").find(".spanValidacion").text(mensaje).fadeIn();
  campo.focus();
}
