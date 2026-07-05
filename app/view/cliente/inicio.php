<div class="modal fade" id="gestionCliente" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Agregar/Editar</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="id_tipo_documento" class="col-form-label">Tipo Documento (*)</label>
                                <select class="form-control" name="id_tipo_documento" id="id_tipo_documento">
                                    <option value="" >Seleccione...</option>
                                    <?php
                                    foreach ($tipo_documento as $td){
                                        echo "<option value='$td->id_tipodocumento'>$td->tipo_documento_abr</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label for="cliente_numero_documento" class="col-form-label">Número de Documento (*)</label>
                                <input class="form-control" onkeyup="validar_numeros('cliente_numero_documento')" onchange="consultarNumdocumento('id_tipo_documento',this.id,'cliente_razon_social','cliente_direccion')" type="text" id="cliente_numero_documento" name="cliente_numero_documento" maxlength="20">
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="form-group">
                                <label for="cliente_razon_social" class="col-form-label">Razón social/Nombre (*)</label>
                                <input class="form-control" type="text" id="cliente_razon_social" name="cliente_razon_social" maxlength="500">
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="cliente_tipo" class="col-form-label">Tipo de Cliente (*)</label>
                                <select class="form-control" id="cliente_tipo" name="cliente_tipo">
                                    <option value="">Seleccione...</option>
                                    <option value="FE">FE - FERRETERÍA</option>
                                    <option value="RE">RE - REVENDEDORES</option>
                                    <option value="CD">CD - CLIENTE DIRECTO</option>
                                    <option value="OB">OB - OBRAS</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-lg-6" style="display:none;">
                            <div class="form-group">
                                <label for="cliente_nombre" class="col-form-label">Nombre</label>
                                <input class="form-control" type="hidden" id="id_cliente" name="id_cliente" maxlength="11" readonly>
                                <input class="form-control" value=" " type="text" id="cliente_nombre" name="cliente_nombre" maxlength="150">
                            </div>
                        </div>
                        <div class="col-lg-6" style="display:none;">
                            <div class="form-group">
                                <label for="cliente_apellidos" class="col-form-label">Apellidos</label>
                                <input class="form-control" value=" " type="text" id="cliente_apellidos" name="cliente_apellidos" maxlength="150">
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label class="col-form-label">
                                    Dirección Fiscal
<!--                                    <span class="badge badge-warning">FISCAL</span>-->
                                </label>
                                <textarea class="form-control" id="cliente_direccion"
                                          name="cliente_direccion" maxlength="200"
                                          rows="2" placeholder="Dirección fiscal..."></textarea>
                            </div>
                        </div>

                        <!-- Direcciones Comerciales dinámicas -->
                        <div class="col-lg-12 mb-3">
                            <hr>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="col-form-label font-weight-bold mb-0">
                                    Direcciones Comerciales
<!--                                    <span class="badge badge-info">COMERCIAL</span>-->
                                </label>
                                <button type="button" class="btn btn-info btn-sm"
                                        onclick="agregar_fila_direccion()">
                                    <i class="fa fa-plus"></i> Agregar
                                </button>
                            </div>
                            <div id="contenedor_direcciones_comerciales">
                                <!-- Se cargan dinámicamente -->
                            </div>
                            <small class="text-muted">
                                <i class="fa fa-info-circle"></i>
                                Cada dirección comercial debe ser diferente a las demás.
                            </small>
                        </div>

                        <!--<div class="col-lg-12">
                            <div class="form-group">
                                <label for="cliente_referencia" class="col-form-label">Referencia</label>
                                <input class="form-control" type="text" id="cliente_referencia" name="cliente_referencia" maxlength="200">
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="cliente_ciudad" class="col-form-label">Ciudad</label>
                                <input class="form-control" type="text" id="cliente_ciudad" name="cliente_ciudad" maxlength="200">
                            </div>
                        </div>-->
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="cliente_telefono_1" class="col-form-label">Teléfono 1</label>
                                <input class="form-control" type="text" onkeyup="return validar_numeros(this.id)" id="cliente_telefono_1" name="cliente_telefono_1" maxlength="30">
                            </div>
                        </div>
                        <div class="col-lg-4">
                            <div class="form-group">
                                <label for="cliente_telefono_2" class="col-form-label">Teléfono 2</label>
                                <input class="form-control" type="text" onkeyup="return validar_numeros(this.id)" id="cliente_telefono_2" name="cliente_telefono_2" maxlength="30">
                            </div>
                        </div>
                        <div class="col-lg-12" style="display: none">
                            <div class="form-group">
                                <label for="cliente_recomendacion" class="col-form-label">Recomendación</label>
                                <input class="form-control" value=" " type="text" id="cliente_recomendacion" name="cliente_recomendacion" maxlength="200">
                            </div>
                        </div>
                        <div class="col-lg-12" style="display: none">
                            <div class="form-group">
                                <label for="cliente_lugar_trabajo" class="col-form-label">Lugar de Trabajo</label>
                                <input class="form-control" value=" " type="text" id="cliente_lugar_trabajo" name="cliente_lugar_trabajo" maxlength="500">
                            </div>
                        </div>
                        <div class="col-lg-12">
                            <div class="form-group">
                                <label for="cliente_comentarios" class="col-form-label">Comentarios</label>
                                <input class="form-control" type="text" id="cliente_comentarios" name="cliente_comentarios" maxlength="500">
                            </div>
                        </div>

                        <!--<div class="col-lg-12" id="containerCrearUsuario">
                            <hr>
                            <div class="form-group">
                                <label for="name_users" class="col-form-label">Nombre de Usuario (*)</label>
                                <input class="form-control" type="text" id="name_users" name="name_users">
                            </div>
                        </div>-->
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fa fa-close fa-sm text-white-50"></i> Cerrar</button>
                <button type="button" class="btn btn-success" id="btn-agregar-cliente" onclick="gestionar_cliente()"><i class="fa fa-save fa-sm text-white-50"></i> Guardar</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal Direcciones Comerciales -->
<div class="modal fade" id="modalDireccionesComerciales" tabindex="-1"
     role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fa fa-map-marker text-info"></i>
                    Direcciones Comerciales —
                    <span id="label_cliente_direcciones" class="text-primary"></span>
                </h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" id="contenido_direcciones_comerciales">
                <div class="text-center">
                    <i class="fa fa-spinner fa-spin"></i> Cargando...
                </div>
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

    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800"><?= $_SESSION['controlador'] . '/' . $_SESSION['accion'];?></h1>
        <button data-toggle="modal" data-target="#gestionCliente" onclick="cambiar_texto_formulario('exampleModalLabel', 'Agregar Nuevo Cliente'); agregar_cliente()" class="d-sm-inline-block btn btn-sm btn-success shadow-sm"><i class="fa fa-plus fa-sm text-white-50"></i> Agregar Nuevo</button>
    </div>

    <!-- /.row (main row) -->
    <div class="row">
        <div class="col-lg-12">
            <!-- DataTales Example -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Lista de Clientes</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead class="text-capitalize">
                            <tr>
                                <th>ID</th>
                                <th>Documento</th>
                                <th>Razón social</th>
                                <th>Tipo</th>
                                <th>Dirección</th>
                                <th>Telf</th>
<!--                                <th>Recomendación</th>-->
<!--                                <th>Lugar Trabajo</th>-->
                                <th>Comentarios</th>
                                <th>Acción</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php
                            $corre = 1;
                            $tipos_cliente_label = [
                                'FE' => 'FE - FERRETERÍA',
                                'RE' => 'RE - REVENDEDORES',
                                'CD' => 'CD - CLIENTE DIRECTO',
                                'OB' => 'OB - OBRAS',
                            ];
                            foreach ($clientes as $m){
                                ?>
                                <tr>
                                    <td><?= $corre;?></td>
                                    <td><?= $m->tipo_documento_abr. " ".$m->cliente_numero_documento;?></td>
                                    <td><?= $m->cliente_razon_social;?></td>
                                    <td><?= $tipos_cliente_label[$m->cliente_tipo] ?? '—'; ?></td>
                                    <td><?= $m->cliente_direccion;?></td>
                                    <td><?= $m->cliente_telefono_1." ".$m->cliente_telefono_2 ?></td>
<!--                                    <td>--><?php //echo $m->cliente_recomendacion?><!--</td>-->
<!--                                    <td>--><?php //echo $m->cliente_lugar_trabajo?><!--</td>-->
                                    <td><?= $m->cliente_comentarios?></td>
                                    <td id="botoncliente<?= $m->id_cliente;?>">
                                        <button data-toggle-tooltip="tooltip" data-placement="top" title="Editar Cliente" data-toggle="modal"  data-target="#gestionCliente" class="btn btn-sm btn-primary" onclick="cambiar_texto_formulario('exampleModalLabel', 'Editar Cliente'); edicion_cliente(<?= $m->id_cliente;?>)" >
                                            <i class="fa fa-pencil"></i>
                                        </button>

                                        <button data-toggle-tooltip="tooltip" data-placement="top" title="Ver Direcciones Comerciales"
                                                data-toggle="modal" data-target="#modalDireccionesComerciales"
                                                class="btn btn-sm btn-info"
                                                onclick="ver_direcciones_comerciales(<?= $m->id_cliente;?>,
                                                        '<?= addslashes($m->cliente_razon_social); ?>')">
                                            <i class="fa fa-map-marker"></i>
                                        </button>

                                        <?php if ($m->cliente_estado == 1){ ?>
                                            <button id="btnClienteCambiarEstado<?= $m->id_cliente ?>" class="btn btn-sm btn-danger"  data-toggle-tooltip="tooltip" data-placement="top" title="Deshabilitar Cliente" onclick="preguntar('¿Estás seguro que deseas deshabilitar el cliente?','cambiarEstadoCliente','Si','No',<?= $m->id_cliente;?>,0)" >
                                                <i class="fa fa-ban"></i>
                                            </button>
                                        <?php }else{?>
                                            <button id="btnClienteCambiarEstado<?= $m->id_cliente ?>" data-toggle-tooltip="tooltip" data-placement="top" title="Activar Cliente" class="btn btn-sm btn-success" onclick="preguntar('¿Estás seguro que deseas eliminar el archivo?','cambiarEstadoCliente','Si','No',<?= $m->id_cliente;?>,1)" >
                                                <i class="fa fa-check"></i>
                                            </button>
                                        <?php }?>
                                    </td>
                                </tr>
                                <?php
                                $corre++;
                            }
                            ?>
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
<!-- End of Main Content -->
<script src="<?php echo _SERVER_ . _JS_;?>domain.js?v=<?= time();?>"></script>
<script src="<?php echo _SERVER_ . _JS_;?>cliente.js?v=<?= time();?>"></script>