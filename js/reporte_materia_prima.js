/**
 * Reporte Consumo Materia Prima
 */

function _mp_fmt_date(d) {
    var mm = String(d.getMonth() + 1).padStart(2, '0');
    var dd = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + mm + '-' + dd;
}

function aplicar_periodo_mp() {
    var p = $('#periodo_mp').val();
    var hoy = new Date();
    var fi, ff;
    if (p === 'day') {
        fi = ff = _mp_fmt_date(hoy);
    } else if (p === 'week') {
        var dow = hoy.getDay();
        var lun = new Date(hoy);
        lun.setDate(hoy.getDate() - (dow === 0 ? 6 : dow - 1));
        var dom = new Date(lun);
        dom.setDate(lun.getDate() + 6);
        fi = _mp_fmt_date(lun);
        ff = _mp_fmt_date(dom);
    } else if (p === 'month') {
        fi = _mp_fmt_date(new Date(hoy.getFullYear(), hoy.getMonth(), 1));
        ff = _mp_fmt_date(new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0));
    } else {
        return;
    }
    $('#fi_mp').val(fi);
    $('#ff_mp').val(ff);
}

function cargar_materia_prima() {
    var fi = $('#fi_mp').val();
    var ff = $('#ff_mp').val();
    if (!fi || !ff) {
        Swal.fire({ icon: 'warning', title: 'Atención', text: 'Seleccione el rango de fechas', timer: 2000, showConfirmButton: false });
        return;
    }

    $('#contenido_materia_prima').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i></div>');
    $('#btns_descarga_mp').hide();

    $.post(urlweb + 'api.php?c=Reporte&a=datos_materia_prima', { fecha_inicio: fi, fecha_fin: ff }, function (resp) {
        if (resp.result.code !== 1) {
            $('#contenido_materia_prima').html('<div class="alert alert-danger">Error al cargar datos.</div>');
            return;
        }

        var movimientos = resp.result.data || [];

        $('#mp_pdf_fi').val(fi);   $('#mp_pdf_ff').val(ff);
        $('#mp_excel_fi').val(fi); $('#mp_excel_ff').val(ff);
        $('#btns_descarga_mp').show();

        if (movimientos.length === 0) {
            $('#contenido_materia_prima').html('<div class="alert alert-light text-center">Sin movimientos en el período seleccionado.</div>');
            return;
        }

        var html = _mp_build_tabla('Compras de Materia Prima', 'text-primary', 'fa-cubes', movimientos);

        $('#contenido_materia_prima').html(html);
    }, 'json').fail(function () {
        $('#contenido_materia_prima').html('<div class="alert alert-danger">Error de conexión.</div>');
    });
}

function _mp_build_tabla(titulo, cls, icono, lista) {
    var html = '<div class="card shadow mb-4"><div class="card-header py-2">';
    html += '<h6 class="m-0 font-weight-bold ' + cls + '"><i class="fa ' + icono + '"></i> ' + titulo + ' (' + lista.length + ')</h6>';
    html += '</div><div class="card-body p-2"><div class="table-responsive">';

    if (lista.length === 0) {
        html += '<p class="text-muted text-center py-2">Sin registros.</p>';
        html += '</div></div></div>';
        return html;
    }

    html += '<table class="table table-sm table-bordered table-hover mb-0">';
    html += '<thead class="thead-dark"><tr>';
    html += '<th>Fecha</th><th>Hora</th><th>Tipo</th><th>Proveedor</th><th>Responsable</th><th>Materiales</th>';
    html += '</tr></thead><tbody>';

    lista.forEach(function (m) {
        var mats = (m.detalles || []).map(function (d) {
            return d.detalle_cantidad + ' ' + d.materia_prima_abreviatura + ' (' + d.materia_prima_nombre + ')';
        }).join('<br>');

        html += '<tr>';
        html += '<td>' + _mp_disp_fecha(m.movimiento_fecha) + '</td>';
        html += '<td>' + (m.movimiento_hora ? m.movimiento_hora.substring(0, 5) : '—') + '</td>';
        html += '<td><small>' + (m.movimiento_tipo || '—') + '</small></td>';
        html += '<td><small>' + (m.proveedor_nombre || '—') + '</small></td>';
        html += '<td><small>' + (m.usuario_nombre || '—') + '</small></td>';
        html += '<td><small>' + (mats || '—') + '</small></td>';
        html += '</tr>';
    });

    html += '</tbody></table></div></div></div>';
    return html;
}

function _mp_disp_fecha(str) {
    if (!str) return '—';
    var p = str.split('-');
    return p.length >= 3 ? p[2] + '/' + p[1] + '/' + p[0] : str;
}

// Inicializar fechas al cargar
$(function () {
    aplicar_periodo_mp();
});
