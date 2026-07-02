<?php
/**
 * Vista CRUD Preproceso
 * Sistema PVC
 */
?>

<!-- Modal Confirmar Eliminar -->
<div class="modal fade" id="modalEliminarPreproceso" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmar Eliminación</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body text-center">
                <input type="hidden" id="id_preproceso_eliminar">
                <p>¿Está seguro de eliminar el registro <strong id="label_eliminar"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">
                    <i class="fa fa-close"></i> Cancelar
                </button>
                <button type="button" class="btn btn-danger" id="btn-confirmar-eliminar"
                        onclick="confirmar_eliminar_preproceso()">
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
    </div>

    <div class="row">

        <!-- ── Columna Formulario ── -->
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary" id="titulo_formulario_preproceso">
                        Registrar Preproceso
                    </h6>
                </div>
                <div class="card-body">
                    <form method="post" id="gestionarInfoPreproceso">
                        <input type="hidden" id="id_preproceso" name="id_preproceso">

                        <div class="form-group">
                            <label class="col-form-label">Materia Prima</label>
                            <select class="form-control" id="id_materia_prima" name="id_materia_prima"
                                    onchange="actualizar_descripcion_mp()">
                                <?php foreach ($materias_primas as $mp): ?>
                                    <option value="<?= $mp->id_materia_prima; ?>"
                                            data-nombre="<?= htmlspecialchars($mp->materia_prima_nombre); ?>">
                                        <?= $mp->materia_prima_nombre; ?>
                                        (<?= $mp->materia_prima_abreviatura; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <input type="hidden" id="preproceso_descripcion" name="preproceso_descripcion" value="PVC">

                        <div class="form-group">
                            <label class="col-form-label">Cantidad</label>
                            <div class="input-group">
                                <input class="form-control" type="number"
                                       id="preproceso_cantidad" name="preproceso_cantidad"
                                       min="0.01" step="0.01"
                                       placeholder="Ingrese cantidad...">
                                <div class="input-group-append">
                                    <span class="input-group-text">kg</span>
                                </div>
                            </div>
                            <small class="text-muted">Se sumará al stock de la materia prima seleccionada</small>
                        </div>

                        <div class="form-group">
                            <label class="col-form-label">Fecha</label>
                            <input class="form-control" type="date"
                                   id="preproceso_fecha" name="preproceso_fecha">
                        </div>

                        <div class="form-group">
                            <label class="col-form-label">Hora</label>
                            <!-- type="time" solo muestra HH:MM, sin segundos ni avance automático -->
                            <input class="form-control" type="time"
                                   id="preproceso_hora" name="preproceso_hora">
                        </div>

                        <div style="display: none" class="form-group">
                            <label class="col-form-label">Estado</label>
                            <select id="preproceso_estado" name="preproceso_estado"
                                    class="form-control"
                                    onchange="cambiar_color_estado('preproceso_estado')">
                                <option value="1" style="background-color:#17a673;color:white;" selected>HABILITADO</option>
                                <option value="0" style="background-color:#e74a3b;color:white;">DESHABILITADO</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary"
                                    onclick="limpiar_formulario_preproceso()">
                                <i class="fa fa-times"></i> Limpiar
                            </button>
                            <button type="submit" class="btn btn-success" id="btn-guardar-preproceso">
                                <i class="fa fa-save fa-sm text-white-50"></i> Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ── Columna Tabla ── -->
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Lista de Preprocesos Registrados</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead class="text-capitalize">
                            <tr>
                                <th>#</th>
                                <th>Materia Prima</th>
                                <th>Cantidad</th>
                                <th>Fecha</th>
                                <th>Hora</th>
<!--                                <th>Estado</th>-->
                                <th>Acciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $a = 1;
                            foreach ($preprocesos as $p) {
                                $estado        = "DESHABILITADO";
                                $estilo_estado = "class=\"texto-deshabilitado\"";
                                if ($p->preproceso_estado == 1) {
                                    $estado        = "HABILITADO";
                                    $estilo_estado = "class=\"texto-habilitado\"";
                                }
                                ?>
                                <tr id="fila_preproceso<?= $p->id_preproceso; ?>">
                                    <td><?= $a; ?></td>
                                    <td id="preprocesodesc<?= $p->id_preproceso; ?>"><?= $p->preproceso_descripcion; ?></td>
                                    <td id="preprocesocant<?= $p->id_preproceso; ?>"><?= number_format($p->preproceso_cantidad, 2); ?> kg</td>
                                    <td id="preprocesofecha<?= $p->id_preproceso; ?>"><?= date('d-m-Y', strtotime($p->preproceso_fecha)); ?></td>
                                    <td id="preprocesohora<?= $p->id_preproceso; ?>"><?= substr($p->preproceso_hora, 0, 5); ?></td>
<!--                                    <td --><?php //= $estilo_estado; ?><!-- id="preprocesostado--><?php //= $p->id_preproceso; ?><!--">--><?php //= $estado; ?><!--</td>-->
                                    <td id="botonopciones<?= $p->id_preproceso; ?>">
                                        <button class="btn btn-xs btn-info btne"
                                                onclick="editar_preproceso(
                                                <?= $p->id_preproceso; ?>,
                                                        '<?= addslashes($p->preproceso_descripcion); ?>',
                                                <?= $p->preproceso_cantidad; ?>,
                                                        '<?= $p->preproceso_fecha; ?>',
                                                        '<?= substr($p->preproceso_hora, 0, 5); ?>',
                                                <?= $p->preproceso_estado; ?>,
                                                <?= $p->id_materia_prima ?? 3; ?>
                                                        )">
                                            <i class="fa fa-edit"></i> Editar
                                        </button>
                                        <button class="btn btn-xs btn-danger btne"
                                                data-toggle="modal"
                                                data-target="#modalEliminarPreproceso"
                                                onclick="eliminar_preproceso(
                                                <?= $p->id_preproceso; ?>,
                                                        '<?= addslashes($p->preproceso_descripcion); ?>'
                                                        )">
                                            <i class="fa fa-trash"></i> Eliminar
                                        </button>
                                    </td>
                                </tr>
                                <?php $a++; ?>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div><!-- /.row -->
</div>
<!-- /.container-fluid -->
</div>

<script src="<?php echo _SERVER_ . _JS_; ?>preproceso.js"></script>
<script src="<?php echo _SERVER_ . _JS_;?>domain.js?v=<?= time();?>"></script>
