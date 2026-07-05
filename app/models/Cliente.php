<?php
/**
 * Created by PhpStorm
 * User: CESARJOSE39
 * Date: 30/05/2021
 * Time: 21:50
 */
class Cliente{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }
    //Listamos todos los clientes creados en el sistema
    public function listar_clientes_principal(){
        try{
            $sql = 'select * from clientes c inner join tipo_documentos tp on c.id_tipo_documento=tp.id_tipodocumento';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_clientes(){
        try{
            $sql = 'select * from clientes c inner join tipo_documentos tp on c.id_tipo_documento=tp.id_tipodocumento where cliente_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_cliente_id($id_cliente){
        try{
            $sql = 'select * from clientes where id_cliente = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_cliente]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listarPersonaCreada($micro){
        try{
            $sql = 'select * from personas where person_codigo = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$micro]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listarClienteCreada($micro){
        try{
            $sql = 'select * from clientes where cliente_microtine = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$micro]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    //Listamos los datos del cliente según el id enviado
    public function listar_cliente($id_cliente){
        try{
            $sql = 'select * from clientes where id_cliente = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_cliente]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    //Funcion para guardar los clientes creados o editarlos
    public function guardar_cliente($model){
        try{
            if(isset($model->id_cliente)){
                $cliente = $this->buscar_cliente_no_repetido($model->id_tipo_documento, $model->cliente_numero_documento,$model->id_cliente);
                if(isset($cliente->id_cliente)){
                    return 3;
                } else {
                    $sql = 'update clientes set
                    id_tipo_documento = ?,
                    cliente_numero_documento = ?,
                    cliente_razon_social = ?,
                    cliente_tipo = ?,
                    cliente_nombre = ?,
                        cliente_apellidos = ?,
                        cliente_direccion = ?,
                        cliente_referencia = ?,
                        cliente_ciudad = ?,
                        cliente_telefono_1 = ?,
                        cliente_telefono_2 = ?,
                        cliente_recomendacion = ?,
                        cliente_lugar_trabajo = ?,
                        cliente_comentarios = ?
                        where id_cliente = ?';
                    $stm = $this->pdo->prepare($sql);
                    $stm->execute([
                        $model->id_tipo_documento,
                        $model->cliente_numero_documento,
                        $model->cliente_razon_social,
                        $model->cliente_tipo,
                        $model->cliente_nombre,
                        $model->cliente_apellidos,
                        $model->cliente_direccion,
                        $model->cliente_referencia,
                        $model->cliente_ciudad,
                        $model->cliente_telefono_1,
                        $model->cliente_telefono_2,
                        $model->cliente_recomendacion,
                        $model->cliente_lugar_trabajo,
                        $model->cliente_comentarios,
                        $model->id_cliente
                    ]);
                    return 1;
                }
            } else {
                $cliente = $this->buscar_cliente_($model->cliente_tipo_documento, $model->cliente_numero_documento);
                if(isset($cliente->id_cliente)){
                    return 3;
                } else {
                    $sql = 'insert into clientes (id_tipo_documento, cliente_numero_documento, cliente_razon_social, cliente_tipo, cliente_nombre, cliente_apellidos, cliente_direccion, cliente_referencia, cliente_ciudad, cliente_telefono_1, cliente_telefono_2, cliente_recomendacion, cliente_lugar_trabajo, cliente_comentarios, cliente_microtine) values (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                    $stm = $this->pdo->prepare($sql);
                    $stm->execute([
                        $model->id_tipo_documento,
                        $model->cliente_numero_documento,
                        $model->cliente_razon_social,
                        $model->cliente_tipo,
                        $model->cliente_nombre,
                        $model->cliente_apellidos,
                        $model->cliente_direccion,
                        $model->cliente_referencia,
                        $model->cliente_ciudad,
                        $model->cliente_telefono_1,
                        $model->cliente_telefono_2,
                        $model->cliente_recomendacion,
                        $model->cliente_lugar_trabajo,
                        $model->cliente_comentarios,
                        $model->cliente_microtine
                    ]);
                    return 1;
                }
            }

        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }

    // ── Listar direcciones comerciales de un cliente ───────────────────────────
    public function listar_direcciones_comerciales($id_cliente) {
        try {
            $sql = 'SELECT * FROM cliente_direcciones_comerciales
                WHERE id_cliente = ?
                ORDER BY id_direccion ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_cliente]);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

// ── Sincronizar direcciones comerciales (insert nuevas, delete eliminadas) ──
    public function sincronizar_direcciones_comerciales($id_cliente, $dir_ids, $dir_textos) {
        try {
            $fecha_actual = date('Y-m-d H:i:s');

            // IDs que vienen del formulario (los que el usuario conservó)
            $ids_conservados = array_filter(
                array_map('intval', $dir_ids),
                fn($id) => $id > 0
            );

            // 1. Eliminar las que ya no están en el formulario
            if (!empty($ids_conservados)) {
                $placeholders = implode(',', array_fill(0, count($ids_conservados), '?'));
                $sql_del = "DELETE FROM cliente_direcciones_comerciales
                        WHERE id_cliente = ?
                          AND id_direccion NOT IN ($placeholders)";
                $params = array_merge([$id_cliente], array_values($ids_conservados));
            } else {
                // Si no quedó ninguna conservada, borrar todas las del cliente
                $sql_del = "DELETE FROM cliente_direcciones_comerciales WHERE id_cliente = ?";
                $params  = [$id_cliente];
            }
            $stm = $this->pdo->prepare($sql_del);
            $stm->execute($params);

            // 2. Insertar o actualizar las que vienen del formulario
            foreach ($dir_textos as $i => $texto) {
                $texto    = trim($texto);
                $id_dir   = intval($dir_ids[$i] ?? 0);
                if (!$texto) continue; // ignorar vacías

                if ($id_dir > 0) {
                    // Actualizar existente
                    $sql_upd = 'UPDATE cliente_direcciones_comerciales
                            SET direccion_texto = ?
                            WHERE id_direccion = ? AND id_cliente = ?';
                    $stm = $this->pdo->prepare($sql_upd);
                    $stm->execute([$texto, $id_dir, $id_cliente]);
                } else {
                    // Insertar nueva
                    $sql_ins = 'INSERT INTO cliente_direcciones_comerciales
                                (id_cliente, direccion_texto, direccion_creacion)
                            VALUES (?,?,?)';
                    $stm = $this->pdo->prepare($sql_ins);
                    $stm->execute([$id_cliente, $texto, $fecha_actual]);
                }
            }

            return 1;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }
    public function buscar_cliente_($tipo, $numero){
        try{
            $sql = 'select * from clientes where id_tipo_documento = ? and cliente_numero_documento = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$tipo, $numero]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function buscar_cliente_no_repetido($tipo, $numero, $id_cliente){
        try{
            $sql = 'select * from clientes where id_tipo_documento = ? and cliente_numero_documento = ? and id_cliente <> ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$tipo, $numero, $id_cliente]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_tipo_documento(){
        try{
            $sql = 'select * from tipo_documentos where tipodocumento_estado=1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
}
