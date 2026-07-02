<?php
class Contrato{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }
    public function guardar_contrato($model){
        try{
            if(isset($model->id_contrato)){
                $sql = 'update contratos set id_cliente=?, id_servicio=?, id_usuario=?,id_productos=?,id_tiposervicio=?, contrato_fecha_i=?, contrato_fecha_f=?, contrato_estado=?,contrato_estado_contrato=? where id_contrato = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->id_cliente, $model->id_servicio, $model->id_usuario, $model->id_productos, $model->id_tiposervicio,$model->contrato_fecha_i, $model->contrato_fecha_f, $model->contrato_estado, $model->contrato_estado_contrato,$model->id_contrato]);
                return 1;
            } else {
                $sql = 'insert into contratos (id_cliente, id_servicio, id_usuario,id_productos,id_tiposervicio, contrato_fecha_i, contrato_fecha_f, contrato_datetime,contrato_code, contrato_usuario_creacion, contrato_estado, contrato_estado_contrato) values (?,?,?,?,?,?,?,?,?,?,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->id_cliente, $model->id_servicio, $model->id_usuario, $model->id_productos, $model->id_tiposervicio, $model->contrato_fecha_i, $model->contrato_fecha_f, date('Y-m-d H:i:s'),$model->contrato_code, $model->contrato_usuario_creacion,1,$model->contrato_estado_contrato]);
                return 1;
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function guardar_carpeta($model){
        try{
            if(isset($model->id_carpeta)){
                $sql = 'update carpetas set carpeta_nombre=? where id_carpeta = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->carpeta_nombre,$model->id_carpeta]);
                return 1;
            } else {
                $sql = 'insert into carpetas (id_contrato, id_usuario, carpeta_contenedora, carpeta_nombre,id_servicio_detalle, carpeta_datetime, carpeta_estado,carpeta_mt) values (?,?,?,?,?,?,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->id_contrato, $model->id_usuario, $model->carpeta_contenedora, $model->carpeta_nombre,$model->id_servicio_detalle, date('Y-m-d H:i:s'), 1,$model->carpeta_mt]);
                return 1;
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function guardar_archivo($model){
        try{
            if(isset($model->id_archivo)){
                $sql = 'update archivos set archivo_nombre=?,archivo_formato=?,archivo_entrega=?,archivo_vencimiento=?, archivo_ruta = ?,archivo_enlace=?,archivo_mt=? where id_archivo = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->archivo_nombre,$model->archivo_formato,$model->archivo_entrega,$model->archivo_vencimiento,$model->archivo_ruta,$model->archivo_enlace,$model->archivo_mt,$model->id_archivo]);
                return 1;
            } else {
                $sql = 'insert into archivos (id_carpeta, id_usuario, archivo_nombre,archivo_formato, archivo_entrega, archivo_vencimiento,archivo_recurrente, archivo_vigencia, archivo_ruta, archivo_enlace, archivo_datetime, archivo_estado,archivo_mt) values (?,?,?,?,?,?,?,?,?,?,?,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->id_carpeta, $model->id_usuario, $model->archivo_nombre,$model->archivo_formato, $model->archivo_entrega, $model->archivo_vencimiento, $model->archivo_recurrente, $model->archivo_vigencia, $model->archivo_ruta,$model->archivo_enlace, date('Y-m-d H:i:s'), 1,$model->archivo_mt]);
                return 1;
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }

    public function registrar_modificaciones_archivos($id,$descripcion,$id_usuario){
        try{
            $sql = 'insert into historial_actualizacion_archivo (id_archivo, id_usuario, historial_actualizacion_archivo_fecha,historial_actualizacion_archivo_descricion, historial_actualizacion_archivo_estado) values (?,?,?,?,?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([
                $id,
                $id_usuario,
                date('Y-m-d H:i:s'),
                $descripcion,
                1,
            ]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }

    public function guardar_tarea($model){
        try{
            if(isset($model->id_tarea)){
                $sql = 'update tareas set tarea_estado=?,tarea_cumplimiento=? where id_tarea = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->tarea_estado,date('Y-m-d H:i:s'),$model->id_tarea]);
                return 1;
            } else {
                $sql = 'insert into tareas (id_archivo, id_usuario, tarea_estado, tarea_tipo, tarea_datetime) values (?,?,?,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->id_archivo, $model->id_usuario, $model->tarea_estado,$model->tarea_tipo, date('Y-m-d H:i:s')]);
                return 1;
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function deshabilitar_tarea($ind,$id){
        try{
            if($ind==0){
                $sql = 'update archivos set archivo_estado=0 where id_archivo = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$id]);
                return 1;
            } else {
                $sql = 'delete from archivos where id_archivo=?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$id]);
                return 1;
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function listar_ultimo_contrato(){
        try{
            $sql = 'select * from contratos as c where c.contrato_estado=1 order by c.id_contrato desc limit 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contrato_x_id($id){
        try{
            $sql = 'select * from contratos as c where c.id_contrato = ? and c.contrato_estado = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id,1]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contrato_x_id_completo_($id){
        try{
            $sql = 'select * from contratos as c
            inner join clientes as cli on cli.id_cliente = c.id_cliente
            inner join servicios_bases as sb on sb.id_servicio_base = c.id_servicio
            where c.id_contrato = ? and c.contrato_estado = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id,1]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    function listarEstadoTareaGeneral($archivo_estado_tarea,$archivo_entrega,$id_archivo){

        $estadoTa = "";
        if ($archivo_estado_tarea == 1){
            if ($archivo_entrega){
                if (date('Y-m-d') > $archivo_entrega){
                    $estadoTa = "Atrasado";
                }else{
                    $estadoTa = "Programado";
                }
             }else{
                $estadoTa = "Programado";
            }

        }elseif ($archivo_estado_tarea == 2){
            $estadoTa = "Atrasado";
        }elseif ($archivo_estado_tarea == 3){
            $spanColo = "";
            $historial = $this->listar_ultimo_historial_archivo($id_archivo);
            $fechaPresentacion = $historial ? $historial->historial_actualizacion_archivo_fecha : null;

            if (date('Y-m-d',strtotime($fechaPresentacion)) <= $archivo_entrega){ //
                $estadoTa = "Presentado en Fecha";
            }elseif ($fechaPresentacion > $archivo_entrega){
                $estadoTa = "Presentado Fuera de Fecha";
            }

        }elseif ($archivo_estado_tarea == 4){

            $estadoTa = "Observado";

        }elseif ($archivo_estado_tarea == 5){

            $validar = $this->validarExisteObservacionesTarea($id_archivo);

            if ($validar){ // SI TIENE OBSERVACIONES
                $estadoTa = "Aprobado con observaciones";
            }else{
                $estadoTa = "Aprobado sin observaciones";
            }

        }else{

            $estadoTa = "";

        }
        return $estadoTa;
    }

    public function listar_contrato_x_id_($id){
        try{
            $sql = 'select * from contratos as c where c.id_contrato = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contrato_x_codigo($codigo){
        try{
            $sql = 'select * from contratos as c where c.contrato_code = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$codigo]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contrato_x_codigo_microtime($codigo){
        try{
            $sql = 'select * from contratos as c where c.contrato_microtime = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$codigo]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_archivo_x_codigo_microtime($codigo){
        try{
            $sql = 'select * from archivos as a where a.archivo_mt = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$codigo]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function insertarHistorialTareas($idArchivo,$idUser,$estado,$descripcion){
        try{
            $sql = 'insert into historial_actualizacion_archivo (id_archivo, id_usuario, historial_actualizacion_archivo_fecha,historial_actualizacion_archivo_status,historial_actualizacion_archivo_descricion, historial_actualizacion_archivo_estado) values (?,?,?,?,?,?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([
                $idArchivo,
                $idUser,
                date('Y-m-d H:i:s'),
                $estado,
                $descripcion,
                1,
            ]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function listar_contrato_x_id_completo($id){
        try{
            $sql = 'select c.*,sb.id_categoria,sb.id_tipo,sb.id_productos,sb.servicio_base_estado,sb.servicio_base_descripcion from contratos as c inner join servicios_bases as sb on sb.id_servicio_base = c.id_servicio where c.id_contrato = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_contratos_activos_cambiar(){
        try{
            $date = date('Y-m-d');

            $sql = "SELECT * FROM contratos c 
                WHERE c.contrato_estado = 1 
                AND c.contrato_estado_contrato = 1 
                AND c.contrato_fecha_f <= ?";
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$date]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contratos_activos(){
        try{
            $sql = 'select c.*,cl.*,s.*,u.id_usuario,u.usuario_nickname,u2.id_usuario as idUserGestor,u2.usuario_nickname as userNameGestor from contratos c 
            inner join clientes cl on c.id_cliente=cl.id_cliente 
            inner join servicios_bases s on s.id_servicio_base=c.id_servicio 
            inner join usuarios u on c.id_usuario = u.id_usuario 
            left join usuarios u2 on c.id_usuario_gestor = u2.id_usuario 
            where c.contrato_estado=1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contratos_activos_x_analista($id_users){
        try{
            $sql = 'select * from contratos c where c.contrato_estado = 1 and c.contrato_estado_contrato = 1 and c.id_usuario = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_users]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contratos_activos_usuarios($id_users){
        try{
            $sql = 'select c.*,cl.*,s.*,u.id_usuario,u.usuario_nickname,u2.id_usuario as idUserGestor,u2.usuario_nickname as userNameGestor 
            from contratos c 
            inner join clientes cl on c.id_cliente=cl.id_cliente 
            inner join servicios_bases s on s.id_servicio_base=c.id_servicio 
            inner join usuarios u on c.id_usuario = u.id_usuario 
            left join usuarios u2 on c.id_usuario_gestor = u2.id_usuario 
            where c.contrato_estado = 1 
                  and (c.id_usuario = ? or c.id_usuario_gestor = ?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_users, $id_users]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contratos_activos_cliente($idCliente){
        try{
            $sql = 'select c.*,cl.*,s.*,u.id_usuario,u.usuario_nickname,u2.id_usuario as idUserGestor,u2.usuario_nickname as userNameGestor 
            from contratos c 
            inner join clientes cl on c.id_cliente=cl.id_cliente 
            inner join servicios_bases s on s.id_servicio_base=c.id_servicio 
            inner join usuarios u on c.id_usuario = u.id_usuario 
            left join usuarios u2 on c.id_usuario_gestor = u2.id_usuario 
            where c.contrato_estado = 1 and c.id_cliente = ?
                 ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$idCliente]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_productos(){
        try{
            $sql = 'select * from productos as p where p.productos_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_tiposervicio_categoria(){
        try{
            $sql = 'select * from tiposervicio as t where t.tiposervicio_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_carpetas($carpeta,$id){
        try{
            $sql = 'select * from carpetas where carpeta_contenedora=? and id_contrato=? and carpeta_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$carpeta,$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contrato($id){
        try{
            $sql = 'SELECT c.*, cl.*, s.*, ca.*, t.*, p.*, u.id_usuario, u.usuario_nickname, u2.id_usuario AS idUserGestor, u2.usuario_nickname AS userNameGestor 
                    FROM 
                        contratos c
                    INNER JOIN 
                        clientes cl ON c.id_cliente = cl.id_cliente
                    INNER JOIN 
                        servicios_bases s ON s.id_servicio_base = c.id_servicio
                    LEFT JOIN 
                        categorias ca ON ca.id_categoria = s.id_categoria
                    LEFT JOIN 
                        tipos t ON t.id_tipo = s.id_tipo
                    LEFT JOIN 
                        productos p ON p.id_productos = s.id_productos
                    INNER JOIN 
                        usuarios u ON c.id_usuario = u.id_usuario
                    LEFT JOIN 
                        usuarios u2 ON c.id_usuario_gestor = u2.id_usuario
                    WHERE 
                        c.id_contrato = ?
                    ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_tareas_x_archivo($id){
        try{
            $sql = 'select * from tareas t where t.id_archivo=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_carpeta_mt($mt){
        try{
            $sql = 'select * from carpetas c where carpeta_mt=? limit 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$mt]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_carpeta($id){
        try{
            $sql = 'select * from carpetas c where id_carpeta=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_archivos($id){
        try{
            $sql = 'select * from archivos where id_carpeta=? and archivo_estado=1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_archivo($id){
        try{
            $sql = 'select *,co.id_usuario as usu from archivos a inner join carpetas c on a.id_carpeta=c.id_carpeta inner join contratos co on co.id_contrato=c.id_contrato where a.id_archivo=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_archivo_new($id){
        try{
            $sql = 'select *,co.id_usuario as usu 
            from archivos a 
            inner join carpetas c on a.id_carpeta=c.id_carpeta 
            inner join contratos co on co.id_contrato=c.id_contrato 
            where a.id_archivo=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_tareas_programadas_atrasadas(){
        try{

            $fecha = date('Y-m-d');
            $sql = 'select * from archivos a 
            inner join carpetas c on a.id_carpeta = c.id_carpeta 
            inner join contratos co on co.id_contrato = c.id_contrato 
            inner join clientes cl on co.id_cliente = cl.id_cliente 
            inner join servicios_bases sb on sb.id_servicio_base = co.id_servicio 
            where c.carpeta_estado = 1 
            and co.contrato_estado = 1 
            and co.contrato_estado_contrato = 1 
            and a.archivo_estado = 1
            and a.archivo_estado_tarea = 1
            AND a.archivo_entrega < ? ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$fecha]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_historial_archivo($id){
        try{
            $sql = 'select * from historial_actualizacion_archivo ua 
            inner join usuarios u on u.id_usuario = ua.id_usuario 
            inner join personas p on p.id_persona = u.id_persona 
            where ua.id_archivo = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_ultimo_historial_archivo($id){
        try{
            $sql = 'select * from historial_actualizacion_archivo ua where ua.id_archivo = ? and historial_actualizacion_archivo_status = 3 order by id_historial_actualizacion desc ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function guardarMasivoTareasAtrasadas($idUsers){
        try{
            /* LISTAMOS LAS TAREAS EN GENERAL EN ESTADO PRESENTADO */
            $tareas = $this->listar_tareas_programadas_atrasadas();
            foreach ($tareas as $ta){

                $this->actualizar_estado_tarea(2,$ta->id_archivo);
                $this->insertarHistorialTareas($ta->id_archivo,$idUsers,2,"Atrasado");

            }
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
    }
    public function validarExisteObservacionesTarea($id){
        try{
            $sql = 'select * from bitacora b where b.id_archivo = ? and bitacora_estado_tarea = 4 and bitacora_estado = 1 ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function validarExisteObservacionesTareaTotales($id){
        try{
            $sql = 'select * from bitacora b where b.id_archivo = ? and bitacora_estado_tarea = 4 and bitacora_estado = 1 ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_ultimo_registro_bitacora($id){
        try{
            $sql = 'select * from bitacora b 
                inner join usuarios u on u.id_usuario = b.id_usuario 
                where b.id_archivo = ? and b.bitacora_estado = 1 order by b.id_bitacora desc ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_archivo_x_id($id){
        try{
            $sql = 'select * from archivos where id_archivo = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_bitacora_x_archivo($id){
        try{
            $sql = 'select * from bitacora as b 
            inner join usuarios as u on u.id_usuario = b.id_usuario 
            inner join personas as p on p.id_persona = u.id_persona 
            where b.id_archivo = ? and b.bitacora_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_archivo_mt($mt){
        try{
            $sql = 'select a.id_archivo,u.id_usuario from archivos a inner join carpetas c on a.id_carpeta=c.id_carpeta inner join contratos c2 on c.id_contrato = c2.id_contrato inner join usuarios u on u.id_usuario=c2.id_usuario where a.archivo_mt=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$mt]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_carpetas_defecto($id){
        try{
            $sql = 'SELECT sbd.servicio_base_detalle_descripcion,sbd.id_servicio_base_detalle
            FROM servicios_bases_detalles sbd 
                INNER JOIN servicios_bases sb ON sbd.id_servicio_base = sb.id_servicio_base 
                INNER JOIN contratos ct ON sb.id_servicio_base = ct.id_servicio 
            WHERE ct.id_contrato = ? and sbd.servicio_base_detalle_estado = 1 AND sbd.servicio_base_detalle_descripcion
            NOT IN ( SELECT c.carpeta_nombre FROM carpetas c WHERE c.id_contrato = ? and c.carpeta_estado = 1)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id,$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_formatos($id){
        try{
            $sql = 'SELECT * FROM formatos f 
            inner join servicios_bases_detalles sbd on f.id_servicio_base_detalle=sbd.id_servicio_base_detalle 
            inner join carpetas car on sbd.id_servicio_base_detalle=car.id_servicio_detalle 
            WHERE car.id_carpeta = ? and sbd.servicio_base_detalle_estado=1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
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


    public function listar_tarea_por_id_archivo($id){
        try{
            $sql = 'select * from tareas where id_archivo=? and tarea_estado=0';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function cant_subcarpetas($id,$carp){
        try{
            $sql = 'select count(*) as cant from carpetas where id_contrato=? and carpeta_contenedora=? and carpeta_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id,$carp]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function cant_subcarpetas_carpeta($carp){
        try{
            $sql = 'select count(*) as cant from carpetas where carpeta_contenedora=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$carp]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function cant_tareas_atrasadas_contrato($id_contrato){
        try{
            $sql = 'SELECT COUNT(*) AS cant FROM tareas t INNER JOIN archivos a ON t.id_archivo = a.id_archivo INNER JOIN carpetas c ON a.id_carpeta = c.id_carpeta WHERE c.id_contrato = ? AND t.tarea_estado = 0 AND ((t.tarea_tipo = 0 AND CURDATE() > a.archivo_entrega) OR (t.tarea_tipo = 1 AND CURDATE() > a.archivo_vencimiento));';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_contrato]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function cant_tareas_atrasadas_carpeta($id_carpeta){
        try{
            $sql = 'SELECT COUNT(*) AS cant FROM tareas t INNER JOIN archivos a ON t.id_archivo = a.id_archivo  WHERE a.id_carpeta = ? AND t.tarea_estado = 0 AND ((t.tarea_tipo = 0 AND CURDATE() > a.archivo_entrega) OR (t.tarea_tipo = 1 AND CURDATE() > a.archivo_vencimiento));';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_carpeta]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function actualizar_entrega_archivo($fecha,$id){
        try{
            $sql = 'update archivos set archivo_entrega=? where id_archivo = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$fecha,$id]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function actualizar_estado_tarea($estado,$id){
        try{
            $sql = 'update archivos set archivo_estado_tarea = ? where id_archivo = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$estado,$id]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
}
