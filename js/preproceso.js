// ─── INICIALIZAR fecha y hora al cargar la página ────────────────────────────
$(document).ready(function () {
    inicializar_fecha_hora();
});

function inicializar_fecha_hora() {
    // Fecha de hoy en formato YYYY-MM-DD
    var hoy = new Date();
    var anio  = hoy.getFullYear();
    var mes   = String(hoy.getMonth() + 1).padStart(2, '0');
    var dia   = String(hoy.getDate()).padStart(2, '0');
    $('#preproceso_fecha').val(anio + '-' + mes + '-' + dia);

    // Hora actual en formato HH:MM — fija, no avanza
    var horas   = String(hoy.getHours()).padStart(2, '0');
    var minutos = String(hoy.getMinutes()).padStart(2, '0');
    $('#preproceso_hora').val(horas + ':' + minutos);
}

// ─── GUARDAR (Agregar o Editar) ───────────────────────────────────────────────
$("#gestionarInfoPreproceso").on('submit', function (e) {
    e.preventDefault();
    var valor = true;
    var boton = "btn-guardar-preproceso";

    var id_preproceso          = $('#id_preproceso').val();
    var preproceso_descripcion = $('#preproceso_descripcion').val();
    var preproceso_cantidad    = $('#preproceso_cantidad').val();
    var preproceso_fecha       = $('#preproceso_fecha').val();
    var preproceso_hora        = $('#preproceso_hora').val();
    var preproceso_estado      = $('#preproceso_estado').val();

    // Validaciones obligatorias
    valor = validar_campo_vacio('id_materia_prima',     $('#id_materia_prima').val(), valor);
    valor = validar_campo_vacio('preproceso_cantidad',  preproceso_cantidad,  valor);
    valor = validar_campo_vacio('preproceso_fecha',     preproceso_fecha,     valor);
    valor = validar_campo_vacio('preproceso_hora',      preproceso_hora,      valor);

    // Validar que la cantidad sea entera positiva
    if (valor && (parseInt(preproceso_cantidad) <= 0 || !Number.isInteger(Number(preproceso_cantidad)))) {
        respuesta('La cantidad debe ser un número entero positivo', 'error');
        $('#preproceso_cantidad').css('border', 'solid red');
        valor = false;
    } else {
        $('#preproceso_cantidad').css('border', '');
    }

    if (valor) {
        var url = (id_preproceso && id_preproceso !== "")
            ? urlweb + "api/Procesos/guardar_edicion_preproceso"
            : urlweb + "api/Procesos/guardar_nuevo_preproceso";

        $.ajax({
            type: "POST",
            url: url,
            data: new FormData(this),
            contentType: false,
            cache: false,
            processData: false,
            dataType: 'json',
            beforeSend: function () {
                cambiar_estado_boton(boton, 'Guardando...', true);
            },
            success: function (r) {
                cambiar_estado_boton(boton, "<i class=\"fa fa-save fa-sm text-white-50\"></i> Guardar", false);
                console.log(r);
                switch (r.result.code) {
                    case 1:
                        if (id_preproceso && id_preproceso !== "") {
                            // Actualizar fila en tabla sin recargar
                            var p = r.result.preproceso;
                            $('#preprocesodesc'  + id_preproceso).html(p.preproceso_descripcion);
                            $('#preprocesocant'  + id_preproceso).html(p.preproceso_cantidad);
                            $('#preprocesofecha' + id_preproceso).html(formatear_fecha(p.preproceso_fecha));
                            $('#preprocesohora'  + id_preproceso).html(p.preproceso_hora.substring(0, 5));
                            colocar_estado_texto(p.preproceso_estado, 'preprocesostado' + id_preproceso, 'HABILITADO', 'DESHABILITADO');
                            // Reconstruir botones con datos actualizados
                            $('#botonopciones' + id_preproceso).html(generar_botones(p));
                            respuesta('¡Preproceso actualizado!', 'success');
                            limpiar_formulario_preproceso();
                        } else {
                            respuesta('¡Preproceso registrado! Recargando...', 'success');
                            setTimeout(function () { location.reload(); }, 1000);
                        }
                        break;
                    case 2:
                        respuesta('Error al guardar preproceso', 'error');
                        break;
                    default:
                        respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                        break;
                }
            }
        });
    }
});

// ─── Sincronizar descripción con MP seleccionada ─────────────────────────────
function actualizar_descripcion_mp() {
    var nombre = $('#id_materia_prima option:selected').data('nombre') || '';
    $('#preproceso_descripcion').val(nombre);
}

// ─── CARGAR DATOS EN FORMULARIO PARA EDITAR ───────────────────────────────────
function editar_preproceso(id, descripcion, cantidad, fecha, hora, estado, id_materia_prima) {
    cambiar_texto_formulario('titulo_formulario_preproceso', 'Editar Preproceso');

    $('#id_preproceso').val(id);
    if (id_materia_prima) $('#id_materia_prima').val(id_materia_prima);
    $('#preproceso_descripcion').val(descripcion);
    $('#preproceso_cantidad').val(cantidad);
    $('#preproceso_fecha').val(fecha);
    $('#preproceso_hora').val(hora);
    $('#preproceso_estado').val(estado);
    cambiar_color_estado('preproceso_estado');

    // Scroll suave al formulario
    $('html, body').animate({ scrollTop: $('#gestionarInfoPreproceso').offset().top - 80 }, 400);
}

// ─── PREPARAR MODAL ELIMINAR ──────────────────────────────────────────────────
function eliminar_preproceso(id, descripcion) {
    $('#id_preproceso_eliminar').val(id);
    $('#label_eliminar').html('"' + descripcion + '"');
}

// ─── CONFIRMAR ELIMINACIÓN ────────────────────────────────────────────────────
function confirmar_eliminar_preproceso() {
    var boton       = "btn-confirmar-eliminar";
    var id          = $('#id_preproceso_eliminar').val();

    if (!id) { respuesta('No se encontró el registro a eliminar', 'error'); return; }

    $.ajax({
        type: "POST",
        url: urlweb + "api/Procesos/eliminar_preproceso",
        data: "id_preproceso=" + id,
        dataType: 'json',
        beforeSend: function () {
            cambiar_estado_boton(boton, 'Eliminando...', true);
        },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-trash\"></i> Eliminar", false);
            switch (r.result.code) {
                case 1:
                    $('#fila_preproceso' + id).fadeOut(400, function () { $(this).remove(); });
                    $('#modalEliminarPreproceso').modal('hide');
                    respuesta('¡Preproceso eliminado!', 'success');
                    break;
                case 2:
                    respuesta('Error al eliminar preproceso', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
}

// ─── LIMPIAR FORMULARIO ───────────────────────────────────────────────────────
function limpiar_formulario_preproceso() {
    cambiar_texto_formulario('titulo_formulario_preproceso', 'Registrar Preproceso');
    $('#id_preproceso').val('');
    $('#id_materia_prima').prop('selectedIndex', 0);
    actualizar_descripcion_mp();
    $('#preproceso_cantidad').val('');
    inicializar_fecha_hora();
    $('#preproceso_estado').val(1);
    cambiar_color_estado('preproceso_estado');
    $('#preproceso_cantidad').css('border', '');
}

// ─── HELPERS ──────────────────────────────────────────────────────────────────
function formatear_fecha(fecha) {
    // YYYY-MM-DD → DD-MM-YYYY
    if (!fecha) return '';
    var partes = fecha.split('-');
    return partes[2] + '-' + partes[1] + '-' + partes[0];
}

function generar_botones(p) {
    return "<button class=\"btn btn-xs btn-info btne\" onclick=\"editar_preproceso(" +
        p.id_preproceso + ", '" + p.preproceso_descripcion + "', " +
        p.preproceso_cantidad + ", '" + p.preproceso_fecha + "', '" +
        p.preproceso_hora.substring(0, 5) + "', " + p.preproceso_estado +
        ")\"><i class=\"fa fa-edit\"></i> Editar</button> " +
        "<button class=\"btn btn-xs btn-danger btne\" data-toggle=\"modal\" data-target=\"#modalEliminarPreproceso\" " +
        "onclick=\"eliminar_preproceso(" + p.id_preproceso + ", '" + p.preproceso_descripcion +
        "')\"><i class=\"fa fa-trash\"></i> Eliminar</button>";
}