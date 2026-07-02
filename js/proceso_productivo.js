var fila_index = 0;

// ─── Mapa de tipos y medidas por línea ────────────────────────────────────────
// Clave: tipo_tubo_nombre | valor: array de medida_valor permitidas
var CONFIG_LINEA = {
    1: {
        'SAP': ['1/2"', '3/4"', '1"'],
        'SEL': ['5/8"', '3/4"', '1"'],
        'SAL': ['2"']
    },
    2: {
        'SAP': ['2"'],
        'SAL': ['4"']
    }
};

// ─── INIT ─────────────────────────────────────────────────────────────────────
$(document).ready(function () {
    inicializar_fecha_hora_proceso();
});

function inicializar_fecha_hora_proceso() {
    var hoy = new Date();
    var anio = hoy.getFullYear();
    var mes  = String(hoy.getMonth() + 1).padStart(2, '0');
    var dia  = String(hoy.getDate()).padStart(2, '0');
    var hh   = String(hoy.getHours()).padStart(2, '0');
    var mm   = String(hoy.getMinutes()).padStart(2, '0');
    $('#proceso_fecha').val(anio + '-' + mes + '-' + dia);
    $('#proceso_hora_encendido').val(hh + ':' + mm);
    $('#proceso_hora_inicio').val(hh + ':' + mm);
    $('#proceso_hora_fin').val(hh + ':' + mm);
}

// ─── Obtener línea seleccionada ───────────────────────────────────────────────
function get_linea() {
    return parseInt($('input[name="proceso_linea"]:checked').val()) || 1;
}

// ─── Tipos disponibles para la línea actual ───────────────────────────────────
function get_tipos_linea(linea) {
    var config = CONFIG_LINEA[linea] || {};
    // Filtra TIPOS_TUBO global (inyectado desde PHP) para solo los permitidos
    return TIPOS_TUBO.filter(function (t) {
        return config.hasOwnProperty(t.tipo_tubo_nombre);
    });
}

// ─── Medidas disponibles para un tipo en la línea actual ─────────────────────
function get_medidas_tipo(linea, nombre_tipo) {
    var permitidas = (CONFIG_LINEA[linea] || {})[nombre_tipo] || [];
    return MEDIDAS.filter(function (m) {
        return permitidas.indexOf(m.medida_valor) !== -1;
    });
}

// ─── Al cambiar línea: reconstruir todas las filas existentes ─────────────────
function actualizar_opciones_linea() {
    // Limpiar y agregar una fila vacía con los nuevos tipos/medidas
    $('#contenedor_detalles').empty();
    fila_index = 0;
    agregar_fila_detalle();
}

// ─── Opciones de materia prima ────────────────────────────────────────────────
var MP_COLORS = ['#fff3e0', '#e8f5e9', '#fce4ec'];
var MP_BORDER = ['#ffa000', '#43a047', '#e91e63'];

function build_opts_mp(id_mp_sel) {
    var html = '';
    $.each(MATERIAS_PRIMAS, function (i, mp) {
        var sel = (id_mp_sel && id_mp_sel == mp.id_materia_prima) ? 'selected' : '';
        html += '<option value="' + mp.id_materia_prima + '" ' + sel + '>' +
            mp.materia_prima_nombre + ' (' + mp.materia_prima_abreviatura + ')' +
            ' — ' + parseFloat(mp.materia_prima_stock).toFixed(1) + ' kg disponibles' +
            '</option>';
    });
    return html;
}

// ─── AGREGAR FILA DE DETALLE ──────────────────────────────────────────────────
function agregar_fila_detalle(id_tipo_sel, id_medida_sel, id_mp_sel, cantidad_sel, kg_sel, merma_sel) {
    var idx   = fila_index++;
    var linea = get_linea();
    var tipos = get_tipos_linea(linea);

    // Opciones de tipo (filtradas por línea) — sin opción vacía
    var opts_tipo = '';
    var primer_tipo = null;
    $.each(tipos, function (i, t) {
        var sel = (id_tipo_sel && id_tipo_sel == t.id_tipo_tubo) ? 'selected' : '';
        if (i === 0 && !id_tipo_sel) { sel = 'selected'; primer_tipo = t; }
        opts_tipo += '<option value="' + t.id_tipo_tubo + '" ' +
            'data-nombre="' + t.tipo_tubo_nombre + '" ' + sel + '>' +
            t.tipo_tubo_nombre + ' — ' + t.tipo_tubo_descripcion + '</option>';
    });

    // Si no hay tipo seleccionado, usar el primero disponible
    if (!id_tipo_sel && primer_tipo) {
        id_tipo_sel = primer_tipo.id_tipo_tubo;
    }

    // Opciones de medida — sin opción vacía
    var opts_medida = '';
    if (id_tipo_sel) {
        var tipo_obj = tipos.find(function(t){ return t.id_tipo_tubo == id_tipo_sel; });
        if (tipo_obj) {
            var medidas_filtradas = get_medidas_tipo(linea, tipo_obj.tipo_tubo_nombre);
            $.each(medidas_filtradas, function (i, m) {
                var sel = (id_medida_sel && id_medida_sel == m.id_medida) ? 'selected' : '';
                opts_medida += '<option value="' + m.id_medida + '" ' + sel + '>' +
                    m.medida_valor + '</option>';
            });
        }
    }

    // Opciones de materia prima
    var opts_mp = build_opts_mp(id_mp_sel);

    var html =
        '<div class="border rounded p-2 mb-2" id="fila_det_' + idx + '">' +
        '  <div class="d-flex justify-content-between align-items-center mb-1">' +
        '    <small class="font-weight-bold text-primary">Detalle #' + (idx + 1) + '</small>' +
        '    <button type="button" class="btn btn-xs btn-danger" onclick="eliminar_fila_detalle(' + idx + ')">' +
        '      <i class="fa fa-times"></i>' +
        '    </button>' +
        '  </div>' +
        '  <div class="row">' +
        '    <div class="col-4">' +
        '      <div class="form-group mb-1">' +
        '        <label class="small">Tipo de Tubo</label>' +
        '        <select class="form-control form-control-sm sel_tipo" name="det_tipo[]"' +
        '                onchange="actualizar_medidas_fila(this,' + idx + ')" required>' +
        opts_tipo +
        '        </select>' +
        '      </div>' +
        '    </div>' +
        '    <div class="col-4">' +
        '      <div class="form-group mb-1">' +
        '        <label class="small">Medida</label>' +
        '        <select class="form-control form-control-sm sel_medida" name="det_medida[]"' +
        '                id="sel_medida_' + idx + '" required>' +
        opts_medida +
        '        </select>' +
        '      </div>' +
        '    </div>' +
        '    <div class="col-4">' +
        '      <div class="form-group mb-1">' +
        '        <label class="small font-weight-bold text-warning"><i class="fa fa-cube mr-1"></i>Materia Prima</label>' +
        '        <select class="form-control form-control-sm" name="det_materia_prima[]" required>' +
        opts_mp +
        '        </select>' +
        '      </div>' +
        '    </div>' +
        '  </div>' +
        '  <div class="row">' +
        '    <div class="col-4">' +
        '      <div class="form-group mb-1">' +
        '        <label class="small">Cant. (und)</label>' +
        '        <input type="number" class="form-control form-control-sm" name="det_cantidad[]"' +
        '               min="1" step="1" value="' + (cantidad_sel || '') + '" placeholder="0" required>' +
        '      </div>' +
        '    </div>' +
        '    <div class="col-4">' +
        '      <div class="form-group mb-1">' +
        '        <label class="small">Usado <span class="text-muted">(kg)</span></label>' +
        '        <div class="input-group input-group-sm">' +
        '          <input type="number" class="form-control form-control-sm" name="det_cantidad_kg[]"' +
        '                 min="0.01" step="0.01" value="' + (kg_sel || '') + '" placeholder="0.00" required>' +
        '          <div class="input-group-append"><span class="input-group-text">kg</span></div>' +
        '        </div>' +
        '      </div>' +
        '    </div>' +
        '    <div class="col-4">' +
        '      <div class="form-group mb-1">' +
        '        <label class="small">Merma <span class="text-muted">(kg)</span></label>' +
        '        <div class="input-group input-group-sm">' +
        '          <input type="number" class="form-control form-control-sm" name="det_merma_kg[]"' +
        '                 min="0" step="0.01" value="' + (merma_sel || '') + '" placeholder="0.00" required>' +
        '          <div class="input-group-append"><span class="input-group-text">kg</span></div>' +
        '        </div>' +
        '      </div>' +
        '    </div>' +
        '  </div>' +
        '</div>';

    $('#contenedor_detalles').append(html);
}

// ─── Al cambiar tipo en una fila: actualizar sus medidas ──────────────────────
function actualizar_medidas_fila(select_tipo, idx) {
    var linea      = get_linea();
    var nombre     = $(select_tipo).find('option:selected').data('nombre') || '';
    var medidas    = get_medidas_tipo(linea, nombre);
    var sel_medida = $('#sel_medida_' + idx);

    sel_medida.empty();
    $.each(medidas, function (i, m) {
        sel_medida.append('<option value="' + m.id_medida + '">' + m.medida_valor + '</option>');
    });
}

function eliminar_fila_detalle(idx) {
    if ($('#contenedor_detalles .border').length <= 1) {
        respuesta('Debe haber al menos un detalle de producción', 'error');
        return;
    }
    $('#fila_det_' + idx).remove();
}

// ─── GUARDAR ──────────────────────────────────────────────────────────────────
$("#gestionarProceso").on('submit', function (e) {
    e.preventDefault();
    var valor = true;
    var boton = "btn-guardar-proceso";
    var id_proceso = $('#id_proceso').val();

    valor = validar_campo_vacio('proceso_fecha',          $('#proceso_fecha').val(),          valor);
    valor = validar_campo_vacio('proceso_hora_encendido', $('#proceso_hora_encendido').val(), valor);
    valor = validar_campo_vacio('proceso_hora_inicio',    $('#proceso_hora_inicio').val(),    valor);
    valor = validar_campo_vacio('proceso_hora_fin',       $('#proceso_hora_fin').val(),       valor);

    if ($('#contenedor_detalles .border').length === 0) {
        respuesta('Agregue al menos un detalle de producción', 'error');
        return;
    }
    if (validar_duplicados_detalles()) {
        respuesta('Hay detalles con el mismo Tipo de Tubo y Medida.', 'error');
        return;
    }
    if (!valor) return;

    var url = (id_proceso && id_proceso !== "")
        ? urlweb + "api/Procesos/guardar_edicion_proceso"
        : urlweb + "api/Procesos/guardar_nuevo_proceso";

    $.ajax({
        type: "POST",
        url: url,
        data: new FormData(this),
        contentType: false,
        cache: false,
        processData: false,
        dataType: 'json',
        beforeSend: function () { cambiar_estado_boton(boton, 'Guardando...', true); },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-save fa-sm text-white-50\"></i> Guardar", false);
            switch (r.result.code) {
                case 1:
                    $('#modalProceso').modal('hide');
                    respuesta('¡Proceso guardado! Recargando...', 'success');
                    setTimeout(function () { location.reload(); }, 1000);
                    break;
                case 2:
                    respuesta('Error al guardar proceso', 'error');
                    break;
                case 8:
                    respuesta('Hay detalles con el mismo Tipo de Tubo y Medida', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
});

// ─── CARGAR PROCESO PARA EDITAR ───────────────────────────────────────────────
function cargar_proceso_editar(id_proceso) {
    $.ajax({
        type: "POST",
        url: urlweb + "api/Procesos/obtener_proceso",
        data: "id_proceso=" + id_proceso,
        dataType: 'json',
        success: function (r) {
            if (r.result.code === 1) {
                var p = r.result.proceso;
                cambiar_texto_formulario('titulo_form_proceso', 'Editar Proceso #' + id_proceso);
                $('#id_proceso').val(p.id_proceso);
                $('input[name="proceso_linea"][value="' + p.proceso_linea + '"]').prop('checked', true);
                $('#proceso_fecha').val(p.proceso_fecha);
                $('#proceso_hora_encendido').val(p.proceso_hora_encendido.substring(0, 5));
                $('#proceso_hora_inicio').val(p.proceso_hora_inicio.substring(0, 5));
                $('#proceso_hora_fin').val(p.proceso_hora_fin.substring(0, 5));

                $('#contenedor_detalles').empty();
                fila_index = 0;
                $.each(p.detalles, function (i, d) {
                    agregar_fila_detalle(d.id_tipo_tubo, d.id_medida, d.id_materia_prima, d.detalle_cantidad, d.detalle_cantidad_kg, d.detalle_merma_kg);
                });

                $('#modalProceso').modal('show');
            } else {
                respuesta('Error al obtener el proceso', 'error');
            }
        }
    });
}

// ─── CONFIRMAR PROCESO ────────────────────────────────────────────────────────
function preparar_confirmar(id, linea) {
    $('#id_proceso_confirmar').val(id);
    $('#label_confirmar_proc').html('Línea ' + linea + ' #' + id);
}

function confirmar_proceso_productivo() {
    var boton = "btn-confirmar-proceso";
    var id    = $('#id_proceso_confirmar').val();
    $.ajax({
        type: "POST",
        url: urlweb + "api/Procesos/confirmar_proceso",
        data: "id_proceso=" + id,
        dataType: 'json',
        beforeSend: function () { cambiar_estado_boton(boton, 'Confirmando...', true); },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-check\"></i> Confirmar", false);
            switch (r.result.code) {
                case 1:
                    $('#modalConfirmarProceso').modal('hide');
                    respuesta('¡Proceso confirmado! Stock actualizado. Recargando...', 'success');
                    setTimeout(function () { location.reload(); }, 1200);
                    break;
                case 2:
                    respuesta('Error al confirmar proceso', 'error');
                    break;
                case 3:
                    respuesta('El proceso ya fue confirmado anteriormente', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
}

// ─── CLAVE PARA EDITAR PROCESO CONFIRMADO ────────────────────────────────────
function preparar_clave_edicion(id_proceso) {
    $('#id_proceso_clave').val(id_proceso);
    $('#clave_edicion').val('');
}

function verificar_clave_edicion() {
    var boton      = "btn-verificar-clave";
    var id_proceso = $('#id_proceso_clave').val();
    var clave      = $('#clave_edicion').val();
    if (!clave) { respuesta('Ingrese la clave', 'error'); return; }

    $.ajax({
        type: "POST",
        url: urlweb + "api/Procesos/verificar_clave_proceso",
        data: "id_proceso=" + id_proceso + "&clave=" + encodeURIComponent(clave),
        dataType: 'json',
        beforeSend: function () { cambiar_estado_boton(boton, 'Verificando...', true); },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-unlock\"></i> Verificar", false);
            switch (r.result.code) {
                case 1:
                    $('#modalClaveEditar').modal('hide');
                    $('#clave_edicion').val('');
                    cargar_proceso_editar(id_proceso);
                    respuesta('Clave correcta. Puede editar el proceso.', 'success');
                    break;
                case 3:
                    respuesta('Clave incorrecta', 'error');
                    $('#clave_edicion').css('border', 'solid red');
                    break;
                default:
                    respuesta('Error al verificar clave', 'error');
                    break;
            }
        }
    });
}

// ─── ELIMINAR PROCESO ─────────────────────────────────────────────────────────
function preparar_eliminar_proceso(id, linea) {
    $('#id_proceso_eliminar').val(id);
    $('#label_eliminar_proc').html('Línea ' + linea + ' #' + id);
}

function confirmar_eliminar_proceso() {
    var boton = "btn-confirmar-eliminar-proc";
    var id    = $('#id_proceso_eliminar').val();
    $.ajax({
        type: "POST",
        url: urlweb + "api/Procesos/eliminar_proceso",
        data: "id_proceso=" + id,
        dataType: 'json',
        beforeSend: function () { cambiar_estado_boton(boton, 'Eliminando...', true); },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-trash\"></i> Eliminar", false);
            switch (r.result.code) {
                case 1:
                    $('#fila_proc' + id).fadeOut(400, function () { $(this).remove(); });
                    $('#modalEliminarProceso').modal('hide');
                    respuesta('¡Proceso eliminado! Recargando...', 'success');
                    setTimeout(function () { location.reload(); }, 1200);
                    break;
                case 2:
                    respuesta('Error al eliminar proceso', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
}

// ─── LIMPIAR FORMULARIO ───────────────────────────────────────────────────────
function limpiar_formulario_proceso() {
    cambiar_texto_formulario('titulo_form_proceso', 'Registrar Proceso Productivo');
    $('#id_proceso').val('');
    $('input[name="proceso_linea"][value="1"]').prop('checked', true);
    inicializar_fecha_hora_proceso();
    $('#contenedor_detalles').empty();
    fila_index = 0;
    agregar_fila_detalle();
}

// ─── VALIDAR DUPLICADOS ───────────────────────────────────────────────────────
function validar_duplicados_detalles() {
    var combinaciones = [];
    var duplicado     = false;
    $('#contenedor_detalles .border').each(function () {
        var tipo   = $(this).find('select[name="det_tipo[]"]').val();
        var medida = $(this).find('select[name="det_medida[]"]').val();
        var clave  = tipo + '_' + medida;
        if (combinaciones.indexOf(clave) !== -1) {
            duplicado = true;
            $(this).find('select[name="det_tipo[]"]').css('border', 'solid red');
            $(this).find('select[name="det_medida[]"]').css('border', 'solid red');
        } else {
            combinaciones.push(clave);
            $(this).find('select[name="det_tipo[]"]').css('border', '');
            $(this).find('select[name="det_medida[]"]').css('border', '');
        }
    });
    return duplicado;
}