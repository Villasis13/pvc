var fila_producto_index = 0;
var fila_pago_index     = 0;

// ─── INIT ─────────────────────────────────────────────────────────────────────
$(document).ready(function () {
    inicializar_fechas_venta();
    actualizar_serie_correlativo();
    agregar_fila_pago(); // empieza con una fila de pago

    $('#id_cliente').on('change', function () {
        var id  = $(this).val();
        var dat = (typeof CLIENTES_DATA !== 'undefined' && id) ? (CLIENTES_DATA[id] || {}) : {};
        $('#venta_celular').val((dat.telefono_1  || '').replace(/\D/g, '').substring(0, 9));
        $('#venta_whatsapp').val((dat.telefono_2 || '').replace(/\D/g, '').substring(0, 9));
        cargar_direcciones_cliente(id, dat.direccion || '');
    });

});

function cargar_direcciones_cliente(id_cliente, dir_principal) {
    var $sel = $('#venta_direccion_sel');
    $sel.empty();
    $('#venta_direccion_custom').hide().val('');
    $('#venta_direccion').val('');

    if (!id_cliente) {
        $sel.append('<option value="">-- Seleccione cliente primero --</option>');
        return;
    }

    $sel.append('<option value="">Cargando direcciones...</option>').prop('disabled', true);

    $.post(urlweb + 'api/Cliente/listar_direcciones_por_cliente', { id_cliente: id_cliente }, function (resp) {
        $sel.empty().prop('disabled', false);
        $sel.append($('<option>').val('').text('-- Seleccione dirección --'));

        if (dir_principal) {
            $sel.append($('<option>').val(dir_principal).text(dir_principal + ' (Principal)'));
        }

        if (resp.code === 1 && resp.direcciones && resp.direcciones.length > 0) {
            $.each(resp.direcciones, function (i, d) {
                if (d.direccion_texto !== dir_principal) {
                    $sel.append($('<option>').val(d.direccion_texto).text(d.direccion_texto));
                }
            });
        }

        if (dir_principal) {
            $sel.val(dir_principal);
            $('#venta_direccion').val(dir_principal);
        }
    }, 'json').fail(function () {
        $sel.empty().prop('disabled', false);
        $sel.append($('<option>').val('').text('-- Error al cargar --'));
    });
}

function on_direccion_sel_change() {
    $('#venta_direccion').val($('#venta_direccion_sel').val() || '');
}

function inicializar_fechas_venta() {
    var hoy  = new Date();
    var anio = hoy.getFullYear();
    var mes  = String(hoy.getMonth() + 1).padStart(2, '0');
    var dia  = String(hoy.getDate()).padStart(2, '0');
    var hoy_str = anio + '-' + mes + '-' + dia;
    $('#venta_fecha').val(hoy_str);
    $('#venta_fecha_despacho').val(hoy_str);
}

// ─── CONTADO / CRÉDITO ────────────────────────────────────────────────────────
function toggle_tipo_venta() {
    var tipo = $('#venta_tipo_venta').val();
    if (tipo === 'credito') {
        $('#bloque_pagos').hide();
    } else {
        $('#bloque_pagos').show();
    }
}

// ─── SERIE Y CORRELATIVO ──────────────────────────────────────────────────────
function actualizar_serie_correlativo() {
    var tipo = $('#venta_comprobante').val();
    if (tipo === 'factura') {
        $('#venta_serie').val('E001');
        $('#venta_correlativo_display').val(CORRELATIVO_FACTURA);
        $('#venta_comprobante_tipo').val('factura');
    } else {
        $('#venta_serie').val('B001');
        $('#venta_correlativo_display').val(CORRELATIVO_BOLETA);
        $('#venta_comprobante_tipo').val('boleta');
    }
}

// ─── PAGOS DINÁMICOS ──────────────────────────────────────────────────────────
function agregar_fila_pago() {
    var idx = fila_pago_index++;

    var opts_tipo =
        '<option value="">Seleccionar...</option>' +
        '<option value="EFECTIVO">EFECTIVO</option>' +
        '<option value="YAPE">YAPE</option>' +
        '<option value="PLIN">PLIN</option>' +
        '<option value="DEPÓSITO">DEPÓSITO</option>' +
        '<option value="TRANSFERENCIA">TRANSFERENCIA</option>' +
        '<option value="TARJETA DE DÉBITO">TARJETA DE DÉBITO</option>' +
        '<option value="TARJETA DE CRÉDITO">TARJETA DE CRÉDITO</option>';

    var opts_banco = '<option value="">-- Seleccione banco --</option>';
    if (typeof BANCOS_DATA !== 'undefined') {
        $.each(BANCOS_DATA, function (i, b) {
            opts_banco += '<option value="' + b.id_banco + '">' + b.banco_nombre_comercial + '</option>';
        });
    }
    opts_banco += '<option value="0">OTRO</option>';

    var html =
        '<div class="mb-2" id="fila_pago_' + idx + '">' +
        '  <div class="input-group">' +
        '    <select class="form-control form-control-sm" name="pago_tipo[]"' +
        '            onchange="on_tipo_pago_change(this,' + idx + ')">' +
        opts_tipo +
        '    </select>' +
        '    <input type="number" class="form-control form-control-sm text-right inp_monto_pago"' +
        '           name="pago_monto[]" min="0.01" step="0.01" placeholder="0.00"' +
        '           oninput="calcular_suma_pagos()">' +
        '    <div class="input-group-append">' +
        '      <span class="input-group-text text-muted small">S/</span>' +
        '      <button type="button" class="btn btn-danger btn-sm"' +
        '              onclick="quitar_fila_pago(' + idx + ')">' +
        '        <i class="fa fa-times"></i>' +
        '      </button>' +
        '    </div>' +
        '  </div>' +
        '  <select class="form-control form-control-sm mt-1" id="banco_pago_' + idx + '" name="pago_banco[]"' +
        '          style="display:none;" onchange="on_banco_pago_change(this,' + idx + ')">' +
        opts_banco +
        '  </select>' +
        '  <input type="text" class="form-control form-control-sm mt-1" id="banco_otro_' + idx + '"' +
        '         name="pago_banco_nombre[]" placeholder="Escriba el nombre del banco..."' +
        '         maxlength="100" style="display:none;">' +
        '</div>';

    $('#contenedor_pagos').append(html);
}

function on_tipo_pago_change(el, idx) {
    var tipo   = $(el).val();
    var $banco = $('#banco_pago_' + idx);
    var $otro  = $('#banco_otro_' + idx);
    if (tipo && tipo !== 'EFECTIVO') {
        $banco.show();
    } else {
        $banco.hide().val('');
        $otro.hide().val('');
    }
}

function on_banco_pago_change(el, idx) {
    var val   = $(el).val();
    var $otro = $('#banco_otro_' + idx);
    if (val === '0') {
        $otro.show().focus();
    } else {
        $otro.hide().val('');
    }
}

function quitar_fila_pago(idx) {
    if ($('#contenedor_pagos > div').length <= 1) {
        respuesta('Debe haber al menos un pago', 'error');
        return;
    }
    $('#fila_pago_' + idx).remove();
    calcular_suma_pagos();
}

function calcular_suma_pagos() {
    var suma = 0;
    $('.inp_monto_pago').each(function () {
        suma += parseFloat($(this).val()) || 0;
    });
    $('#label_suma_pagos').text(suma.toFixed(2));
}

// ─── PRODUCTOS DINÁMICOS ──────────────────────────────────────────────────────
function agregar_fila_producto() {
    var idx = fila_producto_index++;

    var opts_tipo = '<option value="">-- Tipo --</option>';
    $.each(TIPOS_TUBO_VENTA, function (i, t) {
        opts_tipo += '<option value="' + t.id_tipo_tubo + '"' +
            ' data-nombre="' + t.tipo_tubo_nombre + '">' +
            t.tipo_tubo_nombre + '</option>';
    });

    var html =
        '<div class="border rounded p-2 mb-2" id="fila_prod_' + idx + '">' +
        '  <div class="d-flex justify-content-between align-items-center mb-1">' +
        '    <small class="font-weight-bold text-primary">Producto #' + (idx + 1) + '</small>' +
        '    <button type="button" class="btn btn-xs btn-danger"' +
        '            onclick="quitar_fila_producto(' + idx + ')">' +
        '      <i class="fa fa-times"></i>' +
        '    </button>' +
        '  </div>' +
        '  <div class="row">' +
        '    <div class="col-3">' +
        '      <label class="small">Tipo de Tubo</label>' +
        '      <select class="form-control form-control-sm" name="det_tipo[]"' +
        '              onchange="actualizar_medidas_producto(this,' + idx + ')" required>' +
        opts_tipo +
        '      </select>' +
        '    </div>' +
        '    <div class="col-3">' +
        '      <label class="small">Medida</label>' +
        '      <select class="form-control form-control-sm" name="det_medida[]"' +
        '              id="sel_medida_' + idx + '"' +
        '              onchange="actualizar_precio_sugerido(' + idx + ')" required>' +
        '        <option value="">-- Medida --</option>' +
        '      </select>' +
        '    </div>' +
        '    <div class="col-2">' +
        '      <label class="small">Cantidad</label>' +
        '      <input type="number" class="form-control form-control-sm text-center inp_cantidad_prod"' +
        '             name="det_cantidad[]" id="inp_cant_' + idx + '"' +
        '             min="1" step="1" placeholder="0" required' +
        '             oninput="calcular_total_venta()">' +
        '    </div>' +
        '    <div class="col-2">' +
        '      <label class="small">Precio unit.</label>' +
        '      <div class="input-group input-group-sm">' +
        '        <div class="input-group-prepend"><span class="input-group-text">S/</span></div>' +
        '        <input type="number" class="form-control form-control-sm text-right inp_precio_prod"' +
        '               name="det_precio[]" id="inp_precio_' + idx + '"' +
        '               min="0" step="0.01" placeholder="0.00" required' +
        '               oninput="calcular_total_venta()">' +
        '      </div>' +
        '    </div>' +
        '    <div class="col-2">' +
        '      <label class="small">Subtotal</label>' +
        '      <div class="input-group input-group-sm">' +
        '        <div class="input-group-prepend"><span class="input-group-text">S/</span></div>' +
        '        <input type="text" class="form-control form-control-sm text-right bg-light"' +
        '               id="inp_subtotal_' + idx + '" readonly placeholder="0.00">' +
        '      </div>' +
        '    </div>' +
        '  </div>' +
        '  <small class="text-muted" id="hint_stock_' + idx + '"></small>' +
        '</div>';

    $('#contenedor_productos').append(html);
    $('#msg_sin_productos').hide();
}

function quitar_fila_producto(idx) {
    $('#fila_prod_' + idx).remove();
    if ($('#contenedor_productos .border').length === 0) {
        $('#msg_sin_productos').show();
    }
    calcular_total_venta();
}

function actualizar_medidas_producto(select_tipo, idx) {
    var nombre = $(select_tipo).find('option:selected').data('nombre') || '';
    var config = CONFIG_TIPO_MEDIDA[nombre] || { medidas: [], precios: {} };
    var sel    = $('#sel_medida_' + idx);

    sel.empty().append('<option value="">-- Medida --</option>');

    $.each(config.medidas, function (i, m) {
        var id_tipo = $(select_tipo).val();
        var stock   = obtener_stock(id_tipo, m);
        var label   = m + (stock !== null ? ' (stock: ' + stock + ')' : '');
        sel.append($('<option>').val(m).text(label));
    });

    $('#inp_precio_' + idx).val('');
    $('#inp_subtotal_' + idx).val('');
    $('#hint_stock_' + idx).html('');
    calcular_total_venta();
}

function actualizar_precio_sugerido(idx) {
    var sel_tipo  = $('#fila_prod_' + idx + ' select[name="det_tipo[]"]');
    var nombre    = sel_tipo.find('option:selected').data('nombre') || '';
    var medida    = $('#sel_medida_' + idx).val() || '';
    var id_tipo   = sel_tipo.val();

    var precio = (CONFIG_TIPO_MEDIDA[nombre] || { precios: {} }).precios[medida] || 0;
    $('#inp_precio_' + idx).val(precio > 0 ? precio.toFixed(2) : '');

    var stock = obtener_stock(id_tipo, medida);
    if (stock !== null) {
        $('#hint_stock_' + idx).html(
            '<i class="fa fa-cubes"></i> Stock disponible: <strong>' + stock + '</strong> und'
        );
        $('#inp_cant_' + idx).attr('max', stock);
    } else {
        $('#hint_stock_' + idx).html('');
    }
    calcular_total_venta();
}

function obtener_stock(id_tipo, medida_valor) {
    var resultado = null;
    $.each(STOCK_DISPONIBLE, function (i, s) {
        if (String(s.id_tipo_tubo) === String(id_tipo) && s.medida_valor === medida_valor) {
            resultado = s.stock_cantidad;
            return false;
        }
    });
    return resultado;
}

function calcular_total_venta() {
    var total = 0;
    $('#contenedor_productos .border').each(function () {
        var cant   = parseFloat($(this).find('.inp_cantidad_prod').val()) || 0;
        var precio = parseFloat($(this).find('.inp_precio_prod').val())  || 0;
        var sub    = cant * precio;
        var idx    = $(this).attr('id').replace('fila_prod_', '');
        $('#inp_subtotal_' + idx).val(sub > 0 ? sub.toFixed(2) : '');
        total += sub;
    });
    $('#label_total_venta').text(total.toFixed(2));
}

// ─── GUARDAR VENTA ────────────────────────────────────────────────────────────
$("#gestionarVenta").on('submit', function (e) {
    e.preventDefault();
    var valor = true;
    var boton = "btn-guardar-venta";

    valor = validar_campo_vacio('id_cliente',           $('#id_cliente').val(),           valor);
    valor = validar_campo_vacio('venta_fecha',          $('#venta_fecha').val(),          valor);
    valor = validar_campo_vacio('venta_fecha_despacho', $('#venta_fecha_despacho').val(), valor);

    if (!valor) return;

    // Validar pagos solo si es contado
    var tipo_venta = $('#venta_tipo_venta').val();
    if (tipo_venta === 'contado') {
        var pagos_invalidos = false;
        $('#contenedor_pagos > div[id^="fila_pago_"]').each(function () {
            var tipo  = $(this).find('select[name="pago_tipo[]"]').val();
            var monto = parseFloat($(this).find('input[name="pago_monto[]"]').val()) || 0;
            var banco = $(this).find('select[name="pago_banco[]"]').val();
            $(this).find('select, input').css('border', '');
            if (!tipo || monto <= 0) {
                pagos_invalidos = true;
                $(this).find('select[name="pago_tipo[]"], input[name="pago_monto[]"]').css('border', 'solid red');
            } else if (tipo !== 'EFECTIVO' && !banco) {
                pagos_invalidos = true;
                $(this).find('select[name="pago_banco[]"]').css('border', 'solid red');
            } else if (banco === '0' && !$(this).find('input[name="pago_banco_nombre[]"]').val().trim()) {
                pagos_invalidos = true;
                $(this).find('input[name="pago_banco_nombre[]"]').css('border', 'solid red');
            }
        });
        if (pagos_invalidos) {
            respuesta('Complete todos los campos de pago (tipo, monto y banco si aplica)', 'error');
            return;
        }
    }

    // Validar productos
    if ($('#contenedor_productos .border').length === 0) {
        respuesta('Agregue al menos un producto para continuar', 'error');
        return;
    }

    var campos_vacios  = false;
    var stock_excedido = false;
    $('#contenedor_productos .border').each(function () {
        var cant   = parseInt($(this).find('.inp_cantidad_prod').val())  || 0;
        var precio = parseFloat($(this).find('.inp_precio_prod').val())  || 0;
        var max    = parseInt($(this).find('.inp_cantidad_prod').attr('max')) || 999999;

        if (cant <= 0 || precio <= 0) campos_vacios = true;
        if (cant > max) {
            stock_excedido = true;
            $(this).find('.inp_cantidad_prod').css('border', 'solid red');
        } else {
            $(this).find('.inp_cantidad_prod').css('border', '');
        }
    });

    if (campos_vacios)  { respuesta('Todos los productos deben tener cantidad y precio válidos', 'error'); return; }
    if (stock_excedido) { respuesta('Hay productos que superan el stock disponible', 'error'); return; }

    $.ajax({
        type: "POST",
        url: urlweb + "api/ventas/guardar_nueva_venta",
        data: new FormData(this),
        contentType: false,
        cache: false,
        processData: false,
        dataType: 'json',
        beforeSend: function () { cambiar_estado_boton(boton, 'Registrando...', true); },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-save fa-sm text-white-50\"></i> Registrar Venta", false);
            switch (r.result.code) {
                case 1:
                    $('#modalVenta').modal('hide');
                    respuesta('¡Venta ' + r.result.correlativo + ' registrada! Recargando...', 'success');
                    setTimeout(function () { location.reload(); }, 1200);
                    break;
                case 2:  respuesta('Error al registrar la venta', 'error'); break;
                case 6:  respuesta('Datos inválidos. Verifique los campos', 'error'); break;
                case 7:  respuesta('Stock insuficiente para uno o más productos', 'error'); break;
                case 8:  respuesta('Debe seleccionar al menos un producto', 'error'); break;
                default: respuesta('¡Algo catastrófico ha ocurrido!', 'error'); break;
            }
        }
    });
});

// ─── VER DETALLE ──────────────────────────────────────────────────────────────
function ver_detalle_venta(id_venta) {
    $('#contenido_detalle_venta').html(
        '<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando...</div>'
    );
    $('#label_correlativo_modal').html('');

    $.ajax({
        type: "POST",
        url: urlweb + "api/ventas/obtener_detalle_venta",
        data: "id_venta=" + id_venta,
        dataType: 'json',
        success: function (r) {
            if (r.result.code === 1) {
                var v    = r.result.venta;
                var det  = r.result.detalles;
                var pagos = r.result.pagos;

                $('#label_correlativo_modal').html(v.venta_correlativo || '');

                var html =
                    '<div class="row mb-2">' +
                    '  <div class="col-6"><small class="text-muted">Cliente:</small><br><strong>' +
                    (v.cliente_razon_social || (v.cliente_nombre + ' ' + v.cliente_apellidos)) +
                    '</strong></div>' +
                    '  <div class="col-3"><small class="text-muted">Fecha venta:</small><br><strong>' + v.venta_fecha + '</strong></div>' +
                    '  <div class="col-3"><small class="text-muted">F. Despacho:</small><br><strong>' + v.venta_fecha_despacho + '</strong></div>' +
                    '</div>' +
                    '<div class="row mb-2">' +
                    '  <div class="col-4"><small class="text-muted">Vendedor:</small><br><strong>' + (v.venta_vendedor || '—') + '</strong></div>' +
                    '  <div class="col-4"><small class="text-muted">Tipo Entrega:</small><br><strong>' + (v.venta_tipo_entrega || '—') + '</strong></div>' +
                    '  <div class="col-4"><small class="text-muted">Distrito:</small><br><strong>' + (v.venta_distrito || '—') + '</strong></div>' +
                    '</div>' +
                    '<div class="row mb-3">' +
                    '  <div class="col-6"><small class="text-muted">Dirección:</small><br><strong>' + (v.venta_direccion || '—') + '</strong></div>' +
                    '  <div class="col-3"><small class="text-muted">Tipo Venta:</small><br><strong>' + (v.venta_tipo_venta || 'contado').toUpperCase() + '</strong></div>' +
                    '  <div class="col-3"><small class="text-muted">Total:</small><br><strong>S/ ' + parseFloat(v.venta_total || 0).toFixed(2) + '</strong></div>' +
                    '</div>';

                // Tabla productos
                html += '<p class="font-weight-bold mb-1">Productos</p>' +
                    '<table class="table table-sm table-bordered mb-3">' +
                    '<thead class="thead-light"><tr><th>Tipo</th><th>Medida</th>' +
                    '<th class="text-center">Cantidad</th><th class="text-right">Precio</th>' +
                    '<th class="text-right">Subtotal</th></tr></thead><tbody>';

                var total_prod = 0;
                if (det.length === 0) {
                    html += '<tr><td colspan="5" class="text-center text-muted">Sin detalle</td></tr>';
                } else {
                    $.each(det, function (i, d) {
                        var sub = parseFloat(d.detalle_cantidad) * parseFloat(d.detalle_precio || 0);
                        total_prod += sub;
                        html += '<tr>' +
                            '<td><span class="badge badge-primary">' + d.tipo_tubo_nombre + '</span></td>' +
                            '<td>' + d.medida_valor + '</td>' +
                            '<td class="text-center">' + d.detalle_cantidad + '</td>' +
                            '<td class="text-right">S/ ' + parseFloat(d.detalle_precio || 0).toFixed(2) + '</td>' +
                            '<td class="text-right">S/ ' + sub.toFixed(2) + '</td></tr>';
                    });
                    html += '<tr><td colspan="4" class="text-right font-weight-bold">Total:</td>' +
                        '<td class="text-right font-weight-bold">S/ ' + total_prod.toFixed(2) + '</td></tr>';
                }
                html += '</tbody></table>';

                // Tabla pagos
                if (pagos && pagos.length > 0) {
                    html += '<p class="font-weight-bold mb-1">Pagos</p>' +
                        '<table class="table table-sm table-bordered">' +
                        '<thead class="thead-light"><tr><th>Tipo de Pago</th><th class="text-right">Monto</th></tr></thead><tbody>';
                    var total_pago = 0;
                    $.each(pagos, function (i, p) {
                        total_pago += parseFloat(p.pago_monto || 0);
                        html += '<tr><td>' + p.pago_tipo + '</td>' +
                            '<td class="text-right">S/ ' + parseFloat(p.pago_monto).toFixed(2) + '</td></tr>';
                    });
                    html += '<tr><td class="text-right font-weight-bold">Total pagado:</td>' +
                        '<td class="text-right font-weight-bold">S/ ' + total_pago.toFixed(2) + '</td></tr>' +
                        '</tbody></table>';
                }

                $('#contenido_detalle_venta').html(html);
            } else {
                $('#contenido_detalle_venta').html('<p class="text-danger">Error al obtener detalle</p>');
            }
        }
    });
}

// ─── PDF / RECIBO ─────────────────────────────────────────────────────────────
function abrir_pdf_venta(id_venta) {
    window.open(urlweb + 'api.php?c=Ventas&a=generar_pdf_venta&tipo=comprobante&id_venta=' + id_venta, '_blank');
}
function abrir_recibo_venta(id_venta) {
    window.open(urlweb + 'api.php?c=Ventas&a=generar_pdf_venta&tipo=recibo&id_venta=' + id_venta, '_blank');
}

// ─── ELIMINAR VENTA ───────────────────────────────────────────────────────────
function preparar_eliminar_venta(id_venta) {
    $('#id_venta_eliminar').val(id_venta);
    $('#clave_eliminar_venta').val('');
}
function confirmar_eliminar_venta() {
    var id_venta = $('#id_venta_eliminar').val();
    var clave    = $('#clave_eliminar_venta').val();
    if (!clave) {
        respuesta('Ingrese la clave de aprobación', 'error');
        return;
    }
    $.ajax({
        type: 'POST',
        url: urlweb + 'api/ventas/eliminar_venta',
        data: { id_venta: id_venta, clave_eliminar: clave },
        dataType: 'json',
        beforeSend: function() { $('#clave_eliminar_venta').prop('disabled', true); },
        success: function(r) {
            $('#clave_eliminar_venta').prop('disabled', false);
            if (r.result.code === 1) {
                $('#modalEliminarVenta').modal('hide');
                respuesta('Venta anulada correctamente', 'success');
                setTimeout(function() { location.reload(); }, 1200);
            } else if (r.result.code === 3) {
                respuesta('Clave incorrecta', 'error');
                $('#clave_eliminar_venta').val('').focus();
            } else {
                respuesta(r.result.message || 'Error al anular la venta', 'error');
            }
        },
        error: function() {
            $('#clave_eliminar_venta').prop('disabled', false);
            respuesta('Error de conexión', 'error');
        }
    });
}

// ─── LIMPIAR FORMULARIO ───────────────────────────────────────────────────────
function limpiar_formulario_venta() {
    $('#id_cliente').val('').trigger('change');
    inicializar_fechas_venta();
    $('#venta_direccion_sel').empty().append('<option value="">-- Seleccione cliente primero --</option>');
    $('#venta_direccion').val('');
    $('#venta_distrito').val('');
    $('#venta_vendedor').val('');
    $('#venta_tipo_entrega').val('');
    $('#venta_observaciones').val('');
    $('#venta_celular').val('');
    $('#venta_whatsapp').val('');
    $('#venta_tipo_venta').val('contado');
    $('#bloque_pagos').show();
    $('#venta_comprobante').val('boleta');
    actualizar_serie_correlativo();

    // Limpiar pagos
    $('#contenedor_pagos').empty();
    fila_pago_index = 0;
    agregar_fila_pago();
    $('#label_suma_pagos').text('0.00');

    // Limpiar productos
    $('#contenedor_productos').empty();
    $('#msg_sin_productos').show();
    fila_producto_index = 0;
    $('#label_total_venta').text('0.00');
}