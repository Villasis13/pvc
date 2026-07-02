<?php
/**
 * Modelo Movimiento
 * Sistema PVC
 */
class Movimiento {

    private $pdo;
    private $log;

    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    // ── Listar materias primas ─────────────────────────────────────────────────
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

    // ── Listar todos los movimientos con sus detalles ──────────────────────────
    public function listar_movimientos() {
        try {
            $sql = 'SELECT m.*, u.usuario_nickname,
                       p.proveedor_razon_social
                FROM movimiento_materia_prima m
                INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
                LEFT JOIN proveedores p ON m.id_proveedor = p.id_proveedor
                ORDER BY m.movimiento_fecha DESC, m.movimiento_hora DESC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            $movimientos = $stm->fetchAll();
            foreach ($movimientos as $mov) {
                $mov->detalles = $this->listar_detalles($mov->id_movimiento);
            }
            return $movimientos;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }
    public function listar_proveedores_activos() {
        try {
            $sql = 'SELECT id_proveedor, proveedor_razon_social, proveedor_ruc
                FROM proveedores
                WHERE proveedor_estado = 1
                ORDER BY proveedor_razon_social ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }
    public function listar_movimientos_filtro($desde, $hasta, $id_proveedor = null) {
        try {
            $params = [$desde, $hasta];
            $where  = 'WHERE m.movimiento_fecha BETWEEN ? AND ?';

            if ($id_proveedor) {
                $where   .= ' AND m.id_proveedor = ?';
                $params[] = $id_proveedor;
            }

            $sql = "SELECT m.*, u.usuario_nickname,
                       p.proveedor_razon_social
                FROM movimiento_materia_prima m
                INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
                LEFT JOIN proveedores p ON m.id_proveedor = p.id_proveedor
                $where
                ORDER BY m.movimiento_fecha DESC, m.movimiento_hora DESC";

            $stm = $this->pdo->prepare($sql);
            $stm->execute($params);
            $movimientos = $stm->fetchAll();

            foreach ($movimientos as $mov) {
                $mov->detalles = $this->listar_detalles($mov->id_movimiento);
            }
            return $movimientos;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar detalles de un movimiento ──────────────────────────────────────
    public function listar_detalles($id_movimiento) {
        try {
            $sql = 'SELECT d.*, mp.materia_prima_nombre, mp.materia_prima_abreviatura
                    FROM movimiento_materia_prima_detalle d
                    INNER JOIN materias_primas mp ON d.id_materia_prima = mp.id_materia_prima
                    WHERE d.id_movimiento = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_movimiento]);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Guardar movimiento completo (cabecera + detalles + stock) en transacción
    public function guardar_movimiento_completo($modo, $cabecera, $detalles) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            if ($modo === 'EDITAR') {
                // 1. Revertir stock de los detalles anteriores antes de actualizar
                $detalles_anteriores = $this->listar_detalles($cabecera['id_movimiento']);
                foreach ($detalles_anteriores as $da) {
                    $sql_rev = 'UPDATE materias_primas
                                SET materia_prima_stock       = materia_prima_stock - ?,
                                    materia_prima_modificacion = ?
                                WHERE id_materia_prima = ?';
                    $stm = $this->pdo->prepare($sql_rev);
                    $stm->execute([$da->detalle_cantidad, $fecha_actual, $da->id_materia_prima]);
                }

                // 2. Actualizar cabecera
                $sql_cab = 'UPDATE movimiento_materia_prima SET
                                movimiento_tipo         = ?,
                                movimiento_fecha        = ?,
                                movimiento_hora         = ?,
                                movimiento_estado       = ?,
                                 id_proveedor            = ?,
                                movimiento_modificacion = ?
                            WHERE id_movimiento = ?';
                $stm = $this->pdo->prepare($sql_cab);
                $stm->execute([
                    $cabecera['movimiento_tipo'],
                    $cabecera['movimiento_fecha'],
                    $cabecera['movimiento_hora'],
                    $cabecera['movimiento_estado'],
                    $cabecera['id_proveedor'],
                    $fecha_actual,
                    $cabecera['id_movimiento']
                ]);

                // 3. Borrar detalles anteriores
                $sql_del = 'DELETE FROM movimiento_materia_prima_detalle WHERE id_movimiento = ?';
                $stm = $this->pdo->prepare($sql_del);
                $stm->execute([$cabecera['id_movimiento']]);

                $id_movimiento = $cabecera['id_movimiento'];

            } else {
                // 1. Insertar cabecera
                $sql_cab = 'INSERT INTO movimiento_materia_prima
                        (movimiento_tipo, movimiento_fecha, movimiento_hora,
                         id_usuario, id_proveedor, movimiento_estado,
                         movimiento_creacion, movimiento_modificacion)
                    VALUES (?,?,?,?,?,?,?,?)';
                $stm = $this->pdo->prepare($sql_cab);
                $stm->execute([
                    $cabecera['movimiento_tipo'],
                    $cabecera['movimiento_fecha'],
                    $cabecera['movimiento_hora'],
                    $cabecera['id_usuario'],
                    $cabecera['id_proveedor'],   // ── NUEVO
                    $cabecera['movimiento_estado'],
                    $fecha_actual,
                    $fecha_actual
                ]);
                $id_movimiento = $this->pdo->lastInsertId();
            }

            // 4. Insertar nuevos detalles e incrementar stock
            $sql_det = 'INSERT INTO movimiento_materia_prima_detalle
                            (id_movimiento, id_materia_prima, detalle_cantidad)
                        VALUES (?,?,?)';
            $sql_stk = 'UPDATE materias_primas
                        SET materia_prima_stock        = materia_prima_stock + ?,
                            materia_prima_modificacion = ?
                        WHERE id_materia_prima = ?';

            foreach ($detalles as $det) {
                // Detalle
                $stm = $this->pdo->prepare($sql_det);
                $stm->execute([$id_movimiento, $det['id_materia_prima'], $det['detalle_cantidad']]);
                // Stock
                $stm = $this->pdo->prepare($sql_stk);
                $stm->execute([$det['detalle_cantidad'], $fecha_actual, $det['id_materia_prima']]);
            }

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }

    // ── Eliminar movimiento (revierte stock, CASCADE borra detalles) ───────────
    public function eliminar_movimiento($id_movimiento) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            // 1. Revertir stock
            $detalles = $this->listar_detalles($id_movimiento);
            foreach ($detalles as $d) {
                $sql_rev = 'UPDATE materias_primas
                            SET materia_prima_stock        = materia_prima_stock - ?,
                                materia_prima_modificacion = ?
                            WHERE id_materia_prima = ?';
                $stm = $this->pdo->prepare($sql_rev);
                $stm->execute([$d->detalle_cantidad, $fecha_actual, $d->id_materia_prima]);
            }

            // 2. Eliminar cabecera (CASCADE elimina detalles automáticamente)
            $sql_del = 'DELETE FROM movimiento_materia_prima WHERE id_movimiento = ?';
            $stm = $this->pdo->prepare($sql_del);
            $stm->execute([$id_movimiento]);

            $this->pdo->commit();
            return 1;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 2;
        }
    }
}