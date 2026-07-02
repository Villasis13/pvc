<div class="container-fluid">
    <?php
    $meses = [];
    $semanas_por_mes = [];
    $meses_esp = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
    // Obtenemos la fecha actual
    $fecha_actual = new DateTime($inputInicio);
    // Usamos el intervalo exacto que viene del controlador
    $intervalo_un_anio = new DateInterval($intervalo_exacto);
    // Calculamos la fecha final sumando el intervalo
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
        $meses[] = $mes_esp;
        $semanas_por_mes[$mes_esp] = $numero_semanas;

        // Avanzamos al siguiente mes
        $fecha_actual->modify('first day of next month');
    }
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="card mb-3">
                <div class="card-header">
                    <h6 class="text-primary">Filtro de Búsqueda</h6>
                </div>
                <div class="card-body">
                    <form action="<?= _SERVER_?>Reporte/vencimiento" method="post">
                        <input type="hidden" name="statusEnvie" id="statusEnvie" value="1">
                        <div class="row">
                            <div class="col-lg-3 col-md-3 col-sm-4">
                                <label for="fechaIni">Desde</label>
                                <input type="date" name="fechaIni" class="form-control" value="<?= $inputInicio ?>" id="fechaIni">
                            </div>
                            <div class="col-lg-3 col-md-3 col-sm-4">
                                <label for="fechaFi">Hasta</label>
                                <input type="date" name="fechaFi" class="form-control" value="<?= $inputFin ?>" id="fechaFi">
                            </div>
                            <div class="col-lg-3 col-md-3 col-sm-4 d-flex align-items-center justify-content-start">
                                <button class="btn text-white bg-primary mt-4" type="submit">
                                    <i class="fa fa-search"></i> Buscar
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="card shadow mb-4">
                <div class="card-header d-flex">
                    <div class="col-md-8">
                        <h6 class="text-primary">Plan de trabajo</h6>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">

                        <?php foreach ($analistas as $a): ?>
                            <div class="d-sm-flex align-items-center justify-content-between mb-4">
                                <h4><img src="<?= _SERVER_.$a->usuario_imagen ?>" width="30"> <?php echo $a->usuario_nickname; ?></h4>
                            </div>
                            <div class="table-wrapper">
                                <table border="1" style="text-align: center">
                                    <thead>
                                    <tr>
                                        <th rowspan="2">Cliente</th>
                                        <?php foreach ($meses as $mes): ?>
                                            <th colspan="<?php echo $semanas_por_mes[$mes]; ?>"><?php echo $mes; ?></th>
                                        <?php endforeach; ?>
                                    </tr>
                                    <tr>
                                        <?php foreach ($meses as $mes): ?>
                                            <?php for ($i = 1; $i <= $semanas_por_mes[$mes]; $i++): ?>
                                                <th>Semana <?php echo $i; ?></th>
                                            <?php endfor; ?>
                                        <?php endforeach; ?>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    // Obtener tareas del analista agrupadas por cliente
                                    $tareas = $this->reporte->tareas_por_analista($a->id_usuario);
                                    $tareas_por_cliente = [];

                                    // Agrupamos las tareas por cliente
                                    foreach ($tareas as $t) {
                                        $tareas_por_cliente[$t->cliente_razon_social][] = $t;
                                    }

                                    // Recorremos cada cliente y sus respectivas tareas
                                    foreach ($tareas_por_cliente as $cliente => $tareas_cliente) {
                                        $nombre_servicio = $tareas_cliente[0]->servicio_base_descripcion;
                                        echo '<tr>';
                                        echo '<td>' . $cliente . ' - ' . $nombre_servicio . '</td>';

                                        foreach ($meses as $mes) {
                                            for ($semana = 1; $semana <= $semanas_por_mes[$mes]; $semana++) {
                                                $tareas_en_semana = [];
                                                $carpetas_mostradas = [];
                                                foreach ($tareas_cliente as $t) {
                                                    if (in_array($t->id_carpeta, $carpetas_mostradas)) {
                                                        continue;
                                                    }
                                                    if($t->tarea_tipo==0){
                                                        $fecha_entrega = new DateTime($t->archivo_entrega);
                                                    }else{
                                                        $fecha_entrega = new DateTime($t->archivo_vencimiento);
                                                    }
                                                    $mes_entrega = $meses_esp[$fecha_entrega->format('F')] . ' ' . $fecha_entrega->format('Y');
                                                    $semana_entrega = ceil($fecha_entrega->format('d') / 7);

                                                    // Si la tarea corresponde al mes y semana actual
                                                    if ($mes == $mes_entrega && $semana == $semana_entrega) {
                                                        if($t->tarea_tipo==1){
                                                            $tareas_en_semana[] = [
                                                                'estado' => 'vencimiento',
                                                                'nombre' => $t->carpeta_nombre,
                                                                'entrega' => $t->archivo_vencimiento,
                                                                'carpeta' => $t->id_carpeta,
                                                            ];
                                                        }
                                                        $carpetas_mostradas[] = $t->id_carpeta;
                                                    }
                                                }
                                                if (!empty($tareas_en_semana)) {
                                                    // Ordenar las tareas por fecha de entrega
                                                    usort($tareas_en_semana, function($a, $b) {
                                                        $fechaA = new DateTime($a['entrega']);
                                                        $fechaB = new DateTime($b['entrega']);
                                                        return $fechaA <=> $fechaB; // Ordenar de menor a mayor
                                                    });
                                                    echo '<td>';
                                                    foreach ($tareas_en_semana as $tarea) {
                                                        $fecha_entrega = new DateTime($tarea['entrega']);
                                                        echo '<a href="'._SERVER_.'Contrato/detalle_carpeta/'.$tarea['carpeta'].'" target="_blank"><div class="task-item '.$tarea['estado'].'" data-entrega="Entrega: ' . $fecha_entrega->format('d-m-Y') . '">' . $tarea['nombre'] . '</div></a>';
                                                    }
                                                    echo '</td>';
                                                } else {
                                                    echo '<td></td>';
                                                }

                                            }
                                        }
                                        echo '</tr>';
                                    }
                                    ?>
                                    </tbody>
                                </table>
                            </div>
                            <br>
                        <?php endforeach; ?>

                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<!-- /.container-fluid -->
</div>
<!-- End of Main Content -->
<script src="<?php echo _SERVER_ . _JS_;?>domain.js"></script>
<script src="<?php echo _SERVER_ . _JS_;?>cliente.js"></script>
<style>
    .table-wrapper {
        overflow-x: auto;
        margin-bottom: 20px;
        background-color: #f8f9fa;
        padding: 10px;
        border-radius: 5px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-family: Arial, sans-serif;
    }

    th, td {
        padding: 10px;
        text-align: center;
        border: 1px solid #dddddd;
    }

    th {
        background-color: #f8f9fa;
        color: #333333;
        font-weight: bold;
    }

    td {
        background-color: #ffffff;
        color: #555555;
    }

    tr:nth-child(even) td {
        background-color: #f2f2f2;
    }

    tr:hover td {
        background-color: #f1f1f1;
    }

    h4 {
        color: #4e73df;
        font-weight: bold;
        margin-top: 20px;
    }

    .card-header h6 {
        font-weight: bold;
        color: #4e73df;
    }

    .card {
        border-radius: 10px;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }

    .card-body {
        padding: 20px;
        background-color: #ffffff;
    }

    .task-item {
        display: inline-block;
        padding: 8px 12px;
        margin: 5px 0;

        color: white;
        border-radius: 5px;
        font-size: 14px;
        font-weight: bold;
        text-align: center;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        cursor: pointer;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        position: relative;
        transition: background-color 0.3s ease, transform 0.2s ease;
    }
    .atrasado{
        background-color: orange;
    }

    .pendiente{
        background-color: #4e73df;
    }
    .vencimiento{
        background-color: green;
    }
    .tareas_pendientes{
        background-color: #ff4d4d;
    }
    .bola{
        width: 20px;height: 20px;border-radius: 50%;margin-left: 2px;margin-right: 2px;
    }
    .task-item:hover {
        /*background-color: #375a7f;*/
        transform: translateY(-2px);
    }

    /* Tooltip personalizado */
    .tooltip {
        position: absolute;
        background-color: #333;
        color: #fff;
        padding: 5px 10px;
        font-size: 12px;
        border-radius: 4px;
        white-space: nowrap;
        pointer-events: none;
        opacity: 0;
        transition: opacity 0.2s ease-in-out;
        z-index: 10;
    }

</style>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.task-item').forEach(function(task) {
            task.addEventListener('mouseenter', function() {
                var tooltip = document.createElement('div');
                tooltip.className = 'tooltip';
                tooltip.innerText = this.dataset.entrega;
                document.body.appendChild(tooltip);

                var rect = this.getBoundingClientRect();
                var tooltipWidth = tooltip.offsetWidth;

                // Ajuste de posición para que el tooltip aparezca debajo
                tooltip.style.left = rect.left + (rect.width / 2) - (tooltipWidth / 2) + 'px';
                tooltip.style.top = window.scrollY + rect.bottom + 10 + 'px'; // Usamos window.scrollY para asegurar que el tooltip se posicione correctamente
                tooltip.style.opacity = 1;

                this.addEventListener('mouseleave', function() {
                    tooltip.remove();
                });
            });
        });
    });



</script>