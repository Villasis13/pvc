<?php
/**
 * Created by PhpStorm
 * User: cesar
 * Date: 23/08/2024
 * Time: 14:50
 */
?>
<div class="row" style="margin-left: 40px;margin-right: 40px;">
    <div>
        <div style="">
            <img src="<?= _SERVER_;?>styles/logo_angulo.png" width="165px">
        </div>
        <!-- general form elements -->
        <div class="box box-primary" id="esto_si_print">
            <div class="box-header with-border">
                <h5 class="card-title"><strong>Datos: </strong><?php echo $cliente->cliente_apellidos; ?> , <?php echo $cliente->cliente_nombre; ?> | <?php echo $cliente->cliente_tipo_documento; ?>: <?php echo $cliente->cliente_numero_documento; ?> </h5>
            </div>
            <!-- /.box-header -->
            <!-- form start -->
            <div class="box-body">
                <div class="form-row">
                    <div class="form-group col-md-12">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="person_name" class="col-form-label">Nombres</label>
                                <input class="form-control" type="text" id="person_name" value="<?= $cliente->cliente_nombre;?>" onchange="return validar_solo_texto(this.id)" readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="person_surname" class="col-form-label">Apellido</label>
                                <input class="form-control" type="text" id="person_surname" value="<?= $cliente->cliente_apellidos;?>" onchange="return validar_solo_texto(this.id)" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="person_type_document" class="col-form-label">Tipo de Documento</label>
                                <input type="text" class="form-control" value="<?= $cliente->cliente_tipo_documento;?>"  readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="person_dni" class="col-form-label">Número de Documento</label>
                                <input class="form-control" type="text" value="<?= $cliente->cliente_numero_documento;?>"  maxlength="15" onkeyup="return validar_numeros(this.id)" readonly>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <label for="person_number_phone" class="col-form-label">Dirección</label>
                                <input class="form-control" type="text" value="<?= $cliente->cliente_direccion;?>"  onkeyup="return validar_numeros(this.id)" readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="person_genre" class="col-form-label">Referencia</label>
                                <input type="text" class="form-control"  value="<?= $cliente->cliente_referencia;?>" readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="person_civil_state" class="col-form-label">Ciudad</label>
                                <input type="text" class="form-control" value="<?= $cliente->cliente_ciudad;?>"  readonly>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="person_number_phone" class="col-form-label">Telefono 1</label>
                                <input class="form-control" type="text" value="<?= $cliente->cliente_telefono_1;?>"  onkeyup="return validar_numeros(this.id)" readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="person_genre" class="col-form-label">Telefono 2</label>
                                <input type="text" class="form-control"  value="<?= $cliente->cliente_telefono_1;?>" readonly>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="person_number_phone" class="col-form-label">Lugar de Trabajo</label>
                                <input class="form-control" type="text" value="<?= $cliente->cliente_lugar_trabajo;?>"  onkeyup="return validar_numeros(this.id)" readonly>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="person_genre" class="col-form-label">Recomendación</label>
                                <input type="text" class="form-control"  value="<?= $cliente->cliente_recomendacion;?>" readonly>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group col-md-12">
                                <label for="person_number_phone" class="col-form-label">Comentarios</label>
                                <input class="form-control" type="text" value="<?= $cliente->cliente_comentarios;?>"  onkeyup="return validar_numeros(this.id)" readonly>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="col-md-3"><br><br>
                                <a href="javascript:print()" id="btn-print" class="btn btn-success"><i style="color: white" class="fa fa-print"></i></a>
                            </div>
                        </div>
                    </div>
                    <!--<div class="form-group col-md-3">
                        <div class="form-row">
                            <div class="form-group col-md-12" >
                                <img  class="rounded mx-auto d-block" src="<?= $foto;?>" width="180px" alt="">
                            </div>
                        </div>
                    </div>-->
                </div>
                <!-- /.box-body -->
            </div>
        </div>
    </div>
    <!-- /.container-fluid -->
</div>
<style type="text/css" media="print">
    @media print {
        #btn-print{
            display:none;
        }
    }
</style>
