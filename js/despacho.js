// ─── INIT ─────────────────────────────────────────────────────────────────────
$(document).ready(function () {
    inicializar_fecha_despacho();

    // Cuando cambia el cliente origen en transferencia, cargar sus ventas pendientes
    $('#sel_cliente_origen').on('change', function () {
        var id = $(this).val();
        var sel_venta = $('#sel_venta_origen');
        sel_venta.empty().append('<option value="">-- Seleccione venta --</option>');
        $('#btn-buscar-ventas').prop('disabled', true);
        $('#contenedor_productos_transf').html(
            '<div class="alert alert-light text-center py-2">' +
            '<small class="text-muted"><i class="fa fa-arrow-up"></i> Seleccione venta y haga clic en "Cargar Productos"</small></div>'
        );
        $('#card_destino_transf').hide();
        $('#btn-confirmar-transf').hide();

        if (!id) { sel_venta.prop('disabled', true); return; }

        $.ajax({
            type: "POST",
            url: urlweb + "api/Despachos/obtener_ventas_cliente",
            data: "id_cliente=" + id,
            dataType: 'json',
            success: function (r) {
                if (r.result.code === 1 && r.result.ventas.length > 0) {
                    $.each(r.result.ventas, function (i, v) {
                        sel_venta.append('<option value="' + v.id_venta + '">' +
                            v.venta_correlativo + ' — ' + v.venta_fecha_despacho + '</option>');
                    });
                    sel_venta.prop('disabled', false);
                    $('#btn-buscar-ventas').prop('disabled', false);
                    // Guardar ventas en variable global para acceso posterior
                    window._ventas_origen = r.result.ventas;
                } else {
                    sel_venta.append('<option value="">Sin ventas pendientes</option>');
                    sel_venta.prop('disabled', true);
                    window._ventas_origen = [];
                }
            }
        });
    });
});

function inicializar_fecha_despacho() {
    var hoy  = new Date();
    var anio = hoy.getFullYear();
    var mes  = String(hoy.getMonth() + 1).padStart(2, '0');
    var dia  = String(hoy.getDate()).padStart(2, '0');
    $('#despacho_fecha').val(anio + '-' + mes + '-' + dia);
}

// ─── DESPACHO MODAL ────────────────────────────────────────────────────────────

function toggle_venta(id_venta) {
    var chk = $('#chk_venta' + id_venta);
    chk.prop('checked', !chk.prop('checked'));
    marcar_fila(id_venta);
}

function marcar_fila(id_venta) {
    var checked  = $('#chk_venta' + id_venta).prop('checked');
    var addr     = $('#addr_venta' + id_venta);
    var row_cant = $('#row_cant' + id_venta);
    if (checked) {
        $('#row_venta' + id_venta).addClass('table-primary');
        addr.prop('disabled', false);
        // Mostrar inputs de cantidad
        var productos = JSON.parse($('#chk_venta' + id_venta).attr('data-productos') || '[]');
        renderizar_productos(id_venta, productos);
        row_cant.show();
    } else {
        $('#row_venta' + id_venta).removeClass('table-primary');
        addr.prop('disabled', true);
        row_cant.hide();
        $('#cant_json_venta' + id_venta).val('');
    }
    actualizar_contador();
}

function renderizar_productos(id_venta, productos) {
    var html = '<small class="font-weight-bold text-muted">Cantidades a despachar:</small>';
    html += '<table class="table table-sm table-bordered mb-1 mt-1" style="font-size:12px;">';
    html += '<thead class="thead-light"><tr><th>Tipo</th><th>Medida</th><th>Vendido</th><th>A Despachar</th></tr></thead><tbody>';
    $.each(productos, function(i, p) {
        html += '<tr>' +
            '<td>' + p.tipo_tubo_nombre + '</td>' +
            '<td>' + p.medida_valor + '</td>' +
            '<td class="text-center">' + p.detalle_cantidad + '</td>' +
            '<td><input type="number" class="form-control form-control-sm prod_cant text-center" ' +
            '     data-id-tipo="' + p.id_tipo_tubo + '" data-id-medida="' + p.id_medida + '" ' +
            '     data-tipo-nom="' + p.tipo_tubo_nombre + '" data-med-val="' + p.medida_valor + '" ' +
            '     data-max="' + p.detalle_cantidad + '" ' +
            '     min="0" max="' + p.detalle_cantidad + '" step="1" value="' + p.detalle_cantidad + '" ' +
            '     onchange="actualizar_cant_json(' + id_venta + ')" ' +
            '     style="width:80px;display:inline-block;"></td>' +
            '</tr>';
    });
    html += '</tbody></table>';
    $('#productos_venta' + id_venta).html(html);
    actualizar_cant_json(id_venta);
}

function actualizar_cant_json(id_venta) {
    var items = [];
    $('#productos_venta' + id_venta + ' .prod_cant').each(function() {
        var qty = parseInt($(this).val()) || 0;
        if (qty > parseInt($(this).data('max'))) qty = parseInt($(this).data('max'));
        items.push({
            id_tipo_tubo:   $(this).data('id-tipo'),
            id_medida:      $(this).data('id-medida'),
            tipo_tubo_nombre: $(this).data('tipo-nom'),
            medida_valor:   $(this).data('med-val'),
            cantidad:       qty
        });
    });
    $('#cant_json_venta' + id_venta).val(JSON.stringify(items));
}

function seleccionar_todos(chk_todos) {
    var checked = $(chk_todos).prop('checked');
    $('input[name="ventas_ids[]"]').each(function () {
        $(this).prop('checked', checked);
        var id = $(this).val();
        marcar_fila(id);
    });
    actualizar_contador();
}

function actualizar_contador() {
    var total = $('input[name="ventas_ids[]"]:checked').length;
    $('#txt_seleccionados').html(total);
    if (total > 0) {
        $('#resumen_seleccion').removeClass('alert-info').addClass('alert-success');
    } else {
        $('#resumen_seleccion').removeClass('alert-success').addClass('alert-info');
    }
}

// ─── GUARDAR DESPACHO ─────────────────────────────────────────────────────────
$("#gestionarDespacho").on('submit', function (e) {
    e.preventDefault();
    var valor = true;
    var boton = "btn-guardar-despacho";

    var despacho_fecha = $('#despacho_fecha').val();
    valor = validar_campo_vacio('despacho_fecha', despacho_fecha, valor);
    if (!valor) return;

    var ventas_seleccionadas = $('input[name="ventas_ids[]"]:checked').length;
    if (ventas_seleccionadas === 0) {
        respuesta('Debe seleccionar al menos una venta para despachar', 'error');
        return;
    }

    $.ajax({
        type: "POST",
        url: urlweb + "api/despachos/guardar_nuevo_despacho",
        data: new FormData(this),
        contentType: false,
        cache: false,
        processData: false,
        dataType: 'json',
        beforeSend: function () {
            cambiar_estado_boton(boton, 'Despachando...', true);
        },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-truck fa-sm text-white-50\"></i> Despachar", false);
            switch (r.result.code) {
                case 1:
                    $('#modalDespacho').modal('hide');
                    respuesta('¡Despacho ' + r.result.correlativo + ' registrado!', 'success');
                    // Abrir PDF en nueva pestaña
                    if (r.result.id_despacho) {
                        window.open(urlweb + 'api.php?c=Despachos&a=generar_pdf_despacho&id=' + r.result.id_despacho, '_blank');
                    }
                    setTimeout(function () { location.reload(); }, 1500);
                    break;
                case 2:
                    respuesta('Error al registrar el despacho', 'error');
                    break;
                case 6:
                    respuesta('Datos inválidos. Verifique los campos', 'error');
                    break;
                case 8:
                    respuesta('Debe seleccionar al menos una venta', 'error');
                    break;
                case 9:
                    respuesta('Una o más ventas ya fueron despachadas anteriormente', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
});

function limpiar_formulario_despacho() {
    inicializar_fecha_despacho();
    $('#despacho_transportista').val('');
    $('#despacho_observaciones').val('');
    $('input[name="ventas_ids[]"]').prop('checked', false);
    $('input[name="ventas_ids[]"]').each(function () {
        var id = $(this).val();
        $('#row_venta' + id).removeClass('table-primary');
        $('#addr_venta' + id).prop('disabled', true);
        $('#row_cant' + id).hide();
        $('#cant_json_venta' + id).val('');
    });
    $('#check_todos').prop('checked', false);
    actualizar_contador();
}

// ─── VER PDF DE DESPACHO ───────────────────────────────────────────────────────
function ver_pdf_despacho(id_despacho) {
    window.open(urlweb + 'api.php?c=Despachos&a=generar_pdf_despacho&id=' + id_despacho, '_blank');
}

// ─── VER DETALLE DE DESPACHO ──────────────────────────────────────────────────
function ver_detalle_despacho(id_despacho) {
    $('#contenido_detalle_despacho').html(
        '<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando...</div>'
    );
    $('#label_corr_despacho').html('');

    $.ajax({
        type: "POST",
        url: urlweb + "api/despachos/obtener_detalle_despacho",
        data: "id_despacho=" + id_despacho,
        dataType: 'json',
        success: function (r) {
            if (r.result.code === 1) {
                var d   = r.result.despacho;
                var det = r.result.detalle;
                $('#label_corr_despacho').html(d.despacho_correlativo);

                var html = '<div class="row mb-3">' +
                    '<div class="col-6"><small class="text-muted">Fecha:</small><br>' +
                    '<strong>' + d.despacho_fecha + '</strong></div>' +
                    '<div class="col-6"><small class="text-muted">Transportista:</small><br>' +
                    '<strong>' + (d.despacho_transportista || '—') + '</strong></div>' +
                    '</div>';

                if (d.despacho_observaciones) {
                    html += '<div class="alert alert-light py-1 px-2 mb-3">' +
                        '<small><i class="fa fa-comment"></i> ' + d.despacho_observaciones + '</small></div>';
                }

                html += '<table class="table table-sm table-bordered">' +
                    '<thead class="thead-light"><tr>' +
                    '<th>Correlativo</th><th>Cliente</th>' +
                    '<th>Dirección Despacho</th><th>F. Despacho Tent.</th><th>Productos</th>' +
                    '</tr></thead><tbody>';

                if (det.length === 0) {
                    html += '<tr><td colspan="5" class="text-center text-muted">Sin ventas</td></tr>';
                } else {
                    $.each(det, function (i, v) {
                        var productos = '';
                        $.each(v.productos, function (j, p) {
                            productos += '<span class="badge badge-primary mr-1">' +
                                p.tipo_tubo_nombre + ' ' + p.medida_valor +
                                ' x' + p.detalle_cantidad + '</span>';
                        });
                        // Mostrar dirección de despacho (detalle_direccion) o cliente_direccion
                        var dir_display = v.detalle_direccion || v.cliente_direccion || '—';
                        html += '<tr>' +
                            '<td><span class="badge badge-dark">' + v.venta_correlativo + '</span></td>' +
                            '<td><small>' + (v.cliente_razon_social ||
                                (v.cliente_nombre + ' ' + v.cliente_apellidos)) + '</small></td>' +
                            '<td><small class="text-info">' + dir_display + '</small></td>' +
                            '<td><small>' + v.venta_fecha_despacho + '</small></td>' +
                            '<td>' + productos + '</td>' +
                            '</tr>';
                    });
                }
                html += '</tbody></table>';
                $('#contenido_detalle_despacho').html(html);
            } else {
                $('#contenido_detalle_despacho').html(
                    '<p class="text-danger">Error al obtener detalle del despacho</p>'
                );
            }
        }
    });
}

// ─── TRANSFERENCIA DE STOCK ───────────────────────────────────────────────────

function limpiar_modal_transferencia() {
    $('#sel_cliente_origen').val('');
    $('#sel_venta_origen').empty().append('<option value="">-- Primero seleccione cliente --</option>');
    $('#sel_venta_origen').prop('disabled', true);
    $('#btn-buscar-ventas').prop('disabled', true);
    $('#contenedor_productos_transf').html(
        '<div class="alert alert-light text-center py-2">' +
        '<small class="text-muted"><i class="fa fa-arrow-up"></i> Seleccione cliente origen y una venta, luego haga clic en "Cargar Productos"</small></div>'
    );
    $('#card_destino_transf').hide();
    $('#btn-confirmar-transf').hide();
    $('#sel_cliente_destino').val('');
    $('#sel_dir_destino').empty().append('<option value="">-- Seleccione cliente primero --</option>');
    window._ventas_origen = [];
}

function buscar_ventas_origen() {
    var id_venta = $('#sel_venta_origen').val();
    if (!id_venta) {
        respuesta('Seleccione una venta', 'error');
        return;
    }

    // Buscar la venta en window._ventas_origen
    var venta = null;
    if (window._ventas_origen) {
        $.each(window._ventas_origen, function (i, v) {
            if (v.id_venta == id_venta) { venta = v; return false; }
        });
    }

    if (!venta || !venta.detalles || venta.detalles.length === 0) {
        $('#contenedor_productos_transf').html(
            '<div class="alert alert-warning py-2"><i class="fa fa-warning"></i> Esta venta no tiene productos o ya fue procesada.</div>'
        );
        $('#card_destino_transf').hide();
        $('#btn-confirmar-transf').hide();
        return;
    }

    var html = '<p class="font-weight-bold text-gray-700 mb-2">' +
        'Productos de la venta <span class="badge badge-dark">' + venta.venta_correlativo + '</span> — ingrese cantidad a transferir:' +
        '</p>' +
        '<table class="table table-sm table-bordered">' +
        '<thead class="thead-light"><tr>' +
        '<th>Tipo</th><th>Medida</th>' +
        '<th class="text-center">Disponible</th>' +
        '<th class="text-center">Transferir</th>' +
        '</tr></thead><tbody>';

    $.each(venta.detalles, function (i, det) {
        html += '<tr>' +
            '<td>' + det.tipo_tubo_nombre + '</td>' +
            '<td>' + det.medida_valor + '</td>' +
            '<td class="text-center font-weight-bold">' + det.detalle_cantidad + '</td>' +
            '<td class="text-center">' +
            '<input type="number" class="form-control form-control-sm text-center transf_qty" ' +
            '       data-tipo="' + det.id_tipo_tubo + '" data-medida="' + det.id_medida + '" ' +
            '       data-max="' + det.detalle_cantidad + '" data-precio="' + det.detalle_precio + '" ' +
            '       min="0" max="' + det.detalle_cantidad + '" step="1" value="0" ' +
            '       style="width:80px; display:inline-block;">' +
            ' <small class="text-muted">/ ' + det.detalle_cantidad + '</small>' +
            '</td></tr>';
    });
    html += '</tbody></table>';

    $('#contenedor_productos_transf').html(html);
    $('#card_destino_transf').show();
    $('#btn-confirmar-transf').show();
}

function cargar_dirs_destino() {
    var id_cliente = $('#sel_cliente_destino').val();
    var sel_dir    = $('#sel_dir_destino');
    sel_dir.empty();

    if (!id_cliente) {
        sel_dir.append('<option value="">-- Seleccione cliente primero --</option>');
        return;
    }

    sel_dir.append('<option value="">-- Sin dirección específica --</option>');

    // Dirección principal del cliente
    var cliente_obj = null;
    $.each(CLIENTES_ALL, function (i, c) {
        if (c.id_cliente == id_cliente) { cliente_obj = c; return false; }
    });
    if (cliente_obj && cliente_obj.direccion) {
        sel_dir.append('<option value="' + htmlEscape(cliente_obj.direccion) + '">' +
            htmlEscape(cliente_obj.direccion) + ' (principal)</option>');
    }

    // Direcciones comerciales
    if (DIRS_CLIENTE_TRANSF && DIRS_CLIENTE_TRANSF[id_cliente]) {
        $.each(DIRS_CLIENTE_TRANSF[id_cliente], function (i, dir) {
            sel_dir.append('<option value="' + htmlEscape(dir) + '">' + htmlEscape(dir) + '</option>');
        });
    }
}

function htmlEscape(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function confirmar_transferencia() {
    var id_venta_origen    = $('#sel_venta_origen').val();
    var id_cliente_destino = $('#sel_cliente_destino').val();
    var direccion_destino  = $('#sel_dir_destino').val();
    var boton = 'btn-confirmar-transf';

    if (!id_venta_origen) {
        respuesta('Seleccione una venta origen', 'error'); return;
    }
    if (!id_cliente_destino) {
        respuesta('Seleccione un cliente destino', 'error'); return;
    }
    if ($('#sel_cliente_origen').val() === id_cliente_destino) {
        respuesta('El cliente origen y destino no pueden ser el mismo', 'error'); return;
    }

    // Armar items
    var items = [];
    $('.transf_qty').each(function () {
        var qty = parseInt($(this).val()) || 0;
        if (qty > 0) {
            var max = parseInt($(this).data('max'));
            if (qty > max) {
                $(this).val(max);
                qty = max;
            }
            items.push({
                id_tipo_tubo: $(this).data('tipo'),
                id_medida:    $(this).data('medida'),
                cantidad:     qty,
                precio:       parseFloat($(this).data('precio')) || 0
            });
        }
    });

    if (items.length === 0) {
        respuesta('Ingrese al menos una cantidad mayor a 0 para transferir', 'error'); return;
    }

    $.ajax({
        type: "POST",
        url: urlweb + "api/Despachos/transferir_stock",
        data: {
            id_venta_origen:    id_venta_origen,
            id_cliente_destino: id_cliente_destino,
            direccion_destino:  direccion_destino,
            items:              JSON.stringify(items)
        },
        dataType: 'json',
        beforeSend: function () {
            cambiar_estado_boton(boton, 'Transfiriendo...', true);
        },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-exchange\"></i> Confirmar Transferencia", false);
            switch (r.result.code) {
                case 1:
                    $('#modalTransferirStock').modal('hide');
                    respuesta('¡Transferencia ' + r.result.correlativo + ' registrada! Recargando...', 'success');
                    setTimeout(function () { location.reload(); }, 1200);
                    break;
                case 2:
                    respuesta('Error al registrar la transferencia', 'error');
                    break;
                case 3:
                    respuesta('La venta origen no fue encontrada', 'error');
                    break;
                case 6:
                    respuesta('Datos inválidos. Verifique los campos', 'error');
                    break;
                case 7:
                    respuesta('Ingrese al menos una cantidad mayor a 0', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
}
