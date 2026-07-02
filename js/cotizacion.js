/* cotizacion.js – Módulo de Cotizaciones */

// ── Inicialización ────────────────────────────────────────────────────────────
$(document).ready(function () {
    if ($('#tablaCotizaciones').length) {
        $('#tablaCotizaciones').DataTable({
            language: { url: SERVER_COT + 'vendor/datatables/lang/Spanish.json' },
            order: [[0, 'desc']],
            pageLength: 20,
        });
    }

    // Select2 para cliente
    if (typeof $.fn.select2 !== 'undefined') {
        $('#cot_id_cliente').select2({ dropdownParent: $('#modalCotizacion') });
    }

    $('#cot_id_cliente').on('change', function () {
        var id  = $(this).val();
        var dat = (id && typeof CLIENTES_COT !== 'undefined') ? (CLIENTES_COT[id] || {}) : {};
        cot_cargar_direcciones(id, dat.direccion || '');
    });

    cot_agregar_fila(); // fila inicial
});

// ── Resetear formulario ───────────────────────────────────────────────────────
function cot_reset_form() {
    $('#formCotizacion')[0].reset();
    $('#cot_id_cliente').val('').trigger('change.select2');
    $('#cot_fecha').val(new Date().toISOString().split('T')[0]);
    $('#cot_direccion_sel').empty().append('<option value="">-- Seleccione cliente primero --</option>');
    $('#cot_direccion_custom').hide().val('');
    $('#cot_direccion_val').val('');
    $('#tbody_cot_productos').empty();
    $('#cot_total_display').text('S/ 0.00');
    cot_agregar_fila();
}

// ── Cargar direcciones del cliente (igual que ventas) ─────────────────────────
function cot_cargar_direcciones(id_cliente, dir_principal) {
    var $sel = $('#cot_direccion_sel');
    $sel.empty();
    $('#cot_direccion_custom').hide().val('');
    $('#cot_direccion_val').val('');

    if (!id_cliente) {
        $sel.append('<option value="">-- Seleccione cliente primero --</option>');
        return;
    }

    $sel.append('<option value="">Cargando...</option>').prop('disabled', true);

    $.post(SERVER_COT + 'api.php?c=Cliente&a=listar_direcciones_por_cliente',
        { id_cliente: id_cliente },
        function (resp) {
            $sel.empty().prop('disabled', false);
            $sel.append($('<option>').val('').text('-- Seleccione dirección --'));

            if (dir_principal) {
                $sel.append($('<option>').val(dir_principal).text(dir_principal + ' (Principal)'));
            }
            if (resp.result && resp.result.code === 1 && resp.result.direcciones) {
                $.each(resp.result.direcciones, function (i, d) {
                    if (d.direccion_texto !== dir_principal) {
                        $sel.append($('<option>').val(d.direccion_texto).text(d.direccion_texto));
                    }
                });
            }
            $sel.append($('<option>').val('__otra__').text('Otra dirección...'));

            if (dir_principal) {
                $sel.val(dir_principal);
                $('#cot_direccion_val').val(dir_principal);
                $('#cot_direccion_custom').attr('name', '').hide();
                $sel.attr('name', 'cotizacion_direccion');
            }
        }, 'json'
    ).fail(function () {
        $sel.empty().prop('disabled', false)
            .append('<option value="">-- Error al cargar --</option>');
    });
}

// ── Al cambiar selección de dirección ─────────────────────────────────────────
function cot_on_direccion_sel() {
    var val = $('#cot_direccion_sel').val();
    if (val === '__otra__') {
        $('#cot_direccion_custom').show().attr('name', 'cotizacion_direccion').val('').focus();
        $('#cot_direccion_sel').attr('name', '');
        $('#cot_direccion_val').val('');
    } else {
        $('#cot_direccion_custom').hide().attr('name', '').val('');
        $('#cot_direccion_sel').attr('name', 'cotizacion_direccion');
        $('#cot_direccion_val').val(val);
    }
}

// ── Agregar fila de producto ──────────────────────────────────────────────────
function cot_agregar_fila() {
    const tmpl = document.getElementById('tmpl_cot_fila');
    const clone = tmpl.content.cloneNode(true);
    $('#tbody_cot_productos').append(clone);
}

// ── Quitar fila ───────────────────────────────────────────────────────────────
function cot_quitar_fila(btn) {
    $(btn).closest('tr').remove();
    cot_actualizar_total();
}

// ── Calcular total de fila ────────────────────────────────────────────────────
function cot_calcular_fila(el) {
    const fila = $(el).closest('tr');
    const cant   = parseFloat(fila.find('[name="det_cantidad[]"]').val()) || 0;
    const precio = parseFloat(fila.find('[name="det_precio[]"]').val())   || 0;
    const total  = cant * precio;
    fila.find('.cot-fila-total').text('S/ ' + total.toFixed(2));
    cot_actualizar_total();
}

// ── Recalcular total general ──────────────────────────────────────────────────
function cot_actualizar_total() {
    let suma = 0;
    $('#tbody_cot_productos .cot-fila-total').each(function () {
        suma += parseFloat($(this).text().replace('S/ ', '')) || 0;
    });
    $('#cot_total_display').text('S/ ' + suma.toFixed(2));
}

// ── Guardar cotización ────────────────────────────────────────────────────────
function cot_guardar() {
    if (!$('#cot_id_cliente').val()) {
        return Swal.fire('Atención', 'Seleccione un cliente.', 'warning');
    }
    const filas = $('#tbody_cot_productos .cot-fila-producto');
    if (filas.length === 0) {
        return Swal.fire('Atención', 'Agregue al menos un producto.', 'warning');
    }

    let hayProducto = false;
    filas.each(function () {
        if ($(this).find('[name="det_tipo[]"]').val() && parseInt($(this).find('[name="det_cantidad[]"]').val()) > 0) {
            hayProducto = true;
        }
    });
    if (!hayProducto) {
        return Swal.fire('Atención', 'Complete los datos de al menos un producto.', 'warning');
    }

    const btn = $('#btn_guardar_cot').prop('disabled', true).text('Guardando...');
    $.post(SERVER_COT + 'api.php?c=Ventas&a=cot_guardar',
        $('#formCotizacion').serialize(),
        function (resp) {
            const r = resp.result;
            if (r.code === 1) {
                $('#modalCotizacion').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: 'Cotización guardada',
                    text: 'Correlativo: ' + r.correlativo,
                    confirmButtonText: 'OK'
                }).then(() => location.reload());
            } else {
                Swal.fire('Error', r.message || 'No se pudo guardar.', 'error');
            }
        }, 'json'
    ).always(() => btn.prop('disabled', false).html('<i class="fa fa-save"></i> Guardar Cotización'));
}

// ── Ver detalle de una cotización ─────────────────────────────────────────────
function cot_ver_detalle(id) {
    $('#detalleCotBody').html('<p class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i></p>');
    $('#detalleCotFooter').empty();
    $('#modalVerCot').modal('show');

    $.post(SERVER_COT + 'api.php?c=Ventas&a=cot_obtener',
        { id_cotizacion: id }, function (resp) {
            const r = resp.result;
            if (r.code !== 1) {
                $('#detalleCotBody').html('<p class="text-danger">Error al cargar.</p>');
                return;
            }
            const c  = r.cotizacion;
            const ds = r.detalle;
            let html = `
            <div class="row mb-3">
                <div class="col-6">
                    <p class="mb-1"><strong>Correlativo:</strong> ${c.cotizacion_correlativo}</p>
                    <p class="mb-1"><strong>Cliente:</strong> ${c.cliente_nombre}</p>
                    <p class="mb-1"><strong>Vendedor:</strong> ${c.cotizacion_vendedor || '-'}</p>
                    <p class="mb-1"><strong>Tipo Entrega:</strong> ${c.cotizacion_tipo_entrega || '-'}</p>
                    <p class="mb-1"><strong>Dirección:</strong> ${c.cotizacion_direccion || '-'}</p>
                </div>
                <div class="col-6">
                    <p class="mb-1"><strong>Fecha:</strong> ${formatFecha(c.cotizacion_fecha)}</p>
                    <p class="mb-1"><strong>Validez:</strong> ${c.cotizacion_validez} día(s)</p>
                    <p class="mb-1"><strong>Plazo Pago:</strong> ${c.cotizacion_plazo_pago}</p>
                    <p class="mb-1"><strong>Estado:</strong> <span class="badge badge-${estadoBadge(c.cotizacion_estado)}">${c.cotizacion_estado}</span></p>
                    ${c.id_venta ? `<p class="mb-1"><strong>Venta generada:</strong> #${c.id_venta}</p>` : ''}
                </div>
            </div>`;
            if (c.cotizacion_observaciones) {
                html += `<p class="mb-2 text-muted"><em>Observaciones: ${c.cotizacion_observaciones}</em></p>`;
            }
            html += `
            <table class="table table-sm table-bordered">
                <thead class="thead-dark">
                    <tr><th>#</th><th>Tipo</th><th>Medida</th><th class="text-right">Cant.</th>
                        <th class="text-right">Precio Unit.</th><th class="text-right">Total</th></tr>
                </thead><tbody>`;
            let total = 0;
            ds.forEach((d, i) => {
                total += parseFloat(d.detalle_total);
                html += `<tr>
                    <td>${i+1}</td>
                    <td>${d.tipo_tubo_nombre}</td>
                    <td>${d.medida_valor}</td>
                    <td class="text-right">${Number(d.detalle_cantidad).toLocaleString()}</td>
                    <td class="text-right">S/ ${parseFloat(d.detalle_precio).toFixed(3)}</td>
                    <td class="text-right"><strong>S/ ${parseFloat(d.detalle_total).toFixed(2)}</strong></td>
                </tr>`;
            });
            html += `</tbody><tfoot>
                <tr><td colspan="5" class="text-right font-weight-bold">TOTAL:</td>
                    <td class="text-right font-weight-bold">S/ ${total.toFixed(2)}</td></tr>
            </tfoot></table>`;
            $('#detalleCotBody').html(html);

            // Footer con botones según estado
            let footer = `<a href="${SERVER_COT}api.php?c=Ventas&a=cot_generar_pdf&id=${id}"
                            target="_blank" class="btn btn-danger">
                            <i class="fa fa-file-pdf-o"></i> PDF</a>`;
            if (c.cotizacion_estado === 'PENDIENTE') {
                footer += ` <button class="btn btn-success" onclick="$('#modalVerCot').modal('hide');cot_abrir_confirmar(${id})">
                              <i class="fa fa-check"></i> Confirmar → Venta</button>
                            <button class="btn btn-outline-danger" onclick="$('#modalVerCot').modal('hide');cot_anular(${id},'${c.cotizacion_correlativo}')">
                              <i class="fa fa-times"></i> Anular</button>`;
            }
            footer += ` <button class="btn btn-secondary" data-dismiss="modal">Cerrar</button>`;
            $('#detalleCotFooter').html(footer);
        }, 'json');
}

// ── Abrir modal de confirmación ───────────────────────────────────────────────
function cot_abrir_confirmar(id) {
    $('#confirm_id_cotizacion').val(id);
    $('#confirm_venta_fecha').val(new Date().toISOString().split('T')[0]);
    $('#confirm_fecha_despacho').val(new Date().toISOString().split('T')[0]);
    $('#confirm_comprobante').val('boleta');
    $('#confirm_tipo_venta').val('Normal');
    $('#confirm_celular, #confirm_whatsapp').val('');
    $('#modalConfirmarCot').modal('show');
}

// ── Ejecutar confirmación ─────────────────────────────────────────────────────
function cot_ejecutar_confirmar() {
    const id = $('#confirm_id_cotizacion').val();
    Swal.fire({
        title: '¿Confirmar cotización?',
        text: 'Se creará la venta y se descontará el stock.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#1cc88a',
        cancelButtonText: 'No',
        confirmButtonText: 'Sí, confirmar',
    }).then(result => {
        if (!result.isConfirmed) return;
        $.post(SERVER_COT + 'api.php?c=Ventas&a=cot_confirmar', {
            id_cotizacion:          id,
            venta_fecha:            $('#confirm_venta_fecha').val(),
            venta_fecha_despacho:   $('#confirm_fecha_despacho').val(),
            venta_comprobante_tipo: $('#confirm_comprobante').val(),
            venta_tipo_venta:       $('#confirm_tipo_venta').val(),
            venta_celular:          $('#confirm_celular').val(),
            venta_whatsapp:         $('#confirm_whatsapp').val(),
        }, function (resp) {
            const r = resp.result;
            if (r.code === 1) {
                $('#modalConfirmarCot').modal('hide');
                Swal.fire({
                    icon: 'success',
                    title: '¡Venta creada!',
                    html: `Correlativo de venta: <strong>${r.correlativo_venta}</strong>`,
                    confirmButtonText: 'OK'
                }).then(() => location.reload());
            } else {
                Swal.fire('Error', r.message || 'No se pudo confirmar.', 'error');
            }
        }, 'json');
    });
}

// ── Anular cotización ─────────────────────────────────────────────────────────
function cot_anular(id, correlativo) {
    Swal.fire({
        title: '¿Anular cotización?',
        text: correlativo + ' quedará como ANULADA y no se podrá reactivar.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74a3b',
        cancelButtonText: 'No',
        confirmButtonText: 'Sí, anular',
    }).then(result => {
        if (!result.isConfirmed) return;
        $.post(SERVER_COT + 'api.php?c=Ventas&a=cot_anular',
            { id_cotizacion: id }, function (resp) {
                if (resp.result.code === 1) {
                    Swal.fire('Anulada', 'La cotización fue anulada.', 'success')
                        .then(() => location.reload());
                } else {
                    Swal.fire('Error', 'No se pudo anular.', 'error');
                }
            }, 'json');
    });
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function formatFecha(f) {
    if (!f) return '-';
    const p = f.split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : f;
}

function estadoBadge(estado) {
    const m = { 'PENDIENTE': 'warning', 'CONFIRMADO': 'success', 'ANULADO': 'danger' };
    return m[estado] || 'secondary';
}
