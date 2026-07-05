/**
 * Reporte de Ventas
 */

function _vtas_fmt_date(d) {
    var mm = String(d.getMonth() + 1).padStart(2, '0');
    var dd = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + mm + '-' + dd;
}

function aplicar_periodo_vtas() {
    var p = $('#periodo_vtas').val();
    var hoy = new Date();
    var fi, ff;
    if (p === 'day') {
        fi = ff = _vtas_fmt_date(hoy);
    } else if (p === 'week') {
        var dow = hoy.getDay();
        var lun = new Date(hoy);
        lun.setDate(hoy.getDate() - (dow === 0 ? 6 : dow - 1));
        var dom = new Date(lun);
        dom.setDate(lun.getDate() + 6);
        fi = _vtas_fmt_date(lun);
        ff = _vtas_fmt_date(dom);
    } else if (p === 'month') {
        fi = _vtas_fmt_date(new Date(hoy.getFullYear(), hoy.getMonth(), 1));
        ff = _vtas_fmt_date(new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0));
    } else {
        return;
    }
    $('#fi_vtas').val(fi);
    $('#ff_vtas').val(ff);
}

function cargar_ventas_reporte() {
    var fi          = $('#fi_vtas').val();
    var ff          = $('#ff_vtas').val();
    var id_cliente  = $('#fil_cliente_vtas').val();
    var id_tipo     = $('#fil_tipo_vtas').val();

    if (!fi || !ff) {
        Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione el rango de fechas', timer: 2000, showConfirmButton: false });
        return;
    }

    $('#contenido_ventas_reporte').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i></div>');
    $('#btns_descarga_vtas').hide();

    $.post(urlweb + 'api.php?c=Reporte&a=datos_ventas_reporte',
        { fecha_inicio: fi, fecha_fin: ff, id_cliente: id_cliente, id_tipo_tubo: id_tipo },
        function (resp) {
            if (resp.result.code !== 1) {
                $('#contenido_ventas_reporte').html('<div class="alert alert-danger">Error al cargar datos.</div>');
                return;
            }

            var ventas = resp.result.data || [];

            var tipo_reporte = $('#tipo_reporte_vtas').val() || '1';

            $('#vtas_pdf_fi').val(fi);    $('#vtas_pdf_ff').val(ff);
            $('#vtas_pdf_cli').val(id_cliente); $('#vtas_pdf_tipo').val(id_tipo);
            $('#vtas_pdf_tipo_filtro').val($('#tipo_filtro_vtas').val() || '');
            $('#vtas_pdf_num_semana').val($('#tipo_filtro_vtas').val() === 'semana' ? ($('#num_semana_vtas').val() || 0) : 0);
            $('#vtas_pdf_tipo_reporte').val(tipo_reporte);
            $('#vtas_excel_fi').val(fi);  $('#vtas_excel_ff').val(ff);
            $('#vtas_excel_cli').val(id_cliente); $('#vtas_excel_tipo').val(id_tipo);
            $('#vtas_excel_num_semana').val($('#tipo_filtro_vtas').val() === 'semana' ? ($('#num_semana_vtas').val() || 0) : 0);
            $('#vtas_excel_tipo_reporte').val(tipo_reporte);
            $('#btns_descarga_vtas').show();

            if (ventas.length === 0) {
                $('#contenido_ventas_reporte').html('<div class="alert alert-light text-center">Sin ventas en el período seleccionado.</div>');
                return;
            }

            var total_general = 0;

            var html = '<div class="card shadow mb-4"><div class="card-header py-2">';
            html += '<h6 class="m-0 font-weight-bold text-primary"><i class="fa fa-shopping-cart"></i> Ventas (' + ventas.length + ')</h6>';
            html += '</div><div class="card-body p-2"><div class="table-responsive">';
            html += '<table class="table table-sm table-bordered table-hover mb-0">';
            html += '<thead class="thead-dark"><tr>';
            html += '<th>Correlativo</th><th>Fecha</th><th>Cliente</th><th>Comprobante</th>';
            html += '<th>Tipo Venta</th><th>Productos</th><th class="text-right">Total</th><th>Estado</th>';
            html += '</tr></thead><tbody>';

            ventas.forEach(function (v) {
                var prods = (v.detalles || []).map(function (d) {
                    return d.detalle_cantidad + ' ' + d.tipo_tubo_nombre + ' ' + d.medida_valor;
                }).join('<br>');
                var total = parseFloat(v.venta_total) || 0;
                total_general += total;

                var bs = 'border-radius:3px;padding:3px 7px;';
                var estado = '';
                if (!parseInt(v.venta_estado)) {
                    estado = '<span class="badge badge-secondary" style="'+bs+'">Cancelado</span>';
                } else if (parseInt(v.venta_despachada)) {
                    estado = '<span class="badge badge-success" style="'+bs+'">Despachado</span>';
                } else {
                    estado = '<span class="badge badge-warning" style="'+bs+'">Pendiente</span>';
                }
                var tipo_v = (v.venta_tipo_venta === 'credito')
                    ? '<span class="badge" style="'+bs+';background:#fd7e14;color:#fff;">CRÉDITO</span>'
                    : '<span class="badge badge-success" style="'+bs+'">CONTADO</span>';

                html += '<tr>';
                html += '<td><span class="badge badge-dark" style="'+bs+'">' + v.venta_correlativo + '</span></td>';
                html += '<td>' + _vtas_disp_fecha(v.venta_fecha) + '</td>';
                html += '<td><small>' + (v.cliente_label || '—') + '</small></td>';
                html += '<td><small>' + (v.venta_comprobante_tipo || '—').toUpperCase() + '</small></td>';
                html += '<td>' + tipo_v + '</td>';
                html += '<td><small>' + (prods || '—') + '</small></td>';
                html += '<td class="text-right">S/ ' + total.toFixed(2) + '</td>';
                html += '<td>' + estado + '</td>';
                html += '</tr>';
            });

            html += '<tr class="font-weight-bold bg-light">';
            html += '<td colspan="6">TOTAL</td>';
            html += '<td class="text-right">S/ ' + total_general.toFixed(2) + '</td>';
            html += '<td></td></tr>';

            html += '</tbody></table></div></div></div>';
            $('#contenido_ventas_reporte').html(html);
        }, 'json').fail(function () {
        $('#contenido_ventas_reporte').html('<div class="alert alert-danger">Error de conexión.</div>');
    });
}

function _vtas_disp_fecha(str) {
    if (!str) return '—';
    var p = str.split('-');
    return p.length >= 3 ? p[2] + '/' + p[1] + '/' + p[0] : str;
}

// Inicializar fechas al cargar
$(function () {
    aplicar_periodo_vtas();
});
