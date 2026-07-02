<?php

class Serviciosbase
{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    //Función para obtener los servicios base
    public function listar_servicios_base_activos(){
        try{
            $sql = 'select * from servicios_bases sb inner join usuarios u on sb.id_usuario = u.id_usuario
                    INNER JOIN personas p ON u.id_persona = p.id_persona where sb.servicio_base_estado = 1';

            //INNER JOIN roles r ON u.id_rol = r.id_rol  -- Si se quiere mostrar el nombre del rol

            //INNER JOIN servicios_bases_detalles sbd ON sb.id_servicio_base = sbd.id_servicio_base  -- Si se quiere mostrar los detalles de los servicios';


            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
            $serviciobase = $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_servicios_base(){
        try{
            $sql = 'select * from servicios_bases as sb 
                    inner join categorias as c on c.id_categoria = sb.id_categoria
                    inner join tipos as t on t.id_tipo = sb.id_tipo
                    inner join productos as pro on pro.id_productos = sb.id_productos
                    inner join usuarios as u on sb.id_usuario = u.id_usuario
                    INNER JOIN personas as p ON u.id_persona = p.id_persona where sb.servicio_base_estado in (1,0)';

            //INNER JOIN roles r ON u.id_rol = r.id_rol  -- Si se quiere mostrar el nombre del rol

            //INNER JOIN servicios_bases_detalles sbd ON sb.id_servicio_base = sbd.id_servicio_base  -- Si se quiere mostrar los detalles de los servicios';


            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
            $serviciobase = $stmt->fetchAll(PDO::FETCH_OBJ);
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_servicios_base_x_microtime($micro){
        try{
            $sql = 'select * from servicios_bases where servicio_base_microtime = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$micro]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function servicios_base_total($id_servicio_base){
        try{
            $sql = 'select * from servicios_bases_detalles where id_servicio_base = ? and servicio_base_detalle_estado=1';

            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_servicio_base]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function validardarplicidad($idCategoria,$idTipo,$idProducto,$servicios_descripcion,$id=null ){
        try{
            if($id==null){
                $sql = 'select * from servicios_bases where servicio_base_descripcion = ? and  id_categoria = ? and id_tipo = ? and id_productos = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$servicios_descripcion,$idCategoria,$idTipo,$idProducto]);
            }else{
                $sql = 'select * from servicios_bases where id_servicio_base <> ? and servicio_base_descripcion = ? and id_categoria = ? and id_tipo = ? and id_productos = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$id, $servicios_descripcion,$idCategoria,$idTipo,$idProducto]);
            }
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function validardarplicidaddetalle($id, $servicios_detalle_descripcion){
        try{
            $sql = 'select * from servicios_bases_detalles where id_servicio_base = ? and servicio_base_detalle_descripcion = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id, $servicios_detalle_descripcion]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function formatos_por_servicios_base($id){
        try{
            $sql = 'select * from formatos where id_servicio_base_detalle = ? and formato_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_servicios_detalle_creado($micro){
        try{
            $sql = 'select * from servicios_bases_detalles where servicio_base_detalle_microtime = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$micro]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

   public function obtenerCarpetas($id_detalle_original = null) {
        $carpetas = $this->carpetas_por_detallle($id_detalle_original); // Aquí haces la consulta a tu base de datos.
        $estructura = '';
        foreach ($carpetas as $caNew) {
            $nombreSub = $caNew->servicio_base_detalle_descripcion;
            $id_ser_base = $caNew->id_servicio_base_detalle;
            $fechaUp = $caNew->servicio_base_detalle_update ? '<i class="fa fa-calendar"></i> '.date('d-m-Y h:i a', strtotime($caNew->servicio_base_detalle_update)) : '-  —/—/——';
            // Concatenamos el bloque heredoc a la estructura existente.
            $estructura .= <<<HTML
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center" id="headingDetailCarpNew{$id_ser_base}">
                        <h6 class="mb-0">
                            <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseDetailCarpNew{$id_ser_base}"  aria-expanded="true" aria-controls="collapseDetailCarpNew{$id_ser_base}">
                                📁 {$nombreSub}
                            </button>
                        </h6>

                        <div>
                            <small class="text-muted mr-3" style="font-size: 10pt">
                               {$fechaUp}
                            </small>

                            <button class="btn btn-sm btn-warning" data-toggle="modal" data-target="#modaleditarCarpeta" onclick="getServicioBaseDetalle($id_ser_base)">
                                <i class="fa fa-edit text-white"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="preguntar('¿Estás seguro que deseas eliminar?','eliminarServicioBaseDetalle','Si','No',$id_ser_base)">
                                <i class="fa fa-trash text-white"></i>
                            </button>
                        </div>
                    </div>
                </div>
HTML;
            $estructura.= <<<HTML
                <div id="collapseDetailCarpNew{$id_ser_base}" class="collapse" aria-labelledby="headingDetailCarpNew{$id_ser_base}" >
                  <div class="card-body">
                  

HTML;
            // Aquí es donde debes hacer la llamada recursiva para las subcarpetas
            $estructura .= $this->obtenerCarpetas($id_ser_base);

            $formatosNew=$this->formatos_por_servicios_base($caNew->id_servicio_base_detalle);
            $icons = count($formatosNew) > 0  ? 'Enlaces registrados' : '';
            $estructura.= <<<HTML
            <div class="row">
                <div class="col-lg-6 col-md-12 col-sm-12">
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item r">
                            <small>{$icons}</small>
                        </li>
HTML;
                foreach ($formatosNew as $archivo) {
                    $fecha = date('d-m-Y h:i a', strtotime($archivo->formato_datetime));
                    $estructura .= "
                        <li class=\"list-group-item d-flex justify-content-between align-items-center\">
                                <div>
                                    <a href=\"{$archivo->formato_url}\" style=\"font-size: 12pt;\">{$archivo->formato_nombre} ({$archivo->formato_tipo_formato})</a>
                                    <small class=\"d-block\">{$archivo->formato_ruta}</small>
                                    <p class=\"mb-0 mt-2\" style=\"font-size: 12px\">
                                        <i class=\"fa fa-calendar\"></i> {$fecha}
                                    </p>
                                </div>
                                <span class=\"badge badge-primary badge-pill\" style=\"cursor: pointer!important;position: relative!important;\"
                                      onclick=\"preguntar('¿Estás seguro que deseas eliminar?','eliminarFormato','Si','No',$archivo->id_formato)\">
                                    <i class=\"fa fa-trash text-white \"></i>
                                </span>
                            </li>
                    ";
                }
                $estructura .= "
                        <li class=\"list-group-item\" style=\"cursor: pointer!important;\" onclick=\"agregarArchivo($id_ser_base)\">
                                  <span class=\"badge badge-primary bg-success badge-pill badge-sm\" style=\"position: relative!important;padding: 5px 8px;\">
                                        <i class=\"fa fa-plus text-white\"></i>
                                  </span>
                                   <span>Agregar enlace </span>
                            </li>
                    ";

                $estructura.= <<<HTML
                    </ul>
                    <small class="d-block mt-4">Crear nueva carpeta para <b>$nombreSub</b></small>
                    <div class="d-flex align-items-center  justify-content-between mt-1 mb-2">
                        <input type="text" class="form-control" placeholder="Agregar nueva carpeta..." onkeypress="crear_servicio_base_detalle(event, $id_ser_base,2)">
                    </div>
                </div>
            </div>
HTML;

        // Cerramos el div de colapso para la carpeta actual
            $estructura .= '</div>
</div>'; // Cierre de la estructura del collapse
        }

        return $estructura;
    }


    public function carpetas_por_detallle($id){
        try{
            $sql = 'select * from servicios_bases_detalles where id_detalle_original = ? and servicio_base_detalle_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_servicios_base_detalle($id_servicios_base){
        try{
            $sql = 'select * from servicios_bases_detalles sbd 
                    inner join servicios_bases sb on sbd.id_servicio_base = sb.id_servicio_base
                    WHERE sb.id_servicio_base = ?;';
            $stm = $this->pdo->prepare($sql);
            $stm->execute($id_servicios_base);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_servicio_base_detalle_x_id($id){
        try{
            $sql = 'select * from servicios_bases_detalles sbd WHERE sbd.id_servicio_base_detalle = ? limit 1;';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listarDetallesServiciosBasesPrincipal($id){
        try{
            $sql = 'SELECT * FROM servicios_bases_detalles 
                WHERE id_servicio_base = ? 
                AND id_detalle_original IS NULL 
                AND servicio_base_detalle_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_subcarpetas_x_contenedor($id){
        try{
            $sql = 'SELECT * FROM servicios_bases_detalles 
                WHERE id_detalle_original = ? 
                AND servicio_base_detalle_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function datos_recivicios($id_reactivo_base) {
        try {
            $sql = 'SELECT * FROM servicios_bases_detalles WHERE id_servicio_base = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_reactivo_base]);
            return $stm->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }
    public function datos_servicio_base_x_id($id) {
        try {
            $sql = 'SELECT * FROM servicios_bases WHERE id_servicio_base = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }
    public function eliminar_base_detalle_x_id_detalle($id_base_detalle) {
        try {
            $sql = 'delete from servicios_bases_detalles where id_servicio_base_detalle = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_base_detalle]);
            return 1;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }
    public function guardar_formato($model){
        try{
            $sql = 'insert into formatos (id_servicio_base_detalle, formato_nombre, formato_url,formato_ruta,formato_tipo_formato, formato_estado, formato_usuario, formato_datetime) values (?,?,?,?,?,?,?,?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$model->id_servicio_base_detalle, $model->formato_nombre, $model->formato_url, $model->formato_ruta, $model->formato_tipo_formato,1,$model->formato_usuario, date('Y-m-d H:i:s')]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function editarnombreserviciobasedetall($nombre,$id){
        try{
            $sql = 'update servicios_bases_detalles set servicio_base_detalle_descripcion = ? , servicio_base_detalle_update = ? where id_servicio_base_detalle=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$nombre,date('Y-m-d H:i:s'),$id]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function eliminar_serviciobasedetalle($id){
        try{
            $sql = 'delete from servicios_bases_detalles where id_servicio_base_detalle=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function editarestadoserviciobasedetall($est,$id){
        try{
            $sql = 'update servicios_bases_detalles set servicio_base_detalle_estado=? where id_servicio_base_detalle=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$est,$id]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function eliminarFormato($id){
        try{
            $sql = 'delete from formatos where id_formato=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
}