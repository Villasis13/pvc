<?php
$meses = [];
$semanas_por_mes = [];
$meses_esp = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
// Obtenemos la fecha actual
//    $fecha_actual = new DateTime();
//    $intervalo_un_anio = new DateInterval('P1Y');
// Obtenemos la fecha actual
$fecha_actual = new DateTime($inputInicio);
//    // Usamos el intervalo exacto que viene del controlador
$intervalo_un_anio = new DateInterval($intervalo_exacto);

// Calculamos la fecha final (un año desde la fecha actual)
$fecha_final = clone $fecha_actual;
$fecha_final->add($intervalo_un_anio);
while ($fecha_actual <= $fecha_final) {
    $mes = $fecha_actual->format('F Y');
    $mes_esp = $meses_esp[$fecha_actual->format('F')] . ' ' . $fecha_actual->format('Y');
    $primer_dia_mes = new DateTime($fecha_actual->format('Y-m-01'));
    $ultimo_dia_mes = new DateTime($fecha_actual->format('Y-m-t'));

    // Calculamos el número de semanas del mes
    $numero_semanas = ceil($ultimo_dia_mes->format('j') / 7);

    // Guardamos el mes y el número de semanas
    $meses[] = ['mes'=>$mes_esp,'fecha'=>$fecha_actual->format('Y-m')];

    // Avanzamos al siguiente mes
    $fecha_actual->modify('first day of next month');
}
?>


<div class="container-fluid">
    <div class="row">
        <div class="col-lg-12">
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="text-primary">Filtro de Búsqueda</h6>
                </div>
                <div class="card-body">
                    <form action="<?= _SERVER_?>Reporte/gestion_tareas_por_contrato" method="post">
                        <div class="row align-items-center">
                            <?php if ($id_rol == 2 || $id_rol == 3){?>
                                <div class="col-lg-3 col-md-3 col-sm-12">
                                    <label for="id_usuario" class="form-control-label">Analista / Gestor</label>
                                    <select name="id_usuario" id="id_usuario" class="form-control">
                                        <option value="">Seleccionar...</option>
                                        <?php foreach ($usuariosFiltros as $u){?>
                                            <option value="<?= $u->id_usuario?>" <?= $idUsers == $u->id_usuario ? 'selected' : '' ?> ><?= $u->persona_nombre?> - <?= $u->usuario_nickname?></option>
                                        <?php }?>
                                    </select>
                                </div>
                            <?php }else{ ?>
                                <input type="hidden" name="id_usuario" id="id_usuario" value="<?= $idUsers ?>">
                            <?php } ?>
                            <div class="col-lg-2 col-md-2 col-sm-12">
                                <label for="fechaInicio" class="form-control-label">Desde</label>
                                <input type="month" class="form-control" id="fechaInicio" name="fechaInicio" required value="<?= $inputInicio; ?>">
                            </div>
                            <div class="col-lg-2 col-md-2 col-sm-12">
                                <label for="fechaFinal" class="form-control-label">Hasta</label>
                                <input type="month" class="form-control" id="fechaFinal" name="fechaFinal" required value="<?= $inputFin; ?>">
                            </div>
                            <div class="col-lg-2 col-md-4 col-sm-12">
                                <button class="btn btn-primary mt-4"><i class="fa fa-search"></i> Buscar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php  if ($idUsers){?>
                <?php foreach ($contratos as $ca){?>
                    <div class="col-lg-12 col-md-12 col-sm-12 mt-4 mb-3 d-flex align-items-center justify-content-between">
                        <h4 style="color: black;font-weight: bold"><?= $ca->servicio_base_descripcion ?> - <?= $ca->cliente_razon_social ?></h4>
                        <a href="<?= _SERVER_?>Reporte/generar_excel_gestion_tareas_contra/<?= $idUsers.'/'.date('Ym',strtotime($inputInicio)).'/'.date('Ym',strtotime($inputFin)).'/'.$ca->id_contrato ?>" target="_blank" class="btn btn-success text-white  mt-4"><i class="fa fa-file-excel-o"></i> Generar Excel</a>
                    </div>
                    <div class="col-lg-12">
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="text-primary">REPORTE DE PRODUCCIÓN</h6>
                            </div>
                            <div class="row justify-content-between">
                                <div class="col-lg-9 col-md-9 col-sm-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead>
                                            <tr style="background: #bbd3eb ;color: black;text-align: center">
                                                <th>Estado de Tareas</th>
                                                <?php foreach ($meses as $mes): ?>
                                                    <th><?php echo $mes['mes']; ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                                // Cantidad de Tareas Programadas
                                                $arrayCanTaPro= [];
                                                // Cantidad de Tareas Atrasadas
                                                $arrayCanTaAtr= [];
                                                // Cantidad de Tareas Entregadas
                                                $arrayCanTaEntre= [];
                                                // Contratos Asignados
                                                $arrayCanAsig= [];
                                            for ($i = 1;$i <= 3;$i++){ ?>
                                                <tr style="<?= $i == 4 ? 'background: #e4ecdd;' : ''?>color: black;text-align: center">
                                                    <?php
                                                    switch ($i) {
                                                        case 1:
                                                            $label = "Cantidad de Tareas Programadas";
                                                            break;
                                                        case 2:
                                                            $label = "Cantidad de Tareas Atrasadas";
                                                            break;
                                                        case 3:
                                                            $label = "Cantidad de Tareas Entregadas";
                                                            break;
//                                                        case 4:
//                                                            $label = "Contratos Asignados";
//                                                            break;
                                                        default:
                                                            $label = "";
                                                    }
                                                    ?>
                                                    <td><?= $label ?></td>
                                                    <?php foreach ($meses as $mes):
                                                        switch ($i) {
                                                            case 1: // Cantidad de Tareas Programadas
                                                                $cantidades = count($this->reporte->listar_tareas_programas_por_fecha($idUsers,$mes['fecha'],$ca->id_contrato));
                                                                $arrayCanTaPro[] = $cantidades;
                                                                break;
                                                            case 2: // Cantidad de Tareas Atrasadas
                                                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($idUsers,$mes['fecha'],2,$ca->id_contrato));
                                                                $arrayCanTaAtr[] = $cantidades;
                                                                break;
                                                            case 3: // Cantidad de Tareas Entregadas
                                                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($idUsers,$mes['fecha'],3,$ca->id_contrato));
                                                                $arrayCanTaEntre[] = $cantidades;
                                                                break;
                                                            case 4: // Contratos Asignados
//                                                                $cantidades = count($this->reporte->listar_contratos_fecha_x_usuario_($idUsers,$mes['fecha']));
                                                                $arrayCanAsig[] = 0;
                                                                break;
                                                            default:
                                                                $cantidades = 0;
                                                        }
                                                        ?>

                                                        <th><?php echo $cantidades; ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php } ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-2 col-sm-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead>
                                            <tr style="background: #f4edcd  ;color: black;text-align: center">
                                                <th>Promedio</th>
                                                <th>Ratio</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                                $promedio1 = 0;
                                                $promedio2 = 0;
                                                $promedio3 = 0;
                                                $promedio4 = 0;
                                                // Cantidad de Tareas Programadas
                                                if ($arrayCanTaPro){
                                                    $promedio1 = round(array_sum($arrayCanTaPro) / count($arrayCanTaPro),2);
                                                }
                                                // Cantidad de Tareas Atrasadas
                                                if ($arrayCanTaAtr){
                                                    $promedio2 = round(array_sum($arrayCanTaAtr) / count($arrayCanTaAtr),2);
                                                }
                                                // Cantidad de Tareas Entregadas
                                                if ($arrayCanTaEntre){
                                                    $promedio3 = round(array_sum($arrayCanTaEntre) / count($arrayCanTaEntre),2);
                                                }
                                                // Contratos Asignados
                                                if ($arrayCanAsig){
                                                    $promedio4 = round(array_sum($arrayCanAsig) / count($arrayCanAsig),2);
                                                }
                                            ?>

                                                <tr style="color: black;text-align: center">
                                                    <td><?= $promedio1?></td>
                                                    <td>100 %</td>
                                                </tr>
                                                <tr style="color: black;text-align: center">
                                                    <td><?= $promedio2?></td>
                                                    <td>
                                                        <?= ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0' ?>
                                                    </td>
                                                </tr>
                                                <tr style="color: black;text-align: center">
                                                    <td><?= $promedio3?></td>
                                                    <td>
                                                        <?= ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0' ?>
                                                    </td>
                                                </tr>
<!--                                                <tr style="color: black;text-align: center">-->
<!--                                                    <td>--><?php //= $promedio4?><!--</td>-->
<!--                                                    <td></td>-->
<!--                                                </tr>-->

                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="text-primary">REPORTE DE CUMPLIMIENTO</h6>
                            </div>
                            <div class="row justify-content-between">
                                <div class="col-lg-9 col-md-9 col-sm-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead>
                                            <tr style="background: #bbd3eb ;color: black;text-align: center">
                                                <th>Estado de Tareas</th>
                                                <?php foreach ($meses as $mes): ?>
                                                    <th><?php echo $mes['mes']; ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                            // Cantidad de Tareas Programadas
                                            $arrayCanTaPro= [];
                                            // Cantidad de Tareas Atrasadas
                                            $arrayCanTaAtr= [];
                                            // Cantidad de Tareas Entregadas en Fecha
                                            $arrayCanTaEnFe= [];
                                            // Cantidad de Tareas Entregadas Fuera de Fecha
                                            $arrayCanTaEnFuFe= [];
                                            for ($i = 1;$i <= 4;$i++){ ?>
                                                <tr style="color: black;text-align: center">
                                                    <?php
                                                    switch ($i) {
                                                        case 1:
                                                            $label = "Cantidad de Tareas Programadas";
                                                            break;
                                                        case 2:
                                                            $label = "Cantidad de Tareas Atrasadas";
                                                            break;
                                                        case 3:
                                                            $label = "Cantidad de Tareas Entregadas en Fecha";
                                                            break;
                                                        case 4:
                                                            $label = "Cantidad de Tareas Entregadas Fuera de Fecha";
                                                            break;
                                                        default:
                                                            $label = "";
                                                    }
                                                    ?>
                                                    <td><?= $label ?></td>
                                                    <?php foreach ($meses as $mes):
                                                        switch ($i) {
                                                            case 1: // Cantidad de Tareas Programadas
                                                                $cantidades = count($this->reporte->listar_tareas_programas_por_fecha($idUsers,$mes['fecha'],$ca->id_contrato));
                                                                $arrayCanTaPro[] = $cantidades;
                                                                break;
                                                            case 2: // Cantidad de Tareas Atrasadas
                                                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($idUsers,$mes['fecha'],2,$ca->id_contrato));
                                                                $arrayCanTaAtr[] = $cantidades;
                                                                break;
                                                            case 3: // Cantidad de Tareas Entregadas en Fecha
                                                                $taE = $this->reporte->contar_tareas_entregadas_por_fecha_variable($idUsers,$mes['fecha'],3,$ca->id_contrato);
                                                                $cantidades = $taE->en_fecha ? $taE->en_fecha : 0;
                                                                $arrayCanTaEnFe[] = $cantidades;
                                                                break;
                                                            case 4: // Cantidad de Tareas Entregadas Fuera de Fecha
                                                                $taE = $this->reporte->contar_tareas_entregadas_por_fecha_variable($idUsers,$mes['fecha'],3,$ca->id_contrato);
                                                                $cantidades = $taE->fuera_fecha ? $taE->fuera_fecha : 0;
                                                                $arrayCanTaEnFuFe[] = $cantidades;
                                                                break;
                                                            default:
                                                                $cantidades = 0;
                                                        }
                                                        ?>
                                                        <th><?php echo $cantidades; ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php } ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-2 col-sm-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead>
                                            <tr style="background: #f4edcd  ;color: black;text-align: center">
                                                <th>Promedio</th>
                                                <th>Ratio</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                            $promedio1 = 0;
                                            $promedio2 = 0;
                                            $promedio3 = 0;
                                            $promedio4 = 0;
                                            // Cantidad de Tareas Programadas
                                            if ($arrayCanTaPro){
                                                $promedio1 = round(array_sum($arrayCanTaPro) / count($arrayCanTaPro),2);
                                            }
                                            // Cantidad de Tareas Atrasadas
                                            if ($arrayCanTaAtr){
                                                $promedio2 = round(array_sum($arrayCanTaAtr) / count($arrayCanTaAtr),2);
                                            }
                                            // Cantidad de Tareas Entregadas en Fecha
                                            if ($arrayCanTaEnFe){
                                                $promedio3 = round(array_sum($arrayCanTaEnFe) / count($arrayCanTaEnFe),2);
                                            }
                                            // Cantidad de Tareas Entregadas Fuera de Fecha
                                            if ($arrayCanTaEnFuFe){
                                                $promedio4 = round(array_sum($arrayCanTaEnFuFe) / count($arrayCanTaEnFuFe),2);
                                            }
                                            ?>

                                            <tr style="color: black;text-align: center">
                                                <td><?= $promedio1?></td>
                                                <td>100 %</td>
                                            </tr>
                                            <tr style="color: black;text-align: center">
                                                <td><?= $promedio2?></td>
                                                <td>
                                                    <?= ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0' ?>
                                                </td>
                                            </tr> <tr style="color: black;text-align: center">
                                                <td><?= $promedio3?></td>
                                                <td>
                                                    <?= ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0' ?>
                                                </td>
                                            </tr>
                                            <tr style="color: black;text-align: center">
                                                <td><?= $promedio4?></td>
                                                <td>
                                                    <?= ($promedio1 != 0) ? number_format(($promedio4 / $promedio1) * 100, 2) . ' %' : '0' ?>
                                                </td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card mb-3">
                            <div class="card-header">
                                <h6 class="text-primary">REPORTE DE CALIDAD</h6>
                            </div>
                            <div class="row justify-content-between">
                                <div class="col-lg-9 col-md-9 col-sm-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead>
                                            <tr style="background: #bbd3eb ;color: black;text-align: center">
                                                <th>Estado de Tareas</th>
                                                <?php foreach ($meses as $mes): ?>
                                                    <th><?php echo $mes['mes']; ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                            // Cantidad de Tareas Aprobadas
                                            $arrayCanTaApro= [];
                                            // Cantidad de Tareas Aprobadas sin Observaciones
                                            $arrayCanTaAprSinOb= [];
                                            // Cantidad de Tareas Aprobadas con Observaciones
                                            $arrayCanTaAprConOb= [];
                                            for ($i = 1;$i <= 3;$i++){ ?>
                                                <tr style="color: black;text-align: center">
                                                    <?php
                                                    switch ($i) {
                                                        case 1:
                                                            $label = "Cantidad de Tareas Aprobadas";
                                                            break;
                                                        case 2:
                                                            $label = "Cantidad de Tareas Aprobadas sin Observaciones";
                                                            break;
                                                        case 3:
                                                            $label = "Cantidad de Tareas Aprobadas con Observaciones";
                                                            break;
                                                        default:
                                                            $label = "";
                                                    }
                                                    ?>
                                                    <td><?= $label ?></td>
                                                    <?php foreach ($meses as $mes):
                                                            switch ($i) {
                                                                case 1: // Cantidad de Tareas Aprobadas
                                                                    $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($idUsers,$mes['fecha'],5,$ca->id_contrato));
                                                                    $arrayCanTaApro[]= $cantidades;
                                                                    break;
                                                                case 2: // Cantidad de Tareas Aprobadas sin Observaciones
                                                                    $da = $this->reporte->contar_tareas_aprobadas_por_fecha_variable($idUsers,$mes['fecha'],5,$ca->id_contrato);
                                                                    $cantidades = $da['sin'];
                                                                    $arrayCanTaAprSinOb[]= $cantidades;
                                                                    break;
                                                                case 3: // Cantidad de Tareas Aprobadas con Observaciones
                                                                    $da = $this->reporte->contar_tareas_aprobadas_por_fecha_variable($idUsers,$mes['fecha'],5,$ca->id_contrato);
                                                                    $cantidades = $da['con'];
                                                                    $arrayCanTaAprConOb[]= $cantidades;
                                                                    break;
                                                                default:
                                                                    $cantidades = 0;
                                                            }
                                                        ?>
                                                        <th><?php echo $cantidades; ?></th>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php } ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-lg-2 col-md-2 col-sm-12">
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-hover">
                                            <thead>
                                            <tr style="background: #f4edcd  ;color: black;text-align: center">
                                                <th>Promedio</th>
                                                <th>Ratio</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                                $promedio1 = 0;
                                                $promedio2 = 0;
                                                $promedio3 = 0;
                                                if ($arrayCanTaApro){
                                                    // Cantidad de Tareas Aprobadas
                                                    $promedio1 = round(array_sum($arrayCanTaApro) / count($arrayCanTaApro),2);
                                                }
                                                if ($arrayCanTaAprSinOb){
                                                    // Cantidad de Tareas Aprobadas sin Observaciones
                                                    $promedio2 = round(array_sum($arrayCanTaAprSinOb) / count($arrayCanTaAprSinOb),2);
                                                }
                                                if ($arrayCanTaAprConOb){
                                                    // Cantidad de Tareas Aprobadas con Observaciones
                                                    $promedio3 = round(array_sum($arrayCanTaAprConOb) / count($arrayCanTaAprConOb),2);
                                                }
                                            ?>

                                            <tr style="color: black;text-align: center">
                                                <td><?= $promedio1?></td>
                                                <td>100 %</td>
                                            </tr>
                                            <tr style="color: black;text-align: center">
                                                <td><?= $promedio2?></td>
                                                <td>
                                                    <?= ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0' ?>
                                                </td>
                                            </tr> <tr style="color: black;text-align: center">
                                                <td><?= $promedio3?></td>
                                                <td>
                                                    <?= ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0' ?>
                                                </td>
                                            </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php }?>
        <?php }?>
    </div>
</div>
</div>
<script src="<?php echo _SERVER_ . _JS_;?>domain.js"></script>
<style>

</style>
