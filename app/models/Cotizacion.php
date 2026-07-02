<?php
class Cotizacion {
    private $pdo;
    private $log;

    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }

    // ── Generar correlativo COT-YYYY-0001 ─────────────────────────────────────
    public function generar_correlativo() {
        try {
            $cnt = $this->pdo->query('SELECT COUNT(*) FROM cotizacion_correlativos')->fetchColumn();
            if ((int)$cnt === 0) {
                $this->pdo->exec('INSERT INTO cotizacion_correlativos (ultimo_numero) VALUES (0)');
            }
            $this->pdo->exec('UPDATE cotizacion_correlativos SET ultimo_numero = ultimo_numero + 1');
            $row = $this->pdo->query('SELECT ultimo_numero FROM cotizacion_correlativos LIMIT 1')->fetch();
            $year = date('Y');
            return 'COT-' . $year . '-' . str_pad($row->ultimo_numero, 4, '0', STR_PAD_LEFT);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 'COT-' . date('Y') . '-0000';
        }
    }

    // ── Guardar cotización con detalle ────────────────────────────────────────
    public function guardar_cotizacion(array $cabecera, array $detalles) {
        try {
            $this->pdo->beginTransaction();
            $now = date('Y-m-d H:i:s');

            // Calcular total
            $total = 0;
            foreach ($detalles as $d) $total += $d['detalle_total'];

            $sql = 'INSERT INTO cotizaciones
                        (cotizacion_correlativo, id_cliente, id_usuario, cotizacion_fecha,
                         cotizacion_validez, cotizacion_plazo_pago, cotizacion_vendedor,
                         cotizacion_tipo_entrega, cotizacion_direccion, cotizacion_observaciones,
                         cotizacion_estado, cotizacion_total, cotizacion_creacion, cotizacion_modificacion)
                    VALUES (?,?,?,?,?,?,?,?,?,?,\'PENDIENTE\',?,?,?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([
                $cabecera['cotizacion_correlativo'],
                $cabecera['id_cliente'],
                $cabecera['id_usuario'],
                $cabecera['cotizacion_fecha'],
                $cabecera['cotizacion_validez'],
                $cabecera['cotizacion_plazo_pago'],
                $cabecera['cotizacion_vendedor'],
                $cabecera['cotizacion_tipo_entrega'],
                $cabecera['cotizacion_direccion'],
                $cabecera['cotizacion_observaciones'],
                round($total, 2),
                $now,
                $now,
            ]);
            $id_cot = $this->pdo->lastInsertId();

            $sql_det = 'INSERT INTO cotizacion_detalle
                            (id_cotizacion, id_tipo_tubo, id_medida, detalle_cantidad, detalle_precio, detalle_total)
                        VALUES (?,?,?,?,?,?)';
            $stm_det = $this->pdo->prepare($sql_det);
            foreach ($detalles as $d) {
                $stm_det->execute([
                    $id_cot,
                    $d['id_tipo_tubo'],
                    $d['id_medida'],
                    $d['detalle_cantidad'],
                    $d['detalle_precio'],
                    $d['detalle_total'],
                ]);
            }

            $this->pdo->commit();
            return ['code' => 1, 'id_cotizacion' => $id_cot];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return ['code' => 2];
        }
    }

    // ── Listar cotizaciones con datos del cliente ─────────────────────────────
    public function listar_cotizaciones() {
        try {
            $sql = 'SELECT c.*,
                           COALESCE(cl.cliente_razon_social, CONCAT(cl.cliente_nombre," ",cl.cliente_apellidos)) AS cliente_nombre
                    FROM cotizaciones c
                    INNER JOIN clientes cl ON c.id_cliente = cl.id_cliente
                    ORDER BY c.id_cotizacion DESC';
            return $this->pdo->query($sql)->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // ── Obtener una cotización con su detalle ─────────────────────────────────
    public function obtener_cotizacion($id_cotizacion) {
        try {
            $stm = $this->pdo->prepare(
                'SELECT c.*,
                        COALESCE(cl.cliente_razon_social, CONCAT(cl.cliente_nombre," ",cl.cliente_apellidos)) AS cliente_nombre,
                        cl.cliente_direccion, cl.cliente_telefono_1, cl.cliente_numero_documento,
                        td.tipo_documento_abr
                 FROM cotizaciones c
                 INNER JOIN clientes cl ON c.id_cliente = cl.id_cliente
                 LEFT  JOIN tipo_documentos td ON cl.id_tipo_documento = td.id_tipodocumento
                 WHERE c.id_cotizacion = ? LIMIT 1'
            );
            $stm->execute([$id_cotizacion]);
            $cot = $stm->fetch();
            if (!$cot) return null;

            $stm2 = $this->pdo->prepare(
                'SELECT cd.*, tt.tipo_tubo_nombre, mt.medida_valor
                 FROM cotizacion_detalle cd
                 INNER JOIN tipos_tubo   tt ON cd.id_tipo_tubo = tt.id_tipo_tubo
                 INNER JOIN medidas_tubo mt ON cd.id_medida    = mt.id_medida
                 WHERE cd.id_cotizacion = ?
                 ORDER BY cd.id_detalle ASC'
            );
            $stm2->execute([$id_cotizacion]);
            $detalle = $stm2->fetchAll();

            return ['cotizacion' => $cot, 'detalle' => $detalle];
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return null;
        }
    }

    // ── Confirmar cotización → crea la venta automáticamente ─────────────────
    public function confirmar_cotizacion($id_cotizacion, array $venta_extra, $id_usuario) {
        try {
            $datos = $this->obtener_cotizacion($id_cotizacion);
            if (!$datos) return ['code' => 2, 'message' => 'Cotización no encontrada'];

            $cot = $datos['cotizacion'];
            if ($cot->cotizacion_estado !== 'PENDIENTE') {
                return ['code' => 3, 'message' => 'La cotización ya no está pendiente'];
            }

            $this->pdo->beginTransaction();
            $now = date('Y-m-d H:i:s');

            // Insertar venta con correlativo temporal (se actualiza tras conocer el id_venta)
            $sql_v = 'INSERT INTO ventas
                          (venta_correlativo, id_cliente, id_cotizacion, id_usuario,
                           venta_fecha, venta_fecha_despacho,
                           venta_estado, venta_despachada,
                           venta_tipo_venta, venta_total, venta_vendedor,
                           venta_direccion, venta_tipo_entrega,
                           venta_observaciones, venta_celular, venta_whatsapp,
                           venta_creacion, venta_modificacion)
                      VALUES (?,?,?,?,?,?,1,0,?,?,?,?,?,?,?,?,?,?)';
            $stm_v = $this->pdo->prepare($sql_v);
            $stm_v->execute([
                'TEMP',
                $cot->id_cliente,
                $id_cotizacion,
                $id_usuario,
                $venta_extra['venta_fecha']          ?? date('Y-m-d'),
                $venta_extra['venta_fecha_despacho'] ?? date('Y-m-d'),
                $venta_extra['venta_tipo_venta']     ?? 'Normal',
                $cot->cotizacion_total,
                $cot->cotizacion_vendedor,
                $cot->cotizacion_direccion,
                $cot->cotizacion_tipo_entrega,
                $cot->cotizacion_observaciones,
                $venta_extra['venta_celular']        ?? null,
                $venta_extra['venta_whatsapp']       ?? null,
                $now, $now,
            ]);
            $id_venta = $this->pdo->lastInsertId();

            // Correlativo igual al de ventas normales: R{yy}-{mm}-{id_venta}
            $correlativo_venta = 'R' . date('y') . '-' . date('m') . '-' . str_pad($id_venta, 2, '0', STR_PAD_LEFT);
            $this->pdo->prepare('UPDATE ventas SET venta_correlativo = ? WHERE id_venta = ?')
                      ->execute([$correlativo_venta, $id_venta]);

            // Insertar detalle de venta y descontar stock
            $stm_det = $this->pdo->prepare(
                'INSERT INTO venta_detalle (id_venta, id_tipo_tubo, id_medida, detalle_cantidad, detalle_precio)
                 VALUES (?,?,?,?,?)'
            );
            $stm_stock = $this->pdo->prepare(
                'UPDATE stock_tubo SET stock_cantidad = stock_cantidad - ?
                 WHERE id_tipo_tubo = ? AND id_medida = ?
                 AND stock_cantidad >= ?'
            );
            foreach ($datos['detalle'] as $d) {
                $stm_det->execute([
                    $id_venta,
                    $d->id_tipo_tubo,
                    $d->id_medida,
                    $d->detalle_cantidad,
                    $d->detalle_precio,
                ]);
                $stm_stock->execute([
                    $d->detalle_cantidad,
                    $d->id_tipo_tubo,
                    $d->id_medida,
                    $d->detalle_cantidad,
                ]);
            }

            // Actualizar cotización a CONFIRMADO
            $this->pdo->prepare(
                'UPDATE cotizaciones SET cotizacion_estado=\'CONFIRMADO\', id_venta=?, cotizacion_modificacion=? WHERE id_cotizacion=?'
            )->execute([$id_venta, $now, $id_cotizacion]);

            $this->pdo->commit();
            return ['code' => 1, 'id_venta' => $id_venta, 'correlativo_venta' => $correlativo_venta];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return ['code' => 2, 'message' => $e->getMessage()];
        }
    }

    // ── Anular cotización ─────────────────────────────────────────────────────
    public function anular_cotizacion($id_cotizacion) {
        try {
            $stm = $this->pdo->prepare(
                'UPDATE cotizaciones SET cotizacion_estado=\'ANULADO\', cotizacion_modificacion=? WHERE id_cotizacion=? AND cotizacion_estado=\'PENDIENTE\''
            );
            $stm->execute([date('Y-m-d H:i:s'), $id_cotizacion]);
            return $stm->rowCount() > 0 ? 1 : 3;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return 2;
        }
    }
}
