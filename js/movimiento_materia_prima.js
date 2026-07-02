// IDs de MPs agregadas en el modal (para evitar duplicados)
var mps_agregadas = [];

// ─── INIT ─────────────────────────────────────────────────────────────────────
$(document).ready(function () {
    inicializar_fecha_hora_mov();
    inicializar_filtros();
});

function inicializar_fecha_hora_mov() {
    var hoy     = new Date();
    var anio    = hoy.getFullYear();
    var mes     = String(hoy.getMonth() + 1).padStart(2, '0');
    var dia     = String(hoy.getDate()).padStart(2, '0');
    var horas   = String(hoy.getHours()).padStart(2, '0');
    var minutos = String(hoy.getMinutes()).padStart(2, '0');
    var hoy_str = anio + '-' + mes + '-' + dia;
    $('#movimiento_fecha').val(hoy_str);
    $('#movimiento_hora').val(horas + ':' + minutos);
}

function inicializar_filtros() {
    var hoy  = new Date();
    var anio = hoy.getFullYear();
    var mes  = String(hoy.getMonth() + 1).padStart(2, '0');
    var dia  = String(hoy.getDate()).padStart(2, '0');
    var hoy_str = anio + '-' + mes + '-' + dia;
    $('#filtro_desde').val(hoy_str);
    $('#filtro_hasta').val(hoy_str);
    actualizar_label_rango();
}

// ─── AGREGAR MATERIA PRIMA AL MODAL ──────────────────────────────────────────
function agregar_mp_compra() {
    var select = $('#select_mp_agregar');
    var id_mp  = select.val();
    if (!id_mp) {
        respuesta('Seleccione una materia prima', 'error');
        return;
    }
    // Verificar que no esté ya agregada
    if (mps_agregadas.indexOf(parseInt(id_mp)) !== -1) {
        respuesta('Esta materia prima ya fue agregada', 'error');
        return;
    }

    var nombre = select.find('option:selected').data('nombre');
    var abr    = select.find('option:selected').data('abr');

    mps_agregadas.push(parseInt(id_mp));
    $('#msg_sin_mp').hide();

    var html = '<div class="input-group mb-2" id="fila_mp_' + id_mp + '">' +
        '<div class="input-group-prepend">' +
        '  <span class="input-group-text">' +
        '    <strong>' + nombre + '</strong>' +
        '  </span>' +
        '</div>' +
        '<input type="number" class="form-control"' +
        '       name="cantidad_mp' + id_mp + '"' +
        '       id="cantidad_mp' + id_mp + '"' +
        '       min="0.01" step="0.01" placeholder="Cantidad en KG...">' +
        '<input type="hidden" name="id_materia_prima[]" value="' + id_mp + '">' +
        '<div class="input-group-append">' +
        '  <span class="input-group-text text-muted small">kg</span>' +
        '  <button type="button" class="btn btn-danger btn-sm"' +
        '          onclick="quitar_mp_compra(' + id_mp + ')">' +
        '    <i class="fa fa-times"></i>' +
        '  </button>' +
        '</div>' +
        '</div>';

    $('#contenedor_mp_compra').append(html);

    // Deshabilitar la opción en el select para que no se pueda agregar de nuevo
    select.find('option[value="' + id_mp + '"]').prop('disabled', true);
    select.val(''); // resetear selector
}

// ─── QUITAR MATERIA PRIMA DEL MODAL ──────────────────────────────────────────
function quitar_mp_compra(id_mp) {
    $('#fila_mp_' + id_mp).remove();
    mps_agregadas = mps_agregadas.filter(function (id) { return id !== parseInt(id_mp); });
    // Re-habilitar la opción en el select
    $('#select_mp_agregar').find('option[value="' + id_mp + '"]').prop('disabled', false);
    // Mostrar mensaje si no quedan MPs
    if (mps_agregadas.length === 0) {
        $('#msg_sin_mp').show();
    }
}

// ─── GUARDAR COMPRA ───────────────────────────────────────────────────────────
$("#gestionarMovimiento").on('submit', function (e) {
    e.preventDefault();
    var valor = true;
    var boton = "btn-guardar-movimiento";

    var id_movimiento    = $('#id_movimiento').val();
    var movimiento_fecha = $('#movimiento_fecha').val();
    var movimiento_hora  = $('#movimiento_hora').val();
    var id_proveedor     = $('#id_proveedor_compra').val();

    valor = validar_campo_vacio('id_proveedor_compra', id_proveedor,     valor);
    valor = validar_campo_vacio('movimiento_fecha',    movimiento_fecha, valor);
    valor = validar_campo_vacio('movimiento_hora',     movimiento_hora,  valor);

    if (!valor) return;

    // Verificar al menos una MP con cantidad
    if (mps_agregadas.length === 0) {
        respuesta('Agregue al menos una materia prima', 'error');
        return;
    }

    var al_menos_uno = false;
    var campo_invalido = false;
    $.each(mps_agregadas, function (i, id_mp) {
        var val = parseFloat($('#cantidad_mp' + id_mp).val()) || 0;
        if (val > 0) {
            al_menos_uno = true;
            $('#cantidad_mp' + id_mp).css('border', '');
        } else {
            $('#cantidad_mp' + id_mp).css('border', 'solid red');
            campo_invalido = true;
        }
    });

    if (campo_invalido) {
        respuesta('Ingrese la cantidad en KG para todas las materias primas agregadas', 'error');
        return;
    }

    var url = (id_movimiento && id_movimiento !== "")
        ? urlweb + "api/movimientos/guardar_edicion_movimiento"
        : urlweb + "api/movimientos/guardar_nuevo_movimiento";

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
            cambiar_estado_boton(boton, "<i class=\"fa fa-save fa-sm text-white-50\"></i> Guardar Compra", false);
            switch (r.result.code) {
                case 1:
                    $('#modalCompra').modal('hide');
                    respuesta('¡Compra registrada! Recargando...', 'success');
                    setTimeout(function () { location.reload(); }, 1000);
                    break;
                case 2:
                    respuesta('Error al guardar la compra', 'error');
                    break;
                case 7:
                    respuesta('Debe ingresar cantidad en al menos una materia prima', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
});

// ─── CARGAR DATOS PARA EDITAR ─────────────────────────────────────────────────
function editar_movimiento(id, fecha, hora, id_proveedor, cantidades) {
    cambiar_texto_formulario('tituloModalCompra', 'Editar Compra #' + id);
    limpiar_formulario_movimiento();

    $('#id_movimiento').val(id);
    $('#movimiento_fecha').val(fecha);
    $('#movimiento_hora').val(hora);
    if (id_proveedor) $('#id_proveedor_compra').val(id_proveedor);

    // Cargar las MPs que tienen cantidad > 0
    $.each(MATERIAS_PRIMAS, function (i, mp) {
        var cantidad = cantidades[i] || 0;
        if (cantidad > 0) {
            // Simular agregar la MP
            $('#select_mp_agregar').val(mp.id_materia_prima);
            agregar_mp_compra();
            $('#cantidad_mp' + mp.id_materia_prima).val(cantidad);
        }
    });
}

// ─── ELIMINAR ─────────────────────────────────────────────────────────────────
function preparar_eliminar_movimiento(id) {
    $('#id_movimiento_eliminar').val(id);
    $('#label_eliminar_mov').html('#' + id);
}

function confirmar_eliminar_movimiento() {
    var boton = "btn-confirmar-eliminar-mov";
    var id    = $('#id_movimiento_eliminar').val();
    if (!id) { respuesta('No se encontró el registro', 'error'); return; }

    $.ajax({
        type: "POST",
        url: urlweb + "api/movimientos/eliminar_movimiento",
        data: "id_movimiento=" + id,
        dataType: 'json',
        beforeSend: function () {
            cambiar_estado_boton(boton, 'Eliminando...', true);
        },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-trash\"></i> Eliminar", false);
            switch (r.result.code) {
                case 1:
                    $('#fila_mov' + id).fadeOut(400, function () { $(this).remove(); });
                    $('#modalEliminarMovimiento').modal('hide');
                    respuesta('¡Compra eliminada! Recargando stock...', 'success');
                    setTimeout(function () { location.reload(); }, 1200);
                    break;
                case 2:
                    respuesta('Error al eliminar', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
}

// ─── FILTRAR COMPRAS ──────────────────────────────────────────────────────────
function filtrar_compras() {
    var desde       = $('#filtro_desde').val();
    var hasta       = $('#filtro_hasta').val();
    var id_proveedor = $('#filtro_proveedor').val();

    if (!desde || !hasta) {
        respuesta('Ingrese el rango de fechas para filtrar', 'error');
        return;
    }

    $.ajax({
        type: "POST",
        url: urlweb + "api/movimientos/filtrar_compras",
        data: {
            desde:        desde,
            hasta:        hasta,
            id_proveedor: id_proveedor
        },
        dataType: 'json',
        beforeSend: function () {
            $('#tbody_compras').html(
                '<tr><td colspan="10" class="text-center">' +
                '<i class="fa fa-spinner fa-spin"></i> Cargando...</td></tr>'
            );
        },
        success: function (r) {
            if (r.result.code === 1) {
                actualizar_label_rango();
                var rows = '';
                if (r.result.movimientos.length === 0) {
                    rows = '<tr><td colspan="10" class="text-center text-muted">' +
                        'No hay compras en este rango.</td></tr>';
                } else {
                    $.each(r.result.movimientos, function (i, m) {
                        var detalle = {};
                        $.each(m.detalles, function (j, d) {
                            detalle[d.id_materia_prima] = d.detalle_cantidad;
                        });

                        var cantidades_js = [];
                        $.each(MATERIAS_PRIMAS, function (j, mp) {
                            cantidades_js.push(detalle[mp.id_materia_prima] || 0);
                        });

                        var tds_mp = '';
                        $.each(MATERIAS_PRIMAS, function (j, mp) {
                            var cant = detalle[mp.id_materia_prima];
                            tds_mp += '<td class="text-center">' +
                                (cant ? parseFloat(cant).toFixed(2) : '—') + '</td>';
                        });

                        rows += '<tr id="fila_mov' + m.id_movimiento + '">' +
                            '<td>' + (i + 1) + '</td>' +
                            '<td><span class="badge badge-secondary">#' + m.id_movimiento + '</span></td>' +
                            '<td>' + (m.proveedor_razon_social || '—') + '</td>' +
                            '<td>' + formatear_fecha(m.movimiento_fecha) + '</td>' +
                            '<td>' + m.movimiento_hora.substring(0, 5) + '</td>' +
                            tds_mp +
                            '<td>' + m.usuario_nickname + '</td>' +
                            '<td>' +
                            '<button class="btn btn-xs btn-info btne" ' +
                            'data-toggle="modal" data-target="#modalCompra" ' +
                            'onclick="editar_movimiento(' + m.id_movimiento + ',\'' +
                            m.movimiento_fecha + '\',\'' +
                            m.movimiento_hora.substring(0, 5) + '\',' +
                            (m.id_proveedor || 'null') + ',[' +
                            cantidades_js.join(',') + '])">' +
                            '<i class="fa fa-edit"></i></button> ' +
                            '<button class="btn btn-xs btn-danger btne" ' +
                            'data-toggle="modal" data-target="#modalEliminarMovimiento" ' +
                            'onclick="preparar_eliminar_movimiento(' + m.id_movimiento + ')">' +
                            '<i class="fa fa-trash"></i></button>' +
                            '</td></tr>';
                    });
                }
                $('#tbody_compras').html(rows);
            } else {
                respuesta('Error al filtrar compras', 'error');
            }
        }
    });
}

function actualizar_label_rango() {
    var desde = $('#filtro_desde').val();
    var hasta = $('#filtro_hasta').val();
    if (desde && hasta) {
        $('#label_rango_filtro').html(
            '— ' + formatear_fecha(desde) + ' al ' + formatear_fecha(hasta)
        );
    }
}

// ─── LIMPIAR FORMULARIO MODAL ─────────────────────────────────────────────────
function limpiar_formulario_movimiento() {
    cambiar_texto_formulario('tituloModalCompra', 'Registrar Compra');
    $('#id_movimiento').val('');
    $('#id_proveedor_compra').val('');
    inicializar_fecha_hora_mov();

    // Limpiar MPs agregadas
    $('#contenedor_mp_compra').empty();
    $('#contenedor_mp_compra').append(
        '<div id="msg_sin_mp" class="alert alert-warning py-2">' +
        '<i class="fa fa-info-circle"></i> ' +
        'Seleccione al menos una materia prima para continuar.</div>'
    );
    mps_agregadas = [];

    // Re-habilitar todas las opciones del select
    $('#select_mp_agregar').find('option').prop('disabled', false);
    $('#select_mp_agregar').val('');
}

// ─── HELPER fecha DD-MM-YYYY ──────────────────────────────────────────────────
function formatear_fecha(fecha) {
    if (!fecha) return '';
    var p = fecha.split('-');
    return p[2] + '-' + p[1] + '-' + p[0];
}