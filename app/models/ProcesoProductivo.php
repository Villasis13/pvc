<?php
/**
 * Modelo ProcesoProductivo
 * Sistema PVC
 */
class ProcesoProductivo {

    private $pdo;
    private $log;

    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    public function listar_tipos_tubo() {
        try {
            $sql = 'SELECT tt.*,
                       COALESCE(SUM(st.stock_cantidad), 0) AS tipo_tubo_stock
                FROM tipos_tubo tt
                LEFT JOIN stock_tubo st ON tt.id_tipo_tubo = st.id_tipo_tubo
                GROUP BY tt.id_tipo_tubo
                ORDER BY tt.id_tipo_tubo ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    public function listar_materias_primas() {
        try {
            $sql = 'SELECT * FROM materias_primas ORDER BY id_materia_prima ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    public function listar_medidas() {
        try {
            $sql = 'SELECT * FROM medidas_tubo ORDER BY medida_orden ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    public function listar_procesos_hoy() {
        return $this->listar_procesos_rango(date('Y-m-d'), date('Y-m-d'));
    }

    public function listar_procesos_pendientes() {
        try {
            $sql = 'SELECT pp.*, u.usuario_nickname
                    FROM proceso_productivo pp
                    INNER JOIN usuarios u ON pp.id_usuario = u.id_usuario
                    WHERE pp.proceso_confirmado = 0
                    ORDER BY pp.proceso_fecha ASC, pp.proceso_hora_encendido ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            $procesos = $stm->fetchAll();
            foreach ($procesos as $p) {
                $p->detalles = $this->listar_detalles_proceso($p->id_proceso);
            }
            return $procesos;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    public function listar_procesos_rango($desde, $hasta) {
        try {
            $sql = 'SELECT pp.*, u.usuario_nickname
                    FROM proceso_productivo pp
                    INNER JOIN usuarios u ON pp.id_usuario = u.id_usuario
                    WHERE pp.proceso_fecha BETWEEN ? AND ?
                    ORDER BY pp.proceso_fecha DESC, pp.proceso_hora_encendido DESC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$desde, $hasta]);
            $procesos = $stm->fetchAll();
            foreach ($procesos as $p) {
                $p->detalles = $this->listar_detalles_proceso($p->id_proceso);
            }
            return $procesos;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    public function listar_detalles_proceso($id_proceso) {
        try {
            $sql = 'SELECT d.*, tt.tipo_tubo_nombre, tt.tipo_tubo_descripcion,
                           mt.medida_valor,
                           mp.materia_prima_nombre, mp.materia_prima_abreviatura
                    FROM proceso_productivo_detalle d
                    INNER JOIN tipos_tubo    tt ON d.id_tipo_tubo    = tt.id_tipo_tubo
                    INNER JOIN medidas_tubo  mt ON d.id_medida        = mt.id_medida
                    INNER JOIN materias_primas mp ON d.id_materia_prima = mp.id_materia_prima
                    WHERE d.id_proceso = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_proceso]);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    public function obtener_proceso_completo($id_proceso) {
        try {
            $sql = 'SELECT * FROM proceso_productivo WHERE id_proceso = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_proceso]);
            $proceso = $stm->fetch();
            if ($proceso) {
                $proceso->detalles = $this->listar_detalles_proceso($id_proceso);
            }
            return $proceso;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    // ── Guardar proceso completo (cabecera + detalles) en transacción ─────────
    public function guardar_proceso_completo($modo, $cabecera, $detalles) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            if ($modo === 'EDITAR') {
                $sql = 'UPDATE proceso_productivo SET
                            proceso_linea          = ?,
                            proceso_fecha          = ?,
                            proceso_hora_encendido = ?,
                            proceso_hora_inicio    = ?,
                            proceso_hora_fin       = ?,
                            proceso_modificacion   = ?
                        WHERE id_proceso = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([
                    $cabecera['proceso_linea'],
                    $cabecera['proceso_fecha'],
                    $cabecera['proceso_hora_encendido'],
                    $cabecera['proceso_hora_inicio'],
                    $cabecera['proceso_hora_fin'],
                    $fecha_actual,
                    $cabecera['id_proceso']
                ]);
                // Borrar detalles anteriores (CASCADE los elimina, pero hacemos DELETE explícito)
                $stm = $this->pdo->prepare('DELETE FROM proceso_productivo_detalle WHERE id_proceso = ?');
                $stm->execute([$cabecera['id_proceso']]);
                $id_proceso = $cabecera['id_proceso'];
            } else {
                $sql = 'INSERT INTO proceso_productivo
                            (proceso_linea, proceso_fecha, proceso_hora_encendido,
                             proceso_hora_inicio, proceso_hora_fin, id_usuario,
                             proceso_confirmado, proceso_creacion, proceso_modificacion)
                        VALUES (?,?,?,?,?,?,0,?,?)';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([
                    $cabecera['proceso_linea'],
                    $cabecera['proceso_fecha'],
                    $cabecera['proceso_hora_encendido'],
                    $cabecera['proceso_hora_inicio'],
                    $cabecera['proceso_hora_fin'],
                    $cabecera['id_usuario'],
                    $fecha_actual,
                    $fecha_actual
                ]);
                $id_proceso = $this->pdo->lastInsertId();
            }

            // Insertar nuevos detalles
            $sql_det = 'INSERT INTO proceso_productivo_detalle
                            (id_proceso, id_tipo_tubo, id_medida, id_materia_prima,
                             detalle_cantidad, detalle_cantidad_kg, detalle_merma_kg)
                        VALUES (?,?,?,?,?,?,?)';
            foreach ($detalles as $d) {
                $stm = $this->pdo->prepare($sql_det);
                $stm->execute([
                    $id_proceso,
                    $d['id_tipo_tubo'],
                    $d['id_medida'],
                    $d['id_materia_prima'],
                    $d['detalle_cantidad'],
                    $d['detalle_cantidad_kg'],
                    $d['detalle_merma_kg']
                ]);
            }

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }

    // ── Confirmar proceso: marca como confirmado y suma stock ─────────────────
    public function confirmar_proceso($id_proceso) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            // Verificar que no esté ya confirmado
            $sql = 'SELECT proceso_confirmado FROM proceso_productivo WHERE id_proceso = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_proceso]);
            $proc = $stm->fetch();
            if (!$proc || $proc->proceso_confirmado == 1) return 3;

            $this->pdo->beginTransaction();

            // Sumar stock por tipo+medida en stock_tubo y descontar materia prima
            $detalles = $this->listar_detalles_proceso($id_proceso);
            foreach ($detalles as $d) {
                $sql_stk = 'INSERT INTO stock_tubo
                    (id_tipo_tubo, id_medida, stock_cantidad, stock_modificacion)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    stock_cantidad     = stock_cantidad + VALUES(stock_cantidad),
                    stock_modificacion = VALUES(stock_modificacion)';
                $stm = $this->pdo->prepare($sql_stk);
                $stm->execute([
                    $d->id_tipo_tubo,
                    $d->id_medida,
                    $d->detalle_cantidad,
                    $fecha_actual
                ]);

                // Descontar del stock de materia prima usada
                $sql_mp = 'UPDATE materias_primas
                           SET materia_prima_stock        = materia_prima_stock - ?,
                               materia_prima_modificacion = ?
                           WHERE id_materia_prima = ?';
                $stm = $this->pdo->prepare($sql_mp);
                $stm->execute([$d->detalle_cantidad_kg, $fecha_actual, $d->id_materia_prima]);
            }

            // Marcar como confirmado
            $sql_conf = 'UPDATE proceso_productivo
                     SET proceso_confirmado   = 1,
                         proceso_modificacion = ?
                     WHERE id_proceso = ?';
            $stm = $this->pdo->prepare($sql_conf);
            $stm->execute([$fecha_actual, $id_proceso]);

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }

    // ── Revertir confirmación (al editar con clave) ────────────────────────────
    public function revertir_confirmacion($id_proceso) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            // Restar stock por tipo+medida en stock_tubo y restaurar materia prima
            $detalles = $this->listar_detalles_proceso($id_proceso);
            foreach ($detalles as $d) {
                $sql_stk = 'INSERT INTO stock_tubo
                    (id_tipo_tubo, id_medida, stock_cantidad, stock_modificacion)
                VALUES (?, ?, 0, ?)
                ON DUPLICATE KEY UPDATE
                    stock_cantidad     = stock_cantidad - ?,
                    stock_modificacion = VALUES(stock_modificacion)';
                $stm = $this->pdo->prepare($sql_stk);
                $stm->execute([
                    $d->id_tipo_tubo,
                    $d->id_medida,
                    $fecha_actual,
                    $d->detalle_cantidad
                ]);

                // Restaurar stock de materia prima
                $sql_mp = 'UPDATE materias_primas
                           SET materia_prima_stock        = materia_prima_stock + ?,
                               materia_prima_modificacion = ?
                           WHERE id_materia_prima = ?';
                $stm = $this->pdo->prepare($sql_mp);
                $stm->execute([$d->detalle_cantidad_kg, $fecha_actual, $d->id_materia_prima]);
            }

            // Quitar confirmación
            $sql = 'UPDATE proceso_productivo
                SET proceso_confirmado   = 0,
                    proceso_modificacion = ?
                WHERE id_proceso = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$fecha_actual, $id_proceso]);

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }

    // ── Eliminar proceso (revierte stock si estaba confirmado) ────────────────
    public function eliminar_proceso($id_proceso) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            // Verificar si estaba confirmado
            $sql = 'SELECT proceso_confirmado FROM proceso_productivo WHERE id_proceso = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_proceso]);
            $proc = $stm->fetch();

            // Si estaba confirmado, revertir stock tubos y materia prima
            if ($proc && $proc->proceso_confirmado == 1) {
                $detalles = $this->listar_detalles_proceso($id_proceso);
                foreach ($detalles as $d) {
                    $sql_stk = 'INSERT INTO stock_tubo
                        (id_tipo_tubo, id_medida, stock_cantidad, stock_modificacion)
                    VALUES (?, ?, 0, ?)
                    ON DUPLICATE KEY UPDATE
                        stock_cantidad     = stock_cantidad - ?,
                        stock_modificacion = VALUES(stock_modificacion)';
                    $stm = $this->pdo->prepare($sql_stk);
                    $stm->execute([
                        $d->id_tipo_tubo,
                        $d->id_medida,
                        $fecha_actual,
                        $d->detalle_cantidad
                    ]);

                    // Restaurar stock de materia prima
                    $sql_mp = 'UPDATE materias_primas
                               SET materia_prima_stock        = materia_prima_stock + ?,
                                   materia_prima_modificacion = ?
                               WHERE id_materia_prima = ?';
                    $stm = $this->pdo->prepare($sql_mp);
                    $stm->execute([$d->detalle_cantidad_kg, $fecha_actual, $d->id_materia_prima]);
                }
            }

            // Eliminar cabecera (CASCADE borra detalles automáticamente)
            $stm = $this->pdo->prepare('DELETE FROM proceso_productivo WHERE id_proceso = ?');
            $stm->execute([$id_proceso]);

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }
    public function listar_stock_por_tipo_medida() {
        try {
            $sql = 'SELECT st.*, tt.tipo_tubo_nombre, tt.tipo_tubo_descripcion,
                       mt.medida_valor, mt.medida_orden
                FROM stock_tubo st
                INNER JOIN tipos_tubo   tt ON st.id_tipo_tubo = tt.id_tipo_tubo
                INNER JOIN medidas_tubo mt ON st.id_medida    = mt.id_medida
                ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }
}