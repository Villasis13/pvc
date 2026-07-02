<div class="container-fluid">

    <!-- Saludo -->
    <div class="row">
        <div class="col-lg-12 mb-3">
            <div class="card shadow py-2 px-3">
                <h6 class="m-0 font-weight-bold text-primary">
                    Bienvenido, <?= $this->encriptar->desencriptar($_SESSION['p_n'], _FULL_KEY_) . ' ' . $this->encriptar->desencriptar($_SESSION['p_p'], _FULL_KEY_); ?>
                    &nbsp;<small class="text-muted font-weight-normal"><?= $this->encriptar->desencriptar($_SESSION['rn'], _FULL_KEY_); ?></small>
                </h6>
            </div>
        </div>
    </div>

    <!-- Tarjetas resumen -->
    <?php
        $prod_res  = $dash_produccion['resumen'];
        $prod_und  = $prod_res ? (int)$prod_res->total_und  : 0;
        $prod_kg   = $prod_res ? (float)$prod_res->total_kg : 0;
        $prod_proc = $prod_res ? (int)$prod_res->procesos   : 0;
        $vta_total = (float)$dash_ventas['total'];
        $vta_count = (int)$dash_ventas['count'];
    ?>
    <div class="row">
        <!-- Stock tubos -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Stock de Tubos</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= count($dash_stock_tubos) ?> líneas</div>
                        </div>
                        <div class="col-auto"><i class="fa fa-cube fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Stock materia prima -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Stock Materia Prima</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= count($dash_stock_mp) ?> materiales</div>
                        </div>
                        <div class="col-auto"><i class="fa fa-cubes fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Producción del día -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Producción Hoy</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($prod_und) ?> und</div>
                            <small class="text-muted"><?= $prod_proc ?> proceso<?= $prod_proc != 1 ? 's' : ''; ?> · <?= number_format($prod_kg, 2) ?> kg</small>
                        </div>
                        <div class="col-auto"><i class="fa fa-industry fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Ventas del día -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Ventas Hoy</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">S/ <?= number_format($vta_total, 2) ?></div>
                            <small class="text-muted"><?= $vta_count ?> venta<?= $vta_count != 1 ? 's' : ''; ?></small>
                        </div>
                        <div class="col-auto"><i class="fa fa-shopping-cart fa-2x text-gray-300"></i></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detalle: Stock Tubos + Materia Prima -->
    <div class="row">
        <!-- Stock por tipo de tubo -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-2 d-flex align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fa fa-cube mr-1"></i> Stock de Tubos</h6>
                </div>
                <div class="card-body p-2">
                    <?php if (empty($dash_stock_tubos)): ?>
                        <p class="text-muted text-center py-3 mb-0">Sin stock registrado.</p>
                    <?php else:
                        // Agrupar por tipo
                        $por_tipo = [];
                        foreach ($dash_stock_tubos as $row) {
                            $por_tipo[$row->tipo_tubo_nombre][] = $row;
                        }
                    ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-dark">
                                <tr><th>Tipo</th><th>Medida</th><th class="text-right">Stock (und)</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($por_tipo as $tipo => $filas):
                                $total_tipo = array_sum(array_column((array)$filas, 'stock_cantidad'));
                            ?>
                                <?php foreach ($filas as $i => $f): ?>
                                <tr>
                                    <?php if ($i === 0): ?>
                                    <td rowspan="<?= count($filas) ?>" class="font-weight-bold align-middle"><?= htmlspecialchars($tipo) ?></td>
                                    <?php endif; ?>
                                    <td><?= htmlspecialchars($f->medida_valor) ?></td>
                                    <td class="text-right"><?= number_format($f->stock_cantidad) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr class="bg-light">
                                    <td class="text-right font-weight-bold" colspan="2">Total <?= htmlspecialchars($tipo) ?></td>
                                    <td class="text-right font-weight-bold"><?= number_format($total_tipo) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Stock materia prima -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-2">
                    <h6 class="m-0 font-weight-bold text-warning"><i class="fa fa-cubes mr-1"></i> Stock de Materia Prima</h6>
                </div>
                <div class="card-body p-2">
                    <?php if (empty($dash_stock_mp)): ?>
                        <p class="text-muted text-center py-3 mb-0">Sin materias primas registradas.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-dark">
                                <tr><th>Material</th><th class="text-right">Stock</th><th>Unidad</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($dash_stock_mp as $mp): ?>
                                <tr>
                                    <td><?= htmlspecialchars($mp->materia_prima_nombre) ?></td>
                                    <td class="text-right font-weight-bold"><?= number_format((float)$mp->materia_prima_stock, 2) ?></td>
                                    <td><small class="text-muted"><?= htmlspecialchars($mp->materia_prima_abreviatura) ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Detalle: Producción + Ventas del día -->
    <div class="row">
        <!-- Producción del día -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-2">
                    <h6 class="m-0 font-weight-bold text-success"><i class="fa fa-industry mr-1"></i> Producción de Hoy</h6>
                </div>
                <div class="card-body p-2">
                    <?php if (empty($dash_produccion['detalle'])): ?>
                        <p class="text-muted text-center py-3 mb-0">Sin producción registrada hoy.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-dark">
                                <tr><th>Tipo</th><th>Medida</th><th class="text-right">Und.</th><th class="text-right">Kg</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($dash_produccion['detalle'] as $dp): ?>
                                <tr>
                                    <td><?= htmlspecialchars($dp->tipo_tubo_nombre) ?></td>
                                    <td><?= htmlspecialchars($dp->medida_valor) ?></td>
                                    <td class="text-right"><?= number_format((float)$dp->total_und) ?></td>
                                    <td class="text-right"><?= number_format((float)$dp->total_kg, 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                                <tr class="bg-light font-weight-bold">
                                    <td colspan="2">TOTAL</td>
                                    <td class="text-right"><?= number_format($prod_und) ?></td>
                                    <td class="text-right"><?= number_format($prod_kg, 2) ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Ventas del día -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-2">
                    <h6 class="m-0 font-weight-bold text-info"><i class="fa fa-shopping-cart mr-1"></i> Ventas de Hoy</h6>
                </div>
                <div class="card-body p-2">
                    <?php if (empty($dash_ventas['detalle'])): ?>
                        <p class="text-muted text-center py-3 mb-0">Sin ventas registradas hoy.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-dark">
                                <tr><th>Correlativo</th><th>Cliente</th><th>Comprobante</th><th class="text-right">Total</th><th>Estado</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($dash_ventas['detalle'] as $vd): ?>
                                <tr>
                                    <td><span class="badge badge-dark"><?= htmlspecialchars($vd->venta_correlativo) ?></span></td>
                                    <td><small><?= htmlspecialchars($vd->cliente_label) ?></small></td>
                                    <td><small><?= htmlspecialchars($vd->venta_comprobante_tipo ?? '—') ?></small></td>
                                    <td class="text-right">S/ <?= number_format((float)$vd->venta_total, 2) ?></td>
                                    <td>
                                        <?php if (intval($vd->venta_despachada)): ?>
                                            <span class="badge badge-success">Despachado</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Pendiente</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                                <tr class="bg-light font-weight-bold">
                                    <td colspan="3">TOTAL</td>
                                    <td class="text-right">S/ <?= number_format($vta_total, 2) ?></td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Procesos de Producción Pendientes -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow">
                <div class="card-header py-2 d-flex align-items-center justify-content-between" style="background:linear-gradient(90deg,#fff7e6,#fff);">
                    <h6 class="m-0 font-weight-bold" style="color:#d48806;">
                        <i class="fa fa-clock-o mr-1"></i>
                        Procesos de Producción Pendientes
                        <span class="badge ml-2" style="background:#f6a608;color:#fff;font-size:12px;"><?= count($dash_procesos_pendientes) ?></span>
                    </h6>
                    <a href="<?= _SERVER_ ?>Procesos/proceso_productivo" class="btn btn-sm btn-warning">
                        <i class="fa fa-external-link mr-1"></i> Ver módulo
                    </a>
                </div>
                <div class="card-body p-2">
                    <?php if (empty($dash_procesos_pendientes)): ?>
                        <p class="text-muted text-center py-3 mb-0"><i class="fa fa-check-circle text-success mr-1"></i> No hay procesos pendientes de confirmar.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0">
                            <thead class="thead-dark">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Línea</th>
                                    <th>Responsable</th>
                                    <th>Encendido</th>
                                    <th>Inicio</th>
                                    <th>Fin</th>
                                    <th>Productos</th>
                                    <th class="text-right">Und.</th>
                                    <th class="text-right">Kg</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($dash_procesos_pendientes as $pp):
                                $pp_und = 0; $pp_kg = 0;
                                $pp_prods = [];
                                foreach ($pp->detalles as $d) {
                                    $pp_und += (float)$d->detalle_cantidad;
                                    $pp_kg  += (float)$d->detalle_cantidad_kg;
                                    $pp_prods[] = $d->detalle_cantidad . ' ' . $d->tipo_tubo_nombre . ' ' . $d->medida_valor;
                                }
                                $fecha_parts = explode('-', $pp->proceso_fecha);
                                $fecha_disp  = count($fecha_parts) >= 3 ? $fecha_parts[2].'/'.$fecha_parts[1].'/'.$fecha_parts[0] : $pp->proceso_fecha;
                            ?>
                                <tr style="background:#fffbf0;">
                                    <td><?= htmlspecialchars($fecha_disp) ?></td>
                                    <td class="text-center"><span class="badge badge-dark">L<?= htmlspecialchars($pp->proceso_linea) ?></span></td>
                                    <td><small><?= htmlspecialchars($pp->usuario_nickname) ?></small></td>
                                    <td><?= $pp->proceso_hora_encendido ? substr($pp->proceso_hora_encendido, 0, 5) : '—' ?></td>
                                    <td><?= $pp->proceso_hora_inicio    ? substr($pp->proceso_hora_inicio, 0, 5)    : '—' ?></td>
                                    <td><?= $pp->proceso_hora_fin       ? substr($pp->proceso_hora_fin, 0, 5)       : '—' ?></td>
                                    <td><small><?= htmlspecialchars(implode(', ', $pp_prods)) ?></small></td>
                                    <td class="text-right"><?= number_format($pp_und, 0) ?></td>
                                    <td class="text-right"><?= number_format($pp_kg, 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->
</div>
