<?php
/**
 * Modelo Venta
 * Sistema PVC
 */
class Venta {

    private $pdo;
    private $log;

    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    // ── Listar bancos activos ──────────────────────────────────────────────────
    public function listar_bancos() {
        try {
            $sql = 'SELECT id_banco, banco_nombre_comercial FROM bancos WHERE banco_estado = 1 ORDER BY banco_nombre_comercial ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // ── Listar stock disponible (solo donde stock > 0) ─────────────────────────
    public function listar_stock_disponible() {
        try {
            $sql = 'SELECT st.*, tt.tipo_tubo_nombre, tt.tipo_tubo_descripcion,
                           mt.medida_valor, mt.medida_orden
                    FROM stock_tubo st
                    INNER JOIN tipos_tubo   tt ON st.id_tipo_tubo = tt.id_tipo_tubo
                    INNER JOIN medidas_tubo mt ON st.id_medida    = mt.id_medida
                    WHERE st.stock_cantidad > 0
                    ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Obtener stock de un tipo+medida específico ─────────────────────────────
    public function obtener_stock($id_tipo_tubo, $id_medida) {
        try {
            $sql = 'SELECT stock_cantidad FROM stock_tubo
                    WHERE id_tipo_tubo = ? AND id_medida = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_tipo_tubo, $id_medida]);
            $row = $stm->fetch();
            return $row ? (int) $row->stock_cantidad : 0;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 0;
        }
    }

    public function listar_tipos_tubo() {
        try {
            $sql = 'SELECT * FROM tipos_tubo ORDER BY id_tipo_tubo ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }
    public function obtener_proximo_correlativo($tipo) {
        try {
            $stm = $this->pdo->prepare(
                'SELECT ultimo_numero FROM venta_correlativos WHERE tipo = ? LIMIT 1'
            );
            $stm->execute([$tipo]);
            $row = $stm->fetch();
            return $row ? ((int)$row->ultimo_numero + 1) : 1;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 1;
        }
    }
    public function generar_correlativo_comprobante($tipo) {
        try {
            $this->pdo->prepare(
                'UPDATE venta_correlativos SET ultimo_numero = ultimo_numero + 1 WHERE tipo = ?'
            )->execute([$tipo]);
            $stm = $this->pdo->prepare(
                'SELECT ultimo_numero FROM venta_correlativos WHERE tipo = ? LIMIT 1'
            );
            $stm->execute([$tipo]);
            $row   = $stm->fetch();
            $num   = $row ? (int)$row->ultimo_numero : 1;
            $serie = ($tipo === 'factura') ? 'F001' : 'B001';
            return $serie . '-' . str_pad($num, 8, '0', STR_PAD_LEFT);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return ($tipo === 'factura' ? 'F001' : 'B001') . '-00000001';
        }
    }
    public function ultimo_numero_correlativo($tipo) {
        try {
            $stm = $this->pdo->prepare(
                'SELECT ultimo_numero FROM venta_correlativos WHERE tipo = ? LIMIT 1'
            );
            $stm->execute([$tipo]);
            $row = $stm->fetch();
            return $row ? (int)$row->ultimo_numero : 1;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 1;
        }
    }
    public function obtener_stock_por_valor($id_tipo_tubo, $medida_valor) {
        try {
            $sql = 'SELECT st.stock_cantidad
                FROM stock_tubo st
                INNER JOIN medidas_tubo mt ON st.id_medida = mt.id_medida
                WHERE st.id_tipo_tubo = ? AND mt.medida_valor = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_tipo_tubo, $medida_valor]);
            $row = $stm->fetch();
            return $row ? (int)$row->stock_cantidad : 0;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 0;
        }
    }
    public function guardar_venta_completa($cabecera, $detalles, $pagos = []) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            // 1. Insertar cabecera
            $sql = 'INSERT INTO ventas
                    (venta_correlativo, venta_correlativo_num, venta_serie,
                     venta_comprobante_tipo, id_cliente, id_usuario,
                     venta_fecha, venta_fecha_despacho, venta_tipo_venta,
                     venta_total, venta_vendedor, venta_direccion, venta_distrito,
                     venta_tipo_entrega, venta_observaciones,
                     venta_celular, venta_whatsapp,
                     venta_estado, venta_creacion, venta_modificacion)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?,?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([
                $cabecera['venta_correlativo'],
                $cabecera['venta_correlativo_num'],
                $cabecera['venta_serie'],
                $cabecera['venta_comprobante_tipo'],
                $cabecera['id_cliente'],
                $cabecera['id_usuario'],
                $cabecera['venta_fecha'],
                $cabecera['venta_fecha_despacho'],
                $cabecera['venta_tipo_venta'],
                $cabecera['venta_total'],
                $cabecera['venta_vendedor'],
                $cabecera['venta_direccion'],
                $cabecera['venta_distrito'],
                $cabecera['venta_tipo_entrega'],
                $cabecera['venta_observaciones'],
                $cabecera['venta_celular'],
                $cabecera['venta_whatsapp'],
                $fecha_actual,
                $fecha_actual
            ]);
            $id_venta = $this->pdo->lastInsertId();

            // 2. Insertar detalles y descontar stock
            foreach ($detalles as $d) {
                // Resolver id_medida desde medida_valor
                $stm_m = $this->pdo->prepare(
                    'SELECT id_medida FROM medidas_tubo WHERE medida_valor = ? LIMIT 1'
                );
                $stm_m->execute([$d['medida_valor']]);
                $medida_row = $stm_m->fetch();
                if (!$medida_row) {
                    $this->pdo->rollBack();
                    return 2;
                }
                $id_medida = $medida_row->id_medida;

                // Insertar detalle
                $stm = $this->pdo->prepare(
                    'INSERT INTO venta_detalle
                     (id_venta, id_tipo_tubo, id_medida, detalle_cantidad, detalle_precio)
                 VALUES (?,?,?,?,?)'
                );
                $stm->execute([
                    $id_venta,
                    $d['id_tipo_tubo'],
                    $id_medida,
                    $d['detalle_cantidad'],
                    $d['detalle_precio']
                ]);

                // Descontar stock con condición de seguridad
                $stm = $this->pdo->prepare(
                    'UPDATE stock_tubo
                 SET stock_cantidad     = stock_cantidad - ?,
                     stock_modificacion = ?
                 WHERE id_tipo_tubo = ? AND id_medida = ?
                   AND stock_cantidad >= ?'
                );
                $stm->execute([
                    $d['detalle_cantidad'], $fecha_actual,
                    $d['id_tipo_tubo'], $id_medida,
                    $d['detalle_cantidad']
                ]);

                if ($stm->rowCount() === 0) {
                    $this->pdo->rollBack();
                    return 7;
                }
            }

            // 3. Insertar pagos (solo si hay)
            if (!empty($pagos)) {
                $sql_pago = 'INSERT INTO venta_pagos
                             (id_venta, pago_tipo, id_banco, pago_banco_nombre, pago_monto, pago_creacion)
                         VALUES (?,?,?,?,?,?)';
                foreach ($pagos as $p) {
                    $stm = $this->pdo->prepare($sql_pago);
                    $stm->execute([
                        $id_venta,
                        $p['pago_tipo'],
                        $p['id_banco'] ?? null,
                        $p['pago_banco_nombre'] ?? null,
                        $p['pago_monto'],
                        $fecha_actual
                    ]);
                }
            }

            // Actualizar correlativo con el ID real de la venta
            $correlativo_final = 'R' . date('y') . '-' . date('m') . '-' . str_pad($id_venta, 2, '0', STR_PAD_LEFT);
            $this->pdo->prepare('UPDATE ventas SET venta_correlativo = ? WHERE id_venta = ?')
                      ->execute([$correlativo_final, $id_venta]);

            $this->pdo->commit();
            return ['code' => 1, 'correlativo' => $correlativo_final];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return ['code' => 2, 'correlativo' => ''];
        }
    }
    public function listar_pagos_venta($id_venta) {
        try {
            $sql = 'SELECT vp.*, b.banco_nombre_comercial
                    FROM venta_pagos vp
                    LEFT JOIN bancos b ON vp.id_banco = b.id_banco
                    WHERE vp.id_venta = ?
                    ORDER BY vp.id_venta_pago ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_venta]);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }


    // ── Generar correlativo V-0001 ─────────────────────────────────────────────
    public function generar_correlativo() {
        try {
            // Incrementamos en 1 de forma atómica
            $this->pdo->exec('UPDATE venta_correlativo SET ultimo_numero = ultimo_numero + 1');
            $stm = $this->pdo->query('SELECT ultimo_numero FROM venta_correlativo LIMIT 1');
            $row = $stm->fetch();
            return 'V-' . str_pad($row->ultimo_numero, 4, '0', STR_PAD_LEFT);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 'V-0000';
        }
    }

    // ── Guardar venta completa (cabecera + detalles + descontar stock) ─────────
//    public function guardar_venta_completa($cabecera, $detalles) {
//        $fecha_actual = date('Y-m-d H:i:s');
//        try {
//            $this->pdo->beginTransaction();
//
//            // 1. Insertar cabecera
//            $sql = 'INSERT INTO ventas
//                        (venta_correlativo, id_cliente, id_usuario,
//                         venta_fecha, venta_fecha_despacho, venta_estado,
//                         venta_creacion, venta_modificacion)
//                    VALUES (?,?,?,?,?,1,?,?)';
//            $stm = $this->pdo->prepare($sql);
//            $stm->execute([
//                $cabecera['venta_correlativo'],
//                $cabecera['id_cliente'],
//                $cabecera['id_usuario'],
//                $cabecera['venta_fecha'],
//                $cabecera['venta_fecha_despacho'],
//                $fecha_actual,
//                $fecha_actual
//            ]);
//            $id_venta = $this->pdo->lastInsertId();
//
//            // 2. Insertar detalles y descontar stock
//            $sql_det = 'INSERT INTO venta_detalle
//                            (id_venta, id_tipo_tubo, id_medida, detalle_cantidad)
//                        VALUES (?,?,?,?)';
//            $sql_stk = 'UPDATE stock_tubo
//                        SET stock_cantidad     = stock_cantidad - ?,
//                            stock_modificacion = ?
//                        WHERE id_tipo_tubo = ? AND id_medida = ?
//                          AND stock_cantidad >= ?'; // seguro: no descuenta si no hay suficiente
//
//            foreach ($detalles as $d) {
//                // Insertar detalle
//                $stm = $this->pdo->prepare($sql_det);
//                $stm->execute([
//                    $id_venta,
//                    $d['id_tipo_tubo'],
//                    $d['id_medida'],
//                    $d['detalle_cantidad']
//                ]);
//
//                // Descontar stock con condición de seguridad
//                $stm = $this->pdo->prepare($sql_stk);
//                $stm->execute([
//                    $d['detalle_cantidad'],
//                    $fecha_actual,
//                    $d['id_tipo_tubo'],
//                    $d['id_medida'],
//                    $d['detalle_cantidad']  // AND stock_cantidad >= cantidad
//                ]);
//
//                // Si no afectó filas es porque el stock no alcanzaba — rollback
//                if ($stm->rowCount() === 0) {
//                    $this->pdo->rollBack();
//                    return 7; // stock insuficiente
//                }
//            }
//
//            $this->pdo->commit();
//            return 1;
//        } catch (Throwable $e) {
//            $this->pdo->rollBack();
//            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
//            return 2;
//        }
//    }

    // ── Anular una venta (restaura stock) ────────────────────────────────────
    public function anular_venta($id_venta) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();
            // Restaurar stock solo si venta está activa y no despachada
            $stm = $this->pdo->prepare('SELECT venta_estado, venta_despachada FROM ventas WHERE id_venta = ? LIMIT 1');
            $stm->execute([$id_venta]);
            $v = $stm->fetch();
            if (!$v || !$v->venta_estado) {
                $this->pdo->rollBack();
                return false;
            }
            if (!$v->venta_despachada) {
                $detalles = $this->listar_detalles_venta($id_venta);
                foreach ($detalles as $d) {
                    $this->pdo->prepare(
                        'UPDATE stock_tubo SET stock_cantidad = stock_cantidad + ?, stock_modificacion = ?
                         WHERE id_tipo_tubo = ? AND id_medida = ?'
                    )->execute([$d->detalle_cantidad, $fecha_actual, $d->id_tipo_tubo, $d->id_medida]);
                }
            }
            $this->pdo->prepare('UPDATE ventas SET venta_estado = 0, venta_modificacion = ? WHERE id_venta = ?')
                      ->execute([$fecha_actual, $id_venta]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return false;
        }
    }

    // ── Listar todas las ventas ────────────────────────────────────────────────
    public function listar_ventas() {
        try {
            $sql = 'SELECT v.*,
                           c.cliente_razon_social, c.cliente_nombre, c.cliente_apellidos
                    FROM ventas v
                    INNER JOIN clientes c ON v.id_cliente = c.id_cliente
                    ORDER BY v.id_venta DESC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar una venta por ID ────────────────────────────────────────────────
    public function listar_venta($id_venta) {
        try {
            $sql = 'SELECT v.*,
                           c.cliente_razon_social, c.cliente_nombre, c.cliente_apellidos,
                           c.cliente_numero_documento,
                           td.tipo_documento_abr
                    FROM ventas v
                    INNER JOIN clientes c ON v.id_cliente = c.id_cliente
                    LEFT JOIN tipo_documentos td ON c.id_tipo_documento = td.id_tipodocumento
                    WHERE v.id_venta = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_venta]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    // ── Listar detalles de una venta ───────────────────────────────────────────
    public function listar_detalles_venta($id_venta) {
        try {
            $sql = 'SELECT vd.*, tt.tipo_tubo_nombre, tt.tipo_tubo_descripcion,
                           mt.medida_valor
                    FROM venta_detalle vd
                    INNER JOIN tipos_tubo   tt ON vd.id_tipo_tubo = tt.id_tipo_tubo
                    INNER JOIN medidas_tubo mt ON vd.id_medida    = mt.id_medida
                    WHERE vd.id_venta = ?
                    ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_venta]);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }
}