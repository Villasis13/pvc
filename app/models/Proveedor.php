<?php
/**
 * Modelo Proveedor
 * Sistema PVC
 */
class Proveedor {

    private $pdo;
    private $log;

    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    // ── Listar todos los proveedores ───────────────────────────────────────────
    public function listar_proveedores() {
        try {
            $sql = 'SELECT * FROM proveedores ORDER BY proveedor_razon_social ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar un proveedor por ID ─────────────────────────────────────────────
    public function listar_proveedor($id_proveedor) {
        try {
            $sql = 'SELECT * FROM proveedores WHERE id_proveedor = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_proveedor]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    // ── Validar RUC duplicado (registro nuevo) ─────────────────────────────────
    public function validar_ruc($proveedor_ruc) {
        try {
            $sql = 'SELECT id_proveedor FROM proveedores WHERE proveedor_ruc = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$proveedor_ruc]);
            $result = $stm->fetch();
            return isset($result->id_proveedor);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return true;
        }
    }

    // ── Validar Email duplicado (registro nuevo) ───────────────────────────────
    public function validar_email($proveedor_email) {
        try {
            $sql = 'SELECT id_proveedor FROM proveedores WHERE proveedor_email = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$proveedor_email]);
            $result = $stm->fetch();
            return isset($result->id_proveedor);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return true;
        }
    }

    // ── Validar RUC duplicado (edición) ───────────────────────────────────────
    public function validar_ruc_edicion($proveedor_ruc, $id_proveedor) {
        try {
            $sql = 'SELECT id_proveedor FROM proveedores WHERE proveedor_ruc = ? AND id_proveedor <> ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$proveedor_ruc, $id_proveedor]);
            $result = $stm->fetch();
            return isset($result->id_proveedor);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return true;
        }
    }

    // ── Validar Email duplicado (edición) ─────────────────────────────────────
    public function validar_email_edicion($proveedor_email, $id_proveedor) {
        try {
            $sql = 'SELECT id_proveedor FROM proveedores WHERE proveedor_email = ? AND id_proveedor <> ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$proveedor_email, $id_proveedor]);
            $result = $stm->fetch();
            return isset($result->id_proveedor);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return true;
        }
    }

    // ── Guardar (INSERT o UPDATE) ──────────────────────────────────────────────
    public function guardar_proveedor($model) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            if (isset($model->id_proveedor)) {
                $sql = 'UPDATE proveedores SET
                            proveedor_ruc          = ?,
                            proveedor_razon_social = ?,
                            proveedor_direccion    = ?,
                            proveedor_telefono     = ?,
                            proveedor_email        = ?,
                            proveedor_contacto     = ?,
                            proveedor_estado       = ?,
                            proveedor_modificacion = ?
                        WHERE id_proveedor = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([
                    $model->proveedor_ruc,
                    $model->proveedor_razon_social,
                    $model->proveedor_direccion,
                    $model->proveedor_telefono,
                    $model->proveedor_email,
                    $model->proveedor_contacto,
                    $model->proveedor_estado,
                    $fecha_actual,
                    $model->id_proveedor
                ]);
            } else {
                $sql = 'INSERT INTO proveedores
                            (proveedor_ruc, proveedor_razon_social, proveedor_direccion,
                             proveedor_telefono, proveedor_email, proveedor_contacto,
                             proveedor_estado, proveedor_creacion, proveedor_modificacion)
                        VALUES (?,?,?,?,?,?,?,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([
                    $model->proveedor_ruc,
                    $model->proveedor_razon_social,
                    $model->proveedor_direccion,
                    $model->proveedor_telefono,
                    $model->proveedor_email,
                    $model->proveedor_contacto,
                    $model->proveedor_estado,
                    $fecha_actual,
                    $fecha_actual
                ]);
            }
            return 1;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }
}