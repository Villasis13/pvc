<?php
/**
 * Vista CRUD Vendedores
 * Sistema PVC
 */
?>
<!-- Modal Agregar/Editar Vendedor -->
<div class="modal fade" id="gestionVendedor" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalVendedor">Agregar Vendedor</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="post" id="gestionarInfoVendedor">
                <div class="modal-body">
                    <div class="container-fluid">
                        <input type="hidden" id="id_vendedor" name="id_vendedor">
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="form-group">
                                    <label class="col-form-label">Nombre del Vendedor</label>
                                    <input class="form-control" type="text" id="vendedor_nombre"
                                           name="vendedor_nombre"
                                           placeholder="Ingrese nombre del vendedor..." maxlength="150">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-close fa-sm text-white-50"></i> Cerrar
                    </button>
                    <button type="submit" class="btn btn-success" id="btn-guardar-vendedor">
                        <i class="fa fa-save fa-sm text-white-50"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Begin Page Content -->
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?= $_SESSION['controlador'] . '/' . $_SESSION['accion']; ?></h1>
        <button data-toggle="modal" data-target="#gestionVendedor"
                onclick="limpiar_formulario_vendedor()"
                class="d-none d-sm-inline-block btn btn-sm btn-success shadow-sm">
            <i class="fa fa-plus fa-sm text-white-50"></i> Agregar Nuevo
        </button>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Lista de Vendedores Registrados</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead class="text-capitalize">
                            <tr>
                                <th>#</th>
                                <th>Nombre</th>
                                <th>Estado</th>
                                <th>Opciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $a = 1;
                            foreach ($vendedores as $v) {
                                    ?>
                                <tr>
                                    <td><?= $a; ?></td>
                                    <td id="vendedornombre<?= $v->id_vendedor; ?>"><?= $v->vendedor_nombre; ?></td>
                                    <td>
                                        <?= ($v->vendedor_estado == 1) ? 'ACTIVO' : 'INACTIVO'; ?>
                                    </td>
                                    <td id="botonopciones<?= $v->id_vendedor; ?>">
                                        <button data-toggle="modal" data-target="#gestionVendedor"
                                                onclick="editar_vendedor(
                                                <?= $v->id_vendedor; ?>,
                                                    '<?= addslashes($v->vendedor_nombre); ?>'
                                                    )"
                                                class="btn btn-xs btn-info btne">
                                            <i class="fa fa-edit"></i> Editar
                                        </button>
                                        <?php if ($v->vendedor_estado == 1){ ?>
                                            <button id="btnVendedorCambiarEstado<?= $v->id_vendedor ?>" class="btn btn-xs btn-danger" title="Deshabilitar Vendedor" onclick="preguntar('¿Estás seguro que deseas deshabilitar el vendedor?','cambiarEstadoVendedor','Si','No',<?= $v->id_vendedor;?>,0)">
                                                <i class="fa fa-ban"></i>
                                            </button>
                                        <?php }else{?>
                                            <button id="btnVendedorCambiarEstado<?= $v->id_vendedor ?>" title="Activar Vendedor" class="btn btn-xs btn-success" onclick="preguntar('¿Estás seguro que deseas activar el vendedor?','cambiarEstadoVendedor','Si','No',<?= $v->id_vendedor;?>,1)">
                                                <i class="fa fa-check"></i>
                                            </button>
                                        <?php }?>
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
    </div>
</div>
<!-- /.container-fluid -->
</div>

<script src="<?php echo _SERVER_ . _JS_; ?>vendedor.js"></script>
<script src="<?php echo _SERVER_ . _JS_;?>domain.js?v=<?= time();?>"></script>
