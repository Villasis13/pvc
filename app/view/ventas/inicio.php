<?php /** Vista Ventas - Sistema PVC */ ?>

<!-- Modal Registrar Venta -->
<div class="modal fade" id="modalVenta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fa fa-shopping-cart"></i> Registrar Venta
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="post" id="gestionarVenta">
                <div class="modal-body">
                    <div class="row">

                        <!-- ── IZQUIERDA: Entrega ── -->
                        <div class="col-lg-6">
                            <p style="border-bottom:2px solid #1cc88a;color:#1cc88a;font-size:15px;font-weight:600;">
                                Información de Entrega
                            </p>

                            <div class="form-group">
                                <label class="col-form-label font-weight-bold">Cliente</label>
                                <select class="form-control" id="id_cliente" name="id_cliente">
                                    <option value="">-- Seleccione un cliente --</option>
                                    <?php foreach ($clientes as $c): ?>
                                        <option value="<?= $c->id_cliente; ?>">
                                            <?= $c->cliente_razon_social
                                                ?: ($c->cliente_nombre . ' ' . $c->cliente_apellidos); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Dirección de Entrega</label>
                                        <select class="form-control" id="venta_direccion_sel"
                                                onchange="on_direccion_sel_change()">
                                            <option value="">-- Seleccione cliente primero --</option>
                                        </select>
                                        <input type="hidden" name="venta_direccion" id="venta_direccion">
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Distrito</label>
                                        <select class="form-control" id="venta_distrito" name="venta_distrito">
                                            <option value="">Seleccionar...</option>
                                            <option value="Punchana">Punchana</option>
                                            <option value="Punchana-Puerto">Punchana-Puerto</option>
                                            <option value="Iquitos">Iquitos</option>
                                            <option value="Belén">Belén</option>
                                            <option value="San Juan-Quiñones">San Juan-Quiñones</option>
                                            <option value="San Juan-Participación">San Juan-Participación</option>
                                            <option value="San Juan-Terminal">San Juan-Terminal</option>
                                            <option value="San Juan-Carretera">San Juan-Carretera</option>
                                            <option value="San Juan-Nauta">San Juan-Nauta</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Vendedor</label>
                                        <select class="form-control" id="venta_vendedor" name="venta_vendedor">
                                            <option value="">Seleccionar...</option>
                                            <option value="OF - Hillary">OF - Hillary</option>
                                            <option value="OF - Jafet">OF - Jafet</option>
                                            <option value="AD - Gian Pier">AD - Gian Pier</option>
                                            <option value="AD - Juan Carlos">AD - Juan Carlos</option>
                                            <option value="AD - Michael">AD - Michael</option>
                                            <option value="AD - Zenaida">AD - Zenaida</option>
                                            <option value="PL - Robertina">PL - Robertina</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Tipo Entrega</label>
                                        <select class="form-control" id="venta_tipo_entrega" name="venta_tipo_entrega">
                                            <option value="">Seleccionar...</option>
                                            <option value="Puesto en obra">PUESTO EN OBRA</option>
                                            <option value="Recojo en fábrica">RECOJO EN FÁBRICA</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-form-label font-weight-bold">Observaciones</label>
                                <textarea class="form-control" id="venta_observaciones"
                                          name="venta_observaciones" rows="2"
                                          maxlength="250" placeholder="Observaciones..."></textarea>
                            </div>

                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label">N° Celular</label>
                                        <input class="form-control" type="text"
                                               id="venta_celular" name="venta_celular"
                                               maxlength="9" placeholder="">
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label">N° Whatsapp</label>
                                        <input class="form-control" type="text"
                                               id="venta_whatsapp" name="venta_whatsapp"
                                               maxlength="9" placeholder="">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ── DERECHA: Fechas, comprobante y pago ── -->
                        <div class="col-lg-6">
                            <p style="border-bottom:2px solid #1cc88a;color:#1cc88a;font-size:15px;font-weight:600;">
                                Fechas y Pago
                            </p>

                            <div class="row">
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Fecha de Venta</label>
                                        <input class="form-control" type="date"
                                               id="venta_fecha" name="venta_fecha">
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Fecha Tentativa Despacho</label>
                                        <input class="form-control" type="date"
                                               id="venta_fecha_despacho" name="venta_fecha_despacho">
                                    </div>
                                </div>
                            </div>

                            <!-- Contado / Crédito -->
                            <div class="form-group">
                                <label class="col-form-label font-weight-bold">Tipo de Venta</label>
                                <select class="form-control" id="venta_tipo_venta"
                                        name="venta_tipo_venta"
                                        onchange="toggle_tipo_venta()">
                                    <option value="contado">CONTADO</option>
                                    <option value="credito">CRÉDITO</option>
                                </select>
                            </div>

                            <!-- Bloque pagos (se oculta si crédito) -->
                            <div id="bloque_pagos">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="col-form-label font-weight-bold mb-0">Pagos</label>
                                    <button type="button" class="btn btn-sm btn-success"
                                            onclick="agregar_fila_pago()">
                                        <i class="fa fa-plus"></i> Agregar pago
                                    </button>
                                </div>
                                <div id="contenedor_pagos"></div>
                                <div class="text-right mt-1">
                                    <small>Suma pagos: <strong>S/ <span id="label_suma_pagos">0.00</span></strong></small>
                                </div>
                            </div>

                            <!-- Comprobante -->
                            <div class="row mt-3">
                                <div class="col-4">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Comprobante</label>
                                        <select class="form-control" id="venta_comprobante"
                                                name="venta_comprobante"
                                                onchange="actualizar_serie_correlativo()">
                                            <option value="boleta">BOLETA</option>
                                            <option value="factura">FACTURA</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Serie</label>
                                        <input class="form-control" type="text"
                                               id="venta_serie" name="venta_serie"
                                               value="B001" maxlength="10">
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="form-group">
                                        <label class="col-form-label font-weight-bold">Correlativo</label>
                                        <input class="form-control bg-light" type="text"
                                               id="venta_correlativo_display"
                                               value="<?= (int)$correlativo_boleta; ?>"
                                               readonly>
                                        <input type="hidden" name="venta_comprobante_tipo" id="venta_comprobante_tipo" value="boleta">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- ── PRODUCTOS ── -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <p class="font-weight-bold text-gray-700 mb-0">
                            Productos a Vender
                        </p>
                        <button type="button" class="btn btn-info btn-sm"
                                onclick="agregar_fila_producto()">
                            <i class="fa fa-plus"></i> Agregar Producto
                        </button>
                    </div>

                    <div id="contenedor_productos">
                        <div id="msg_sin_productos" class="alert alert-warning py-2">
                            <i class="fa fa-info-circle"></i>
                            Agregue al menos un producto para continuar.
                        </div>
                    </div>

                    <div class="text-right mt-2">
                        <strong>Total productos: S/ <span id="label_total_venta">0.00</span></strong>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-close"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-success" id="btn-guardar-venta">
                        <i class="fa fa-save fa-sm text-white-50"></i> Registrar Venta
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Eliminar Venta (requiere clave) -->
<div class="modal fade" id="modalEliminarVenta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fa fa-trash"></i> Eliminar Venta</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="id_venta_eliminar">
                <p class="text-muted small mb-2">Esta acción <strong>anula</strong> la venta y restaura el stock. Ingrese la clave de aprobación para continuar.</p>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Clave de Aprobación</label>
                    <input type="password" class="form-control" id="clave_eliminar_venta"
                           placeholder="Ingrese clave..." maxlength="20" autocomplete="off">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                    <i class="fa fa-close"></i> Cancelar
                </button>
                <button type="button" class="btn btn-danger btn-sm" onclick="confirmar_eliminar_venta()">
                    <i class="fa fa-trash"></i> Confirmar Eliminación
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detalle Venta -->
<div class="modal fade" id="modalDetalleVenta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    Detalle de Venta — <span id="label_correlativo_modal"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="contenido_detalle_venta">
                <div class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fa fa-close"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?= $_SESSION['controlador'] . '/' . $_SESSION['accion']; ?></h1>
        <button class="btn btn-sm btn-success shadow-sm"
                data-toggle="modal" data-target="#modalVenta"
                onclick="limpiar_formulario_venta()">
            <i class="fa fa-plus fa-sm text-white-50"></i> Nueva Venta
        </button>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Ventas Registradas</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm" id="dataTable"
                               width="100%" cellspacing="0">
                            <thead class="text-capitalize">
                            <tr>
                                <th>#</th>
                                <th>Comprobante</th>
                                <th>Cliente</th>
                                <th>Vendedor</th>
                                <th>Fecha Venta</th>
                                <th>F. Despacho</th>
                                <th>Tipo Venta</th>
                                <th>Total</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php $a = 1; foreach ($ventas as $v): ?>
                                <tr id="fila_venta<?= $v->id_venta; ?>">
                                    <td><?=$a ?></td>
                                    <td style="white-space:nowrap;">
                                        <?= htmlspecialchars($v->venta_correlativo ?? ''); ?>
                                    </td>
                                    <td><?= $v->cliente_razon_social
                                            ?: ($v->cliente_nombre . ' ' . $v->cliente_apellidos); ?></td>
                                    <td><?= $v->venta_vendedor ?? '—'; ?></td>
                                    <td><?= date('d-m-Y', strtotime($v->venta_fecha)); ?></td>
                                    <td><?= date('d-m-Y', strtotime($v->venta_fecha_despacho)); ?></td>
                                    <td>
                                        <?php if ($v->venta_tipo_venta == 'credito'): ?>
                                            CRÉDITO
                                        <?php else: ?>
                                            CONTADO
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right font-weight-bold">
                                        S/ <?= number_format($v->venta_total ?? 0, 2); ?>
                                    </td>
                                    <td>
                                        <?php if ($v->venta_estado == 1): ?>
                                            ACTIVA
                                        <?php else: ?>
                                            ANULADA
                                        <?php endif; ?>
                                        <?php if (!empty($v->id_cotizacion)): ?>
                                        <br><small class="text-primary" title="Generada desde cotización #<?= $v->id_cotizacion ?>">
                                            <i class="fa fa-file-text-o"></i> COT #<?= $v->id_cotizacion ?>
                                        </small>
                                        <?php endif; ?>
                                    </td>
                                    <td style="white-space:nowrap;">
                                        <button class="btn btn-xs btn-info btne"
                                                onclick="ver_detalle_venta(<?= $v->id_venta; ?>)"
                                                data-toggle="modal"
                                                data-target="#modalDetalleVenta">
                                            <i class="fa fa-eye"></i>
                                        </button>
                                        <button class="btn btn-xs btn-danger btne"
                                                onclick="abrir_pdf_venta(<?= $v->id_venta; ?>)"
                                                title="Comprobante PDF">
                                            <i class="fa fa-file-pdf-o"></i>
                                        </button>
                                        <button class="btn btn-xs btn-warning btne"
                                                onclick="abrir_recibo_venta(<?= $v->id_venta; ?>)"
                                                title="Recibo de Pago">
                                            <i class="fa fa-money"></i>
                                        </button>
                                        <?php if ($v->venta_estado == 1): ?>
                                        <button class="btn btn-xs btn-secondary btne"
                                                onclick="preparar_eliminar_venta(<?= $v->id_venta; ?>)"
                                                data-toggle="modal"
                                                data-target="#modalEliminarVenta"
                                                title="Eliminar venta">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php $a++; endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
    var CORRELATIVO_BOLETA  = <?= (int)$correlativo_boleta; ?>;
    var CORRELATIVO_FACTURA = <?= (int)$correlativo_factura; ?>;
    var STOCK_DISPONIBLE    = <?= json_encode(array_values((array)$stock_disponible)); ?>;
    var TIPOS_TUBO_VENTA    = <?= json_encode(array_values((array)$tipos_tubo)); ?>;
    var BANCOS_DATA         = <?= json_encode(array_values((array)$bancos)); ?>;
    var CLIENTES_DATA       = <?php
        $map = [];
        foreach ($clientes as $c) {
            $map[$c->id_cliente] = [
                'direccion'  => $c->cliente_direccion  ?? '',
                'telefono_1' => $c->cliente_telefono_1 ?? '',
                'telefono_2' => $c->cliente_telefono_2 ?? '',
            ];
        }
        echo json_encode($map);
    ?>;

    var CONFIG_TIPO_MEDIDA = {
        'SAP': { medidas: ['1/2"','3/4"','1"'],           precios: {'1/2"':6.00,'3/4"':7.00,'1"':9.00} },
        'SEL': { medidas: ['5/8"','3/4"','1"','2"'],      precios: {'5/8"':1.60,'3/4"':1.80,'1"':3.00,'2"':0} },
        'SAL': { medidas: ['2"','4"'],                    precios: {'2"':6.00,'4"':11.00} }
    };
</script>
<script src="<?php echo _SERVER_ . _JS_; ?>venta.js"></script>
<script src="<?php echo _SERVER_ . _JS_; ?>domain.js?v=<?= time(); ?>"></script>
<script>
    $(document).ready(function(){
        if (typeof $.fn.select2 !== 'undefined') {
            $("#id_cliente").select2({ dropdownParent: $('#modalVenta') });
        }
    });
</script>