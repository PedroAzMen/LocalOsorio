function cargar_select(
  modalID = null,
  multiple = false,
  idselect,
  peticion,
  placeholder,
  valores = [],
  todos = false,
  pordefinir = false
) {
  var dropdownParent =
    modalID == null
      ? $(document.body)
      : $("#" + modalID + ">.modal-dialog>.modal-content");
  $.ajax({
    data: { select: peticion, valores: JSON.stringify(valores) }, //necesario para enviar archivos
    dataType: "json", //Si no se especifica jQuery automaticamente encontrará el tipo basado en el header del archivo llamado (pero toma mas tiempo en cargar, asi que especificalo)
    url: urlBase + "php/controller/controller_cargar_select.php", //url a donde hacemos la peticion
    type: "POST",
    success: function (result) {
      var estado = result.status;
      switch (estado) {
        case "0":
          $.toast({
            heading: "Sin Datos",
            text: "No existen datos para el Select: " + idselect,
            showHideTransition: "slide",
            icon: "info",
            position: "top-right",
          });
          break;
        case "1":
          $("#" + idselect).html(result.html);
          $("#" + idselect).select2({
            language: "es",
            dropdownParent: dropdownParent,
            tags: false,
            placeholder: placeholder,
            allowClear: false,
            multiple: multiple,
          });
          if (todos) {
            $("#" + idselect).prepend('<option value="X">Todos</option>');
          }
          if (pordefinir) {
            $("#" + idselect).prepend('<option value="X">POR DEFINIR</option>');
          }
          $("#" + idselect)
            .val("")
            .trigger("change");
          break;
        default:
          break;
      }
    },
    error: function () {},
  });
}

function cargar_select_rvo(
  modalID = null,
  multiple = false,
  idselect,
  peticion,
  placeholder,
  valores = [],
  todos = false
) {
  var dropdownParent =
    modalID == null
      ? $(document.body)
      : $("#" + modalID + ">.modal-dialog>.modal-content");
  $.ajax({
    data: { select: peticion, valores: JSON.stringify(valores), controller: "controller_cargar_select"  }, //necesario para enviar archivos
        dataType: "json", //Si no se especifica jQuery automaticamente encontrará el tipo basado en el header del archivo llamado (pero toma mas tiempo en cargar, asi que especificalo)
        url: urlBase + "php/controller/controller_terceros.php", //url a donde hacemos la peticion
        type: "POST",
    success: function (result) {
      var estado = result.status;
      switch (estado) {
        case "0":
          $.toast({
            heading: "Sin Datos",
            text: "No existen datos para el Select: " + idselect,
            showHideTransition: "slide",
            icon: "info",
            position: "top-right",
          });
          break;
        case "1":
          $("#" + idselect).html(result.html);
          $("#" + idselect).select2({
            language: "es",
            dropdownParent: dropdownParent,
            tags: false,
            placeholder: placeholder,
            allowClear: false,
            multiple: multiple,
          });
          if (todos) {
            $("#" + idselect).prepend('<option value="X">Todos</option>');
          }
          $("#" + idselect)
            .val("")
            .trigger("change");
          break;
        default:
          break;
      }
    },
    error: function () {},
  });
}

function cargar_select_ajax_modal_padre(id, peticion, modal = false, todos = '', mil = 3, parametro1 = null, parametro2 = null, parametro3 = null){
    var ddp = modal == false ? $(document.body) : $('#' + id).parents('.modal');

    $('#'+id).select2({
        ajax: {
            url: urlBase + 'php/controller/controller_cargar_select.php',
            dataType: 'json',
            type: 'POST',
            delay: 500,
            data: function (params) {
                return {
                    q: params.term, // search term
                    page: params.page,
                    select: peticion,
                    todos: todos,
                    mostrarTodos: mil,
                    parametro1: parametro1,
                    parametro2: parametro2,
                    parametro3: parametro3
                };
            },
            processResults: function (data, params) {
                // parse the results into the format expected by Select2
                // since we are using custom formatting functions we do not need to
                // alter the remote JSON data, except to indicate that infinite
                // scrolling can be used
                params.page = params.page || 1;

                return {
                    results: data.items,
                    pagination: {
                        more: false //(params.page * 30) < data.total_count
                    }
                };
            },
            cache: true
        },
        escapeMarkup: function (markup) {
            return markup;
        }, // let our custom formatter work
        language: "es",
        minimumInputLength: mil,
        dropdownParent: ddp
        //minimumResultsForSearch: Infinity
        //templateResult: formatRepo, // omitted for brevity, see the source of this page
        //templateSelection: formatRepoSelection // omitted for brevity, see the source of this page
    });
}