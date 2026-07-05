/**
 * Reporte Time Life Cliente
 */

// ─── FILTROS DE FECHA ─────────────────────────────────────────────────────────
function obtener_filtro_fechas_tl() {
    return {
        fecha_inicio: $('#tl_fecha_inicio').val() || '',
        fecha_fin:    $('#tl_fecha_fin').val()    || ''
    };
}

function fechas_defecto_tl() {
    var hoy = new Date();
    var pad = function(n) { return String(n).padStart(2, '0'); };
    var inicio_mes = hoy.getFullYear() + '-' + pad(hoy.getMonth() + 1) + '-01';
    var hoy_str    = hoy.getFullYear() + '-' + pad(hoy.getMonth() + 1) + '-' + pad(hoy.getDate());
    return { inicio: inicio_mes, fin: hoy_str };
}

function limpiar_filtros_tl() {
    $('#sel_cliente_tl').val('').trigger('change.select2');
    var def = fechas_defecto_tl();
    $('#tl_fecha_inicio').val(def.inicio);
    $('#tl_fecha_fin').val(def.fin);
    cargar_resumen_todos();
}

// ─── RESUMEN TODOS LOS CLIENTES ──────────────────────────────────────────────
function cargar_resumen_todos() {
    $('#contenido_time_life').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i><div class="mt-2 text-muted small">Cargando clientes...</div></div>');
    $('#btns_descarga_tl').hide();

    $.post(urlweb + 'api.php?c=Reporte&a=resumen_todos_clientes_tl', obtener_filtro_fechas_tl(), function(resp) {
        if (resp.result.code !== 1) {
            $('#contenido_time_life').html('<div class="alert alert-danger">Error al cargar datos.</div>');
            return;
        }
        var lista = resp.result.data || [];
        var bs = 'border-radius:3px;padding:2px 6px;font-size:10px;';

        var html = '<div class="card shadow mb-4"><div class="card-header py-2 d-flex justify-content-between align-items-center">';
        html += '<h6 class="m-0 font-weight-bold text-primary"><i class="fa fa-users"></i> Todos los Clientes (' + lista.length + ')</h6>';
        html += '<small class="text-muted">Haga clic en un cliente para ver su historial completo</small>';
        html += '</div><div class="card-body p-2"><div class="table-responsive">';
        html += '<input type="text" id="filtro_tabla_clientes" class="form-control form-control-sm mb-2" placeholder="Buscar cliente..." oninput="filtrar_tabla_clientes()">';
        html += '<table class="table table-sm table-bordered table-hover mb-0" id="tabla_resumen_clientes">';
        html += '<thead class="thead-dark"><tr>';
        html += '<th>#</th><th>Cliente</th><th class="text-center">Ventas</th>';
        html += '<th class="text-center">Pendientes</th><th class="text-center">Despachadas</th>';
        html += '<th class="text-center">Anuladas</th><th class="text-right">Monto Total</th>';
        html += '<th>Última Venta</th><th class="text-center">Acción</th>';
        html += '</tr></thead><tbody id="tbody_resumen_clientes">';

        if (lista.length === 0) {
            html += '<tr><td colspan="9" class="text-center text-muted">Sin clientes registrados</td></tr>';
        } else {
            lista.forEach(function(c, idx) {
                var pendBadge  = parseInt(c.ventas_pendientes)  > 0 ? '<span class="badge badge-warning text-dark" style="'+bs+'">'+c.ventas_pendientes+'</span>'  : '<span class="text-muted">0</span>';
                var desBadge   = parseInt(c.ventas_despachadas) > 0 ? '<span class="badge badge-success" style="'+bs+'">'+c.ventas_despachadas+'</span>'  : '<span class="text-muted">0</span>';
                var anuBadge   = parseInt(c.ventas_anuladas)    > 0 ? '<span class="badge badge-danger" style="'+bs+'">'+c.ventas_anuladas+'</span>'    : '<span class="text-muted">0</span>';
                var ultVenta   = c.ultima_venta ? formatear_fecha(c.ultima_venta) : '<span class="text-muted">—</span>';
                html += '<tr data-nombre="' + (c.cliente_label || '').toLowerCase() + '">';
                html += '<td class="text-muted" style="font-size:10px;">' + (idx+1) + '</td>';
                html += '<td><strong>' + htmlEscape(c.cliente_label) + '</strong></td>';
                html += '<td class="text-center"><span class="badge badge-secondary" style="'+bs+'">'+c.total_ventas+'</span></td>';
                html += '<td class="text-center">' + pendBadge  + '</td>';
                html += '<td class="text-center">' + desBadge   + '</td>';
                html += '<td class="text-center">' + anuBadge   + '</td>';
                html += '<td class="text-right font-weight-bold">S/ ' + parseFloat(c.monto_total).toFixed(2) + '</td>';
                html += '<td>' + ultVenta + '</td>';
                html += '<td class="text-center"><button class="btn btn-xs btn-primary" onclick="seleccionar_cliente_tl(' + c.id_cliente + ',\'' + htmlEscape(c.cliente_label).replace(/'/g,'\\\'') + '\')"><i class="fa fa-eye"></i> Ver</button></td>';
                html += '</tr>';
            });
        }
        html += '</tbody></table></div></div></div>';
        $('#contenido_time_life').html(html);
    }, 'json').fail(function() {
        $('#contenido_time_life').html('<div class="alert alert-danger">Error de conexión.</div>');
    });
}

function filtrar_tabla_clientes() {
    var q = $('#filtro_tabla_clientes').val().toLowerCase();
    $('#tbody_resumen_clientes tr').each(function() {
        var nombre = $(this).data('nombre') || '';
        $(this).toggle(nombre.indexOf(q) >= 0);
    });
}

function seleccionar_cliente_tl(id_cliente, label) {
    $('#sel_cliente_tl').val(id_cliente).trigger('change.select2');
    cargar_time_life_por_id(id_cliente);
}

function htmlEscape(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ─── DETALLE UN CLIENTE ───────────────────────────────────────────────────────
function cargar_time_life() {
    var id_cliente = $('#sel_cliente_tl').val();
    if (!id_cliente) {
        cargar_resumen_todos();
        return;
    }
    cargar_time_life_por_id(id_cliente);
}

function cargar_time_life_por_id(id_cliente) {
    $('#contenido_time_life').html('<div class="text-center py-4"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i></div>');
    $('#btns_descarga_tl').hide();

    var filtro = obtener_filtro_fechas_tl();
    var params = Object.assign({ id_cliente: id_cliente }, filtro);

    $.post(urlweb + 'api.php?c=Reporte&a=datos_time_life', params, function(resp) {
        if (resp.result.code !== 1) {
            $('#contenido_time_life').html('<div class="alert alert-danger">Error al cargar datos.</div>');
            return;
        }
        var d         = resp.result.data;
        var ventas    = d.ventas    || [];
        var despachos = d.despachos || [];
        var pagos     = d.pagos     || [];
        var label     = d.cliente ? (d.cliente.cliente_label || '') : '';

        $('#tl_pdf_cliente').val(id_cliente);
        $('#tl_excel_cliente').val(id_cliente);
        $('#tl_pdf_fecha_inicio').val(filtro.fecha_inicio);
        $('#tl_pdf_fecha_fin').val(filtro.fecha_fin);
        $('#tl_excel_fecha_inicio').val(filtro.fecha_inicio);
        $('#tl_excel_fecha_fin').val(filtro.fecha_fin);
        $('#btns_descarga_tl').show();

        var html = '';

        // ── Header con nombre y botón volver
        html += '<div class="d-flex justify-content-between align-items-center mb-3">';
        html += '<h5 class="font-weight-bold text-primary mb-0"><i class="fa fa-user-circle"></i> ' + htmlEscape(label) + '</h5>';
        html += '<button class="btn btn-sm btn-secondary" onclick="cargar_resumen_todos()"><i class="fa fa-arrow-left"></i> Volver a la lista</button>';
        html += '</div>';

        // ── Ventas
        html += '<div class="card shadow mb-4"><div class="card-header py-2 d-flex justify-content-between align-items-center">';
        html += '<h6 class="m-0 font-weight-bold text-primary"><i class="fa fa-shopping-cart"></i> Ventas (' + ventas.length + ')</h6>';
        html += '</div><div class="card-body p-2"><div class="table-responsive">';
        if (ventas.length === 0) {
            html += '<p class="text-muted text-center py-2">Sin ventas registradas.</p>';
        } else {
            html += '<table class="table table-sm table-bordered table-hover mb-0">';
            html += '<thead class="thead-dark"><tr><th>Correlativo</th><th>Fecha</th><th>F. Despacho</th><th>Productos</th><th>Total</th><th>Estado</th></tr></thead><tbody>';
            var total_v = 0;
            ventas.forEach(function (v) {
                var prods = (v.detalles || []).map(function (det) {
                    return det.detalle_cantidad + ' ' + det.tipo_tubo_nombre + ' ' + det.medida_valor;
                }).join(', ');
                total_v += parseFloat(v.venta_total) || 0;
                var bs = 'border-radius:3px;padding:3px 7px;';
                var estado = '';
                if (!parseInt(v.venta_estado)) {
                    estado = '<span class="badge badge-secondary" style="'+bs+'">Cancelado</span>';
                } else if (parseInt(v.venta_despachada)) {
                    estado = '<span class="badge badge-success" style="'+bs+'">Despachado</span>';
                } else {
                    estado = '<span class="badge badge-warning" style="'+bs+'">Pendiente</span>';
                }
                html += '<tr>';
                html += '<td><span class="badge badge-dark" style="'+bs+'">' + v.venta_correlativo + '</span></td>';
                html += '<td>' + formatear_fecha(v.venta_fecha) + '</td>';
                html += '<td>' + (v.venta_fecha_despacho ? formatear_fecha(v.venta_fecha_despacho) : '—') + '</td>';
                html += '<td><small>' + (prods || '—') + '</small></td>';
                html += '<td>S/ ' + parseFloat(v.venta_total).toFixed(2) + '</td>';
                html += '<td>' + estado + '</td></tr>';
            });
            html += '<tr class="font-weight-bold bg-light"><td colspan="4">TOTAL</td><td>S/ ' + total_v.toFixed(2) + '</td><td></td></tr>';
            html += '</tbody></table>';
        }
        html += '</div></div></div>';

        // ── Despachos
        html += '<div class="card shadow mb-4"><div class="card-header py-2">';
        html += '<h6 class="m-0 font-weight-bold text-success"><i class="fa fa-truck"></i> Despachos (' + despachos.length + ')</h6>';
        html += '</div><div class="card-body p-2"><div class="table-responsive">';
        if (despachos.length === 0) {
            html += '<p class="text-muted text-center py-2">Sin despachos registrados.</p>';
        } else {
            html += '<table class="table table-sm table-bordered table-hover mb-0">';
            html += '<thead class="thead-dark"><tr><th>Correlativo</th><th>Fecha</th><th>Venta</th><th>Transportista</th><th>Dirección</th></tr></thead><tbody>';
            despachos.forEach(function (dep) {
                html += '<tr>';
                html += '<td><span class="badge badge-dark" style="border-radius:3px;padding:3px 7px;">' + dep.despacho_correlativo + '</span></td>';
                html += '<td>' + formatear_fecha(dep.despacho_fecha) + '</td>';
                html += '<td>' + dep.venta_correlativo + '</td>';
                html += '<td>' + (dep.despacho_transportista || '—') + '</td>';
                html += '<td><small>' + (dep.detalle_direccion || '—') + '</small></td></tr>';
            });
            html += '</tbody></table>';
        }
        html += '</div></div></div>';

        // ── Pagos
        if (pagos.length > 0) {
            html += '<div class="card shadow mb-4"><div class="card-header py-2">';
            html += '<h6 class="m-0 font-weight-bold text-info"><i class="fa fa-money"></i> Pagos (' + pagos.length + ')</h6>';
            html += '</div><div class="card-body p-2"><div class="table-responsive">';
            html += '<table class="table table-sm table-bordered table-hover mb-0">';
            html += '<thead class="thead-dark"><tr><th>Venta</th><th>Tipo</th><th>Monto</th><th>Fecha</th></tr></thead><tbody>';
            var total_p = 0;
            pagos.forEach(function (pg) {
                total_p += parseFloat(pg.pago_monto) || 0;
                html += '<tr>';
                html += '<td>' + pg.venta_correlativo + '</td>';
                html += '<td>' + pg.pago_tipo + '</td>';
                html += '<td>S/ ' + parseFloat(pg.pago_monto).toFixed(2) + '</td>';
                html += '<td>' + formatear_fecha_hora(pg.pago_creacion) + '</td></tr>';
            });
            html += '<tr class="font-weight-bold bg-light"><td colspan="2">TOTAL PAGOS</td><td>S/ ' + total_p.toFixed(2) + '</td><td></td></tr>';
            html += '</tbody></table>';
            html += '</div></div></div>';
        }

        $('#contenido_time_life').html(html);
    }, 'json').fail(function () {
        $('#contenido_time_life').html('<div class="alert alert-danger">Error de conexión.</div>');
    });
}

function formatear_fecha(str) {
    if (!str) return '—';
    var p = str.split('-');
    if (p.length < 3) return str;
    return p[2] + '/' + p[1] + '/' + p[0];
}

function formatear_fecha_hora(str) {
    if (!str) return '—';
    return formatear_fecha(str.split(' ')[0]) + (str.split(' ')[1] ? ' ' + str.split(' ')[1].substring(0, 5) : '');
}
