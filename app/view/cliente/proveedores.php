<?php
/**
 * Vista CRUD Proveedores
 * Sistema PVC
 */
?>
<!-- Modal Agregar/Editar Proveedor -->
<div class="modal fade" id="gestionProveedor" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModalProveedor">Agregar Proveedor</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="post" id="gestionarInfoProveedor">
                <div class="modal-body">
                    <div class="container-fluid">
                        <input type="hidden" id="id_proveedor" name="id_proveedor">
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label class="col-form-label">RUC / DNI</label>
                                    <input type="hidden" id="tipo_ruc_proveedor" value="4">
                                    <input class="form-control" type="text" id="proveedor_ruc" name="proveedor_ruc"
                                           placeholder="Ingrese RUC..." maxlength="20"
                                           onkeyup="return validar_numeros(this.id)"
                                           onchange="consultarNumdocumento('tipo_ruc_proveedor', this.id, 'proveedor_razon_social', 'proveedor_direccion')">
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <div class="form-group">
                                    <label class="col-form-label">Razón Social</label>
                                    <input class="form-control" type="text" id="proveedor_razon_social"
                                           name="proveedor_razon_social"
                                           placeholder="Ingrese razón social..." maxlength="150">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="form-group">
                                    <label class="col-form-label">Dirección</label>
                                    <input class="form-control" type="text" id="proveedor_direccion"
                                           name="proveedor_direccion"
                                           placeholder="Ingrese dirección..." maxlength="200">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label class="col-form-label">Teléfono</label>
                                    <input class="form-control" type="text" id="proveedor_telefono"
                                           name="proveedor_telefono"
                                           placeholder="Ingrese teléfono..." maxlength="20"
                                           onkeyup="return validar_numeros(this.id)">
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label class="col-form-label">Email</label>
                                    <input class="form-control" type="text" id="proveedor_email"
                                           name="proveedor_email"
                                           placeholder="Ingrese email..." maxlength="100">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="form-group">
                                    <label class="col-form-label">Persona de Contacto</label>
                                    <input class="form-control" type="text" id="proveedor_contacto"
                                           name="proveedor_contacto"
                                           placeholder="Ingrese nombre de contacto..." maxlength="100">
                                </div>
                            </div>
                            <input type="hidden" name="proveedor_estado" value="1">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fa fa-close fa-sm text-white-50"></i> Cerrar
                    </button>
                    <button type="submit" class="btn btn-success" id="btn-guardar-proveedor">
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
        <button data-toggle="modal" data-target="#gestionProveedor"
                onclick="limpiar_formulario_proveedor()"
                class="d-none d-sm-inline-block btn btn-sm btn-success shadow-sm">
            <i class="fa fa-plus fa-sm text-white-50"></i> Agregar Nuevo
        </button>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Lista de Proveedores Registrados</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead class="text-capitalize">
                            <tr>
                                <th>#</th>
                                <th>RUC / DNI</th>
                                <th>Razón Social</th>
                                <th>Dirección</th>
                                <th>Teléfono</th>
                                <th>Email</th>
                                <th>Contacto</th>
                                <th>Opciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $a = 1;
                            foreach ($proveedores as $p) {
                                    ?>
                                <tr>
                                    <td><?= $a; ?></td>
                                    <td id="proveedorruc<?= $p->id_proveedor; ?>"><?= $p->proveedor_ruc; ?></td>
                                    <td id="proveedorrazonsocial<?= $p->id_proveedor; ?>"><?= $p->proveedor_razon_social; ?></td>
                                    <td id="proveedordireccion<?= $p->id_proveedor; ?>"><?= $p->proveedor_direccion; ?></td>
                                    <td id="proveedortelefono<?= $p->id_proveedor; ?>"><?= $p->proveedor_telefono; ?></td>
                                    <td id="proveedoremail<?= $p->id_proveedor; ?>"><?= $p->proveedor_email; ?></td>
                                    <td id="proveedorcontacto<?= $p->id_proveedor; ?>"><?= $p->proveedor_contacto; ?></td>
                                    <td id="botonopciones<?= $p->id_proveedor; ?>">
                                        <button data-toggle="modal" data-target="#gestionProveedor"
                                                onclick="editar_proveedor(
                                                <?= $p->id_proveedor; ?>,
                                                    '<?= addslashes($p->proveedor_ruc); ?>',
                                                    '<?= addslashes($p->proveedor_razon_social); ?>',
                                                    '<?= addslashes($p->proveedor_direccion); ?>',
                                                    '<?= addslashes($p->proveedor_telefono); ?>',
                                                    '<?= addslashes($p->proveedor_email); ?>',
                                                    '<?= addslashes($p->proveedor_contacto); ?>'
                                                    )"
                                                class="btn btn-xs btn-info btne">
                                            <i class="fa fa-edit"></i> Editar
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
    </div>
</div>
<!-- /.container-fluid -->
</div>

<script src="<?php echo _SERVER_ . _JS_; ?>proveedor.js"></script>
<script src="<?php echo _SERVER_ . _JS_;?>domain.js?v=<?= time();?>"></script>