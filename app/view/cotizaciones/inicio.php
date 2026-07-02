<?php /** Vista Cotizaciones - Sistema PVC */ ?>

<?php
// Datos inyectados para JS
$clientes_js = [];
foreach ($clientes as $c) {
    $clientes_js[$c->id_cliente] = [
        'nombre'    => $c->cliente_razon_social ?: ($c->cliente_nombre . ' ' . $c->cliente_apellidos),
        'direccion' => $c->cliente_direccion ?? '',
        'telefono'  => $c->cliente_telefono_1 ?? '',
    ];
}
$stock_js = [];
foreach ($stock_disponible as $s) {
    $key = $s->id_tipo_tubo . '_' . $s->id_medida;
    $stock_js[$key] = $s->stock_cantidad;
}
?>
<script>
const CLIENTES_COT = <?= json_encode($clientes_js) ?>;
const STOCK_COT    = <?= json_encode($stock_js) ?>;
const SERVER_COT   = '<?= _SERVER_ ?>';
</script>

<!-- ── MODAL NUEVA COTIZACIÓN ─────────────────────────────────────────────── -->
<div class="modal fade" id="modalCotizacion" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-file-text-o"></i> Nueva Cotización</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="post" id="formCotizacion">
                <div class="modal-body">
                    <div class="row">
                        <!-- ── IZQUIERDA ── -->
                        <div class="col-lg-6">
                            <p style="border-bottom:2px solid #4e73df;color:#4e73df;font-size:15px;font-weight:600;">
                                Información del Cliente
                            </p>
                            <div class="form-group">
                                <label class="col-form-label font-weight-bold">Cliente</label>
                                <select class="form-control" id="cot_id_cliente" name="id_cliente">
                                    <option value="">-- Seleccione un cliente --</option>
                                    <?php foreach ($clientes as $c): ?>
                                        <option value="<?= $c->id_cliente ?>">
                                            <?= $c->cliente_razon_social ?: ($c->cliente_nombre . ' ' . $c->cliente_apellidos) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Tipo de Entrega</label>
                                        <select class="form-control" id="cot_tipo_entrega" name="cotizacion_tipo_entrega">
                                            <option value="">Seleccionar...</option>
                                            <option value="Puesto en obra">PUESTO EN OBRA</option>
                                            <option value="Recojo en fábrica">RECOJO EN FÁBRICA</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Dirección de Entrega</label>
                                        <select class="form-control" id="cot_direccion_sel" onchange="cot_on_direccion_sel()">
                                            <option value="">-- Seleccione cliente primero --</option>
                                        </select>
                                        <input type="text" class="form-control mt-1" id="cot_direccion_custom"
                                               name="cotizacion_direccion" placeholder="Ingrese dirección..." style="display:none">
                                        <input type="hidden" id="cot_direccion_val">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Vendedor</label>
                                        <select class="form-control" id="cot_vendedor" name="cotizacion_vendedor">
                                            <option value="">Seleccionar...</option>
                                            <option>OF - Hillary</option>
                                            <option>OF - Jafet</option>
                                            <option>AD - Gian Pier</option>
                                            <option>AD - Juan Carlos</option>
                                            <option>AD - Michael</option>
                                            <option>AD - Zenaida</option>
                                            <option>PL - Robertina</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Plazo de Pago</label>
                                        <select class="form-control" id="cot_plazo_pago" name="cotizacion_plazo_pago">
                                            <option value="CONTADO">CONTADO</option>
                                            <option value="7 días">7 DÍAS</option>
                                            <option value="15 días">15 DÍAS</option>
                                            <option value="30 días">30 DÍAS</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Fecha Cotización</label>
                                        <input type="date" class="form-control" id="cot_fecha" name="cotizacion_fecha"
                                               value="<?= date('Y-m-d') ?>">
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Validez (días)</label>
                                        <input type="number" class="form-control" id="cot_validez" name="cotizacion_validez"
                                               value="1" min="1" max="365">
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-form-label font-weight-bold">Observaciones / Términos de pago</label>
                                <textarea class="form-control" id="cot_observaciones" name="cotizacion_observaciones"
                                          rows="2" placeholder="Pago inmediato..." maxlength="300"></textarea>
                            </div>
                        </div>

                        <!-- ── DERECHA: Productos ── -->
                        <div class="col-lg-6">
                            <p style="border-bottom:2px solid #1cc88a;color:#1cc88a;font-size:15px;font-weight:600;">
                                Productos a Cotizar
                            </p>
                            <table class="table table-sm table-bordered" id="tbl_cot_productos">
                                <thead style="background:#343a40;color:#fff;font-size:12px;">
                                    <tr>
                                        <th>Tipo</th>
                                        <th>Medida</th>
                                        <th>Cant.</th>
                                        <th>Precio Unit. (S/)</th>
                                        <th>Total</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="tbody_cot_productos">
                                    <!-- filas dinámicas -->
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="6">
                                            <button type="button" class="btn btn-sm btn-outline-success w-100"
                                                    onclick="cot_agregar_fila()">
                                                <i class="fa fa-plus"></i> Agregar producto
                                            </button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-right font-weight-bold">TOTAL:</td>
                                        <td colspan="2" class="font-weight-bold text-right" id="cot_total_display">S/ 0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-close"></i> Cerrar
                    </button>
                    <button type="button" class="btn btn-primary" id="btn_guardar_cot" onclick="cot_guardar()">
                        <i class="fa fa-save"></i> Guardar Cotización
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ── MODAL VER DETALLE / CONFIRMAR ─────────────────────────────────────── -->
<div class="modal fade" id="modalVerCot" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fa fa-eye"></i> Detalle de Cotización</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="detalleCotBody">
                <!-- cargado por JS -->
            </div>
            <div class="modal-footer" id="detalleCotFooter">
            </div>
        </div>
    </div>
</div>

<!-- ── MODAL CONFIRMAR (datos de venta) ──────────────────────────────────── -->
<div class="modal fade" id="modalConfirmarCot" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fa fa-check-circle"></i> Confirmar Cotización → Crear Venta</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="confirm_id_cotizacion">
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Fecha de Venta</label>
                            <input type="date" class="form-control" id="confirm_venta_fecha" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Fecha de Despacho</label>
                            <input type="date" class="form-control" id="confirm_fecha_despacho" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Comprobante</label>
                            <select class="form-control" id="confirm_comprobante">
                                <option value="boleta">Boleta</option>
                                <option value="factura">Factura</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Tipo de Venta</label>
                            <select class="form-control" id="confirm_tipo_venta">
                                <option value="Normal">Normal</option>
                                <option value="Crédito">Crédito</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label class="font-weight-bold">Celular</label>
                            <input type="text" class="form-control" id="confirm_celular" maxlength="9" placeholder="9XXXXXXXX">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label class="font-weight-bold">WhatsApp</label>
                            <input type="text" class="form-control" id="confirm_whatsapp" maxlength="9" placeholder="9XXXXXXXX">
                        </div>
                    </div>
                </div>
                <div class="alert alert-warning" style="font-size:13px;">
                    <i class="fa fa-exclamation-triangle"></i>
                    Al confirmar se creará la venta automáticamente y se descontará el stock.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" onclick="cot_ejecutar_confirmar()">
                    <i class="fa fa-check"></i> Confirmar y Crear Venta
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ── CONTENIDO PRINCIPAL ───────────────────────────────────────────────── -->
<div class="container-fluid">

    <!-- Breadcrumb -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fa fa-file-text-o text-primary"></i> Cotizaciones
        </h1>
        <button class="btn btn-primary shadow-sm" data-toggle="modal" data-target="#modalCotizacion"
                onclick="cot_reset_form()">
            <i class="fa fa-plus fa-sm text-white-50"></i> Nueva Cotización
        </button>
    </div>

    <!-- Tarjetas resumen -->
    <div class="row mb-4">
        <?php
        $pendientes  = 0; $confirmadas = 0; $anuladas = 0; $total_cot = 0;
        foreach ($cotizaciones as $c) {
            if ($c->cotizacion_estado === 'PENDIENTE')  $pendientes++;
            if ($c->cotizacion_estado === 'CONFIRMADO') { $confirmadas++; $total_cot += $c->cotizacion_total; }
            if ($c->cotizacion_estado === 'ANULADO')    $anuladas++;
        }
        $cards = [
            ['color'=>'warning', 'icon'=>'fa-clock-o',    'label'=>'Pendientes',   'val'=>$pendientes],
            ['color'=>'success', 'icon'=>'fa-check',       'label'=>'Confirmadas',  'val'=>$confirmadas],
            ['color'=>'danger',  'icon'=>'fa-times-circle','label'=>'Anuladas',     'val'=>$anuladas],
            ['color'=>'info',    'icon'=>'fa-money',       'label'=>'Total Confirmado', 'val'=>'S/ '.number_format($total_cot,2)],
        ];
        foreach ($cards as $card): ?>
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-<?= $card['color'] ?> shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-<?= $card['color'] ?> text-uppercase mb-1">
                                <?= $card['label'] ?>
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $card['val'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fa <?= $card['icon'] ?> fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tabla de cotizaciones -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fa fa-list"></i> Lista de Cotizaciones
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="tablaCotizaciones" width="100%">
                    <thead class="thead-dark">
                        <tr>
                            <th>#</th>
                            <th>Correlativo</th>
                            <th>Cliente</th>
                            <th>Fecha</th>
                            <th>Vendedor</th>
                            <th>Plazo Pago</th>
                            <th>Total</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cotizaciones as $c): ?>
                        <tr>
                            <td><?= $c->id_cotizacion ?></td>
                            <td><strong><?= htmlspecialchars($c->cotizacion_correlativo) ?></strong></td>
                            <td><?= htmlspecialchars($c->cliente_nombre) ?></td>
                            <td><?= $c->cotizacion_fecha ? date('d/m/Y', strtotime($c->cotizacion_fecha)) : '-' ?></td>
                            <td><?= htmlspecialchars($c->cotizacion_vendedor ?? '-') ?></td>
                            <td><?= htmlspecialchars($c->cotizacion_plazo_pago ?? 'CONTADO') ?></td>
                            <td class="text-right"><strong>S/ <?= number_format($c->cotizacion_total, 2) ?></strong></td>
                            <td>
                                <?= $c->cotizacion_estado ?>
                                <?php if ($c->cotizacion_estado === 'CONFIRMADO' && $c->id_venta): ?>
                                <br><small class="text-muted">Venta #<?= $c->id_venta ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <!-- PDF -->
                                    <a href="<?= _SERVER_ ?>api.php?c=Ventas&a=cot_generar_pdf&id=<?= $c->id_cotizacion ?>"
                                       target="_blank" class="btn btn-sm btn-danger" title="Ver PDF">
                                        <i class="fa fa-file-pdf-o"></i>
                                    </a>
                                    <!-- Ver detalle -->
                                    <button class="btn btn-sm btn-info" title="Ver detalle"
                                            onclick="cot_ver_detalle(<?= $c->id_cotizacion ?>)">
                                        <i class="fa fa-eye"></i>
                                    </button>
                                    <?php if ($c->cotizacion_estado === 'PENDIENTE'): ?>
                                    <!-- Confirmar -->
                                    <button class="btn btn-sm btn-success" title="Confirmar → Venta"
                                            onclick="cot_abrir_confirmar(<?= $c->id_cotizacion ?>)">
                                        <i class="fa fa-check"></i>
                                    </button>
                                    <!-- Anular -->
                                    <button class="btn btn-sm btn-danger" title="Anular"
                                            onclick="cot_anular(<?= $c->id_cotizacion ?>, '<?= htmlspecialchars($c->cotizacion_correlativo) ?>')">
                                        <i class="fa fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Template de fila de producto (oculto) -->
<template id="tmpl_cot_fila">
    <tr class="cot-fila-producto">
        <td>
            <select class="form-control form-control-sm" name="det_tipo[]" onchange="cot_calcular_fila(this)">
                <option value="">--</option>
                <?php foreach ($tipos_tubo as $t): ?>
                <option value="<?= $t->id_tipo_tubo ?>"><?= htmlspecialchars($t->tipo_tubo_nombre) ?></option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <select class="form-control form-control-sm" name="det_medida[]" onchange="cot_calcular_fila(this)">
                <option value="">--</option>
                <?php foreach ($stock_disponible as $s): ?>
                <option value="<?= $s->id_medida ?>"
                        data-tipo="<?= $s->id_tipo_tubo ?>"
                        data-stock="<?= $s->stock_cantidad ?>">
                    <?= htmlspecialchars($s->medida_valor) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td>
            <input type="number" class="form-control form-control-sm" name="det_cantidad[]"
                   min="1" value="1" onchange="cot_calcular_fila(this)" style="width:70px">
        </td>
        <td>
            <input type="number" class="form-control form-control-sm" name="det_precio[]"
                   min="0" step="0.001" value="0" onchange="cot_calcular_fila(this)" style="width:90px">
        </td>
        <td class="cot-fila-total text-right align-middle font-weight-bold">S/ 0.00</td>
        <td>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="cot_quitar_fila(this)">
                <i class="fa fa-trash"></i>
            </button>
        </td>
    </tr>
</template>

<script src="<?= _SERVER_ ?>js/cotizacion.js"></script>
