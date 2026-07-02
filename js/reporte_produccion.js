/**
 * Reporte de Producción
 */

function _fmt_date(d) {
    var mm = String(d.getMonth() + 1).padStart(2, '0');
    var dd = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + mm + '-' + dd;
}

function aplicar_periodo_prod() {
    var p = $('#periodo_prod').val();
    var hoy = new Date();
    var fi, ff;
    if (p === 'day') {
        fi = ff = _fmt_date(hoy);
    } else if (p === 'week') {
        var dow = hoy.getDay();
        var lun = new Date(hoy);
        lun.setDate(hoy.getDate() - (dow === 0 ? 6 : dow - 1));
        var dom = new Date(lun);
        dom.setDate(lun.getDate() + 6);
        fi = _fmt_date(lun);
        ff = _fmt_date(dom);
    } else if (p === 'month') {
        fi = _fmt_date(new Date(hoy.getFullYear(), hoy.getMonth(), 1));
        ff = _fmt_date(new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0));
    } else {
        return;
    }
    $('#fi_prod').val(fi);
    $('#ff_prod').val(ff);
}

function cargar_produccion() {
    var fi = $('#fi_prod').val();
    var ff = $('#ff_prod').val();
    if (!fi || !ff) {
        Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione el rango de fechas', timer: 2000, showConfirmButton: false });
        return;
    }

    $('#contenido_produccion').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i></div>');
    $('#btns_descarga_prod').hide();

    $.post(urlweb + 'api.php?c=Reporte&a=datos_produccion', { fecha_inicio: fi, fecha_fin: ff }, function (resp) {
        if (resp.result.code !== 1) {
            $('#contenido_produccion').html('<div class="alert alert-danger">Error al cargar datos.</div>');
            return;
        }

        var procesos = resp.result.data || [];

        $('#prod_pdf_fi').val(fi);   $('#prod_pdf_ff').val(ff);
        $('#prod_excel_fi').val(fi); $('#prod_excel_ff').val(ff);
        $('#btns_descarga_prod').show();

        if (procesos.length === 0) {
            $('#contenido_produccion').html('<div class="alert alert-light text-center">Sin procesos en el período seleccionado.</div>');
            return;
        }

        var total_und = 0, total_kg = 0, total_merma = 0;

        var html = '<div class="card shadow mb-4"><div class="card-header py-2">';
        html += '<h6 class="m-0 font-weight-bold text-primary"><i class="fa fa-industry"></i> Procesos productivos (' + procesos.length + ')</h6>';
        html += '</div><div class="card-body p-2"><div class="table-responsive">';
        html += '<table class="table table-sm table-bordered table-hover mb-0">';
        html += '<thead class="thead-dark"><tr>';
        html += '<th>Línea</th><th>Fecha</th><th>Encendido</th><th>Inicio</th><th>Fin</th>';
        html += '<th>Responsable</th><th>Productos</th><th class="text-right">Und.</th><th class="text-right">Kg prod.</th><th class="text-right">Merma kg</th><th>Estado</th>';
        html += '</tr></thead><tbody>';

        procesos.forEach(function (p) {
            var detalles = p.detalles || [];
            var prods = detalles.map(function (d) {
                return d.detalle_cantidad + ' ' + d.tipo_tubo_nombre + ' ' + d.medida_valor;
            }).join('<br>');
            var und  = detalles.reduce(function (a, d) { return a + (parseFloat(d.detalle_cantidad) || 0); }, 0);
            var kg   = detalles.reduce(function (a, d) { return a + (parseFloat(d.detalle_cantidad_kg) || 0); }, 0);
            var merma = detalles.reduce(function (a, d) { return a + (parseFloat(d.detalle_merma_kg) || 0); }, 0);
            total_und   += und;
            total_kg    += kg;
            total_merma += merma;

            var confirmado = parseInt(p.proceso_confirmado);
            var estado = confirmado
                ? '<span style="display:inline-flex;align-items:center;gap:4px;background:#1cc88a;color:#fff;padding:4px 10px;border-radius:4px;font-size:11px;font-weight:700;letter-spacing:.5px;"><i class="fa fa-check-circle"></i> CONFIRMADO</span>'
                : '<span style="display:inline-flex;align-items:center;gap:4px;background:#f6a608;color:#fff;padding:4px 10px;border-radius:4px;font-size:11px;font-weight:700;letter-spacing:.5px;"><i class="fa fa-clock-o"></i> PENDIENTE</span>';
            var tr_style = confirmado ? ' style="background:#f0fff8;"' : ' style="background:#fffbf0;"';

            html += '<tr' + tr_style + '>';
            html += '<td class="text-center"><span class="badge badge-dark">L' + p.proceso_linea + '</span></td>';
            html += '<td>' + _disp_fecha(p.proceso_fecha) + '</td>';
            html += '<td>' + (p.proceso_hora_encendido ? p.proceso_hora_encendido.substring(0,5) : '—') + '</td>';
            html += '<td>' + (p.proceso_hora_inicio    ? p.proceso_hora_inicio.substring(0,5)    : '—') + '</td>';
            html += '<td>' + (p.proceso_hora_fin       ? p.proceso_hora_fin.substring(0,5)       : '—') + '</td>';
            html += '<td><small>' + (p.usuario_nombre || '—') + '</small></td>';
            html += '<td><small>' + (prods || '—') + '</small></td>';
            html += '<td class="text-right">' + und.toFixed(0) + '</td>';
            html += '<td class="text-right">' + kg.toFixed(2) + '</td>';
            html += '<td class="text-right">' + merma.toFixed(2) + '</td>';
            html += '<td>' + estado + '</td>';
            html += '</tr>';
        });

        html += '<tr class="font-weight-bold bg-light">';
        html += '<td colspan="7">TOTALES</td>';
        html += '<td class="text-right">' + total_und.toFixed(0) + '</td>';
        html += '<td class="text-right">' + total_kg.toFixed(2) + '</td>';
        html += '<td class="text-right">' + total_merma.toFixed(2) + '</td>';
        html += '<td></td></tr>';

        html += '</tbody></table></div></div></div>';
        $('#contenido_produccion').html(html);
    }, 'json').fail(function () {
        $('#contenido_produccion').html('<div class="alert alert-danger">Error de conexión.</div>');
    });
}

function _disp_fecha(str) {
    if (!str) return '—';
    var p = str.split('-');
    return p.length >= 3 ? p[2] + '/' + p[1] + '/' + p[0] : str;
}

// Inicializar fechas al cargar
$(function () {
    aplicar_periodo_prod();
});
