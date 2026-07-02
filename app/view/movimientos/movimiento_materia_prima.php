<?php
/**
 * Vista Compras de Materia Prima
 * Sistema PVC
 */
?>

<!-- Modal Registrar/Editar Compra -->
<div class="modal fade" id="modalCompra" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalCompra">
                    <i class="fa fa-shopping-cart"></i> Registrar Compra
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="post" id="gestionarMovimiento">
                <div class="modal-body">
                    <input type="hidden" id="id_movimiento" name="id_movimiento">
                    <!-- movimiento_tipo siempre COMPRAS -->
                    <input type="hidden" name="movimiento_tipo" value="COMPRAS">

                    <div class="row">
                        <!-- Proveedor -->
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="col-form-label">Proveedor</label>
                                <select class="form-control" id="id_proveedor_compra"
                                        name="id_proveedor">
                                    <option value="">-- Seleccione proveedor --</option>
                                    <?php foreach ($proveedores as $pv): ?>
                                        <option value="<?= $pv->id_proveedor; ?>">
                                            <?= $pv->proveedor_razon_social; ?>
                                            <?= $pv->proveedor_ruc ? '(' . $pv->proveedor_ruc . ')' : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Fecha -->
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="col-form-label">Fecha</label>
                                <input class="form-control" type="date"
                                       id="movimiento_fecha" name="movimiento_fecha">
                            </div>
                        </div>

                        <!-- Hora -->
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="col-form-label">Hora</label>
                                <input class="form-control" type="time"
                                       id="movimiento_hora" name="movimiento_hora">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <p class="font-weight-bold text-gray-700 mb-0">
                            Materias Primas a Comprar
                            <small class="text-muted font-weight-normal">
                                — Las cantidades son en <strong>KG</strong>
                            </small>
                        </p>
                        <!-- Selector para agregar materia prima -->
                        <div class="d-flex" style="gap:6px;">
                            <select class="form-control form-control-sm" id="select_mp_agregar"
                                    style="width:200px;">
                                <?php foreach ($materias_primas as $mp): ?>
                                    <option value="<?= $mp->id_materia_prima; ?>"
                                            data-nombre="<?= $mp->materia_prima_nombre; ?>"
                                            data-abr="<?= $mp->materia_prima_abreviatura; ?>">
                                        <?= $mp->materia_prima_nombre; ?>
                                        (<?= $mp->materia_prima_abreviatura; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="button" class="btn btn-info btn-sm"
                                    onclick="agregar_mp_compra()">
                                <i class="fa fa-plus"></i> Agregar
                            </button>
                        </div>
                    </div>

                    <!-- Contenedor dinámico de MPs seleccionadas -->
                    <div id="contenedor_mp_compra">
                        <div id="msg_sin_mp" class="alert alert-warning py-2">
                            <i class="fa fa-info-circle"></i>
                            Seleccione al menos una materia prima para continuar.
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-close"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-success" id="btn-guardar-movimiento">
                        <i class="fa fa-save fa-sm text-white-50"></i> Guardar Compra
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Confirmar Eliminar -->
<div class="modal fade" id="modalEliminarMovimiento" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Eliminación</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <input type="hidden" id="id_movimiento_eliminar">
                <p>¿Eliminar la compra <strong id="label_eliminar_mov"></strong>?</p>
                <small class="text-danger">
                    <i class="fa fa-warning"></i>
                    Esto revertirá el stock de las materias primas.
                </small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fa fa-close"></i> Cancelar
                </button>
                <button type="button" class="btn btn-danger" id="btn-confirmar-eliminar-mov"
                        onclick="confirmar_eliminar_movimiento()">
                    <i class="fa fa-trash"></i> Eliminar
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
                data-toggle="modal" data-target="#modalCompra"
                onclick="limpiar_formulario_movimiento()">
            <i class="fa fa-plus fa-sm text-white-50"></i> Nueva Compra
        </button>
    </div>

    <!-- Stock actual de materias primas -->
    <div class="row mb-3">
        <?php foreach ($materias_primas as $mp): ?>
            <div class="col-lg-4">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Stock — <?= $mp->materia_prima_nombre; ?>
                                    (<?= $mp->materia_prima_abreviatura; ?>)
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"
                                     id="stock_mp<?= $mp->id_materia_prima; ?>">
                                    <?= number_format($mp->materia_prima_stock, 2); ?> kg
                                </div>
                            </div>
                            <div class="col-auto">
                                <i class="fa fa-cubes fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Filtros -->
    <div class="card shadow mb-3">
        <div class="card-body py-2">
            <div class="row align-items-end">
                <div class="col-lg-3">
                    <label class="small font-weight-bold">Desde</label>
                    <input type="date" class="form-control form-control-sm" id="filtro_desde">
                </div>
                <div class="col-lg-3">
                    <label class="small font-weight-bold">Hasta</label>
                    <input type="date" class="form-control form-control-sm" id="filtro_hasta">
                </div>
                <div class="col-lg-4">
                    <label class="small font-weight-bold">Proveedor</label>
                    <select class="form-control form-control-sm" id="filtro_proveedor">
                        <option value="">Todos los proveedores</option>
                        <?php foreach ($proveedores as $pv): ?>
                            <option value="<?= $pv->id_proveedor; ?>">
                                <?= $pv->proveedor_razon_social; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2">
                    <button class="btn btn-primary btn-sm btn-block"
                            onclick="filtrar_compras()">
                        <i class="fa fa-search"></i> Filtrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de compras -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                Compras Registradas
                <span class="text-muted font-weight-normal small" id="label_rango_filtro"></span>
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-sm" id="dataTable"
                       width="100%" cellspacing="0">
                    <thead class="text-capitalize">
                    <tr>
                        <th>#</th>
                        <th>ID</th>
                        <th>Proveedor</th>
                        <th>Fecha</th>
                        <th>Hora</th>
                        <th>R (kg)</th>
                        <th>R1 (kg)</th>
                        <th>RE (kg)</th>
                        <th>Usuario</th>
                        <th>Opciones</th>
                    </tr>
                    </thead>
                    <tbody id="tbody_compras">
                    <?php
                    $a = 1;
                    foreach ($movimientos as $m):
                        $detalle = [];
                        foreach ($m->detalles as $d) {
                            $detalle[$d->id_materia_prima] = $d->detalle_cantidad;
                        }
                        ?>
                        <tr id="fila_mov<?= $m->id_movimiento; ?>">
                            <td><?= $a; ?></td>
                            <td>#<?= $m->id_movimiento; ?></td>
                            <td><?= $m->proveedor_razon_social ?? '<span class="text-muted">—</span>'; ?></td>
                            <td><?= date('d-m-Y', strtotime($m->movimiento_fecha)); ?></td>
                            <td><?= substr($m->movimiento_hora, 0, 5); ?></td>
                            <?php foreach ($materias_primas as $mp): ?>
                                <td class="text-center">
                                    <?= isset($detalle[$mp->id_materia_prima])
                                        ? number_format($detalle[$mp->id_materia_prima], 2)
                                        : '—'; ?>
                                </td>
                            <?php endforeach; ?>
                            <td><?= $m->usuario_nickname; ?></td>
                            <td>
                                <?php
                                $cantidades_js = [];
                                foreach ($materias_primas as $mp) {
                                    $cantidades_js[] = isset($detalle[$mp->id_materia_prima])
                                        ? $detalle[$mp->id_materia_prima] : 0;
                                }
                                ?>
                                <button class="btn btn-xs btn-info btne"
                                        data-toggle="modal" data-target="#modalCompra"
                                        onclick="editar_movimiento(
                                        <?= $m->id_movimiento; ?>,
                                                '<?= $m->movimiento_fecha; ?>',
                                                '<?= substr($m->movimiento_hora, 0, 5); ?>',
                                        <?= $m->id_proveedor ?? 'null'; ?>,
                                                [<?= implode(',', $cantidades_js); ?>]
                                                )">
                                    <i class="fa fa-edit"></i>
                                </button>
                                <button class="btn btn-xs btn-danger btne"
                                        data-toggle="modal"
                                        data-target="#modalEliminarMovimiento"
                                        onclick="preparar_eliminar_movimiento(
                                        <?= $m->id_movimiento; ?>
                                                )">
                                    <i class="fa fa-trash"></i>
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
    var MATERIAS_PRIMAS = <?= json_encode(array_values((array)$materias_primas)); ?>;
</script>
<script src="<?php echo _SERVER_ . _JS_; ?>movimiento_materia_prima.js"></script>
<script src="<?php echo _SERVER_ . _JS_; ?>domain.js?v=<?= time(); ?>"></script>