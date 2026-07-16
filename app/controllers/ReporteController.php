<?php
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Dompdf\Dompdf;
use Dompdf\Options;

require 'app/models/Reporte.php';
require 'app/models/Usuario.php';
require 'app/models/Contrato.php';
class ReporteController{
    private $reporte;
    private $usuario;
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;
    private $contrato;
    public function __construct(){
        $this->reporte = new Reporte();
        $this->usuario = new Usuario();
        $this->encriptar = new Encriptar();
        $this->log = new Log();
        $this->sesion = new Sesion();
        $this->validar = new Validar();
        $this->contrato = new Contrato();
    }
    public function plan_trabajo(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            $id_rol = $this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_);
            $idUsers = $this->encriptar->desencriptar($_SESSION['c_u'],_FULL_KEY_);

            $usuariosFiltros = $this->usuario->listar_usuarios_x_niveles([3,4,5]);

            // Si llegan las fechas desde un formulario, las usamos
            if (isset($_POST['statusEnvie'])) {
                $inputInicio = $_POST['fechaIni'];
                $inputFin = $_POST['fechaFi'];
                $idUserPlanTrabajo = $_POST['idUserPlanTrabajo'];

                if ($id_rol == 2 || $id_rol == 3){ // SUPERADMIN O ADMINISTRADOR

                    if ($idUserPlanTrabajo){

                        $analistas = $this->usuario->listar_varios_usuarios_x_id([$idUserPlanTrabajo]);

                    }else{

                        $analistas = $this->usuario->listar_usuarios_x_niveles([3,4,5]);

                    }

                }elseif ($id_rol == 4 || $id_rol == 5){ // ANALISTA O GESTOR

                    if ($id_rol == 4){ // ANALISTA

                        $contratos = $this->contrato->listar_contratos_activos_x_analista($idUsers);

                        $idUs = [$idUsers];
                        foreach ($contratos as $con) {
                            if ($con->id_usuario_gestor && !in_array($con->id_usuario_gestor, $idUs)) {
                                $idUs[] = $con->id_usuario_gestor;
                            }
                        }
                        $idUs = array_unique($idUs);

                        $analistas = $this->usuario->listar_varios_usuarios_x_id($idUs);

                    }else{

                        $analistas = $this->usuario->listar_varios_usuarios_x_id([$idUsers]);

                    }

                }
            } else {
                // Fecha actual
                $fechaActual = new DateTime("now");

                $fechaInicio = clone $fechaActual;
                $fechaFinal = clone $fechaActual;

                $fechaInicio->modify("-2 months");
                $fechaFinal->modify("+2 months");

                $inputInicio = $fechaInicio->format("Y-m-d");
                $inputFin = $fechaFinal->format("Y-m-d");

                $idUserPlanTrabajo = null;

                if ($id_rol == 2 || $id_rol == 3){ // SUPERADMIN O ADMINISTRADOR

                    $analistas = $this->usuario->listar_usuarios_x_niveles([3,4,5]);

                }elseif ($id_rol == 4 || $id_rol == 5){ // ANALISTA O GESTOR

                    if ($id_rol == 4){ // ANALISTA

                        $contratos = $this->contrato->listar_contratos_activos_x_analista($idUsers);

                        $idUs = [$idUsers];
                        foreach ($contratos as $con) {
                            if ($con->id_usuario_gestor && !in_array($con->id_usuario_gestor, $idUs)) {
                                $idUs[] = $con->id_usuario_gestor;
                            }
                        }
                        $idUs = array_unique($idUs);

                        $analistas = $this->usuario->listar_varios_usuarios_x_id($idUs);

                    }else{

                        $analistas = $this->usuario->listar_varios_usuarios_x_id([$idUsers]);

                    }
                }
            }

            // Calculamos la diferencia entre las fechas
            $fechaInicio = new DateTime($inputInicio);
            $fechaFin = new DateTime($inputFin);
            $intervalo = $fechaInicio->diff($fechaFin);

            // Formateamos el intervalo en el formato correcto para DateInterval
            $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';

            // Pasamos el intervalo a la vista
            $intervalo_exacto = $intervalo_formateado;

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function plan_por_contrato(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            $id_rol = $this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_);
            $idUsers = $this->encriptar->desencriptar($_SESSION['c_u'],_FULL_KEY_);

            $usuariosFiltros = $this->usuario->listar_usuarios_x_niveles([3,4,5]);

            // Si llegan las fechas desde un formulario, las usamos
            if (isset($_POST['statusEnvie'])) {
                $inputInicio = $_POST['fechaIni'];
                $inputFin = $_POST['fechaFi'];
                $idUserPlanTrabajo = $_POST['idUserPlanTrabajo'];

                if ($id_rol == 2 || $id_rol == 3){ // SUPERADMIN O ADMINISTRADOR

                    if ($idUserPlanTrabajo){

                        $analistas = $this->usuario->listar_varios_usuarios_x_id([$idUserPlanTrabajo]);

                    }else{

                        $analistas = $this->usuario->listar_usuarios_x_niveles([3,4,5]);

                    }

                }elseif ($id_rol == 4 || $id_rol == 5){ // ANALISTA O GESTOR

                    if ($id_rol == 4){ // ANALISTA

                        $contratos = $this->contrato->listar_contratos_activos_x_analista($idUsers);

                        $idUs = [$idUsers];
                        foreach ($contratos as $con) {
                            if ($con->id_usuario_gestor && !in_array($con->id_usuario_gestor, $idUs)) {
                                $idUs[] = $con->id_usuario_gestor;
                            }
                        }
                        $idUs = array_unique($idUs);

                        $analistas = $this->usuario->listar_varios_usuarios_x_id($idUs);

                    }else{

                        $analistas = $this->usuario->listar_varios_usuarios_x_id([$idUsers]);

                    }

                }
            } else {
                // Fecha actual
                $fechaActual = new DateTime("now");

                $fechaInicio = clone $fechaActual;
                $fechaFinal = clone $fechaActual;

                $fechaInicio->modify("-2 months");
                $fechaFinal->modify("+2 months");

                $inputInicio = $fechaInicio->format("Y-m-d");
                $inputFin = $fechaFinal->format("Y-m-d");

                $idUserPlanTrabajo = null;

                if ($id_rol == 2 || $id_rol == 3){ // SUPERADMIN O ADMINISTRADOR

                    $analistas = $this->usuario->listar_usuarios_x_niveles([3,4,5]);

                }elseif ($id_rol == 4 || $id_rol == 5){ // ANALISTA O GESTOR

                    if ($id_rol == 4){ // ANALISTA

                        $contratos = $this->contrato->listar_contratos_activos_x_analista($idUsers);

                        $idUs = [$idUsers];
                        foreach ($contratos as $con) {
                            if ($con->id_usuario_gestor && !in_array($con->id_usuario_gestor, $idUs)) {
                                $idUs[] = $con->id_usuario_gestor;
                            }
                        }
                        $idUs = array_unique($idUs);

                        $analistas = $this->usuario->listar_varios_usuarios_x_id($idUs);

                    }else{

                        $analistas = $this->usuario->listar_varios_usuarios_x_id([$idUsers]);

                    }
                }
            }

            // Calculamos la diferencia entre las fechas
            $fechaInicio = new DateTime($inputInicio);
            $fechaFin = new DateTime($inputFin);
            $intervalo = $fechaInicio->diff($fechaFin);

            // Formateamos el intervalo en el formato correcto para DateInterval
            $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';

            // Pasamos el intervalo a la vista
            $intervalo_exacto = $intervalo_formateado;

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/plan_por_contrato.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function gestion_tareas(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            $id_rol = $this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_);
            $idUsers = $this->encriptar->desencriptar($_SESSION['c_u'],_FULL_KEY_);


            $usuariosFiltros = $this->usuario->listar_usuarios_x_niveles([3,4,5]);
            $fechaActual = new DateTime("now");
            $fechaInicio = clone $fechaActual;
            $fechaFinal = clone $fechaActual;
            $fechaInicio->modify("-2 months");
            $fechaFinal->modify("+2 months");
            $inputInicio = $fechaInicio->format("Y-m");
            $inputFin = $fechaFinal->format("Y-m");

            $idUsers = "";
            if($id_rol == 2  || $id_rol == 3){ // SUPERADMIN O ADMINISTRADOR
                if (isset($_POST['id_usuario']) && $_POST['id_usuario']){
                    $idUsers = $_POST['id_usuario'];
                }else{
                    $idUsers = $this->encriptar->desencriptar($_SESSION['c_u'],_FULL_KEY_);
                }
            }elseif ($id_rol == 4 || $id_rol == 5){ // ANALISTA O GESTOR
                $idUsers = $this->encriptar->desencriptar($_SESSION['c_u'],_FULL_KEY_);
            }

            if (isset($_POST['fechaInicio']) && isset($_POST['fechaFinal'])){
                $inputInicio = $_POST['fechaInicio'];
                $inputFin = $_POST['fechaFinal'];
            }



            // Calculamos la diferencia entre las fechas
            $fechaInicio = new DateTime($inputInicio);
            $fechaFin = new DateTime($inputFin);
            $intervalo = $fechaInicio->diff($fechaFin);

            // Formateamos el intervalo en el formato correcto para DateInterval
            $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';

            // Pasamos el intervalo a la vista
            $intervalo_exacto = $intervalo_formateado;


            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/gestion_tareas.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function gestion_tareas_por_contrato(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            $id_rol = $this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_);
            $idUsers = $this->encriptar->desencriptar($_SESSION['c_u'],_FULL_KEY_);


            $usuariosFiltros = $this->usuario->listar_usuarios_x_niveles([3,4,5]);
            $fechaActual = new DateTime("now");
            $fechaInicio = clone $fechaActual;
            $fechaFinal = clone $fechaActual;
            $fechaInicio->modify("-2 months");
            $fechaFinal->modify("+2 months");
            $inputInicio = $fechaInicio->format("Y-m");
            $inputFin = $fechaFinal->format("Y-m");

            $idUsers = "";
            if($id_rol == 2  || $id_rol == 3){ // SUPERADMIN O ADMINISTRADOR
                if (isset($_POST['id_usuario']) && $_POST['id_usuario']){
                    $idUsers = $_POST['id_usuario'];
                }else{
                    $idUsers = $this->encriptar->desencriptar($_SESSION['c_u'],_FULL_KEY_);
                }
            }elseif ($id_rol == 4 || $id_rol == 5){ // ANALISTA O GESTOR
                $idUsers = $this->encriptar->desencriptar($_SESSION['c_u'],_FULL_KEY_);
            }

            if (isset($_POST['fechaInicio']) && isset($_POST['fechaFinal'])){
                $inputInicio = $_POST['fechaInicio'];
                $inputFin = $_POST['fechaFinal'];
            }

            $contratos = $this->reporte->listar_contratos_x_usuario_($idUsers);


            // Calculamos la diferencia entre las fechas
            $fechaInicio = new DateTime($inputInicio);
            $fechaFin = new DateTime($inputFin);
            $intervalo = $fechaInicio->diff($fechaFin);

            // Formateamos el intervalo en el formato correcto para DateInterval
            $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';

            // Pasamos el intervalo a la vista
            $intervalo_exacto = $intervalo_formateado;


            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/gestion_tareas_por_contrato.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function vencimiento(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            $analistas = $this->usuario->listar_usuarios_por_rol(4);
            // Si llegan las fechas desde un formulario, las usamos
            if (isset($_POST['statusEnvie'])) {
                $inputInicio = $_POST['fechaIni'];
                $inputFin = $_POST['fechaFi'];
            } else {
                // Si no llegan fechas, usamos la fecha actual y sumamos un año
                $inputInicio = date('Y-m-d');
                $fecha_actual = new DateTime($inputInicio);
                $fecha_actual->modify('+1 year');
                $inputFin = $fecha_actual->format('Y-m-d');
            }

            // Calculamos la diferencia entre las fechas
            $fechaInicio = new DateTime($inputInicio);
            $fechaFin = new DateTime($inputFin);
            $intervalo = $fechaInicio->diff($fechaFin);

            // Formateamos el intervalo en el formato correcto para DateInterval
            $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';

            // Pasamos el intervalo a la vista
            $intervalo_exacto = $intervalo_formateado;

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/vencimiento.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function generar_excel_plan_trabajo(){
        try{

            $id_usuario = $_GET['id'] ?? null;
            $fechaInicio = $_GET['id2'] ?? null;
            $fechaFinal = $_GET['id3'] ?? null;
            if ($id_usuario && $fechaInicio && $fechaFinal){

                $informacionUsuario = $this->usuario->listar_usuario($id_usuario);
                $date = DateTime::createFromFormat('Ymd', $fechaInicio);
                $dateFinal = DateTime::createFromFormat('Ymd', $fechaFinal);
                $fechaFormateadaInicio = $date->format('Y-m-d');
                $fechaFormateadaFinal = $dateFinal->format('Y-m-d');
                /* ---------------------------------------------------------- */
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $row = 1;
                /* --------- Agregar título en negritas ------------*/

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, "Analista / Gestor");
                $sheet->mergeCells("A$row:C$row");

                $sheet->setCellValue('D'.$row, "");

                $sheet->setCellValue('E'.$row, "Fecha de Reporte");
                $sheet->mergeCells("E$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, $informacionUsuario->persona_nombre.' '.$informacionUsuario->persona_apellido_paterno.' '.$informacionUsuario->persona_apellido_materno);
                $titleStyle = $sheet->getStyle('A'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("A$row:C$row");

                $sheet->setCellValue('D'.$row, "");

                $forI = date('d/m/Y',strtotime($fechaFormateadaInicio));
                $forF = date('d/m/Y',strtotime($fechaFormateadaFinal));
                $sheet->setCellValue('E'.$row, "Desde $forI Hasta  $forF");
                $titleStyle = $sheet->getStyle('E'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("E$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:G$row");
                $row++;

                // Agregar datos a las celdas para la cabecera
                $sheet->setCellValue('A'.$row, 'MES');
                $sheet->setCellValue('B'.$row, 'TAREA');
                $sheet->setCellValue('C'.$row, 'CARPETA');
                $sheet->setCellValue('D'.$row, 'CONTRATO');
                $sheet->setCellValue('E'.$row, 'SEMANA DE ASIGNACIÓN');
                $sheet->setCellValue('F'.$row, 'ESTADO');
                $sheet->setCellValue('G'.$row, 'USUARIO - ÚLTIMO COMENTARIO');
                // Establecer el ancho de las columnas A a L
                $sheet->getColumnDimension('A')->setWidth(15);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('B')->setWidth(45);
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('C')->setWidth(22);
                $sheet->getStyle('C'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('D')->setWidth(22);
                $sheet->getStyle('D'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('E')->setWidth(18);
                $sheet->getStyle('E'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('F')->setWidth(18);
                $sheet->getStyle('F'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('G')->setWidth(22);
                $sheet->getStyle('G'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

                $rowStyle = $sheet->getStyle("A$row:G$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;

                $sheet->freezePane('A'.$row);

                // Calculamos la diferencia entre las fechas
                $fechaInicio = new DateTime($fechaFormateadaInicio);
                $fechaFin = new DateTime($fechaFormateadaFinal);
                $intervalo = $fechaInicio->diff($fechaFin);
                $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';
                $intervalo_exacto = $intervalo_formateado;
                $meses_esp = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
                $da = $this->generarMeses($fechaFormateadaInicio,$intervalo_exacto);
                $meses = $da['meses'];
                $semanas_por_mes = $da['semanas'];

                $tareas = $this->reporte->tareas_por_analista_new_general($id_usuario);
                $tareas_por_cliente = [];
                // Agrupamos las tareas por cliente
                foreach ($tareas as $t) {
                    $tareas_por_cliente[$t->cliente_razon_social][] = $t;
                }
                $tareasGeneralAG = [];
                foreach ($tareas_por_cliente as $cliente => $tareas_cliente){
                    foreach ($meses as $mes) {
                        for ($semana = 1; $semana <= $semanas_por_mes[$mes]; $semana++) {
                            $tareas_en_semana = [];
                            $carpetas_mostradas = [];
                            foreach ($tareas_cliente as $t) {

                                if (in_array($t->id_carpeta, $carpetas_mostradas)) {
                                    continue;
                                }

                                $fecha_entrega = new DateTime($t->archivo_entrega);
                                $mes_entrega = $meses_esp[$fecha_entrega->format('F')] . ' ' . $fecha_entrega->format('Y');
                                $semana_entrega = ceil($fecha_entrega->format('d') / 7);

                                // Si la tarea corresponde al mes y semana actual
                                if ($mes == $mes_entrega && $semana == $semana_entrega) {

                                    $tareas_en_semana[] = [
                                        'estado' => $t->archivo_entrega < date('Y-m-d') ? 'atrasado' : 'pendiente',
                                        'nombre' => $t->carpeta_nombre,
                                        'nombreTarea' => $t->archivo_nombre,
                                        'entrega' => $t->archivo_entrega,
                                        'id_contrato' => $t->id_contrato,
                                        'carpeta' => $t->id_carpeta,
                                        'id_archivo' => $t->id_archivo,
                                        'archivo_estado_tarea' => $t->archivo_estado_tarea,
                                        'mes' => $mes,
                                        'semana' => $semana,
                                    ];

                                    $carpetas_mostradas[] = $t->id_carpeta;
                                }
                            }
                            if (!empty($tareas_en_semana)){
                                usort($tareas_en_semana, function($a, $b) {
                                    $fechaA = new DateTime($a['entrega']);
                                    $fechaB = new DateTime($b['entrega']);
                                    return $fechaA <=> $fechaB; // Ordenar de menor a mayor
                                });
                                $tareasGeneralAG = array_merge($tareasGeneralAG, $tareas_en_semana);
                            }
                        }
                    }
                }
                $listaTareas = $tareasGeneralAG;
                usort($listaTareas, function($a, $b) {
                    $fechaA = new DateTime($a['entrega']);
                    $fechaB = new DateTime($b['entrega']);
                    return $fechaA <=> $fechaB; // Ordenar de menor a mayor
                });

                foreach ($listaTareas as $m) {

                    $informacionContrato = $this->contrato->listar_contrato_x_id_completo_($m['id_contrato']);
                    $status = $this->contrato->listarEstadoTareaGeneral($m['archivo_estado_tarea'],$m['entrega'],$m['id_archivo']);
                    /* ----------------- INICIO - LISTAR EL ULTIMO COMENTARIO DE LA BITÁCORA -----------------*/
                    $idArchivo = (int) $m['id_archivo'];
                    $ultiCome = $this->contrato->listar_ultimo_registro_bitacora($idArchivo);
                    $ultimaComentarioBitacora = $ultiCome ? $ultiCome->usuario_nickname.": ".$ultiCome->bitacora_comentario." - ".date('d-m-Y H:i:s',strtotime($ultiCome->bitacora_fecha_registro)) : 'Sin Comentarios';
                    /* ----------------- FINAL - LISTAR EL ULTIMO COMENTARIO DE LA BITÁCORA -----------------*/


                    $sheet->setCellValue('A'.$row, $m['mes']);
                    $sheet->setCellValue('B'.$row, $m['nombreTarea']);
                    $sheet->setCellValue('C'.$row, $m['nombre']);
                    $sheet->setCellValue('D'.$row, $informacionContrato->cliente_razon_social . "\n" . $informacionContrato->servicio_base_descripcion);
                    $sheet->setCellValue('E'.$row, "Semana ".$m['semana']);
                    $sheet->setCellValue('F'.$row, $status);
                    $sheet->setCellValue('G'.$row, $ultimaComentarioBitacora);

                    $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('C'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('D'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('E'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('F'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('G'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

                    $row++;
                }


                $nombre_excel = "PLAN_TRABAJO_".$informacionUsuario->persona_nombre.'_'.$informacionUsuario->persona_apellido_paterno.'_'.$informacionUsuario->persona_apellido_materno.'_'.$fechaFormateadaInicio.'_al_'.$fechaFormateadaFinal;
                // Configurar las cabeceras para la respuesta
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename='.$nombre_excel.".xlsx");
                header('Cache-Control: max-age=0'); // Para evitar cache

                // Generar el archivo Excel y enviarlo al navegador
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save('php://output');

                // Finaliza la ejecución del script para evitar que se envíe más contenido
                exit();
            }
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function generar_excel_plan_trabajo_contrato(){
        try{

            $id_usuario = $_GET['id'] ?? null;
            $fechaInicio = $_GET['id2'] ?? null;
            $fechaFinal = $_GET['id3'] ?? null;
            $idContrato = $_GET['id4'] ?? null;
            if ($id_usuario && $fechaInicio && $fechaFinal && $idContrato){

                $informacionUsuario = $this->usuario->listar_usuario($id_usuario);
                $informacionContrato = $this->contrato->listar_contrato_x_id_completo_($idContrato);

                $date = DateTime::createFromFormat('Ymd', $fechaInicio);
                $dateFinal = DateTime::createFromFormat('Ymd', $fechaFinal);
                $fechaFormateadaInicio = $date->format('Y-m-d');
                $fechaFormateadaFinal = $dateFinal->format('Y-m-d');
                /* ---------------------------------------------------------- */
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $row = 1;
                /* --------- Agregar título en negritas ------------*/

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:F$row");
                $row++;

                $sheet->setCellValue('A'.$row, "Analista / Gestor");
                $sheet->mergeCells("A$row:C$row");

                $sheet->setCellValue('D'.$row, "");

                $sheet->setCellValue('E'.$row, "Fecha de Reporte");
                $sheet->mergeCells("E$row:F$row");
                $row++;

                $sheet->setCellValue('A'.$row, $informacionUsuario->persona_nombre.' '.$informacionUsuario->persona_apellido_paterno.' '.$informacionUsuario->persona_apellido_materno);
                $titleStyle = $sheet->getStyle('A'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("A$row:C$row");

                $sheet->setCellValue('D'.$row, "");

                $forI = date('d/m/Y',strtotime($fechaFormateadaInicio));
                $forF = date('d/m/Y',strtotime($fechaFormateadaFinal));
                $sheet->setCellValue('E'.$row, "Desde $forI Hasta  $forF");
                $titleStyle = $sheet->getStyle('E'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("E$row:F$row");
                $row++;

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:F$row");
                $row++;

                $sheet->setCellValue('A'.$row, "Contrato: ".$informacionContrato->cliente_razon_social . " - " . $informacionContrato->servicio_base_descripcion);
                $titleStyle = $sheet->getStyle('A'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("A$row:F$row");
                $row++;

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:F$row");
                $row++;

                // Agregar datos a las celdas para la cabecera
                $sheet->setCellValue('A'.$row, 'MES');
                $sheet->setCellValue('B'.$row, 'TAREA');
                $sheet->setCellValue('C'.$row, 'CARPETA');
                $sheet->setCellValue('D'.$row, 'SEMANA DE ASIGNACIÓN');
                $sheet->setCellValue('E'.$row, 'ESTADO');
                $sheet->setCellValue('F'.$row, 'USUARIO - ÚLTIMO COMENTARIO');
                // Establecer el ancho de las columnas A a L
                $sheet->getColumnDimension('A')->setWidth(15);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('B')->setWidth(45);
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('C')->setWidth(22);
                $sheet->getStyle('C'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('D')->setWidth(22);
                $sheet->getStyle('D'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('E')->setWidth(18);
                $sheet->getStyle('E'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getColumnDimension('F')->setWidth(18);
                $sheet->getStyle('F'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

                $rowStyle = $sheet->getStyle("A$row:F$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;

                $sheet->freezePane('A'.$row);

                // Calculamos la diferencia entre las fechas
                $fechaInicio = new DateTime($fechaFormateadaInicio);
                $fechaFin = new DateTime($fechaFormateadaFinal);
                $intervalo = $fechaInicio->diff($fechaFin);
                $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';
                $intervalo_exacto = $intervalo_formateado;
                $meses_esp = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
                $da = $this->generarMeses($fechaFormateadaInicio,$intervalo_exacto);
                $meses = $da['meses'];
                $semanas_por_mes = $da['semanas'];

                $tareas = $this->reporte->tareas_por_analista_new_general_contrato($id_usuario,$idContrato);
                $tareas_por_cliente = [];
                // Agrupamos las tareas por cliente
                foreach ($tareas as $t) {
                    $tareas_por_cliente[$t->cliente_razon_social][] = $t;
                }
                $tareasGeneralAG = [];
                foreach ($tareas_por_cliente as $cliente => $tareas_cliente){
                    foreach ($meses as $mes) {
                        for ($semana = 1; $semana <= $semanas_por_mes[$mes]; $semana++) {
                            $tareas_en_semana = [];
                            $carpetas_mostradas = [];
                            foreach ($tareas_cliente as $t) {

                                if (in_array($t->id_carpeta, $carpetas_mostradas)) {
                                    continue;
                                }

                                $fecha_entrega = new DateTime($t->archivo_entrega);
                                $mes_entrega = $meses_esp[$fecha_entrega->format('F')] . ' ' . $fecha_entrega->format('Y');
                                $semana_entrega = ceil($fecha_entrega->format('d') / 7);

                                // Si la tarea corresponde al mes y semana actual
                                if ($mes == $mes_entrega && $semana == $semana_entrega) {

                                    $tareas_en_semana[] = [
                                        'estado' => $t->archivo_entrega < date('Y-m-d') ? 'atrasado' : 'pendiente',
                                        'nombre' => $t->carpeta_nombre,
                                        'nombreTarea' => $t->archivo_nombre,
                                        'entrega' => $t->archivo_entrega,
                                        'id_contrato' => $t->id_contrato,
                                        'carpeta' => $t->id_carpeta,
                                        'id_archivo' => $t->id_archivo,
                                        'archivo_estado_tarea' => $t->archivo_estado_tarea,
                                        'mes' => $mes,
                                        'semana' => $semana,
                                    ];

                                    $carpetas_mostradas[] = $t->id_carpeta;
                                }
                            }
                            if (!empty($tareas_en_semana)){
                                usort($tareas_en_semana, function($a, $b) {
                                    $fechaA = new DateTime($a['entrega']);
                                    $fechaB = new DateTime($b['entrega']);
                                    return $fechaA <=> $fechaB; // Ordenar de menor a mayor
                                });
                                $tareasGeneralAG = array_merge($tareasGeneralAG, $tareas_en_semana);
                            }
                        }
                    }
                }
                $listaTareas = $tareasGeneralAG;
                usort($listaTareas, function($a, $b) {
                    $fechaA = new DateTime($a['entrega']);
                    $fechaB = new DateTime($b['entrega']);
                    return $fechaA <=> $fechaB; // Ordenar de menor a mayor
                });

                foreach ($listaTareas as $m) {

                    $informacionContrato = $this->contrato->listar_contrato_x_id_completo_($m['id_contrato']);
                    $status = $this->contrato->listarEstadoTareaGeneral($m['archivo_estado_tarea'],$m['entrega'],$m['id_archivo']);
                    /* ----------------- INICIO - LISTAR EL ULTIMO COMENTARIO DE LA BITÁCORA -----------------*/
                    $idArchivo = (int) $m['id_archivo'];
                    $ultiCome = $this->contrato->listar_ultimo_registro_bitacora($idArchivo);
                    $ultimaComentarioBitacora = $ultiCome ? $ultiCome->usuario_nickname.": ".$ultiCome->bitacora_comentario." - ".date('d-m-Y H:i:s',strtotime($ultiCome->bitacora_fecha_registro)) : 'Sin Comentarios';
                    /* ----------------- FINAL - LISTAR EL ULTIMO COMENTARIO DE LA BITÁCORA -----------------*/


                    $sheet->setCellValue('A'.$row, $m['mes']);
                    $sheet->setCellValue('B'.$row, $m['nombreTarea']);
                    $sheet->setCellValue('C'.$row, $m['nombre']);
                    $sheet->setCellValue('D'.$row, "Semana ".$m['semana']);
                    $sheet->setCellValue('E'.$row, $status);
                    $sheet->setCellValue('F'.$row, $ultimaComentarioBitacora);

                    $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('C'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('D'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('E'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle('F'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

                    $row++;
                }


                $nombre_excel = "PLAN_TRABAJO_".$informacionUsuario->persona_nombre.'_'.$informacionUsuario->persona_apellido_paterno.'_'.$informacionUsuario->persona_apellido_materno.'_'.$fechaFormateadaInicio.'_al_'.$fechaFormateadaFinal;
                // Configurar las cabeceras para la respuesta
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename='.$nombre_excel.".xlsx");
                header('Cache-Control: max-age=0'); // Para evitar cache

                // Generar el archivo Excel y enviarlo al navegador
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save('php://output');

                // Finaliza la ejecución del script para evitar que se envíe más contenido
                exit();
            }
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function generar_excel_gestion_tareas(){
        try{

            $id_usuario = $_GET['id'] ?? null;
            $fechaInicio = $_GET['id2'] ?? null;
            $fechaFinal = $_GET['id3'] ?? null;
            if ($id_usuario && $fechaInicio && $fechaFinal){

                $informacionUsuario = $this->usuario->listar_usuario($id_usuario);
                $date = DateTime::createFromFormat('Ym', $fechaInicio);
                $dateFinal = DateTime::createFromFormat('Ym', $fechaFinal);
                $fechaFormateadaInicio = $date->format('Y-m');
                $fechaFormateadaFinal = $dateFinal->format('Y-m');
                /* ---------------------------------------------------------- */
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $row = 1;
                /* --------- Agregar título en negritas ------------*/

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, "Analista / Gestor");
                $sheet->mergeCells("A$row:C$row");

                $sheet->setCellValue('D'.$row, "");

                $sheet->setCellValue('E'.$row, "Fecha de Reporte");
                $sheet->mergeCells("E$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, $informacionUsuario->persona_nombre.' '.$informacionUsuario->persona_apellido_paterno.' '.$informacionUsuario->persona_apellido_materno.' - '.$informacionUsuario->usuario_nickname);
                $titleStyle = $sheet->getStyle('A'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("A$row:C$row");

                $sheet->setCellValue('D'.$row, "");

                $forI = date('m/Y',strtotime($fechaFormateadaInicio));
                $forF = date('m/Y',strtotime($fechaFormateadaFinal));
                $sheet->setCellValue('E'.$row, "Desde $forI Hasta  $forF");
                $titleStyle = $sheet->getStyle('E'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("E$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:G$row");
                $row++;

                /*--------------------------------------------------------------------------*/
                // Calculamos la diferencia entre las fechas
                $fechaInicio = new DateTime($fechaFormateadaInicio);
                $fechaFin = new DateTime($fechaFormateadaFinal);
                $intervalo = $fechaInicio->diff($fechaFin);
                $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';
                $intervalo_exacto = $intervalo_formateado;

                $meses = [];
                $meses_esp = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
                $fecha_actual = new DateTime($fechaFormateadaInicio);
                $intervalo_un_anio = new DateInterval($intervalo_exacto);
                $fecha_final = clone $fecha_actual;
                $fecha_final->add($intervalo_un_anio);
                while ($fecha_actual <= $fecha_final) {
                    $mes_esp = $meses_esp[$fecha_actual->format('F')] . ' ' . $fecha_actual->format('Y');
                    $meses[] = ['mes'=>$mes_esp,'fecha'=>$fecha_actual->format('Y-m')];
                    $fecha_actual->modify('first day of next month');
                }
                /*--------------------------------------------------------------------------*/
                /*-------------------REPORTE DE PRODUCCIÓN----------------------*/
                $sheet->setCellValue('A'.$row, "REPORTE DE PRODUCCIÓN");
                $sheet->mergeCells("A$row:G$row");
                $rowStyle = $sheet->getStyle("A$row:G$row");
                $rowStyle->getFont()->setBold(true);
                $row++;

                $sheet->setCellValue('A'.$row, 'Estado de Tareas');
                $sheet->getColumnDimension('A')->setWidth(32);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                // Empezamos desde la columna 2 (B)
                $colIndex = 2;

                $colLetter = "";
                foreach ($meses as $me) {
                    // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                    $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue($colLetter . $row, $me['mes']);
                    $sheet->getColumnDimension($colLetter)->setWidth(15);
                    $sheet->getStyle($colLetter . $row)->getAlignment()
                        ->setWrapText(true)
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $colIndex++; // Aumentamos el índice para la siguiente columna
                }
                $rowStyle = $sheet->getStyle("A$row:$colLetter$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('bbd3eb'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;

                // Cantidad de Tareas Programadas
                $arrayCanTaPro= [];
                // Cantidad de Tareas Atrasadas
                $arrayCanTaAtr= [];
                // Cantidad de Tareas Entregadas
                $arrayCanTaEntre= [];
                // Contratos Asignados
                $arrayCanAsig= [];

                $colLetter = "";
                for ($i = 1;$i <= 4;$i++){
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
                        case 4:
                            $label = "Contratos Asignados";
                            break;
                        default:
                            $label = "";
                    }
                    $sheet->setCellValue('A'.$row, $label);
                    $sheet->getColumnDimension('A')->setWidth(32);
                    $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    // Empezamos desde la columna 2 (B)
                    $colIndex = 2;
                    foreach ($meses as $me) {
                        switch ($i) {
                            case 1: // Cantidad de Tareas Programadas
                                $cantidades = count($this->reporte->listar_tareas_programas_por_fecha($id_usuario,$me['fecha']));
                                $arrayCanTaPro[] = $cantidades;
                                break;
                            case 2: // Cantidad de Tareas Atrasadas
                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($id_usuario,$me['fecha'],2));
                                $arrayCanTaAtr[] = $cantidades;
                                break;
                            case 3: // Cantidad de Tareas Entregadas
                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($id_usuario,$me['fecha'],3));
                                $arrayCanTaEntre[] = $cantidades;
                                break;
                            case 4: // Contratos Asignados
                                $cantidades = count($this->reporte->listar_contratos_fecha_x_usuario_($id_usuario,$me['fecha']));
                                $arrayCanAsig[] = $cantidades;
                                break;
                            default:
                                $cantidades = 0;
                        }

                        // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                        $sheet->setCellValue($colLetter . $row, $cantidades);
                        $sheet->getColumnDimension($colLetter)->setWidth(15);
                        $sheet->getStyle($colLetter . $row)->getAlignment()
                            ->setWrapText(true)
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                            ->setVertical(Alignment::VERTICAL_CENTER);

                        $colIndex++; // Aumentamos el índice para la siguiente columna
                    }
                    $row++;
                }

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;

                /*---------------- TABLA PROMEDIO Y RATIO - INICIO ---------------- */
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

                $sheet->setCellValue('A'.$row, 'Promedio');
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, 'Ratio');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $rowStyle = $sheet->getStyle("A$row:B$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('f4edcd'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;
                // FILA 1
                $sheet->setCellValue('A'.$row, $promedio1);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, '100 %');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 2
                $sheet->setCellValue('A'.$row, $promedio2);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 3
                $sheet->setCellValue('A' . $row, $promedio3);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B' . $row, ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 4
                $sheet->setCellValue('A'.$row, $promedio4);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, '');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                /*---------------- TABLA PROMEDIO Y RATIO - FINAL ---------------- */

                // Empezamos desde la columna 2 (B)




                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;


                /*-------------------REPORTE DE CUMPLIMIENTO----------------------*/

                $sheet->setCellValue('A'.$row, "REPORTE DE CUMPLIMIENTO");
                $sheet->mergeCells("A$row:G$row");
                $rowStyle = $sheet->getStyle("A$row:G$row");
                $rowStyle->getFont()->setBold(true);
                $row++;

                $sheet->setCellValue('A'.$row, 'Estado de Tareas');
                $sheet->getColumnDimension('A')->setWidth(32);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                // Empezamos desde la columna 2 (B)
                $colIndex = 2;

                $colLetter = "";
                foreach ($meses as $me) {
                    // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                    $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue($colLetter . $row, $me['mes']);
                    $sheet->getColumnDimension($colLetter)->setWidth(15);
                    $sheet->getStyle($colLetter . $row)->getAlignment()
                        ->setWrapText(true)
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $colIndex++; // Aumentamos el índice para la siguiente columna
                }
                $rowStyle = $sheet->getStyle("A$row:$colLetter$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('bbd3eb'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;

                $colLetter = "";
                // Cantidad de Tareas Programadas
                $arrayCanTaPro= [];
                // Cantidad de Tareas Atrasadas
                $arrayCanTaAtr= [];
                // Cantidad de Tareas Entregadas en Fecha
                $arrayCanTaEnFe= [];
                // Cantidad de Tareas Entregadas Fuera de Fecha
                $arrayCanTaEnFuFe= [];
                for ($i = 1;$i <= 4;$i++){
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
                    $sheet->setCellValue('A'.$row, $label);
                    $sheet->getColumnDimension('A')->setWidth(32);
                    $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    // Empezamos desde la columna 2 (B)
                    $colIndex = 2;
                    foreach ($meses as $me) {

                        switch ($i) {
                            case 1: // Cantidad de Tareas Programadas
                                $cantidades = count($this->reporte->listar_tareas_programas_por_fecha($id_usuario,$me['fecha']));
                                $arrayCanTaPro[] = $cantidades;
                                break;
                            case 2: // Cantidad de Tareas Atrasadas
                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($id_usuario,$me['fecha'],2));
                                $arrayCanTaAtr[] = $cantidades;
                                break;
                            case 3: // Cantidad de Tareas Entregadas en Fecha
                                $taE = $this->reporte->contar_tareas_entregadas_por_fecha_variable($id_usuario,$me['fecha'],3);
                                $cantidades = $taE->en_fecha ? $taE->en_fecha : 0;
                                $arrayCanTaEnFe[] = $cantidades;
                                break;
                            case 4: // Cantidad de Tareas Entregadas Fuera de Fecha
                                $taE = $this->reporte->contar_tareas_entregadas_por_fecha_variable($id_usuario,$me['fecha'],3);
                                $cantidades = $taE->fuera_fecha ? $taE->fuera_fecha : 0;
                                $arrayCanTaEnFuFe[] = $cantidades;
                                break;
                            default:
                                $cantidades = 0;
                        }

                        // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                        $sheet->setCellValue($colLetter . $row, $cantidades);
                        $sheet->getColumnDimension($colLetter)->setWidth(15);
                        $sheet->getStyle($colLetter . $row)->getAlignment()
                            ->setWrapText(true)
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                            ->setVertical(Alignment::VERTICAL_CENTER);

                        $colIndex++; // Aumentamos el índice para la siguiente columna
                    }
                    $row++;
                }

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;


                /*---------------- TABLA PROMEDIO Y RATIO - INICIO ---------------- */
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

                $sheet->setCellValue('A'.$row, 'Promedio');
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, 'Ratio');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $rowStyle = $sheet->getStyle("A$row:B$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('f4edcd'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;
                // FILA 1
                $sheet->setCellValue('A'.$row, $promedio1);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, '100 %');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 2
                $sheet->setCellValue('A'.$row, $promedio2);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 3
                $sheet->setCellValue('A' . $row, $promedio3);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B' . $row, ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 4
                $sheet->setCellValue('A'.$row, $promedio4);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, ($promedio1 != 0) ? number_format(($promedio4 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                /*---------------- TABLA PROMEDIO Y RATIO - FINAL ---------------- */

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;

                /*-------------------REPORTE DE CALIDAD----------------------*/

                $sheet->setCellValue('A'.$row, "REPORTE DE CALIDAD");
                $sheet->mergeCells("A$row:G$row");
                $rowStyle = $sheet->getStyle("A$row:G$row");
                $rowStyle->getFont()->setBold(true);
                $row++;

                $sheet->setCellValue('A'.$row, 'Estado de Tareas');
                $sheet->getColumnDimension('A')->setWidth(32);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                // Empezamos desde la columna 2 (B)
                $colIndex = 2;

                $colLetter = "";
                foreach ($meses as $me) {
                    // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                    $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue($colLetter . $row, $me['mes']);
                    $sheet->getColumnDimension($colLetter)->setWidth(15);
                    $sheet->getStyle($colLetter . $row)->getAlignment()
                        ->setWrapText(true)
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $colIndex++; // Aumentamos el índice para la siguiente columna
                }
                $rowStyle = $sheet->getStyle("A$row:$colLetter$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('bbd3eb'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;

                $colLetter = "";
                // Cantidad de Tareas Aprobadas
                $arrayCanTaApro= [];
                // Cantidad de Tareas Aprobadas sin Observaciones
                $arrayCanTaAprSinOb= [];
                // Cantidad de Tareas Aprobadas con Observaciones
                $arrayCanTaAprConOb= [];
                for ($i = 1;$i <= 3;$i++){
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
                    $sheet->setCellValue('A'.$row, $label);
                    $sheet->getColumnDimension('A')->setWidth(32);
                    $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    // Empezamos desde la columna 2 (B)
                    $colIndex = 2;
                    foreach ($meses as $me) {

                        switch ($i) {
                            case 1: // Cantidad de Tareas Aprobadas
                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($id_usuario,$me['fecha'],5));
                                $arrayCanTaApro[]= $cantidades;
                                break;
                            case 2: // Cantidad de Tareas Aprobadas sin Observaciones
                                $da = $this->reporte->contar_tareas_aprobadas_por_fecha_variable($id_usuario,$me['fecha'],5);
                                $cantidades = $da['sin'];
                                $arrayCanTaAprSinOb[]= $cantidades;
                                break;
                            case 3: // Cantidad de Tareas Aprobadas con Observaciones
                                $da = $this->reporte->contar_tareas_aprobadas_por_fecha_variable($id_usuario,$me['fecha'],5);
                                $cantidades = $da['con'];
                                $arrayCanTaAprConOb[]= $cantidades;
                                break;
                            default:
                                $cantidades = 0;
                        }

                        // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                        $sheet->setCellValue($colLetter . $row, $cantidades);
                        $sheet->getColumnDimension($colLetter)->setWidth(15);
                        $sheet->getStyle($colLetter . $row)->getAlignment()
                            ->setWrapText(true)
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                            ->setVertical(Alignment::VERTICAL_CENTER);

                        $colIndex++; // Aumentamos el índice para la siguiente columna
                    }
                    $row++;
                }

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;


                /*---------------- TABLA PROMEDIO Y RATIO - INICIO ---------------- */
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

                $sheet->setCellValue('A'.$row, 'Promedio');
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, 'Ratio');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $rowStyle = $sheet->getStyle("A$row:B$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('f4edcd'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;
                // FILA 1
                $sheet->setCellValue('A'.$row, $promedio1);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, '100 %');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 2
                $sheet->setCellValue('A'.$row, $promedio2);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 3
                $sheet->setCellValue('A' . $row, $promedio3);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B' . $row, ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;

                /*---------------- TABLA PROMEDIO Y RATIO - FINAL ---------------- */

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;

                $nombre_excel = "GESTION_TAREAS_".$informacionUsuario->persona_nombre.'_'.$informacionUsuario->persona_apellido_paterno.'_'.$informacionUsuario->persona_apellido_materno.'_'.$fechaFormateadaInicio.'_al_'.$fechaFormateadaFinal;
                // Configurar las cabeceras para la respuesta
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename='.$nombre_excel.".xlsx");
                header('Cache-Control: max-age=0'); // Para evitar cache

                // Generar el archivo Excel y enviarlo al navegador
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save('php://output');

                // Finaliza la ejecución del script para evitar que se envíe más contenido
                exit();
            }
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function generar_excel_gestion_tareas_contra(){
        try{

            $id_usuario = $_GET['id'] ?? null;
            $fechaInicio = $_GET['id2'] ?? null;
            $fechaFinal = $_GET['id3'] ?? null;
            $idContrato = $_GET['id4'] ?? null;
            if ($id_usuario && $fechaInicio && $fechaFinal && $idContrato){

                $informacionUsuario = $this->usuario->listar_usuario($id_usuario);
                $informacionContrato = $this->contrato->listar_contrato_x_id_completo_($idContrato);

                $date = DateTime::createFromFormat('Ym', $fechaInicio);
                $dateFinal = DateTime::createFromFormat('Ym', $fechaFinal);
                $fechaFormateadaInicio = $date->format('Y-m');
                $fechaFormateadaFinal = $dateFinal->format('Y-m');
                /* ---------------------------------------------------------- */
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $row = 1;
                /* --------- Agregar título en negritas ------------*/

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, "Analista / Gestor");
                $sheet->mergeCells("A$row:C$row");

                $sheet->setCellValue('D'.$row, "");

                $sheet->setCellValue('E'.$row, "Fecha de Reporte");
                $sheet->mergeCells("E$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, $informacionUsuario->persona_nombre.' '.$informacionUsuario->persona_apellido_paterno.' '.$informacionUsuario->persona_apellido_materno.' - '.$informacionUsuario->usuario_nickname);
                $titleStyle = $sheet->getStyle('A'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("A$row:C$row");

                $sheet->setCellValue('D'.$row, "");

                $forI = date('m/Y',strtotime($fechaFormateadaInicio));
                $forF = date('m/Y',strtotime($fechaFormateadaFinal));
                $sheet->setCellValue('E'.$row, "Desde $forI Hasta  $forF");
                $titleStyle = $sheet->getStyle('E'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("E$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:G$row");
                $row++;

                $sheet->setCellValue('A'.$row, "Contrato: ".$informacionContrato->cliente_razon_social . " - " . $informacionContrato->servicio_base_descripcion);
                $titleStyle = $sheet->getStyle('A'.$row);
                $titleStyle->getFont()->setBold(true);
                $sheet->mergeCells("A$row:F$row");
                $row++;

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:G$row");
                $row++;

                /*--------------------------------------------------------------------------*/
                // Calculamos la diferencia entre las fechas
                $fechaInicio = new DateTime($fechaFormateadaInicio);
                $fechaFin = new DateTime($fechaFormateadaFinal);
                $intervalo = $fechaInicio->diff($fechaFin);
                $intervalo_formateado = 'P' . $intervalo->y . 'Y' . $intervalo->m . 'M' . $intervalo->d . 'D';
                $intervalo_exacto = $intervalo_formateado;

                $meses = [];
                $meses_esp = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
                $fecha_actual = new DateTime($fechaFormateadaInicio);
                $intervalo_un_anio = new DateInterval($intervalo_exacto);
                $fecha_final = clone $fecha_actual;
                $fecha_final->add($intervalo_un_anio);
                while ($fecha_actual <= $fecha_final) {
                    $mes_esp = $meses_esp[$fecha_actual->format('F')] . ' ' . $fecha_actual->format('Y');
                    $meses[] = ['mes'=>$mes_esp,'fecha'=>$fecha_actual->format('Y-m')];
                    $fecha_actual->modify('first day of next month');
                }
                /*--------------------------------------------------------------------------*/
                /*-------------------REPORTE DE PRODUCCIÓN----------------------*/
                $sheet->setCellValue('A'.$row, "REPORTE DE PRODUCCIÓN");
                $sheet->mergeCells("A$row:G$row");
                $rowStyle = $sheet->getStyle("A$row:G$row");
                $rowStyle->getFont()->setBold(true);
                $row++;

                $sheet->setCellValue('A'.$row, 'Estado de Tareas');
                $sheet->getColumnDimension('A')->setWidth(32);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                // Empezamos desde la columna 2 (B)
                $colIndex = 2;

                $colLetter = "";
                foreach ($meses as $me) {
                    // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                    $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue($colLetter . $row, $me['mes']);
                    $sheet->getColumnDimension($colLetter)->setWidth(15);
                    $sheet->getStyle($colLetter . $row)->getAlignment()
                        ->setWrapText(true)
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $colIndex++; // Aumentamos el índice para la siguiente columna
                }
                $rowStyle = $sheet->getStyle("A$row:$colLetter$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('bbd3eb'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;

                // Cantidad de Tareas Programadas
                $arrayCanTaPro= [];
                // Cantidad de Tareas Atrasadas
                $arrayCanTaAtr= [];
                // Cantidad de Tareas Entregadas
                $arrayCanTaEntre= [];
                // Contratos Asignados
                $arrayCanAsig= [];

                $colLetter = "";
                for ($i = 1;$i <= 4;$i++){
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
                        case 4:
                            $label = "Contratos Asignados";
                            break;
                        default:
                            $label = "";
                    }
                    $sheet->setCellValue('A'.$row, $label);
                    $sheet->getColumnDimension('A')->setWidth(32);
                    $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    // Empezamos desde la columna 2 (B)
                    $colIndex = 2;
                    foreach ($meses as $me) {
                        switch ($i) {
                            case 1: // Cantidad de Tareas Programadas
                                $cantidades = count($this->reporte->listar_tareas_programas_por_fecha($id_usuario,$me['fecha'],$idContrato));
                                $arrayCanTaPro[] = $cantidades;
                                break;
                            case 2: // Cantidad de Tareas Atrasadas
                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($id_usuario,$me['fecha'],2,$idContrato));
                                $arrayCanTaAtr[] = $cantidades;
                                break;
                            case 3: // Cantidad de Tareas Entregadas
                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($id_usuario,$me['fecha'],3,$idContrato));
                                $arrayCanTaEntre[] = $cantidades;
                                break;
                            case 4: // Contratos Asignados
//                                $cantidades = count($this->reporte->listar_contratos_fecha_x_usuario_($id_usuario,$me['fecha']));
                                $arrayCanAsig[] = 0;
                                break;
                            default:
                                $cantidades = 0;
                        }

                        // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                        $sheet->setCellValue($colLetter . $row, $cantidades);
                        $sheet->getColumnDimension($colLetter)->setWidth(15);
                        $sheet->getStyle($colLetter . $row)->getAlignment()
                            ->setWrapText(true)
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                            ->setVertical(Alignment::VERTICAL_CENTER);

                        $colIndex++; // Aumentamos el índice para la siguiente columna
                    }
                    $row++;
                }

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;

                /*---------------- TABLA PROMEDIO Y RATIO - INICIO ---------------- */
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

                $sheet->setCellValue('A'.$row, 'Promedio');
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, 'Ratio');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $rowStyle = $sheet->getStyle("A$row:B$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('f4edcd'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;
                // FILA 1
                $sheet->setCellValue('A'.$row, $promedio1);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, '100 %');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 2
                $sheet->setCellValue('A'.$row, $promedio2);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 3
                $sheet->setCellValue('A' . $row, $promedio3);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B' . $row, ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 4
//                $sheet->setCellValue('A'.$row, $promedio4);
//                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
//                $sheet->setCellValue('B'.$row, '');
//                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
//                $row++;
                /*---------------- TABLA PROMEDIO Y RATIO - FINAL ---------------- */

                // Empezamos desde la columna 2 (B)




                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;


                /*-------------------REPORTE DE CUMPLIMIENTO----------------------*/

                $sheet->setCellValue('A'.$row, "REPORTE DE CUMPLIMIENTO");
                $sheet->mergeCells("A$row:G$row");
                $rowStyle = $sheet->getStyle("A$row:G$row");
                $rowStyle->getFont()->setBold(true);
                $row++;

                $sheet->setCellValue('A'.$row, 'Estado de Tareas');
                $sheet->getColumnDimension('A')->setWidth(32);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                // Empezamos desde la columna 2 (B)
                $colIndex = 2;

                $colLetter = "";
                foreach ($meses as $me) {
                    // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                    $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue($colLetter . $row, $me['mes']);
                    $sheet->getColumnDimension($colLetter)->setWidth(15);
                    $sheet->getStyle($colLetter . $row)->getAlignment()
                        ->setWrapText(true)
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $colIndex++; // Aumentamos el índice para la siguiente columna
                }
                $rowStyle = $sheet->getStyle("A$row:$colLetter$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('bbd3eb'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;

                $colLetter = "";
                // Cantidad de Tareas Programadas
                $arrayCanTaPro= [];
                // Cantidad de Tareas Atrasadas
                $arrayCanTaAtr= [];
                // Cantidad de Tareas Entregadas en Fecha
                $arrayCanTaEnFe= [];
                // Cantidad de Tareas Entregadas Fuera de Fecha
                $arrayCanTaEnFuFe= [];
                for ($i = 1;$i <= 4;$i++){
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
                    $sheet->setCellValue('A'.$row, $label);
                    $sheet->getColumnDimension('A')->setWidth(32);
                    $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    // Empezamos desde la columna 2 (B)
                    $colIndex = 2;
                    foreach ($meses as $me) {

                        switch ($i) {
                            case 1: // Cantidad de Tareas Programadas
                                $cantidades = count($this->reporte->listar_tareas_programas_por_fecha($id_usuario,$me['fecha'],$idContrato));
                                $arrayCanTaPro[] = $cantidades;
                                break;
                            case 2: // Cantidad de Tareas Atrasadas
                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($id_usuario,$me['fecha'],2,$idContrato));
                                $arrayCanTaAtr[] = $cantidades;
                                break;
                            case 3: // Cantidad de Tareas Entregadas en Fecha
                                $taE = $this->reporte->contar_tareas_entregadas_por_fecha_variable($id_usuario,$me['fecha'],3,$idContrato);
                                $cantidades = $taE->en_fecha ? $taE->en_fecha : 0;
                                $arrayCanTaEnFe[] = $cantidades;
                                break;
                            case 4: // Cantidad de Tareas Entregadas Fuera de Fecha
                                $taE = $this->reporte->contar_tareas_entregadas_por_fecha_variable($id_usuario,$me['fecha'],3,$idContrato);
                                $cantidades = $taE->fuera_fecha ? $taE->fuera_fecha : 0;
                                $arrayCanTaEnFuFe[] = $cantidades;
                                break;
                            default:
                                $cantidades = 0;
                        }

                        // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                        $sheet->setCellValue($colLetter . $row, $cantidades);
                        $sheet->getColumnDimension($colLetter)->setWidth(15);
                        $sheet->getStyle($colLetter . $row)->getAlignment()
                            ->setWrapText(true)
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                            ->setVertical(Alignment::VERTICAL_CENTER);

                        $colIndex++; // Aumentamos el índice para la siguiente columna
                    }
                    $row++;
                }

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;


                /*---------------- TABLA PROMEDIO Y RATIO - INICIO ---------------- */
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

                $sheet->setCellValue('A'.$row, 'Promedio');
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, 'Ratio');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $rowStyle = $sheet->getStyle("A$row:B$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('f4edcd'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;
                // FILA 1
                $sheet->setCellValue('A'.$row, $promedio1);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, '100 %');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 2
                $sheet->setCellValue('A'.$row, $promedio2);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 3
                $sheet->setCellValue('A' . $row, $promedio3);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B' . $row, ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 4
                $sheet->setCellValue('A'.$row, $promedio4);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, ($promedio1 != 0) ? number_format(($promedio4 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                /*---------------- TABLA PROMEDIO Y RATIO - FINAL ---------------- */

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;

                /*-------------------REPORTE DE CALIDAD----------------------*/

                $sheet->setCellValue('A'.$row, "REPORTE DE CALIDAD");
                $sheet->mergeCells("A$row:G$row");
                $rowStyle = $sheet->getStyle("A$row:G$row");
                $rowStyle->getFont()->setBold(true);
                $row++;

                $sheet->setCellValue('A'.$row, 'Estado de Tareas');
                $sheet->getColumnDimension('A')->setWidth(32);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                // Empezamos desde la columna 2 (B)
                $colIndex = 2;

                $colLetter = "";
                foreach ($meses as $me) {
                    // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                    $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                    $sheet->setCellValue($colLetter . $row, $me['mes']);
                    $sheet->getColumnDimension($colLetter)->setWidth(15);
                    $sheet->getStyle($colLetter . $row)->getAlignment()
                        ->setWrapText(true)
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                        ->setVertical(Alignment::VERTICAL_CENTER);

                    $colIndex++; // Aumentamos el índice para la siguiente columna
                }
                $rowStyle = $sheet->getStyle("A$row:$colLetter$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('bbd3eb'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;

                $colLetter = "";
                // Cantidad de Tareas Aprobadas
                $arrayCanTaApro= [];
                // Cantidad de Tareas Aprobadas sin Observaciones
                $arrayCanTaAprSinOb= [];
                // Cantidad de Tareas Aprobadas con Observaciones
                $arrayCanTaAprConOb= [];
                for ($i = 1;$i <= 3;$i++){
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
                    $sheet->setCellValue('A'.$row, $label);
                    $sheet->getColumnDimension('A')->setWidth(32);
                    $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                    // Empezamos desde la columna 2 (B)
                    $colIndex = 2;
                    foreach ($meses as $me) {

                        switch ($i) {
                            case 1: // Cantidad de Tareas Aprobadas
                                $cantidades = count($this->reporte->listar_tareas_entregadas_por_fecha($id_usuario,$me['fecha'],5,$idContrato));
                                $arrayCanTaApro[]= $cantidades;
                                break;
                            case 2: // Cantidad de Tareas Aprobadas sin Observaciones
                                $da = $this->reporte->contar_tareas_aprobadas_por_fecha_variable($id_usuario,$me['fecha'],5,$idContrato);
                                $cantidades = $da['sin'];
                                $arrayCanTaAprSinOb[]= $cantidades;
                                break;
                            case 3: // Cantidad de Tareas Aprobadas con Observaciones
                                $da = $this->reporte->contar_tareas_aprobadas_por_fecha_variable($id_usuario,$me['fecha'],5,$idContrato);
                                $cantidades = $da['con'];
                                $arrayCanTaAprConOb[]= $cantidades;
                                break;
                            default:
                                $cantidades = 0;
                        }

                        // Convertimos el índice numérico a letra (por ejemplo: 2 -> B, 3 -> C, etc.)
                        $colLetter = Coordinate::stringFromColumnIndex($colIndex);
                        $sheet->setCellValue($colLetter . $row, $cantidades);
                        $sheet->getColumnDimension($colLetter)->setWidth(15);
                        $sheet->getStyle($colLetter . $row)->getAlignment()
                            ->setWrapText(true)
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                            ->setVertical(Alignment::VERTICAL_CENTER);

                        $colIndex++; // Aumentamos el índice para la siguiente columna
                    }
                    $row++;
                }

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;


                /*---------------- TABLA PROMEDIO Y RATIO - INICIO ---------------- */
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

                $sheet->setCellValue('A'.$row, 'Promedio');
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, 'Ratio');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $rowStyle = $sheet->getStyle("A$row:B$row");
                $rowStyle->getFont()->setBold(true);
                $rowStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('f4edcd'); // Fondo
                $rowStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->setColor(new Color('000000')); // negro
                $row++;
                // FILA 1
                $sheet->setCellValue('A'.$row, $promedio1);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, '100 %');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 2
                $sheet->setCellValue('A'.$row, $promedio2);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B'.$row, ($promedio1 != 0) ? number_format(($promedio2 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;
                // FILA 3
                $sheet->setCellValue('A' . $row, $promedio3);
                $sheet->getStyle('A'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setCellValue('B' . $row, ($promedio1 != 0) ? number_format(($promedio3 / $promedio1) * 100, 2) . ' %' : '0');
                $sheet->getStyle('B'.$row)->getAlignment()->setWrapText(true)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $row++;

                /*---------------- TABLA PROMEDIO Y RATIO - FINAL ---------------- */

                $sheet->setCellValue('A'.$row, "");
                $sheet->mergeCells("A$row:$colLetter$row");
                $row++;

                $nombre_excel = "GESTION_TAREAS_".$informacionUsuario->persona_nombre.'_'.$informacionUsuario->persona_apellido_paterno.'_'.$informacionUsuario->persona_apellido_materno.'_'.$fechaFormateadaInicio.'_al_'.$fechaFormateadaFinal;
                // Configurar las cabeceras para la respuesta
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename='.$nombre_excel.".xlsx");
                header('Cache-Control: max-age=0'); // Para evitar cache

                // Generar el archivo Excel y enviarlo al navegador
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save('php://output');

                // Finaliza la ejecución del script para evitar que se envíe más contenido
                exit();
            }
        } catch (Throwable $e){
            $this->log->insertar_log($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
    }
    public function generarMeses($fechaFormateadaInicio,$intervalo_exacto){

        $meses = [];
        $semanas_por_mes = [];

        $meses_esp = ['January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo', 'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio', 'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre', 'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'];
        $fecha_actual = new DateTime($fechaFormateadaInicio);
        $intervalo_un_anio = new DateInterval($intervalo_exacto);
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
        return ['meses'=>$meses,'semanas'=>$semanas_por_mes];
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  REPORTES PVC — VISTAS
    // ══════════════════════════════════════════════════════════════════════════

    public function time_life_cliente() {
        try {
            $this->nav = new Navbar();
            $navs    = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_));
            $clientes = $this->reporte->listar_clientes_pvc();
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/time_life_cliente.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script>alert('Error al cargar reporte.');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }

    public function produccion() {
        try {
            $this->nav = new Navbar();
            $navs    = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_));
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/produccion.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script>alert('Error al cargar reporte.');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }

    public function ventas_reporte() {
        try {
            $this->nav = new Navbar();
            $navs     = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_));
            $clientes    = $this->reporte->listar_clientes_pvc();
            $tipos_tubo  = $this->reporte->listar_tipos_tubo_pvc();
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/ventas_reporte.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script>alert('Error al cargar reporte.');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }

    public function materia_prima() {
        try {
            $this->nav = new Navbar();
            $navs    = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_));
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'reporte/materia_prima.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script>alert('Error al cargar reporte.');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  REPORTES PVC — AJAX DATA
    // ══════════════════════════════════════════════════════════════════════════

    public function datos_time_life() {
        $result = 2; $data = [];
        try {
            $ok = $this->validar->validar_parametro('id_cliente', 'POST', true, true, 11, 'numero', 0);
            if ($ok) {
                $fi     = trim($_POST['fecha_inicio'] ?? '') ?: null;
                $ff     = trim($_POST['fecha_fin']    ?? '') ?: null;
                $data   = $this->reporte->datos_time_life_cliente(intval($_POST['id_cliente']), $fi, $ff);
                $result = 1;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
        echo json_encode(['result' => ['code' => $result, 'data' => $data]]);
    }

    public function resumen_todos_clientes_tl() {
        $result = 2; $data = [];
        try {
            $fi     = trim($_POST['fecha_inicio'] ?? '') ?: null;
            $ff     = trim($_POST['fecha_fin']    ?? '') ?: null;
            $data   = $this->reporte->resumen_todos_clientes_tl($fi, $ff);
            $result = 1;
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
        echo json_encode(['result' => ['code' => $result, 'data' => $data]]);
    }

    public function datos_produccion() {
        $result = 2; $data = [];
        try {
            $fi = trim($_POST['fecha_inicio'] ?? '');
            $ff = trim($_POST['fecha_fin']    ?? '');
            if ($fi && $ff) {
                $data   = $this->reporte->datos_produccion($fi, $ff);
                $result = 1;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
        echo json_encode(['result' => ['code' => $result, 'data' => $data]]);
    }

    public function datos_ventas_reporte() {
        $result = 2; $data = [];
        try {
            $fi          = trim($_POST['fecha_inicio']  ?? '');
            $ff          = trim($_POST['fecha_fin']     ?? '');
            $id_cliente  = intval($_POST['id_cliente']  ?? 0) ?: null;
            $id_tipo     = intval($_POST['id_tipo_tubo'] ?? 0) ?: null;
            if ($fi && $ff) {
                $data   = $this->reporte->datos_ventas_reporte($fi, $ff, $id_cliente, $id_tipo);
                $result = 1;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
        echo json_encode(['result' => ['code' => $result, 'data' => $data]]);
    }

    public function datos_materia_prima() {
        $result = 2; $data = [];
        try {
            $fi = trim($_POST['fecha_inicio'] ?? '');
            $ff = trim($_POST['fecha_fin']    ?? '');
            if ($fi && $ff) {
                $data   = $this->reporte->datos_materia_prima($fi, $ff);
                $result = 1;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
        echo json_encode(['result' => ['code' => $result, 'data' => $data]]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  REPORTES PVC — DESCARGAS PDF
    // ══════════════════════════════════════════════════════════════════════════

    // ── Calcula a qué semana(s) ISO corresponde un rango de fechas ──────────────
    private function _semana_label_rango($fi, $ff) {
        $sem_ini  = (int) date('W', strtotime($fi));
        $anio_ini = (int) date('o', strtotime($fi));
        $sem_fin  = (int) date('W', strtotime($ff));
        $anio_fin = (int) date('o', strtotime($ff));
        if ($anio_ini === $anio_fin && $sem_ini === $sem_fin) {
            return ['label' => 'Semana ' . $sem_ini, 'anio' => (string) $anio_ini];
        }
        if ($anio_ini === $anio_fin) {
            return ['label' => 'Semanas ' . $sem_ini . '–' . $sem_fin, 'anio' => (string) $anio_ini];
        }
        return ['label' => 'Semanas ' . $sem_ini . '/' . $anio_ini . ' – ' . $sem_fin . '/' . $anio_fin, 'anio' => ''];
    }

    // ── Calcula el Lunes y Sábado de una semana ISO (1-53) ──────────────────────
    private function _semana_lunes_sabado($fecha_referencia, $num_semana) {
        $ref  = $fecha_referencia ?: date('Y-m-d');
        $anio = (int) date('o', strtotime($ref));
        $sem  = $num_semana > 0 ? $num_semana : (int) date('W', strtotime($ref));

        $dt_lunes = new \DateTime();
        $dt_lunes->setISODate($anio, $sem, 1);
        $dt_sabado = (clone $dt_lunes)->modify('+5 days');

        $dt_dec28      = new \DateTime($anio . '-12-28');
        $total_semanas = (int) $dt_dec28->format('W');

        return [
            'lunes'          => $dt_lunes->format('Y-m-d'),
            'sabado'         => $dt_sabado->format('Y-m-d'),
            'anio'           => $anio,
            'num_semana'     => $sem,
            'total_semanas'  => $total_semanas,
        ];
    }

    // ── HTML del Resumen Semanal de Ventas (usado por el PDF) ───────────────────
    private function _logo_html() {
        static $tag = null;
        if ($tag === null) {
            $tag = '';
            $logo_path = realpath('media/PVC-LOGO2.png');
            if ($logo_path && file_exists($logo_path)) {
                $tag = '<img src="data:image/png;base64,' . base64_encode(file_get_contents($logo_path)) . '" style="height:32px;margin-right:10px;">';
            }
        }
        return $tag;
    }

    private function _html_resumen_semanal($d, $sem) {
        $tipos_label = ['CD' => 'CL. DIRECTO', 'FE' => 'FERRETERÍA', 'RE' => 'REVENDEDORES', 'OB' => 'OBRAS', 'SIN' => 'SIN TIPO'];
        $columnas    = Reporte::columnas_resumen_semanal();

        if (!$d) {
            $html  = '<div class="header-report"><h1>Venta de Tubos — Resumen Semanal</h1></div>';
            $html .= '<p>No se pudo generar el resumen de la semana seleccionada.</p>';
            return $html;
        }

        $html  = '<div class="header-report"><table style="border:none;width:100%;">';
        $html .= '<tr><td style="border:none;padding:0;" colspan="2"><div style="display:flex;align-items:center;">' . $this->_logo_html() . '<h1 style="margin:0;">Venta de Tubos — Resumen Semanal</h1></div></td></tr>';
        $html .= '<tr>';
        $html .= '<td style="border:none;padding:0;vertical-align:top;"><span class="sub" style="font-size:11px;">Semana: ' . date('d/m/Y', strtotime($sem['lunes'])) . ' — ' . date('d/m/Y', strtotime($sem['sabado'])) . ' &nbsp;|&nbsp; Generado: ' . date('d/m/Y H:i') . '</span></td>';
        $html .= '<td style="border:none;padding:0;vertical-align:top;text-align:right;"><strong>N° ' . $sem['num_semana'] . '/' . $sem['total_semanas'] . '</strong><br><span class="sub">' . $sem['anio'] . '</span></td>';
        $html .= '</tr></table></div>';

        // ── Tabla diaria: dos cuadros separados (F./Importe | Medidas) ──────────
        $filas_labels = array_merge(
            array_map(fn($dia) => [$dia['label'], $dia, false, false, null], $d['dias']),
            [
                ['SUB TOTAL',    $d['subtotal'],     true,  true, 'subtotal'],
                ['PAGO CRÉDITO', $d['pago_credito'], false, true, 'credito'],
                ['TOTALES',      $d['totales'],      true,  true, null],
            ]
        );

        // Tabla contenedora de 2 celdas, para que dompdf ubique los cuadros lado a lado
        $html .= '<table style="border:none;"><tr>';

        // Cuadro 1: F. / Importe
        $html .= '<td style="width:170px;vertical-align:top;padding:0;border:none;"><table class="tabla-fi"><thead><tr><th>Días</th><th>Importe</th></tr></thead><tbody>';
        foreach ($filas_labels as [$label, $row, $bold, $es_resumen, $tipo_fila]) {
            $cls      = $bold ? ' class="total-row"' : '';
            $cls_lbl  = $es_resumen ? ' class="sin-borde"' : '';
            $cls_val  = $tipo_fila === 'subtotal' ? ' class="valor-gris"' : ($tipo_fila === 'credito' ? ' class="valor-celeste"' : '');
            $html .= '<tr' . $cls . '><td' . $cls_lbl . '>' . htmlspecialchars($label) . '</td><td' . $cls_val . '>S/ ' . number_format($row['importe'], 2) . '</td></tr>';
        }
        $html .= '</tbody></table></td>';

        // Espacio en blanco entre los dos cuadros
        $html .= '<td style="width:25px;padding:0;border:none;background:#fff;"></td>';

        // Cuadro 2: Medidas
        $html .= '<td style="vertical-align:top;padding:0;border:none;"><table><thead><tr>';
        foreach ($columnas as $c) $html .= '<th>' . htmlspecialchars($c['tipo'] . ' ' . $c['medida']) . '</th>';
        $html .= '</tr></thead><tbody>';
        foreach ($filas_labels as [$label, $row, $bold, $es_resumen, $tipo_fila]) {
            $cls_fila = $tipo_fila === 'subtotal' ? ' fila-gris' : ($tipo_fila === 'credito' ? ' fila-celeste' : '');
            $cls = ($bold ? 'total-row' : '') . $cls_fila;
            $html .= '<tr' . ($cls !== '' ? ' class="' . trim($cls) . '"' : '') . '>';
            foreach ($columnas as $c) {
                $k = $c['tipo'] . '|' . rtrim($c['medida'], '"') . '"';
                $html .= '<td>' . number_format($row['cantidades'][$k] ?? 0, 0) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></td>';

        $html .= '</tr></table>';

        // ── Resumen por tipo de cliente ───────────────────────────────────────
        $cs = ' style="text-align:center;"';
        $html .= '<div class="section"><table style="width:60%;"><thead><tr><th>Tipo de Cliente</th><th' . $cs . '>Cantidad Clientes</th><th' . $cs . '>Volumen (unds)</th><th' . $cs . '>Soles</th></tr></thead><tbody>';
        foreach (['CD', 'FE', 'RE', 'OB', 'SIN'] as $t) {
            if ($t === 'SIN' && $d['resumen_tipo']['SIN']['clientes'] == 0) continue;
            $r = $d['resumen_tipo'][$t];
            $html .= '<tr><td>' . $tipos_label[$t] . '</td><td' . $cs . '>' . $r['clientes'] . '</td><td' . $cs . '>' . number_format($r['volumen'], 0) . '</td><td' . $cs . '>S/ ' . number_format($r['soles'], 2) . '</td></tr>';
        }
        $tt = $d['total_tipo'];
        $html .= '<tr class="total-row"><td>TOTAL</td><td' . $cs . '>' . $tt['clientes'] . '</td><td' . $cs . '>' . number_format($tt['volumen'], 0) . '</td><td' . $cs . '>S/ ' . number_format($tt['soles'], 2) . '</td></tr>';
        $html .= '</tbody></table></div>';

        // ── Resumen por modalidad de pago ─────────────────────────────────────
        $mp = $d['modalidad_pago'];
        $html .= '<div class="section"><table style="width:60%;"><thead><tr><th>Modalidad de Pago</th><th>Cantidad Ventas</th><th>Volumen (unds)</th><th>Soles</th></tr></thead><tbody>';
        $html .= '<tr><td>EFECTIVO</td><td>' . $mp['contado']['ventas'] . '</td><td>' . number_format($mp['contado']['volumen'], 0) . '</td><td>S/ ' . number_format($mp['contado']['soles'], 2) . '</td></tr>';
        $html .= '<tr><td>DEPOSITOS (BANCO)</td><td>' . $mp['credito']['ventas'] . '</td><td>' . number_format($mp['credito']['volumen'], 0) . '</td><td>S/ ' . number_format($mp['credito']['soles'], 2) . '</td></tr>';
        $html .= '<tr class="total-row"><td>TOTAL</td><td>' . $mp['total']['ventas'] . '</td><td>' . number_format($mp['total']['volumen'], 0) . '</td><td>S/ ' . number_format($mp['total']['soles'], 2) . '</td></tr>';
        $html .= '</tbody></table></div>';

        return $html;
    }

    private function _pdf_output($html, $nombre, $orientacion = 'portrait', $inline = false) {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml('<!DOCTYPE html><html><head><meta charset="utf-8">
            <style>
                body{font-family:"DejaVu Sans",sans-serif;font-size:10px;color:#222;}
                table{width:100%;border-collapse:collapse;margin-bottom:8px;}
                th{background:#bfdbfe;color:#1e3a5f;padding:5px 6px;font-size:9px;border-bottom:2px solid #93c5fd;}
                td{padding:4px 6px;border-bottom:1px solid #e8edf3;font-size:9px;}
                .badge{padding:2px 6px;border-radius:3px;font-size:8px;}
                .badge-success{background:#86efac;color:#14532d;}
                .badge-warning{background:#fde68a;color:#78350f;}
                .badge-secondary{background:#e2e8f0;color:#475569;}
                h1{font-size:14px;margin:0 0 2px;}
                h2{font-size:11px;margin:4px 0 2px;}
                .section{margin-bottom:12px;}
                .header-report{border-bottom:2px solid #93c5fd;margin-bottom:10px;padding-bottom:4px;}
                .sub{color:#555;font-size:8px;}
                .total-row td{font-weight:bold;}
                .tabla-fi th, .tabla-fi td{border:1px solid #93c5fd;}
                .tabla-fi td.sin-borde{border:none;}
                .tabla-fi td.valor-celeste{background:#dbeafe;}
                .tabla-fi td.valor-gris{background:#f1f5f9;}
                tr.fila-gris td{background:#f1f5f9;}
                tr.fila-celeste td{background:#dbeafe;}
            </style>
        </head><body>' . $html . '</body></html>');
        $dompdf->setPaper('A4', $orientacion);
        $dompdf->render();
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $nombre . '.pdf"');
        header('Cache-Control: no-cache');
        $dompdf->stream($nombre . '.pdf', ['Attachment' => !$inline]);
        exit();
    }

    public function descargar_time_life_pdf() {
        try {
            $id_cliente = intval($_POST['id_cliente'] ?? 0);
            if (!$id_cliente) { echo json_encode(['result' => ['code' => 6]]); return; }
            $fi = trim($_POST['fecha_inicio'] ?? '') ?: date('Y-m-01');
            $ff = trim($_POST['fecha_fin']    ?? '') ?: date('Y-m-d');

            $d       = $this->reporte->datos_time_life_saldo($id_cliente, $fi, $ff);
            $cliente = $d['cliente'] ?? null;
            if (!$cliente) { echo json_encode(['result' => ['code' => 3]]); return; }
            $grupos = $d['grupos'] ?? [];
            $label  = htmlspecialchars($cliente->cliente_label ?? '');

            $html  = '<div class="header-report" style="display:flex;justify-content:space-between;align-items:flex-start;">';
            $html .= '<div style="display:flex;align-items:center;">' . $this->_logo_html() . '<div><h1>Time Life Cliente — ' . $label . '</h1>';
            $html .= '<span class="sub">Generado: ' . date('d/m/Y H:i') . '</span></div></div>';
            $html .= '<div style="text-align:right;"><strong>Intervalo de Fecha</strong><br>';
            $html .= '<span class="sub">' . date('d/m/Y', strtotime($fi)) . ' — ' . date('d/m/Y', strtotime($ff)) . '</span></div>';
            $html .= '</div>';

            if (empty($grupos)) {
                $html .= '<p>No se encontraron movimientos para el cliente en el período seleccionado.</p>';
            }

            foreach ($grupos as $g) {
                $html .= '<div class="section">';
                $html .= '<table><tr>'
                    . '<td style="font-weight:bold;border:none;">' . $label . '</td>'
                    . '<td style="text-align:center;font-weight:bold;border:none;">TIPO DE TUBO: ' . htmlspecialchars($g['tipo_tubo']) . '</td>'
                    . '</tr></table>';

                $html .= '<table><thead><tr>'
                    . '<th rowspan="2">Fecha</th>'
                    . '<th rowspan="2">Recibo de<br>Ingreso/Despacho</th>'
                    . '<th colspan="2">Venta</th>'
                    . '<th rowspan="2">Saldo</th>'
                    . '<th rowspan="2">Modalidad de<br>Entrega</th>'
                    . '</tr><tr><th>Importe</th><th>Precio/Unidad</th></tr></thead><tbody>';

                foreach ($g['movimientos'] as $m) {
                    $html .= '<tr>'
                        . '<td>' . date('d-M', strtotime($m['fecha'])) . '</td>'
                        . '<td>' . htmlspecialchars($m['recibo']) . '</td>'
                        . '<td>' . ($m['importe']       !== null ? 'S/ ' . number_format($m['importe'], 2)       : '—') . '</td>'
                        . '<td>' . ($m['precio_unidad']  !== null ? 'S/ ' . number_format($m['precio_unidad'], 2) : '—') . '</td>'
                        . '<td>' . number_format($m['cantidad'], 0) . '</td>'
                        . '<td>' . ($m['modalidad'] ? htmlspecialchars(mb_strtoupper($m['modalidad'], 'UTF-8')) : '—') . '</td>'
                        . '</tr>';
                }
                $html .= '<tr class="total-row"><td colspan="4" style="text-align:right;">SALDO POR ENTREGAR/RECOGER</td>'
                    . '<td>' . number_format($g['saldo_final'], 0) . '</td><td></td></tr>';
                $html .= '</tbody></table></div>';
            }

            $this->_pdf_output($html, 'TimeLife_' . preg_replace('/[^A-Za-z0-9]/', '_', $label), 'portrait', true);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2, 'message' => $e->getMessage()]]);
        }
    }

    public function descargar_produccion_pdf() {
        try {
            $fi = trim($_REQUEST['fecha_inicio'] ?? '');
            $ff = trim($_REQUEST['fecha_fin']    ?? '');
            if (!$fi || !$ff) { echo json_encode(['result' => ['code' => 6]]); return; }
            $procesos = $this->reporte->datos_produccion($fi, $ff);
            $sem = $this->_semana_label_rango($fi, $ff);

            $html  = '<div class="header-report"><table style="border:none;width:100%;">';
            $html .= '<tr><td style="border:none;padding:0;" colspan="2"><div style="display:flex;align-items:center;">' . $this->_logo_html() . '<h1 style="margin:0;">Reporte de Producción</h1></div></td></tr>';
            $html .= '<tr>';
            $html .= '<td style="border:none;padding:0;vertical-align:top;"><span class="sub" style="font-size:11px;">Período: ' . date('d/m/Y', strtotime($fi)) . ' — ' . date('d/m/Y', strtotime($ff)) . ' &nbsp;|&nbsp; Generado: ' . date('d/m/Y H:i') . '</span></td>';
            $html .= '<td style="border:none;padding:0;vertical-align:top;text-align:right;"><strong>' . htmlspecialchars($sem['label']) . '</strong>' . ($sem['anio'] !== '' ? '<br><span class="sub">' . $sem['anio'] . '</span>' : '') . '</td>';
            $html .= '</tr></table></div>';

            if (empty($procesos)) {
                $html .= '<p>No se encontraron registros para el período seleccionado.</p>';
            } else {
                $html .= '<table><thead><tr><th>Fecha</th><th>Línea</th><th>Inicio</th><th>Fin</th><th>Operador</th><th>Producto</th><th>Medida</th><th>Cant.</th><th>Kg Prod.</th><th>Merma Kg</th></tr></thead><tbody>';
                foreach ($procesos as $proc) {
                    $filas = $proc->detalles ?? [];
                    if (empty($filas)) {
                        $html .= '<tr><td>' . date('d/m/Y', strtotime($proc->proceso_fecha)) . '</td>'
                            . '<td>L' . $proc->proceso_linea . '</td>'
                            . '<td>' . ($proc->proceso_hora_inicio ?? '—') . '</td>'
                            . '<td>' . ($proc->proceso_hora_fin ?? '—') . '</td>'
                            . '<td>' . htmlspecialchars($proc->usuario_nombre) . '</td>'
                            . '<td colspan="5">—</td></tr>';
                    } else {
                        foreach ($filas as $idx => $det) {
                            $html .= '<tr>'
                                . ($idx === 0 ? '<td rowspan="' . count($filas) . '">' . date('d/m/Y', strtotime($proc->proceso_fecha)) . '</td>'
                                    . '<td rowspan="' . count($filas) . '">L' . $proc->proceso_linea . '</td>'
                                    . '<td rowspan="' . count($filas) . '">' . ($proc->proceso_hora_inicio ?? '—') . '</td>'
                                    . '<td rowspan="' . count($filas) . '">' . ($proc->proceso_hora_fin ?? '—') . '</td>'
                                    . '<td rowspan="' . count($filas) . '">' . htmlspecialchars($proc->usuario_nombre) . '</td>'
                                    : '')
                                . '<td>' . htmlspecialchars($det->tipo_tubo_nombre) . '</td>'
                                . '<td>' . htmlspecialchars($det->medida_valor) . '</td>'
                                . '<td>' . $det->detalle_cantidad . '</td>'
                                . '<td>' . $det->detalle_cantidad_kg . '</td>'
                                . '<td>' . $det->detalle_merma_kg . '</td></tr>';
                        }
                    }
                }
                $html .= '</tbody></table>';

                // ── CANTIDAD DE DIAS OPERATIVOS POR LINEA ─────────────────
                $dias_por_linea = ['1' => [], '2' => [], 'PELLET' => []];
                foreach ($procesos as $proc) {
                    $dias_por_linea[$proc->proceso_linea][$proc->proceso_fecha] = true;
                }

                $html .= '<div class="section" style="margin-top:20px;"><table style="width:35%;">';
                $html .= '<thead><tr><th colspan="2" style="text-align:center;">CANTIDAD DE DIAS OPERATIVOS</th></tr>';
                $html .= '<tr><th style="text-align:center;">Línea</th><th style="text-align:center;"># Días</th></tr></thead><tbody>';
                foreach ($dias_por_linea as $linea => $fechas) {
                    $etiqueta = $linea === 'PELLET' ? 'PELLET' : 'L' . htmlspecialchars($linea);
                    $html .= '<tr><td style="text-align:center;">' . $etiqueta . '</td><td style="text-align:center;">' . count($fechas) . '</td></tr>';
                }
                $html .= '</tbody></table></div>';
            }
            $this->_pdf_output($html, 'Produccion_' . $fi . '_' . $ff, 'portrait', true);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2, 'message' => $e->getMessage()]]);
        }
    }

    public function descargar_ventas_pdf() {
        try {
            $fi           = trim($_REQUEST['fecha_inicio']   ?? '');
            $ff           = trim($_REQUEST['fecha_fin']      ?? '');
            $id_cliente   = intval($_REQUEST['id_cliente']   ?? 0) ?: null;
            $id_tipo      = intval($_REQUEST['id_tipo_tubo'] ?? 0) ?: null;
            $num_semana   = intval($_REQUEST['num_semana']   ?? 0);
            $tipo_reporte = intval($_REQUEST['tipo_reporte'] ?? 1);
            if (!$fi || !$ff) { echo json_encode(['result' => ['code' => 6]]); return; }

            // ── Tipo 2: Resumen Semanal ──────────────────────────────────────────
            if ($tipo_reporte === 2) {
                $sem = $this->_semana_lunes_sabado($fi, $num_semana);
                $d   = $this->reporte->datos_resumen_semanal_ventas($sem['lunes'], $sem['sabado']);
                $html = $this->_html_resumen_semanal($d, $sem);
                $this->_pdf_output($html, 'ResumenSemanal_' . $sem['lunes'] . '_' . $sem['sabado'], 'portrait', true);
                return;
            }

            $ventas = $this->reporte->datos_ventas_reporte($fi, $ff, $id_cliente, $id_tipo);

            $nombre_usuario = trim(
                $this->encriptar->desencriptar($_SESSION['p_n'] ?? '', _FULL_KEY_) . ' ' .
                $this->encriptar->desencriptar($_SESSION['p_p'] ?? '', _FULL_KEY_)
            ) ?: 'Sistema';

            $sem = $this->_semana_label_rango($fi, $ff);
            $periodo_txt = 'Período: ' . date('d/m/Y', strtotime($fi)) . ' — ' . date('d/m/Y', strtotime($ff));

            $html  = '<div class="header-report"><table style="border:none;width:100%;">';
            $html .= '<tr><td style="border:none;padding:0;" colspan="2"><div style="display:flex;align-items:center;">' . $this->_logo_html() . '<h1 style="margin:0;">Reporte de Ventas</h1></div></td></tr>';
            $html .= '<tr>';
            $html .= '<td style="border:none;padding:0;vertical-align:top;"><span class="sub" style="font-size:11px;">' . $periodo_txt . '</span></td>';
            $html .= '<td style="border:none;padding:0;vertical-align:top;text-align:right;"><strong>' . htmlspecialchars($sem['label']) . '</strong>' . ($sem['anio'] !== '' ? '<br><span class="sub">' . $sem['anio'] . '</span>' : '') . '</td>';
            $html .= '</tr>';
            $html .= '<tr><td style="border:none;padding:0;" colspan="2"><span class="sub" style="font-size:11px;">Generado: ' . date('d/m/Y H:i') . ' &nbsp;|&nbsp; Por: ' . htmlspecialchars($nombre_usuario) . '</span></td></tr>';
            $html .= '</table></div>';

            if (empty($ventas)) {
                $html .= '<p>No se encontraron ventas para los filtros seleccionados.</p>';
            } else {
                $total_g = 0;
                $resumen_tubos = [];
                $html .= '<table><thead><tr><th>Fecha</th><th>Cliente</th><th>Recibo</th><th>Producto</th><th>Total</th><th>Despachado</th></tr></thead><tbody>';
                foreach ($ventas as $v) {
                    $prods = implode('<br>', array_map(fn($det) =>
                        $det->detalle_cantidad . ' ' . $det->tipo_tubo_nombre . ' ' . $det->medida_valor . ' x S/.' . $det->detalle_precio,
                        $v->detalles ?? []));
                    $total_g += floatval($v->venta_total);
                    foreach (($v->detalles ?? []) as $det) {
                        $nombre_tubo = $det->tipo_tubo_nombre;
                        $resumen_tubos[$nombre_tubo] = ($resumen_tubos[$nombre_tubo] ?? 0) + floatval($det->detalle_cantidad);
                    }
                    $html .= '<tr><td>' . date('d/m/Y', strtotime($v->venta_fecha)) . '</td>'
                        . '<td>' . htmlspecialchars($v->cliente_label) . '</td>'
                        . '<td>' . htmlspecialchars($v->venta_correlativo) . '</td>'
                        . '<td>' . ($prods ?: '—') . '</td>'
                        . '<td>S/ ' . number_format($v->venta_total, 2) . '</td>'
                        . '<td>' . ($v->venta_despachada ? '<span class="badge badge-success">Sí</span>' : '<span class="badge badge-warning">No</span>') . '</td></tr>';
                }
                $html .= '<tr class="total-row"><td colspan="4">TOTAL GENERAL (' . count($ventas) . ' ventas)</td><td>S/ ' . number_format($total_g, 2) . '</td><td></td></tr>';
                $html .= '</tbody></table>';

                // ── Resumen de tubos vendidos en el intervalo ─────────────────
                ksort($resumen_tubos);
                $html .= '<div class="section" style="margin-top:20px;"><h2>Resumen de Tubos Vendidos</h2><table><thead><tr>';
                foreach (array_keys($resumen_tubos) as $nombre_tubo) {
                    $html .= '<th>' . htmlspecialchars($nombre_tubo) . '</th>';
                }
                $html .= '</tr></thead><tbody><tr>';
                foreach ($resumen_tubos as $cantidad) {
                    $html .= '<td style="text-align:center;">' . number_format($cantidad, 0) . '</td>';
                }
                $html .= '</tr></tbody></table></div>';
            }
            $this->_pdf_output($html, 'Ventas_' . $fi . '_' . $ff, 'portrait', true);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2, 'message' => $e->getMessage()]]);
        }
    }

    public function descargar_materia_prima_pdf() {
        try {
            $fi = trim($_POST['fecha_inicio'] ?? '');
            $ff = trim($_POST['fecha_fin']    ?? '');
            if (!$fi || !$ff) { echo json_encode(['result' => ['code' => 6]]); return; }
            $movimientos = $this->reporte->datos_materia_prima($fi, $ff);

            $html  = '<div class="header-report"><div style="display:flex;align-items:center;">' . $this->_logo_html() . '<h1 style="margin:0;">Reporte de Consumo de Materia Prima</h1></div>';
            $html .= '<span class="sub">Período: ' . date('d/m/Y', strtotime($fi)) . ' — ' . date('d/m/Y', strtotime($ff)) . ' &nbsp;|&nbsp; Generado: ' . date('d/m/Y H:i') . '</span></div>';

            if (empty($movimientos)) {
                $html .= '<p>No se encontraron registros para el período seleccionado.</p>';
            } else {
                $html .= '<table><thead><tr><th>Fecha</th><th>Tipo</th><th>Proveedor</th><th>Materia Prima</th><th>Cantidad (kg)</th><th>Registrado por</th></tr></thead><tbody>';
                foreach ($movimientos as $mov) {
                    $detalles = $mov->detalles ?? [];
                    if (empty($detalles)) {
                        $html .= '<tr><td>' . date('d/m/Y', strtotime($mov->movimiento_fecha)) . '</td>'
                            . '<td>' . $mov->movimiento_tipo . '</td>'
                            . '<td>' . htmlspecialchars($mov->proveedor_nombre) . '</td>'
                            . '<td colspan="2">—</td>'
                            . '<td>' . htmlspecialchars($mov->usuario_nombre) . '</td></tr>';
                    } else {
                        foreach ($detalles as $idx => $det) {
                            $html .= '<tr>'
                                . ($idx === 0 ? '<td rowspan="' . count($detalles) . '">' . date('d/m/Y', strtotime($mov->movimiento_fecha)) . '</td>'
                                    . '<td rowspan="' . count($detalles) . '">' . $mov->movimiento_tipo . '</td>'
                                    . '<td rowspan="' . count($detalles) . '">' . htmlspecialchars($mov->proveedor_nombre) . '</td>'
                                    : '')
                                . '<td>' . htmlspecialchars($det->materia_prima_nombre) . '</td>'
                                . '<td>' . number_format($det->detalle_cantidad, 2) . ' kg</td>'
                                . ($idx === 0 ? '<td rowspan="' . count($detalles) . '">' . htmlspecialchars($mov->usuario_nombre) . '</td>' : '')
                                . '</tr>';
                        }
                    }
                }
                $html .= '</tbody></table>';
            }
            $this->_pdf_output($html, 'MateriaPrima_' . $fi . '_' . $ff, 'landscape');
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2, 'message' => $e->getMessage()]]);
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  REPORTES PVC — DESCARGAS EXCEL
    // ══════════════════════════════════════════════════════════════════════════

    private function _excel_header_style() {
        return [
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF2C3E50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF888888']]],
        ];
    }

    private function _excel_output(Spreadsheet $spreadsheet, $nombre) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombre . '.xlsx"');
        header('Cache-Control: max-age=0');
        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit();
    }

    // ── Excel del Resumen Semanal de Ventas ──────────────────────────────────────
    private function _excel_resumen_semanal($d, $sem) {
        $tipos_label = ['CD' => 'CL. DIRECTO', 'FE' => 'FERRETERÍA', 'RE' => 'REVENDEDORES', 'OB' => 'OBRAS', 'SIN' => 'SIN TIPO'];
        $columnas    = Reporte::columnas_resumen_semanal();

        // Estilos que replican los colores del PDF (mismo reporte, no el estilo compartido de otros Excel)
        $hs_header = [
            'font'      => ['bold' => true, 'color' => ['argb' => 'FF1E3A5F']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFBFDBFE']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ];
        $borde_fi   = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF93C5FD']]]];
        $sin_borde  = ['borders' => ['allBorders' => ['borderStyle' => Border::BORDER_NONE]]];
        $fill_gris  = ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFF1F5F9']]];
        $fill_azul  = ['fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFDBEAFE']]];

        $sp = new Spreadsheet();
        $sh = $sp->getActiveSheet();
        $sh->setTitle('Resumen Semanal');

        $logo_path = realpath('media/PVC-LOGO2.png');
        if ($logo_path && file_exists($logo_path)) {
            $drawing = new Drawing();
            $drawing->setName('Logo');
            $drawing->setPath($logo_path);
            $drawing->setHeight(45);
            $drawing->setCoordinates('A1');
            $drawing->setOffsetX(2);
            $drawing->setOffsetY(2);
            $drawing->setWorksheet($sh);
        }

        $sh->setCellValue('D1', 'Venta de Tubos — Resumen Semanal');
        $sh->getStyle('D1')->getFont()->setBold(true)->setSize(13);
        $sh->setCellValue('D2', 'Semana: ' . date('d/m/Y', strtotime($sem['lunes'])) . ' — ' . date('d/m/Y', strtotime($sem['sabado'])));
        $sh->setCellValue('D3', 'N° ' . $sem['num_semana'] . '/' . $sem['total_semanas'] . ' — ' . $sem['anio']);

        if (!$d) {
            $sh->setCellValue('A5', 'No se pudo generar el resumen de la semana seleccionada.');
            $this->_excel_output($sp, 'ResumenSemanal_error');
            return $sp;
        }

        $ncols     = count($columnas);
        $letras    = range('A', 'Z');
        $col_ini   = $letras[3];             // D: primera columna del cuadro de medidas (C queda como espacio)
        $col_fin   = $letras[2 + $ncols];    // última columna de medidas

        // ── Cuadro 1: F. / Importe (columnas A:B) ───────────────────────────────
        $row = 5;
        $sh->fromArray(['Días', 'Importe'], null, 'A' . $row);
        $sh->getStyle('A' . $row . ':B' . $row)->applyFromArray($hs_header);

        // ── Cuadro 2: Medidas (columnas D en adelante; C = espacio en blanco) ───
        $sh->fromArray(array_map(fn($c) => $c['tipo'] . ' ' . $c['medida'], $columnas), null, $col_ini . $row);
        $sh->getStyle($col_ini . $row . ':' . $col_fin . $row)->applyFromArray($hs_header);
        $row++;

        $filas_labels = array_merge(
            array_map(fn($dia) => [$dia['label'], $dia, false, null], $d['dias']),
            [
                ['SUB TOTAL',    $d['subtotal'],     true,  'subtotal'],
                ['PAGO CRÉDITO', $d['pago_credito'], false, 'credito'],
                ['TOTALES',      $d['totales'],      true,  null],
            ]
        );

        foreach ($filas_labels as [$label, $r, $bold, $tipo_fila]) {
            // Cuadro 1: F. / Importe
            $sh->setCellValue('A' . $row, $label);
            $sh->setCellValue('B' . $row, floatval($r['importe']));
            $sh->getStyle('B' . $row)->getNumberFormat()->setFormatCode('"S/" #,##0.00');
            $sh->getStyle('A' . $row . ':B' . $row)->applyFromArray($borde_fi);
            if ($tipo_fila !== null) {
                $sh->getStyle('A' . $row)->applyFromArray($sin_borde);
                $sh->getStyle('B' . $row)->applyFromArray($tipo_fila === 'subtotal' ? $fill_gris : $fill_azul);
            }
            if ($bold) $sh->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);

            // Cuadro 2: Medidas
            $vals = array_map(function ($c) use ($r) {
                $k = $c['tipo'] . '|' . rtrim($c['medida'], '"') . '"';
                return $r['cantidades'][$k] ?? 0;
            }, $columnas);
            $sh->fromArray($vals, null, $col_ini . $row, true);
            if ($tipo_fila !== null) {
                $sh->getStyle($col_ini . $row . ':' . $col_fin . $row)->applyFromArray($tipo_fila === 'subtotal' ? $fill_gris : $fill_azul);
            }
            if ($bold) $sh->getStyle($col_ini . $row . ':' . $col_fin . $row)->getFont()->setBold(true);

            $row++;
        }

        foreach (range('A', $col_fin) as $col) $sh->getColumnDimension($col)->setAutoSize(true);
        $sh->getColumnDimension('C')->setWidth(3);

        // ── Resumen por tipo de cliente ───────────────────────────────────────
        $row += 2;
        $sh->fromArray(['Tipo de Cliente', 'Cantidad Clientes', 'Volumen (unds)', 'Soles'], null, 'A' . $row);
        $sh->getStyle('A' . $row . ':D' . $row)->applyFromArray($hs_header);
        $row++;
        foreach (['CD', 'FE', 'RE', 'OB', 'SIN'] as $t) {
            if ($t === 'SIN' && $d['resumen_tipo']['SIN']['clientes'] == 0) continue;
            $r = $d['resumen_tipo'][$t];
            $sh->fromArray([$tipos_label[$t], $r['clientes'], $r['volumen'], floatval($r['soles'])], null, 'A' . $row, true);
            $sh->getStyle('D' . $row)->getNumberFormat()->setFormatCode('"S/" #,##0.00');
            $row++;
        }
        $tt = $d['total_tipo'];
        $sh->fromArray(['TOTAL', $tt['clientes'], $tt['volumen'], floatval($tt['soles'])], null, 'A' . $row, true);
        $sh->getStyle('D' . $row)->getNumberFormat()->setFormatCode('"S/" #,##0.00');
        $sh->getStyle('A' . $row . ':D' . $row)->getFont()->setBold(true);

        // ── Resumen por modalidad de pago ─────────────────────────────────────
        $row += 2;
        $sh->fromArray(['Modalidad de Pago', 'Cantidad Ventas', 'Volumen (unds)', 'Soles'], null, 'A' . $row);
        $sh->getStyle('A' . $row . ':D' . $row)->applyFromArray($hs_header);
        $row++;
        $mp = $d['modalidad_pago'];
        foreach (['contado' => 'EFECTIVO', 'credito' => 'DEPOSITOS (BANCO)'] as $key => $etiqueta) {
            $r = $mp[$key];
            $sh->fromArray([$etiqueta, $r['ventas'], $r['volumen'], floatval($r['soles'])], null, 'A' . $row, true);
            $sh->getStyle('D' . $row)->getNumberFormat()->setFormatCode('"S/" #,##0.00');
            $row++;
        }
        $mt = $mp['total'];
        $sh->fromArray(['TOTAL', $mt['ventas'], $mt['volumen'], floatval($mt['soles'])], null, 'A' . $row, true);
        $sh->getStyle('D' . $row)->getNumberFormat()->setFormatCode('"S/" #,##0.00');
        $sh->getStyle('A' . $row . ':D' . $row)->getFont()->setBold(true);

        return $sp;
    }

    public function descargar_time_life_excel() {
        try {
            $id_cliente = intval($_POST['id_cliente'] ?? 0);
            if (!$id_cliente) { echo json_encode(['result' => ['code' => 6]]); return; }
            $fi = trim($_POST['fecha_inicio'] ?? '') ?: date('Y-m-01');
            $ff = trim($_POST['fecha_fin']    ?? '') ?: date('Y-m-d');

            $d       = $this->reporte->datos_time_life_saldo($id_cliente, $fi, $ff);
            $cliente = $d['cliente'] ?? null;
            if (!$cliente) { echo json_encode(['result' => ['code' => 3]]); return; }
            $grupos = $d['grupos'] ?? [];
            $label  = $cliente->cliente_label ?? 'Cliente';

            $sp = new Spreadsheet();
            $hs = $this->_excel_header_style();
            $sh = $sp->getActiveSheet();
            $sh->setTitle('Time Life');

            $sh->setCellValue('A1', 'Time Life Cliente — ' . $label);
            $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);
            $sh->setCellValue('A2', 'Intervalo de Fecha: ' . date('d/m/Y', strtotime($fi)) . ' — ' . date('d/m/Y', strtotime($ff)));
            $sh->getStyle('A2')->getFont()->setItalic(true);

            $row = 4;
            foreach ($grupos as $g) {
                $sh->setCellValue('A' . $row, $label);
                $sh->setCellValue('C' . $row, 'TIPO DE TUBO: ' . $g['tipo_tubo']);
                $sh->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true);
                $row++;

                $sh->fromArray(
                    ['Fecha', 'Recibo de Ingreso/Despacho', 'Importe', 'Precio/Unidad', 'Saldo', 'Modalidad de Entrega'],
                    null, 'A' . $row
                );
                $sh->getStyle('A' . $row . ':F' . $row)->applyFromArray($hs);
                $row++;

                foreach ($g['movimientos'] as $m) {
                    $sh->fromArray([
                        date('d/m/Y', strtotime($m['fecha'])),
                        $m['recibo'],
                        $m['importe']       !== null ? floatval($m['importe'])       : '—',
                        $m['precio_unidad']  !== null ? floatval($m['precio_unidad']) : '—',
                        $m['cantidad'],
                        $m['modalidad'] ? mb_strtoupper($m['modalidad'], 'UTF-8') : '—',
                    ], null, 'A' . $row, true);
                    $row++;
                }

                $sh->setCellValue('A' . $row, 'SALDO POR ENTREGAR/RECOGER');
                $sh->mergeCells('A' . $row . ':D' . $row);
                $sh->setCellValue('E' . $row, $g['saldo_final']);
                $sh->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);
                $row += 2;
            }

            if (empty($grupos)) {
                $sh->setCellValue('A4', 'No se encontraron movimientos para el cliente en el período seleccionado.');
            }

            foreach (range('A', 'F') as $col) $sh->getColumnDimension($col)->setAutoSize(true);

            $this->_excel_output($sp, 'TimeLife_' . preg_replace('/[^A-Za-z0-9]/', '_', $label));
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2, 'message' => $e->getMessage()]]);
        }
    }

    public function descargar_produccion_excel() {
        try {
            $fi = trim($_POST['fecha_inicio'] ?? '');
            $ff = trim($_POST['fecha_fin']    ?? '');
            if (!$fi || !$ff) { echo json_encode(['result' => ['code' => 6]]); return; }
            $procesos = $this->reporte->datos_produccion($fi, $ff);

            $sp = new Spreadsheet();
            $sh = $sp->getActiveSheet();
            $sh->setTitle('Producción');
            $hs = $this->_excel_header_style();
            $sh->fromArray(['Fecha','Línea','H.Inicio','H.Fin','Operador','Producto','Medida','Cant.','Kg Prod.','Merma Kg'], null, 'A1');
            $sh->getStyle('A1:J1')->applyFromArray($hs);
            $row = 2;
            foreach ($procesos as $proc) {
                foreach ($proc->detalles as $det) {
                    $sh->fromArray([
                        date('d/m/Y', strtotime($proc->proceso_fecha)),
                        'L' . $proc->proceso_linea,
                        $proc->proceso_hora_inicio ?? '—',
                        $proc->proceso_hora_fin    ?? '—',
                        $proc->usuario_nombre,
                        $det->tipo_tubo_nombre,
                        $det->medida_valor,
                        $det->detalle_cantidad,
                        $det->detalle_cantidad_kg,
                        $det->detalle_merma_kg,
                    ], null, 'A' . $row);
                    $row++;
                }
                if (empty($proc->detalles)) {
                    $sh->setCellValue('A' . $row, date('d/m/Y', strtotime($proc->proceso_fecha)));
                    $sh->setCellValue('B' . $row, 'L' . $proc->proceso_linea);
                    $sh->setCellValue('E' . $row, $proc->usuario_nombre);
                    $row++;
                }
            }
            foreach (range('A', 'J') as $col) $sh->getColumnDimension($col)->setAutoSize(true);
            $this->_excel_output($sp, 'Produccion_' . $fi . '_' . $ff);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2, 'message' => $e->getMessage()]]);
        }
    }

    public function descargar_ventas_excel() {
        try {
            $fi           = trim($_POST['fecha_inicio']   ?? '');
            $ff           = trim($_POST['fecha_fin']      ?? '');
            $id_cliente   = intval($_POST['id_cliente']   ?? 0) ?: null;
            $id_tipo      = intval($_POST['id_tipo_tubo'] ?? 0) ?: null;
            $num_semana   = intval($_POST['num_semana']   ?? 0);
            $tipo_reporte = intval($_POST['tipo_reporte'] ?? 1);
            if (!$fi || !$ff) { echo json_encode(['result' => ['code' => 6]]); return; }

            // ── Tipo 2: Resumen Semanal ──────────────────────────────────────────
            if ($tipo_reporte === 2) {
                $sem = $this->_semana_lunes_sabado($fi, $num_semana);
                $d   = $this->reporte->datos_resumen_semanal_ventas($sem['lunes'], $sem['sabado']);
                $sp  = $this->_excel_resumen_semanal($d, $sem);
                $this->_excel_output($sp, 'ResumenSemanal_' . $sem['lunes'] . '_' . $sem['sabado']);
                return;
            }

            $ventas = $this->reporte->datos_ventas_reporte($fi, $ff, $id_cliente, $id_tipo);

            $sp = new Spreadsheet();
            $hs = $this->_excel_header_style();

            // Hoja resumen
            $sh = $sp->getActiveSheet();
            $sh->setTitle('Resumen Ventas');
            $sh->fromArray(['Fecha','Cliente','Recibo','Producto','Total S/.','Despachado'], null, 'A1');
            $sh->getStyle('A1:F1')->applyFromArray($hs);
            $row = 2; $total = 0;
            foreach ($ventas as $v) {
                $total += floatval($v->venta_total);
                $prods = implode("\n", array_map(fn($det) =>
                    $det->detalle_cantidad . ' ' . $det->tipo_tubo_nombre . ' ' . $det->medida_valor . ' x S/.' . $det->detalle_precio,
                    $v->detalles ?? []));
                $sh->fromArray([
                    date('d/m/Y', strtotime($v->venta_fecha)),
                    $v->cliente_label,
                    $v->venta_correlativo,
                    $prods ?: '—',
                    floatval($v->venta_total),
                    $v->venta_despachada ? 'Sí' : 'No',
                ], null, 'A' . $row);
                $sh->getStyle('D' . $row)->getAlignment()->setWrapText(true);
                $sh->getStyle('E' . $row)->getNumberFormat()->setFormatCode('"S/" #,##0.00');
                $row++;
            }
            $sh->setCellValue('A' . $row, 'TOTAL (' . count($ventas) . ' ventas)');
            $sh->setCellValue('E' . $row, $total);
            $sh->getStyle('E' . $row)->getNumberFormat()->setFormatCode('"S/" #,##0.00');
            $sh->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);
            foreach (range('A', 'F') as $col) $sh->getColumnDimension($col)->setAutoSize(true);
            $sh->getColumnDimension('D')->setWidth(40);

            // Hoja detalle
            $sh2 = $sp->createSheet();
            $sh2->setTitle('Detalle Productos');
            $sh2->fromArray(['Correlativo Venta','Fecha','Cliente','Tipo Tubo','Medida','Cantidad','Precio Unit.','Subtotal'], null, 'A1');
            $sh2->getStyle('A1:H1')->applyFromArray($hs);
            $row = 2;
            foreach ($ventas as $v) {
                foreach ($v->detalles as $det) {
                    $sh2->fromArray([
                        $v->venta_correlativo,
                        date('d/m/Y', strtotime($v->venta_fecha)),
                        $v->cliente_label,
                        $det->tipo_tubo_nombre,
                        $det->medida_valor,
                        $det->detalle_cantidad,
                        floatval($det->detalle_precio),
                        floatval($det->detalle_cantidad) * floatval($det->detalle_precio),
                    ], null, 'A' . $row);
                    $row++;
                }
            }
            foreach (range('A', 'H') as $col) $sh2->getColumnDimension($col)->setAutoSize(true);

            $sp->setActiveSheetIndex(0);
            $this->_excel_output($sp, 'Ventas_' . $fi . '_' . $ff);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2, 'message' => $e->getMessage()]]);
        }
    }

    public function descargar_materia_prima_excel() {
        try {
            $fi = trim($_POST['fecha_inicio'] ?? '');
            $ff = trim($_POST['fecha_fin']    ?? '');
            if (!$fi || !$ff) { echo json_encode(['result' => ['code' => 6]]); return; }
            $movimientos = $this->reporte->datos_materia_prima($fi, $ff);

            $sp = new Spreadsheet();
            $sh = $sp->getActiveSheet();
            $sh->setTitle('Materia Prima');
            $hs = $this->_excel_header_style();
            $sh->fromArray(['Fecha','Tipo','Proveedor','Materia Prima','Cantidad (kg)','Registrado por'], null, 'A1');
            $sh->getStyle('A1:F1')->applyFromArray($hs);
            $row = 2;
            foreach ($movimientos as $mov) {
                foreach ($mov->detalles as $det) {
                    $sh->fromArray([
                        date('d/m/Y', strtotime($mov->movimiento_fecha)),
                        $mov->movimiento_tipo,
                        $mov->proveedor_nombre,
                        $det->materia_prima_nombre,
                        floatval($det->detalle_cantidad),
                        $mov->usuario_nombre,
                    ], null, 'A' . $row);
                    $row++;
                }
                if (empty($mov->detalles)) {
                    $sh->fromArray([
                        date('d/m/Y', strtotime($mov->movimiento_fecha)),
                        $mov->movimiento_tipo,
                        $mov->proveedor_nombre,
                        '—', '—',
                        $mov->usuario_nombre,
                    ], null, 'A' . $row);
                    $row++;
                }
            }
            foreach (range('A', 'F') as $col) $sh->getColumnDimension($col)->setAutoSize(true);
            $this->_excel_output($sp, 'MateriaPrima_' . $fi . '_' . $ff);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2, 'message' => $e->getMessage()]]);
        }
    }
}
