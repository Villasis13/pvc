<?php
/**
 * Vista Proceso Productivo
 * Sistema PVC
 */
?>

<!-- Modal Clave para editar proceso confirmado -->
<div class="modal fade" id="modalClaveEditar" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Clave de Edición</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="id_proceso_clave">
                <p class="text-muted">Este proceso ya fue confirmado. Ingrese la clave para poder editarlo.</p>
                <div class="form-group">
                    <label>Clave</label>
                    <input type="password" class="form-control" id="clave_edicion"
                           placeholder="Ingrese clave..." maxlength="20">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fa fa-close"></i> Cancelar
                </button>
                <button type="button" class="btn btn-warning" id="btn-verificar-clave"
                        onclick="verificar_clave_edicion()">
                    <i class="fa fa-unlock"></i> Verificar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Confirmar Proceso -->
<div class="modal fade" id="modalConfirmarProceso" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Proceso</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <input type="hidden" id="id_proceso_confirmar">
                <p>¿Confirmar el proceso productivo <strong id="label_confirmar_proc"></strong>?</p>
                <small class="text-danger">
                    <i class="fa fa-warning"></i>
                    Al confirmar, el stock de tubos se incrementará y el stock de materia prima usada se descontará. Ya no podrá editarse sin clave.
                </small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fa fa-close"></i> Cancelar
                </button>
                <button type="button" class="btn btn-success" id="btn-confirmar-proceso"
                        onclick="confirmar_proceso_productivo()">
                    <i class="fa fa-check"></i> Confirmar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Eliminar Proceso -->
<div class="modal fade" id="modalEliminarProceso" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Eliminar Proceso</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <input type="hidden" id="id_proceso_eliminar">
                <p>¿Eliminar el proceso <strong id="label_eliminar_proc"></strong>?</p>
                <small class="text-danger">Si el proceso estaba confirmado, el stock se revertirá.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fa fa-close"></i> Cancelar
                </button>
                <button type="button" class="btn btn-danger" id="btn-confirmar-eliminar-proc"
                        onclick="confirmar_eliminar_proceso()">
                    <i class="fa fa-trash"></i> Eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Registrar/Editar Proceso -->
<div class="modal fade" id="modalProceso" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="titulo_form_proceso">
                    <i class="fa fa-industry"></i> Registrar Proceso Productivo
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <form method="post" id="gestionarProceso">
                <div class="modal-body">
                    <input type="hidden" id="id_proceso" name="id_proceso">

                    <!-- Línea -->
                    <div class="form-group">
                        <label class="col-form-label font-weight-bold">Línea de Producción</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio"
                                       name="proceso_linea" id="linea1" value="1" checked
                                       onchange="actualizar_opciones_linea()">
                                <label class="form-check-label" for="linea1">Línea 1</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio"
                                       name="proceso_linea" id="linea2" value="2"
                                       onchange="actualizar_opciones_linea()">
                                <label class="form-check-label" for="linea2">Línea 2</label>
                            </div>
                        </div>
                    </div>

                    <!-- Fecha -->
                    <div class="form-group">
                        <label class="col-form-label">Fecha</label>
                        <input class="form-control" type="date"
                               id="proceso_fecha" name="proceso_fecha">
                    </div>

                    <!-- Horas -->
                    <div class="row">
                        <div class="col-4">
                            <div class="form-group">
                                <label class="col-form-label">Encendido</label>
                                <input class="form-control" type="time"
                                       id="proceso_hora_encendido" name="proceso_hora_encendido">
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group">
                                <label class="col-form-label">Inicio Prod.</label>
                                <input class="form-control" type="time"
                                       id="proceso_hora_inicio" name="proceso_hora_inicio">
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="form-group">
                                <label class="col-form-label">Fin Prod.</label>
                                <input class="form-control" type="time"
                                       id="proceso_hora_fin" name="proceso_hora_fin">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <p class="font-weight-bold text-gray-700 mb-0">
                            Detalle de Producción
                        </p>
                        <button type="button" class="btn btn-info btn-sm"
                                onclick="agregar_fila_detalle()">
                            <i class="fa fa-plus"></i> Agregar Tipo / Medida
                        </button>
                    </div>

                    <div id="contenedor_detalles"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-close"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-success" id="btn-guardar-proceso">
                        <i class="fa fa-save fa-sm text-white-50"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?= $_SESSION['controlador'] . '/' . $_SESSION['accion']; ?></h1>
        <button class="btn btn-sm btn-success shadow-sm"
                data-toggle="modal" data-target="#modalProceso"
                onclick="limpiar_formulario_proceso()">
            <i class="fa fa-plus fa-sm text-white-50"></i> Nuevo Proceso
        </button>
    </div>

<?php
/* ── Mapa de colores ── */
$color_map = [
    'SAL' => ['bg' => '#ffd6d6', 'border' => '#e57373', 'text' => '#c62828'],
    'SAP' => ['bg' => '#d6eeff', 'border' => '#64b5f6', 'text' => '#1565c0'],
    'SEL' => ['bg' => '#d6dcff', 'border' => '#7986cb', 'text' => '#283593'],
];

/* ── Medidas válidas por tipo (mismo CONFIG que JS) ── */
$MEDIDAS_VALIDAS = [
    'SAP' => ['1/2"', '3/4"', '1"', '2"'],
    'SEL' => ['5/8"', '3/4"', '1"'],
    'SAL' => ['2"', '4"'],
];

/* ── Build stock lookup: [tipo_nombre][medida_valor] = stock ── */
$stock_lookup = [];
foreach ($stock_detalle as $s) {
    $stock_lookup[$s->tipo_tubo_nombre][$s->medida_valor] = $s->stock_cantidad;
}

/* ── Build tipo info map from $tipos_tubo ── */
$tipo_info_map = [];
foreach ($tipos_tubo as $t) {
    $tipo_info_map[$t->tipo_tubo_nombre] = ['id' => $t->id_tipo_tubo, 'descripcion' => $t->tipo_tubo_descripcion];
}

/* ── Resumen de producción de HOY (confirmados) ── */
$resumen_hoy = []; // [tipo][medida] => ['und'=>X, 'kg'=>Y]
foreach ($procesos as $p) {
    if (!$p->proceso_confirmado) continue;
    foreach ($p->detalles as $d) {
        $k1 = $d->tipo_tubo_nombre;
        $k2 = $d->medida_valor;
        if (!isset($resumen_hoy[$k1])) $resumen_hoy[$k1] = [];
        if (!isset($resumen_hoy[$k1][$k2])) $resumen_hoy[$k1][$k2] = ['und' => 0, 'kg' => 0];
        $resumen_hoy[$k1][$k2]['und'] += $d->detalle_cantidad;
        $resumen_hoy[$k1][$k2]['kg']  += $d->detalle_cantidad_kg;
    }
}
?>

    <!-- ── Card resumen producción del día ── -->
    <?php if (!empty($resumen_hoy)): ?>
    <div style="display: none" class="card shadow mb-4 border-left-primary">
        <div class="card-header py-2 bg-primary text-white d-flex align-items-center">
            <i class="fa fa-industry mr-2"></i>
            <span class="font-weight-bold">Resumen de Producción — <?= date('d/m/Y'); ?></span>
            <small class="ml-2 text-white-50">(solo procesos confirmados)</small>
        </div>
        <div class="card-body py-2">
            <div class="row">
                <?php foreach ($MEDIDAS_VALIDAS as $tipo_nom => $medidas_tipo):
                    if (!isset($resumen_hoy[$tipo_nom])) continue;
                    $colores  = $color_map[$tipo_nom] ?? ['bg'=>'#f5f5f5','border'=>'#bdbdbd','text'=>'#424242'];
                    $desc     = $tipo_info_map[$tipo_nom]['descripcion'] ?? $tipo_nom;
                ?>
                <div class="col-lg-4 mb-2">
                    <div class="border rounded p-2" style="background:<?= $colores['bg']; ?>; border-color:<?= $colores['border']; ?> !important;">
                        <div class="font-weight-bold mb-1" style="color:<?= $colores['text']; ?>; font-size:14px;">
                            <?= $desc; ?>-<?= $tipo_nom; ?>
                        </div>
                        <table class="table table-sm table-borderless mb-0">
                            <?php foreach ($medidas_tipo as $med):
                                if (!isset($resumen_hoy[$tipo_nom][$med])) continue;
                                $datos = $resumen_hoy[$tipo_nom][$med];
                            ?>
                            <tr>
                                <td class="py-0" style="color:<?= $colores['text']; ?>; font-size:13px;"><?= $med; ?></td>
                                <td class="py-0 text-right font-weight-bold" style="color:<?= $colores['text']; ?>; font-size:16px;">
                                    <?= number_format($datos['und']); ?> <small style="font-size:11px;">und</small>
                                </td>
                                <td class="py-0 text-right text-muted" style="font-size:12px;">
                                    <?= number_format($datos['kg'], 2); ?> kg
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Cards de stock por tipo+medida ── -->
    <div style="display: none" class="row mb-4">
        <?php foreach ($MEDIDAS_VALIDAS as $tipo_nom => $medidas_tipo):
            if (!isset($tipo_info_map[$tipo_nom])) continue;
            $info    = $tipo_info_map[$tipo_nom];
            $colores = $color_map[$tipo_nom] ?? ['bg'=>'#f5f5f5','border'=>'#bdbdbd','text'=>'#424242'];
        ?>
        <div class="col-lg-3 mb-3">
            <div class="card shadow h-100"
                 style="border-left: 4px solid <?= $colores['border']; ?>; background-color: <?= $colores['bg']; ?>;">
                <div class="card-header py-2"
                     style="background-color: <?= $colores['bg']; ?>; border-bottom: 1px solid <?= $colores['border']; ?>;">
                    <span class="font-weight-bold" style="color: <?= $colores['text']; ?>; font-size:15px;">
                        <?= $info['descripcion']; ?>-<?= $tipo_nom; ?>
                    </span>
                </div>
                <div class="card-body py-2">
                    <table class="table table-sm table-borderless mb-0">
                        <thead>
                        <tr>
                            <th style="color:<?= $colores['text']; ?>; font-size:13px;">Medida</th>
                            <th class="text-right" style="color:<?= $colores['text']; ?>; font-size:13px;">Stock (und)</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($medidas_tipo as $med):
                            $cant = $stock_lookup[$tipo_nom][$med] ?? 0;
                        ?>
                            <tr>
                                <td style="font-size:14px; color:<?= $colores['text']; ?>; font-weight:500;"><?= $med; ?></td>
                                <td class="text-right font-weight-bold"
                                    style="font-size:20px; color: <?= $cant > 0 ? $colores['text'] : '#e53935'; ?>">
                                    <?= number_format($cant); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>






    <!-- ── Cards stock materias primas ── -->
    <div class="row mb-3">
        <?php
        $mp_colors = [
            ['bg'=>'#fff8e1','border'=>'#ffa000','text'=>'#e65100','icon'=>'fa-cube'],
            ['bg'=>'#e8f5e9','border'=>'#43a047','text'=>'#1b5e20','icon'=>'fa-cubes'],
            ['bg'=>'#fce4ec','border'=>'#e91e63','text'=>'#880e4f','icon'=>'fa-recycle'],
        ];
        foreach ($materias_primas as $idx => $mp):
            $c = $mp_colors[$idx] ?? ['bg'=>'#f5f5f5','border'=>'#9e9e9e','text'=>'#424242','icon'=>'fa-cube'];
        ?>
        <div class="col-lg-4 mb-2">
            <div class="card shadow-sm" style="border-left:4px solid <?= $c['border']; ?>; background:<?= $c['bg']; ?>;">
                <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="small font-weight-bold text-uppercase" style="color:<?= $c['text']; ?>; letter-spacing:.5px;">
                            <i class="fa <?= $c['icon']; ?> mr-1"></i>
                            <?= htmlspecialchars($mp->materia_prima_nombre); ?>
                            <span class="ml-1" style="font-size:11px;">(<?= htmlspecialchars($mp->materia_prima_abreviatura); ?>)</span>
                        </div>
                        <div class="small text-muted mt-1">Stock disponible</div>
                    </div>
                    <div class="text-right">
                        <div class="font-weight-bold" style="font-size:24px; color:<?= $mp->materia_prima_stock > 0 ? $c['text'] : '#e53935'; ?>;">
                            <?= number_format($mp->materia_prima_stock, 1); ?>
                        </div>
                        <div class="small text-muted">kg</div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ── Layout: Resumen + 3 Stock cards (4 columnas iguales) ── -->
    <div class="row mb-4">

        <!-- Resumen producción del día — siempre visible -->
        <div class="col-lg-3 mb-3">
            <div class="card shadow h-100 border-left-primary">
                <div class="card-header py-2 bg-primary text-white">
                    <span class="font-weight-bold" style="font-size:13px;">
                        <i class="fa fa-industry mr-1"></i> Producción — <?= date('d/m/Y'); ?>
                    </span>
                    <br><small class="text-white-50" style="font-size:11px;">solo confirmados</small>
                </div>
                <div class="card-body py-2 px-2">
                    <?php if (empty($resumen_hoy)): ?>
                        <div class="text-center text-muted py-3" style="font-size:12px;">
                            <i class="fa fa-info-circle"></i><br>Sin producción confirmada hoy
                        </div>
                    <?php else: ?>
                        <?php foreach ($MEDIDAS_VALIDAS as $tipo_nom => $medidas_tipo):
                            if (!isset($resumen_hoy[$tipo_nom])) continue;
                            $colores = $color_map[$tipo_nom] ?? ['bg'=>'#f5f5f5','border'=>'#bdbdbd','text'=>'#424242'];
                            $desc    = $tipo_info_map[$tipo_nom]['descripcion'] ?? $tipo_nom;
                            ?>
                            <div class="border rounded p-1 mb-2" style="background:<?= $colores['bg']; ?>; border-color:<?= $colores['border']; ?> !important;">
                                <div class="font-weight-bold mb-1" style="color:<?= $colores['text']; ?>; font-size:13px;">
                                    <?= $desc; ?>-<?= $tipo_nom; ?>
                                </div>
                                <?php foreach ($medidas_tipo as $med):
                                    if (!isset($resumen_hoy[$tipo_nom][$med])) continue;
                                    $datos = $resumen_hoy[$tipo_nom][$med];
                                    ?>
                                    <div style="margin: 2px 0; line-height:1.3;">
                                        <span style="font-weight:700; font-size:13px; color:<?= $colores['text']; ?>;"><?= $med; ?>:</span>
                                        <span style="font-weight:700; font-size:16px; color:<?= $colores['text']; ?>; margin-left:2px;"><?= number_format($datos['und']); ?></span>
                                        <small style="font-size:10px; color:<?= $colores['text']; ?>;">und</small>
                                        <span class="text-muted" style="font-size:10px; margin-left:4px;">(<?= number_format($datos['kg'], 1); ?> kg)</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 3 Stock cards -->
        <?php foreach ($MEDIDAS_VALIDAS as $tipo_nom => $medidas_tipo):
            if (!isset($tipo_info_map[$tipo_nom])) continue;
            $info    = $tipo_info_map[$tipo_nom];
            $colores = $color_map[$tipo_nom] ?? ['bg'=>'#f5f5f5','border'=>'#bdbdbd','text'=>'#424242'];
            ?>
            <div class="col-lg-3 mb-3">
                <div class="card shadow h-100"
                     style="border-left: 4px solid <?= $colores['border']; ?>; background-color: <?= $colores['bg']; ?>;">
                    <div class="card-header py-2"
                         style="background-color: <?= $colores['bg']; ?>; border-bottom: 1px solid <?= $colores['border']; ?>;">
                <span class="font-weight-bold" style="color: <?= $colores['text']; ?>; font-size:15px;">
                    <?= $info['descripcion']; ?>-<?= $tipo_nom; ?>
                </span>
                    </div>
                    <div class="card-body py-2">
                        <table class="table table-sm table-borderless mb-0">
                            <thead>
                            <tr>
                                <th style="color:<?= $colores['text']; ?>; font-size:13px;">Medida</th>
                                <th class="text-right" style="color:<?= $colores['text']; ?>; font-size:13px;">Stock (und)</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($medidas_tipo as $med):
                                $cant = $stock_lookup[$tipo_nom][$med] ?? 0;
                                ?>
                                <tr>
                                    <td style="font-size:14px; color:<?= $colores['text']; ?>; font-weight:500;"><?= $med; ?></td>
                                    <td class="text-right font-weight-bold"
                                        style="font-size:20px; color: <?= $cant > 0 ? $colores['text'] : '#e53935'; ?>">
                                        <?= number_format($cant); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

    </div>




    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <form method="GET" action="" class="form-inline flex-wrap" style="gap:8px;">
                        <input type="hidden" name="c" value="<?= htmlspecialchars($_GET['c'] ?? ''); ?>">
                        <input type="hidden" name="a" value="<?= htmlspecialchars($_GET['a'] ?? ''); ?>">
                        <h6 class="m-0 font-weight-bold text-primary mr-3">Procesos de Producción</h6>
                        <div class="form-group mb-0 mr-2">
                            <label class="mr-1 small font-weight-bold">Desde</label>
                            <input type="date" name="desde" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($filtro_desde); ?>">
                        </div>
                        <div class="form-group mb-0 mr-2">
                            <label class="mr-1 small font-weight-bold">Hasta</label>
                            <input type="date" name="hasta" class="form-control form-control-sm"
                                   value="<?= htmlspecialchars($filtro_hasta); ?>">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa fa-search"></i> Buscar
                        </button>
                        <a href="?c=<?= urlencode($_GET['c'] ?? ''); ?>&a=<?= urlencode($_GET['a'] ?? ''); ?>" class="btn btn-secondary btn-sm">
                            <i class="fa fa-refresh"></i> Hoy
                        </a>
                        <span class="ml-2 small text-muted">
                            <?= count($procesos); ?> registro(s) encontrado(s)
                        </span>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm" id="dataTable" width="100%" cellspacing="0">
                            <thead class="text-capitalize thead-light">
                            <tr>
                                <th>#</th>
                                <th>Línea</th>
                                <th>Fecha</th>
                                <th>Horarios</th>
                                <th>Tipos / Medidas</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php $a = 1; foreach ($procesos as $p):
                                $row_class = $p->proceso_confirmado ? 'table-success' : 'table-warning';
                            ?>
                                <tr id="fila_proc<?= $p->id_proceso; ?>" class="<?= $row_class; ?>">
                                    <td><?= $a; ?></td>
                                    <td><strong>L<?= $p->proceso_linea; ?></strong></td>
                                    <td><?= date('d-m-Y', strtotime($p->proceso_fecha)); ?></td>
                                    <td style="white-space:nowrap; font-size:12px;">
                                        <div><small class="text-muted">Enc:</small> <strong><?= substr($p->proceso_hora_encendido, 0, 5); ?></strong></div>
                                        <div><small class="text-muted">Ini:</small> <strong><?= substr($p->proceso_hora_inicio, 0, 5); ?></strong></div>
                                        <div><small class="text-muted">Fin:</small> <strong><?= substr($p->proceso_hora_fin, 0, 5); ?></strong></div>
                                    </td>
                                    <td>
                                        <?php foreach ($p->detalles as $d): ?>
                                            <span class="badge badge-secondary mr-1 mb-1" style="font-size:11px;border-radius:3px;padding:4px 6px;">
                                                <?= $d->tipo_tubo_nombre; ?> <?= $d->medida_valor; ?>
                                                — <?= number_format($d->detalle_cantidad); ?> und
                                                <span class="badge badge-warning text-dark ml-1" style="font-size:10px;"><?= htmlspecialchars($d->materia_prima_abreviatura); ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td id="estado_proc<?= $p->id_proceso; ?>">
                                        <?php if ($p->proceso_confirmado): ?>
                                            <span class="badge badge-success" style="border-radius:3px;padding:4px 7px;">CONFIRMADO</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning text-white" style="border-radius:3px;padding:4px 7px;">PENDIENTE</span>
                                        <?php endif; ?>
                                    </td>
                                    <td id="botones_proc<?= $p->id_proceso; ?>">
                                        <?php if (!$p->proceso_confirmado): ?>
                                            <button class="btn btn-xs btn-info btne"
                                                    onclick="cargar_proceso_editar(<?= $p->id_proceso; ?>)">
                                                <i class="fa fa-edit"></i>
                                            </button>
                                            <button class="btn btn-xs btn-success btne"
                                                    data-toggle="modal"
                                                    data-target="#modalConfirmarProceso"
                                                    onclick="preparar_confirmar(<?= $p->id_proceso; ?>, <?= $p->proceso_linea; ?>)">
                                                <i class="fa fa-check"></i> Confirmar
                                            </button>
                                            <button class="btn btn-xs btn-danger btne"
                                                    data-toggle="modal"
                                                    data-target="#modalEliminarProceso"
                                                    onclick="preparar_eliminar_proceso(<?= $p->id_proceso; ?>, <?= $p->proceso_linea; ?>)">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-xs btn-warning btne"
                                                    data-toggle="modal"
                                                    data-target="#modalClaveEditar"
                                                    onclick="preparar_clave_edicion(<?= $p->id_proceso; ?>)">
                                                <i class="fa fa-unlock"></i> Editar
                                            </button>
                                            <button class="btn btn-xs btn-danger btne"
                                                    data-toggle="modal"
                                                    data-target="#modalEliminarProceso"
                                                    onclick="preparar_eliminar_proceso(<?= $p->id_proceso; ?>, <?= $p->proceso_linea; ?>)">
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
    var TIPOS_TUBO      = <?= json_encode(array_values((array)$tipos_tubo)); ?>;
    var MEDIDAS         = <?= json_encode(array_values((array)$medidas)); ?>;
    var MATERIAS_PRIMAS = <?= json_encode(array_values((array)$materias_primas)); ?>;
</script>
<script src="<?php echo _SERVER_ . _JS_; ?>proceso_productivo.js"></script>
<script src="<?php echo _SERVER_ . _JS_;?>domain.js?v=<?= time();?>"></script>
