<?php
class Cotizaciones{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }
    public function guardar_cotizacion($model){
        try{
            if(isset($model->id_cotizacion)){
                $sql = 'update cotizaciones set id_usuario=?, id_cliente=?, id_tiposervicio=?, id_servicio_base=?,id_productos=?,cotizacion_monto=?, cotizacion_solicitud=?, cotizacion_envio=?, cotizacion_ult_llamada=?, cotizacion_cierre=?, cotizacion_estado=?, cotizacion_obs=? where id_cotizacion = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->id_usuario, $model->id_cliente, $model->id_tiposervicio, $model->id_servicio_base, $model->id_productos, $model->cotizacion_monto,$model->cotizacion_solicitud,$model->cotizacion_envio,$model->cotizacion_ult_llamada,$model->cotizacion_cierre,$model->cotizacion_estado,$model->cotizacion_obs,$model->id_cotizacion]);
                return 1;
            } else {
                $sql = 'insert into cotizaciones (id_usuario, id_cliente, id_tiposervicio, id_servicio_base,id_productos, cotizacion_nro, cotizacion_monto, cotizacion_solicitud, cotizacion_envio, cotizacion_ult_llamada, cotizacion_cierre, cotizacion_estado, cotizacion_obs, cotizacion_datetime) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$model->id_usuario, $model->id_cliente, $model->id_tiposervicio, $model->id_servicio_base, $model->id_productos, $model->cotizacion_nro,$model->cotizacion_monto,$model->cotizacion_solicitud,$model->cotizacion_envio,$model->cotizacion_ult_llamada,$model->cotizacion_cierre,$model->cotizacion_estado,$model->cotizacion_obs, date('Y-m-d H:i:s')]);
                return 1;
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
    public function listar_cotizaciones($inicio =  null,$fin =  null,$servicios =  null){
        try{
            $sql = 'select * from cotizaciones c 
            inner join clientes cl on cl.id_cliente=c.id_cliente 
            inner join usuarios u on u.id_usuario=c.id_usuario 
            inner join tiposervicio ts on ts.id_tiposervicio=c.id_tiposervicio 
            inner join productos p on p.id_productos = c.id_productos 
            inner join servicios_bases sb on sb.id_servicio_base=c.id_servicio_base where c.cotizacion_estado_estado = 1';

            // Inicializar un array para los parámetros
            $params = [];
            // Filtrar por rango de fechas
            if ($inicio && $fin) {
                $sql .= ' and date(c.cotizacion_datetime) between ? and ?';
                $params[] = $inicio;
                $params[] = $fin;
            }

            // Filtrar por tipo de servicio
            if ($servicios) {
                $sql .= ' and c.id_tiposervicio = ?';
                $params[] = $servicios;
            }
            $stm = $this->pdo->prepare($sql);
            $stm->execute($params);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_cotizaciones_x_id($id_coti){
        try{
            $sql = 'select * from cotizaciones c where c.id_cotizacion = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_coti]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }


    public function listar_tiposervicio(){
        try{
            $sql = 'select * from tiposervicio where tiposervicio_estado=1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_ult_cotizacion(){
        try{
            $sql = 'select * from cotizaciones where cotizacion_estado_estado<>0 order by id_cotizacion desc limit 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function eliminarCotizacion($id){
        try{
            $sql = "update cotizaciones set cotizacion_estado_estado = 0,cotizacion_nro='' where id_cotizacion = ?";
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return 1;
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }

}
