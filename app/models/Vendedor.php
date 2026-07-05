<?php
/**
 * Modelo Vendedor
 * Sistema PVC
 */
class Vendedor {

    private $pdo;
    private $log;

    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    // ── Listar todos los vendedores ────────────────────────────────────────────
    public function listar_vendedores() {
        try {
            $sql = 'SELECT * FROM vendedores ORDER BY vendedor_nombre ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar vendedores activos (para el select del modal de Ventas) ────────
    public function listar_vendedores_activos() {
        try {
            $sql = 'SELECT id_vendedor, vendedor_nombre FROM vendedores WHERE vendedor_estado = 1 ORDER BY vendedor_nombre ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar un vendedor por ID ───────────────────────────────────────────────
    public function listar_vendedor($id_vendedor) {
        try {
            $sql = 'SELECT * FROM vendedores WHERE id_vendedor = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_vendedor]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    // ── Validar nombre duplicado (registro nuevo) ──────────────────────────────
    public function validar_nombre($vendedor_nombre) {
        try {
            $sql = 'SELECT id_vendedor FROM vendedores WHERE vendedor_nombre = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$vendedor_nombre]);
            $result = $stm->fetch();
            return isset($result->id_vendedor);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return true;
        }
    }

    // ── Validar nombre duplicado (edición) ─────────────────────────────────────
    public function validar_nombre_edicion($vendedor_nombre, $id_vendedor) {
        try {
            $sql = 'SELECT id_vendedor FROM vendedores WHERE vendedor_nombre = ? AND id_vendedor <> ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$vendedor_nombre, $id_vendedor]);
            $result = $stm->fetch();
            return isset($result->id_vendedor);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return true;
        }
    }

    // ── Guardar (INSERT o UPDATE) ───────────────────────────────────────────────
    public function guardar_vendedor($model) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            if (isset($model->id_vendedor)) {
                $sql = 'UPDATE vendedores SET
                            vendedor_nombre        = ?,
                            vendedor_estado         = ?,
                            vendedor_modificacion   = ?
                        WHERE id_vendedor = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([
                    $model->vendedor_nombre,
                    $model->vendedor_estado,
                    $fecha_actual,
                    $model->id_vendedor
                ]);
            } else {
                $sql = 'INSERT INTO vendedores
                            (vendedor_nombre, vendedor_estado, vendedor_creacion, vendedor_modificacion)
                        VALUES (?,?,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([
                    $model->vendedor_nombre,
                    $model->vendedor_estado,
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
