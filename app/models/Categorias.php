<?php
/**
 * Created by PhpStorm
 * User: CESARJOSE39
 * Date: 30/05/2021
 * Time: 21:50
 */
class Categorias{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }
    //Listamos todos los clientes creados en el sistema
    public function validarNombreCategoria($nombre, $id = null){
        try{
            if ($id){
                $sql = "select * from categorias where  categoria_nombre like '%$nombre%' and id_categoria <> $id and categoria_estado = 1";
            }else{
                $sql = "select * from categorias where  categoria_nombre like '%$nombre%' and categoria_estado = 1";
            }
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_categorias(){
        try{
            $sql = 'select * from categorias';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_categorias_activos(){
        try{
            $sql = 'select * from categorias where categoria_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_tipos_x_categorias_activos($id_categoria){
        try{
            $sql = 'select * from tipos where id_categoria = ? and tipo_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_categoria]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_tipos_x_categorias($id_categoria){
        try{
            $sql = 'select * from tipos where id_categoria = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_categoria]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_info_categoria($id_categoria){
        try{
            $sql = 'select * from categorias where id_categoria = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_categoria]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function validarNombreTipos($nombre,$idcategoria, $id = null){
        try{
            if ($id){
                $sql = "select * from tipos where  tipo_nombre like '%$nombre%' and id_categoria = $idcategoria and id_tipo <> $id and tipo_estado = 1";
            }else{
                $sql = "select * from tipos where  tipo_nombre like '%$nombre%' and id_categoria = $idcategoria and tipo_estado = 1";
            }
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_productos_activos_x_tipos($id_tipo){
        try{
            $sql = 'select * from productos where id_tipo = ? and productos_estado = 1 ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_tipo]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_servicios_base_x_producto($id_producto){
        try{
            $sql = 'select * from servicios_bases where id_productos = ? and servicio_base_estado = 1 ';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_producto]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_productos_x_tipos($id_tipo){
        try{
            $sql = 'select * from productos where id_tipo = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_tipo]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_info_x_tipo($id_tipo){
        try{
            $sql = 'select * from tipos where id_tipo = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_tipo]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }


    public function validarNombreProducto($nombre,$idTipo, $id = null){
        try{
            if ($id){
                $sql = "select * from productos where  productos_nombre like '%$nombre%' and id_tipo = $idTipo and id_productos <> $id and productos_estado = 1";
            }else{
                $sql = "select * from productos where  productos_nombre like '%$nombre%' and id_tipo = $idTipo and productos_estado = 1";
            }
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }


}
