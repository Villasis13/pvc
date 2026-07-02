<?php
/**
 * Vista Despachos
 * Sistema PVC
 */
?>

<!-- ═══════════════════════════════════════════════════════
     Modal Registrar Despacho
     ═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalDespacho" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fa fa-truck"></i> Registrar Despacho
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="post" id="gestionarDespacho">
                <div class="modal-body">
                    <div class="row">
                        <!-- Datos del despacho -->
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label class="col-form-label">Fecha de Despacho</label>
                                <input class="form-control" type="date"
                                       id="despacho_fecha" name="despacho_fecha">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Conductor</label>
                                <input class="form-control" type="text"
                                       id="despacho_transportista" name="despacho_transportista"
                                       placeholder="Nombre del conductor..." maxlength="150">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Vehículo</label>
                                <input class="form-control" type="text"
                                       id="despacho_vehiculo" name="despacho_vehiculo"
                                       placeholder="Tipo de vehículo..." maxlength="100">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Placa</label>
                                <input class="form-control" type="text"
                                       id="despacho_placa" name="despacho_placa"
                                       placeholder="Placa del vehículo..." maxlength="20">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Ayudante</label>
                                <input class="form-control" type="text"
                                       id="despacho_ayudante" name="despacho_ayudante"
                                       placeholder="Nombre del ayudante..." maxlength="150">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Despachador</label>
                                <input class="form-control" type="text"
                                       id="despacho_despachador" name="despacho_despachador"
                                       placeholder="Nombre del despachador..." maxlength="150">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Observaciones</label>
                                <textarea class="form-control" id="despacho_observaciones"
                                          name="despacho_observaciones" rows="2"
                                          placeholder="Observaciones opcionales..."></textarea>
                            </div>
                            <!-- Contador de selección -->
                            <div class="alert alert-info py-1 px-2 mb-2" id="resumen_seleccion">
                                <small><i class="fa fa-info-circle"></i>
                                    <span id="txt_seleccionados">0</span> venta(s) seleccionada(s)
                                </small>
                            </div>
                        </div>

                        <!-- Ventas a despachar -->
                        <div class="col-lg-8">

                            <!-- Stock de tubos (cards coloridas igual al topbar) -->
                            <?php
                            $dsp_color_map = [
                                'SAP' => ['bg' => '#d6eeff', 'border' => '#64b5f6', 'text' => '#1565c0'],
                                'SEL' => ['bg' => '#d6dcff', 'border' => '#7986cb', 'text' => '#283593'],
                                'SAL' => ['bg' => '#ffd6d6', 'border' => '#e57373', 'text' => '#c62828'],
                            ];
                            $stock_por_tipo = [];
                            foreach ($stock_tubos as $s) {
                                $stock_por_tipo[$s->tipo_tubo_nombre][] = $s;
                            }
                            ?>
                            <div class="row mb-2">
                                <?php foreach ($dsp_color_map as $tipo => $c):
                                    if (!isset($stock_por_tipo[$tipo])) continue;
                                    $items = $stock_por_tipo[$tipo];
                                ?>
                                <div class="col mb-1" style="min-width:120px;">
                                    <div class="card shadow-sm h-100"
                                         style="border-left:4px solid <?= $c['border']; ?>; background:<?= $c['bg']; ?>;">
                                        <div class="card-header py-1 px-2"
                                             style="background:<?= $c['bg']; ?>; border-bottom:1px solid <?= $c['border']; ?>;">
                                            <span class="font-weight-bold" style="color:<?= $c['text']; ?>; font-size:13px;">
                                                <i class="fa fa-cubes mr-1"></i><?= $tipo; ?>
                                            </span>
                                        </div>
                                        <div class="card-body py-1 px-2">
                                            <?php foreach ($items as $s): ?>
                                            <div class="d-flex justify-content-between align-items-center" style="line-height:1.6;">
                                                <span style="font-size:12px; color:<?= $c['text']; ?>; font-weight:500;"><?= htmlspecialchars($s->medida_valor); ?></span>
                                                <strong style="font-size:15px; color:<?= $s->stock_cantidad <= 0 ? '#e53935' : $c['text']; ?>;">
                                                    <?= number_format($s->stock_cantidad, 0); ?>
                                                </strong>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <p class="font-weight-bold text-gray-700 mb-2">
                                Ventas a Despachar
                                <small class="text-muted font-weight-normal">— marque y seleccione dirección</small>
                            </p>

                            <?php if (empty($ventas_pendientes)): ?>
                                <div class="alert alert-warning">
                                    <i class="fa fa-warning"></i> No hay ventas pendientes de despacho.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover table-bordered">
                                        <thead class="thead-light" style="position:sticky;top:0;z-index:1;">
                                        <tr>
                                            <th class="text-center" style="width:36px;">
                                                <input type="checkbox" id="check_todos"
                                                       onclick="seleccionar_todos(this)">
                                            </th>
                                            <th>Correlativo</th>
                                            <th>Cliente</th>
                                            <th>F. Despacho</th>
                                            <th>Dirección de Entrega</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($ventas_pendientes as $v): ?>
                                            <?php
                                            $dirs_venta = [];
                                            if (!empty($v->venta_direccion)) $dirs_venta[] = $v->venta_direccion;
                                            if (!empty($dirs_por_cliente[$v->id_cliente])) {
                                                foreach ($dirs_por_cliente[$v->id_cliente] as $dc) {
                                                    if ($dc->direccion_texto !== $v->venta_direccion)
                                                        $dirs_venta[] = $dc->direccion_texto;
                                                }
                                            }
                                            $productos_json = htmlspecialchars(json_encode($v->productos ?? []), ENT_QUOTES);
                                            $cliente_label  = $v->cliente_razon_social ?: ($v->cliente_nombre . ' ' . $v->cliente_apellidos);
                                            ?>
                                            <tr id="row_venta<?= $v->id_venta; ?>"
                                                onclick="toggle_venta(<?= $v->id_venta; ?>)"
                                                style="cursor:pointer;">
                                                <td class="text-center" onclick="event.stopPropagation()">
                                                    <input type="checkbox"
                                                           name="ventas_ids[]"
                                                           value="<?= $v->id_venta; ?>"
                                                           id="chk_venta<?= $v->id_venta; ?>"
                                                           data-productos="<?= $productos_json; ?>"
                                                           onclick="event.stopPropagation(); marcar_fila(<?= $v->id_venta; ?>)">
                                                </td>
                                                <td><?= $v->venta_correlativo; ?></td>
                                                <td><small><?= htmlspecialchars($cliente_label); ?></small></td>
                                                <td><small><?= date('d-m-Y', strtotime($v->venta_fecha_despacho)); ?></small></td>
                                                <td onclick="event.stopPropagation()" style="min-width:160px;">
                                                    <select class="form-control form-control-sm"
                                                            id="addr_venta<?= $v->id_venta; ?>"
                                                            name="venta_dir[<?= $v->id_venta; ?>]"
                                                            disabled>
                                                        <?php if (empty($dirs_venta)): ?>
                                                            <option value="">Sin dirección</option>
                                                        <?php else: ?>
                                                            <?php foreach ($dirs_venta as $dt): ?>
                                                                <option value="<?= htmlspecialchars($dt); ?>"><?= htmlspecialchars($dt); ?></option>
                                                            <?php endforeach; ?>
                                                        <?php endif; ?>
                                                    </select>
                                                </td>
                                            </tr>
                                            <!-- Fila de cantidades (oculta hasta seleccionar) -->
                                            <tr id="row_cant<?= $v->id_venta; ?>" style="display:none; background:#f8f9fa;">
                                                <td colspan="5" class="py-1 px-3" onclick="event.stopPropagation()">
                                                    <div id="productos_venta<?= $v->id_venta; ?>"></div>
                                                    <input type="hidden"
                                                           id="cant_json_venta<?= $v->id_venta; ?>"
                                                           name="venta_cantidades[<?= $v->id_venta; ?>]"
                                                           value="">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-success" id="btn-guardar-despacho">
                        <i class="fa fa-truck fa-sm text-white-50"></i> Despachar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     Modal Transferir Stock entre Clientes
     ═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalTransferirStock" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="fa fa-exchange"></i> Transferir Stock a Otro Cliente
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <!-- Paso 1: Origen -->
                <div class="card border-left-warning shadow mb-3">
                    <div class="card-body py-2">
                        <div class="row align-items-end">
                            <div class="col-lg-5">
                                <label class="small font-weight-bold">Cliente Origen</label>
                                <select class="form-control form-control-sm" id="sel_cliente_origen">
                                    <option value="">-- Seleccione cliente origen --</option>
                                    <?php foreach ($clientes as $cl): ?>
                                        <?php if (isset($dirs_por_cliente[$cl->id_cliente]) || true): ?>
                                        <option value="<?= $cl->id_cliente; ?>">
                                            <?= $cl->cliente_label; ?>
                                        </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-4">
                                <label class="small font-weight-bold">Venta a transferir</label>
                                <select class="form-control form-control-sm" id="sel_venta_origen" disabled>
                                    <option value="">-- Primero seleccione cliente --</option>
                                </select>
                            </div>
                            <div class="col-lg-3">
                                <button type="button" class="btn btn-warning btn-sm btn-block"
                                        id="btn-buscar-ventas" onclick="buscar_ventas_origen()" disabled>
                                    <i class="fa fa-search"></i> Cargar Productos
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Productos a transferir -->
                <div id="contenedor_productos_transf">
                    <div class="alert alert-light text-center py-2">
                        <small class="text-muted">
                            <i class="fa fa-arrow-up"></i> Seleccione cliente origen y una venta, luego haga clic en "Cargar Productos"
                        </small>
                    </div>
                </div>

                <!-- Paso 2: Destino -->
                <div class="card border-left-info shadow mt-3" id="card_destino_transf" style="display:none;">
                    <div class="card-body py-2">
                        <div class="row align-items-end">
                            <div class="col-lg-5">
                                <label class="small font-weight-bold">Cliente Destino</label>
                                <select class="form-control form-control-sm" id="sel_cliente_destino"
                                        onchange="cargar_dirs_destino()">
                                    <option value="">-- Seleccione cliente destino --</option>
                                    <?php foreach ($clientes as $cl): ?>
                                        <option value="<?= $cl->id_cliente; ?>"
                                                data-dir="<?= htmlspecialchars($cl->cliente_direccion ?? ''); ?>">
                                            <?= $cl->cliente_label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-lg-7">
                                <label class="small font-weight-bold">Dirección de entrega (destino)</label>
                                <select class="form-control form-control-sm" id="sel_dir_destino">
                                    <option value="">-- Seleccione cliente primero --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fa fa-times"></i> Cancelar
                </button>
                <button type="button" class="btn btn-warning" id="btn-confirmar-transf"
                        onclick="confirmar_transferencia()" style="display:none;">
                    <i class="fa fa-exchange"></i> Confirmar Transferencia
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════
     Modal Ver Detalle Despacho
     ═══════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalDetalleDespacho" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    Detalle de Despacho — <span id="label_corr_despacho"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="contenido_detalle_despacho">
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
        <div>
            <button style="display: none" class="btn btn-sm btn-warning shadow-sm mr-2"
                    data-toggle="modal" data-target="#modalTransferirStock"
                    onclick="limpiar_modal_transferencia()">
                <i class="fa fa-exchange fa-sm text-dark"></i> Transferir Stock
            </button>
            <button class="btn btn-sm btn-success shadow-sm"
                    data-toggle="modal" data-target="#modalDespacho"
                    onclick="limpiar_formulario_despacho()">
                <i class="fa fa-truck fa-sm text-white-50"></i> Nuevo Despacho
            </button>
        </div>
    </div>

    <!-- Tabla de despachos -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Despachos Registrados</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="dataTable"
                       width="100%" cellspacing="0">
                    <thead class="text-capitalize">
                    <tr>
                        <th>#</th>
                        <th>Correlativo</th>
                        <th>Fecha</th>
                        <th>Conductor</th>
                        <th>Ventas</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $a = 1; foreach ($despachos as $d): ?>
                        <tr id="fila_despacho<?= $d->id_despacho; ?>">
                            <td><?= $a; ?></td>
                            <td>
                                <span class="badge badge-dark" style="border-radius:3px;padding:4px 7px;">
                                    <?= $d->despacho_correlativo; ?>
                                </span>
                            </td>
                            <td><?= date('d-m-Y', strtotime($d->despacho_fecha)); ?></td>
                            <td><?= $d->despacho_transportista ?: '—'; ?></td>
                            <td class="text-center">
                                <span class="badge badge-secondary">
                                    <?= $d->total_ventas; ?> venta(s)
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-success" style="border-radius:3px;padding:4px 7px;">
                                    <?= $d->despacho_estado; ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-xs btn-info btne"
                                        data-toggle="modal"
                                        data-target="#modalDetalleDespacho"
                                        onclick="ver_detalle_despacho(<?= $d->id_despacho; ?>)">
                                    <i class="fa fa-eye"></i> Detalle
                                </button>
                                <button class="btn btn-xs btn-danger btne"
                                        onclick="ver_pdf_despacho(<?= $d->id_despacho; ?>)">
                                    <i class="fa fa-file-pdf-o"></i> PDF
                                </button>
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

<script>
    /* Mapa de direcciones comerciales por id_cliente para el modal de transferencia */
    var DIRS_CLIENTE_TRANSF = <?= json_encode(
        array_map(function($dirs) {
            return array_map(fn($d) => $d->direccion_texto, $dirs);
        }, $dirs_por_cliente)
    ); ?>;

    /* Clientes con lista completa para transferencia */
    var CLIENTES_ALL = <?= json_encode(array_values(array_map(function($cl) {
        return ['id_cliente' => $cl->id_cliente, 'label' => $cl->cliente_label, 'direccion' => $cl->cliente_direccion ?? ''];
    }, $clientes))); ?>;
</script>
<script src="<?php echo _SERVER_ . _JS_; ?>despacho.js"></script>
<script src="<?php echo _SERVER_ . _JS_; ?>domain.js?v=<?= time(); ?>"></script>
