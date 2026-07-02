<?php
/**
 * Modelo Preproceso
 * Sistema PVC
 */
class Preproceso {

    private $pdo;
    private $log;
    const ID_MP_RE = 3;

    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
        // Añadir columna id_materia_prima si no existe
        try {
            $this->pdo->exec("ALTER TABLE preprocesos ADD COLUMN id_materia_prima INT DEFAULT " . self::ID_MP_RE);
        } catch (\PDOException $e) { /* ya existe */ }
    }

    // ── Listar materias primas ────────────────────────────────────────────────
    public function listar_materias_primas() {
        try {
            $sql = 'SELECT id_materia_prima, materia_prima_nombre, materia_prima_abreviatura
                    FROM materias_primas ORDER BY id_materia_prima ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar todos los preprocesos ───────────────────────────────────────────
    public function listar_preprocesos() {
        try {
            $sql = 'SELECT * FROM preprocesos ORDER BY preproceso_fecha DESC, preproceso_hora DESC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar un preproceso por ID ────────────────────────────────────────────
    public function listar_preproceso($id_preproceso) {
        try {
            $sql = 'SELECT * FROM preprocesos WHERE id_preproceso = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_preproceso]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    // ── Guardar (INSERT o UPDATE) ──────────────────────────────────────────────
    public function guardar_preproceso($model) {
        $fecha_actual  = date('Y-m-d H:i:s');
        $id_mp_nuevo   = isset($model->id_materia_prima) && $model->id_materia_prima > 0
                         ? (int) $model->id_materia_prima
                         : self::ID_MP_RE;
        try {
            $this->pdo->beginTransaction();

            if (isset($model->id_preproceso)) {
                // Revertir stock del MP anterior
                $sql_anterior = 'SELECT preproceso_cantidad, id_materia_prima FROM preprocesos WHERE id_preproceso = ?';
                $stm = $this->pdo->prepare($sql_anterior);
                $stm->execute([$model->id_preproceso]);
                $anterior = $stm->fetch();
                if ($anterior) {
                    $id_mp_anterior = $anterior->id_materia_prima ?? self::ID_MP_RE;
                    $sql_rev = 'UPDATE materias_primas
                            SET materia_prima_stock        = materia_prima_stock - ?,
                                materia_prima_modificacion = ?
                            WHERE id_materia_prima = ?';
                    $stm = $this->pdo->prepare($sql_rev);
                    $stm->execute([$anterior->preproceso_cantidad, $fecha_actual, $id_mp_anterior]);
                }

                // Actualizar preproceso
                $sql = 'UPDATE preprocesos SET
                        id_materia_prima        = ?,
                        preproceso_descripcion  = ?,
                        preproceso_cantidad     = ?,
                        preproceso_fecha        = ?,
                        preproceso_hora         = ?,
                        preproceso_estado       = ?,
                        preproceso_modificacion = ?
                    WHERE id_preproceso = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([
                    $id_mp_nuevo,
                    $model->preproceso_descripcion,
                    $model->preproceso_cantidad,
                    $model->preproceso_fecha,
                    $model->preproceso_hora,
                    $model->preproceso_estado,
                    $fecha_actual,
                    $model->id_preproceso
                ]);
            } else {
                // Insertar preproceso
                $sql = 'INSERT INTO preprocesos
                        (id_usuario, id_materia_prima, preproceso_descripcion, preproceso_cantidad,
                         preproceso_fecha, preproceso_hora, preproceso_estado,
                         preproceso_creacion, preproceso_modificacion)
                    VALUES (?,?,?,?,?,?,?,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([
                    $model->id_usuario,
                    $id_mp_nuevo,
                    $model->preproceso_descripcion,
                    $model->preproceso_cantidad,
                    $model->preproceso_fecha,
                    $model->preproceso_hora,
                    $model->preproceso_estado,
                    $fecha_actual,
                    $fecha_actual
                ]);
            }

            // Sumar nueva cantidad al stock del MP seleccionado
            $sql_stk = 'UPDATE materias_primas
                    SET materia_prima_stock        = materia_prima_stock + ?,
                        materia_prima_modificacion = ?
                    WHERE id_materia_prima = ?';
            $stm = $this->pdo->prepare($sql_stk);
            $stm->execute([$model->preproceso_cantidad, $fecha_actual, $id_mp_nuevo]);

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }

    // ── Eliminar preproceso ────────────────────────────────────────────────────
    public function eliminar_preproceso($id_preproceso) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            // Obtener cantidad y MP para revertir stock
            $sql_cant = 'SELECT preproceso_cantidad, id_materia_prima FROM preprocesos WHERE id_preproceso = ?';
            $stm = $this->pdo->prepare($sql_cant);
            $stm->execute([$id_preproceso]);
            $registro = $stm->fetch();

            if ($registro) {
                $id_mp = $registro->id_materia_prima ?? self::ID_MP_RE;
                $sql_rev = 'UPDATE materias_primas
                        SET materia_prima_stock        = materia_prima_stock - ?,
                            materia_prima_modificacion = ?
                        WHERE id_materia_prima = ?';
                $stm = $this->pdo->prepare($sql_rev);
                $stm->execute([$registro->preproceso_cantidad, $fecha_actual, $id_mp]);
            }

            // Eliminar preproceso
            $sql = 'DELETE FROM preprocesos WHERE id_preproceso = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_preproceso]);

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }
}