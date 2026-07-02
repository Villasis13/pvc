<?php
/**
 * Created by PhpStorm
 * User: CESARJOSE39
 * Date: 30/05/2021
 * Time: 21:50
 */
class Agenda{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }
    //Listamos todos los clientes creados en el sistema
    public function listar_listas_x_usuario($id){
        try{
            $sql = "select * from lista_grupo where id_usuario = ? and listar_grupo_estado = 1";
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_detalle_x_lista($id){
        try{
            $sql = "select * from lista_grupo_detalle where id_lista_grupo = ? and lista_grupo_detalle_estado = 1";
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }



}
