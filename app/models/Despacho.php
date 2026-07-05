<?php
/**
 * Modelo Despacho
 * Sistema PVC
 */
class Despacho {

    private $pdo;
    private $log;

    public function __construct() {
        $this->pdo = Database::getConnection();
        $this->log = new Log();
        // Añadir columna cantidades_json si no existe
        try {
            $this->pdo->exec("ALTER TABLE despacho_detalle ADD COLUMN cantidades_json TEXT DEFAULT NULL");
        } catch (\PDOException $e) { /* ya existe */ }
    }

    // ── Cantidades ya despachadas por venta, agrupadas por tipo+medida ─────────
    // Retorna [ id_venta => [ "idTipo-idMedida" => cantidad_despachada ] ]
    private function _ya_despachado_por_venta(array $ids_venta) {
        $ids_venta = array_values(array_unique(array_filter($ids_venta)));
        if (empty($ids_venta)) return [];
        try {
            $in  = implode(',', array_fill(0, count($ids_venta), '?'));
            $stm = $this->pdo->prepare("SELECT id_venta, cantidades_json FROM despacho_detalle WHERE id_venta IN ($in)");
            $stm->execute($ids_venta);
            $out = [];
            foreach ($stm->fetchAll() as $row) {
                if (!$row->cantidades_json) continue;
                foreach ((array) json_decode($row->cantidades_json, true) as $it) {
                    $k = ($it['id_tipo_tubo'] ?? 0) . '-' . ($it['id_medida'] ?? 0);
                    $out[$row->id_venta][$k] = ($out[$row->id_venta][$k] ?? 0) + (float) ($it['cantidad'] ?? 0);
                }
            }
            return $out;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Determina si una venta ya fue cubierta al 100% por sus despachos ───────
    private function _venta_totalmente_despachada($id_venta) {
        try {
            $stm = $this->pdo->prepare('SELECT id_tipo_tubo, id_medida, detalle_cantidad FROM venta_detalle WHERE id_venta = ?');
            $stm->execute([$id_venta]);
            $originales = $stm->fetchAll();
            if (empty($originales)) return true;

            $ya_despachado = $this->_ya_despachado_por_venta([$id_venta])[$id_venta] ?? [];
            foreach ($originales as $o) {
                $k = $o->id_tipo_tubo . '-' . $o->id_medida;
                $restante = (float) $o->detalle_cantidad - ($ya_despachado[$k] ?? 0);
                if ($restante > 0.0001) return false;
            }
            return true;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return false;
        }
    }

    // ── Listar clientes que tienen ventas pendientes ──────────────────────────
    public function listar_clientes_con_ventas_pendientes() {
        try {
            $sql = 'SELECT DISTINCT c.id_cliente,
                           COALESCE(c.cliente_razon_social,
                               CONCAT(c.cliente_nombre, " ", c.cliente_apellidos)) AS cliente_label
                    FROM ventas v
                    INNER JOIN clientes c ON v.id_cliente = c.id_cliente
                    WHERE v.venta_estado = 1 AND v.venta_despachada = 0
                    ORDER BY cliente_label ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar todos los clientes activos ─────────────────────────────────────
    public function listar_clientes_activos() {
        try {
            $sql = 'SELECT id_cliente,
                           COALESCE(cliente_razon_social,
                               CONCAT(cliente_nombre, " ", cliente_apellidos)) AS cliente_label,
                           cliente_direccion
                    FROM clientes
                    WHERE cliente_estado = 1
                    ORDER BY cliente_label ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Direcciones comerciales de un cliente ─────────────────────────────────
    public function listar_dirs_cliente($id_cliente) {
        try {
            $sql = 'SELECT id_direccion, direccion_texto FROM cliente_direcciones_comerciales
                    WHERE id_cliente = ? ORDER BY id_direccion ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_cliente]);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Ventas pendientes de un cliente con sus productos ─────────────────────
    public function listar_ventas_pendientes_cliente($id_cliente) {
        try {
            $sql = 'SELECT v.id_venta, v.venta_correlativo, v.venta_fecha,
                           v.venta_fecha_despacho, v.venta_direccion, v.venta_total
                    FROM ventas v
                    WHERE v.id_cliente = ? AND v.venta_estado = 1 AND v.venta_despachada = 0
                    ORDER BY v.venta_fecha_despacho ASC, v.id_venta ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_cliente]);
            $ventas = $stm->fetchAll();

            $ya_despachado = $this->_ya_despachado_por_venta(array_map(fn($v) => $v->id_venta, $ventas));

            foreach ($ventas as $v) {
                $sql_det = 'SELECT vd.id_tipo_tubo, vd.id_medida, vd.detalle_cantidad, vd.detalle_precio,
                                   tt.tipo_tubo_nombre, mt.medida_valor
                            FROM venta_detalle vd
                            INNER JOIN tipos_tubo   tt ON vd.id_tipo_tubo = tt.id_tipo_tubo
                            INNER JOIN medidas_tubo mt ON vd.id_medida    = mt.id_medida
                            WHERE vd.id_venta = ?
                            ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC';
                $stm_det = $this->pdo->prepare($sql_det);
                $stm_det->execute([$v->id_venta]);
                $detalles = [];
                foreach ($stm_det->fetchAll() as $d) {
                    $k = $d->id_tipo_tubo . '-' . $d->id_medida;
                    $restante = (float) $d->detalle_cantidad - ($ya_despachado[$v->id_venta][$k] ?? 0);
                    if ($restante > 0.0001) {
                        $d->detalle_cantidad = $restante;
                        $detalles[] = $d;
                    }
                }
                $v->detalles = $detalles;
            }
            return $ventas;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Transferir stock de un cliente a otro ────────────────────────────────
    public function transferir_stock($id_venta_origen, $id_cliente_destino, $items, $direccion_destino, $id_usuario) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            // 1. Cargar venta origen
            $stm = $this->pdo->prepare('SELECT * FROM ventas WHERE id_venta = ? LIMIT 1');
            $stm->execute([$id_venta_origen]);
            $venta_origen = $stm->fetch();
            if (!$venta_origen) { $this->pdo->rollBack(); return 3; }

            // 2. Generar correlativo de transferencia
            $this->pdo->exec("UPDATE venta_correlativos SET ultimo_numero = ultimo_numero + 1 WHERE tipo = 'transf'");
            $stm_num = $this->pdo->query("SELECT ultimo_numero FROM venta_correlativos WHERE tipo = 'transf' LIMIT 1");
            $num_row = $stm_num->fetch();
            $correlativo_transf = 'TR-' . str_pad($num_row->ultimo_numero, 4, '0', STR_PAD_LEFT);

            // 3. Crear nueva venta para cliente destino
            $sql_venta = 'INSERT INTO ventas
                (venta_correlativo, venta_comprobante_tipo, venta_tipo_venta,
                 id_cliente, id_usuario, venta_fecha, venta_fecha_despacho,
                 venta_total, venta_direccion, venta_estado, venta_despachada,
                 venta_creacion, venta_modificacion)
                VALUES (?,?,?,?,?,?,?,?,?,1,0,?,?)';
            $total_transf = array_sum(array_map(fn($i) => $i['cantidad'] * $i['precio'], $items));
            $stm_venta = $this->pdo->prepare($sql_venta);
            $stm_venta->execute([
                $correlativo_transf,
                'transf',
                'transf',
                $id_cliente_destino,
                $id_usuario,
                date('Y-m-d'),
                $venta_origen->venta_fecha_despacho,
                $total_transf,
                $direccion_destino,
                $fecha_actual,
                $fecha_actual
            ]);
            $id_venta_nueva = $this->pdo->lastInsertId();

            // 4. Insertar detalles en la nueva venta
            $sql_det_ins = 'INSERT INTO venta_detalle (id_venta, id_tipo_tubo, id_medida, detalle_cantidad, detalle_precio)
                            VALUES (?,?,?,?,?)';
            foreach ($items as $item) {
                if ($item['cantidad'] <= 0) continue;
                $stm = $this->pdo->prepare($sql_det_ins);
                $stm->execute([$id_venta_nueva, $item['id_tipo_tubo'], $item['id_medida'], $item['cantidad'], $item['precio']]);
            }

            // 5. Reducir cantidades en la venta origen
            foreach ($items as $item) {
                if ($item['cantidad'] <= 0) continue;
                $stm_upd = $this->pdo->prepare(
                    'UPDATE venta_detalle SET detalle_cantidad = detalle_cantidad - ?
                     WHERE id_venta = ? AND id_tipo_tubo = ? AND id_medida = ?'
                );
                $stm_upd->execute([$item['cantidad'], $id_venta_origen, $item['id_tipo_tubo'], $item['id_medida']]);
            }

            // 6. Eliminar detalles con cantidad = 0 en origen
            $this->pdo->prepare('DELETE FROM venta_detalle WHERE id_venta = ? AND detalle_cantidad <= 0')
                      ->execute([$id_venta_origen]);

            // 7. Recalcular total de venta origen; si queda sin detalles, cancelarla
            $stm_cnt = $this->pdo->prepare('SELECT COUNT(*) AS cnt, COALESCE(SUM(detalle_cantidad * detalle_precio),0) AS total FROM venta_detalle WHERE id_venta = ?');
            $stm_cnt->execute([$id_venta_origen]);
            $row_cnt = $stm_cnt->fetch();

            if ($row_cnt->cnt == 0) {
                $this->pdo->prepare('UPDATE ventas SET venta_estado = 0, venta_modificacion = ? WHERE id_venta = ?')
                          ->execute([$fecha_actual, $id_venta_origen]);
            } else {
                $this->pdo->prepare('UPDATE ventas SET venta_total = ?, venta_modificacion = ? WHERE id_venta = ?')
                          ->execute([$row_cnt->total, $fecha_actual, $id_venta_origen]);
            }

            $this->pdo->commit();
            return ['code' => 1, 'correlativo' => $correlativo_transf];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return ['code' => 2];
        }
    }

    // ── Ventas pendientes de despacho (con productos) ──────────────────────────
    public function listar_ventas_pendientes() {
        try {
            $sql = 'SELECT v.*,
                           c.cliente_razon_social, c.cliente_nombre,
                           c.cliente_apellidos,    c.cliente_direccion
                    FROM ventas v
                    INNER JOIN clientes c ON v.id_cliente = c.id_cliente
                    WHERE v.venta_estado     = 1
                      AND v.venta_despachada = 0
                    ORDER BY v.venta_fecha_despacho ASC, v.id_venta ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            $ventas = $stm->fetchAll();

            $ya_despachado = $this->_ya_despachado_por_venta(array_map(fn($v) => $v->id_venta, $ventas));

            foreach ($ventas as $v) {
                $sql_p = 'SELECT vd.id_tipo_tubo, vd.id_medida, vd.detalle_cantidad,
                                 tt.tipo_tubo_nombre, mt.medida_valor
                          FROM venta_detalle vd
                          INNER JOIN tipos_tubo   tt ON vd.id_tipo_tubo = tt.id_tipo_tubo
                          INNER JOIN medidas_tubo mt ON vd.id_medida    = mt.id_medida
                          WHERE vd.id_venta = ?
                          ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC';
                $stm_p = $this->pdo->prepare($sql_p);
                $stm_p->execute([$v->id_venta]);
                $productos = [];
                foreach ($stm_p->fetchAll() as $p) {
                    $k = $p->id_tipo_tubo . '-' . $p->id_medida;
                    $restante = (float) $p->detalle_cantidad - ($ya_despachado[$v->id_venta][$k] ?? 0);
                    if ($restante > 0.0001) {
                        $p->detalle_cantidad = $restante;
                        $productos[] = $p;
                    }
                }
                $v->productos = $productos;
            }
            return $ventas;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Datos completos para PDF de un despacho ────────────────────────────────
    public function datos_pdf_despacho($id_despacho) {
        try {
            $desp = $this->listar_despacho($id_despacho);
            if (!$desp) return null;

            $sql = 'SELECT dd.id_venta, dd.detalle_direccion, dd.cantidades_json,
                           v.venta_correlativo, v.venta_direccion, v.venta_distrito, v.venta_tipo_entrega,
                           v.venta_fecha_despacho, v.id_cliente,
                           c.cliente_razon_social, c.cliente_nombre, c.cliente_apellidos,
                           c.cliente_numero_documento, c.cliente_telefono_1, c.cliente_telefono_2,
                           td.tipo_documento_abr
                    FROM despacho_detalle dd
                    INNER JOIN ventas   v  ON dd.id_venta  = v.id_venta
                    INNER JOIN clientes c  ON v.id_cliente = c.id_cliente
                    LEFT  JOIN tipo_documentos td ON c.id_tipo_documento = td.id_tipodocumento
                    WHERE dd.id_despacho = ?
                    ORDER BY v.id_cliente ASC, v.id_venta ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_despacho]);
            $filas = $stm->fetchAll();

            // Agrupar por cliente
            $clientes = [];
            foreach ($filas as $f) {
                $idc = $f->id_cliente;
                if (!isset($clientes[$idc])) {
                    $doc_abr = $f->tipo_documento_abr ?? '';
                    $telefonos = array_filter([$f->cliente_telefono_1 ?? '', $f->cliente_telefono_2 ?? '']);
                    $clientes[$idc] = [
                        'nombre'   => $f->cliente_razon_social ?: trim($f->cliente_nombre . ' ' . $f->cliente_apellidos),
                        'ruc_dni'  => ($doc_abr ? $doc_abr . ': ' : '') . ($f->cliente_numero_documento ?? ''),
                        'telefono' => implode(' / ', $telefonos),
                        'ventas'   => []
                    ];
                }
                $cantidades = $f->cantidades_json ? json_decode($f->cantidades_json, true) : [];

                // Cargar total vendido por producto para este cliente
                $sql_tot = 'SELECT vd.id_tipo_tubo, vd.id_medida,
                                   tt.tipo_tubo_nombre, mt.medida_valor,
                                   SUM(vd.detalle_cantidad) AS total_vendido
                            FROM ventas v2
                            INNER JOIN venta_detalle vd ON v2.id_venta = vd.id_venta
                            INNER JOIN tipos_tubo   tt  ON vd.id_tipo_tubo = tt.id_tipo_tubo
                            INNER JOIN medidas_tubo mt  ON vd.id_medida    = mt.id_medida
                            WHERE v2.id_cliente = ? AND v2.venta_estado = 1
                            GROUP BY vd.id_tipo_tubo, vd.id_medida';
                $stm_t = $this->pdo->prepare($sql_tot);
                $stm_t->execute([$idc]);
                $totales = $stm_t->fetchAll();

                // Calcular ya despachado (despachos anteriores)
                $sql_desp = 'SELECT dd2.cantidades_json
                             FROM despacho_detalle dd2
                             INNER JOIN ventas v3 ON dd2.id_venta = v3.id_venta
                             WHERE v3.id_cliente = ? AND dd2.id_despacho != ?';
                $stm_d = $this->pdo->prepare($sql_desp);
                $stm_d->execute([$idc, $id_despacho]);
                $desp_ant = $stm_d->fetchAll();
                $ya_desp  = [];
                foreach ($desp_ant as $da) {
                    if (!$da->cantidades_json) continue;
                    foreach (json_decode($da->cantidades_json, true) as $it) {
                        $k = $it['id_tipo_tubo'] . '_' . $it['id_medida'];
                        $ya_desp[$k] = ($ya_desp[$k] ?? 0) + $it['cantidad'];
                    }
                }

                $clientes[$idc]['ventas'][] = [
                    'correlativo'    => $f->venta_correlativo,
                    'direccion'      => $f->detalle_direccion ?: $f->venta_direccion,
                    'distrito'       => $f->venta_distrito,
                    'tipo_entrega'   => $f->venta_tipo_entrega,
                    'fecha_despacho' => $f->venta_fecha_despacho,
                    'cantidades'     => $cantidades,
                    'totales'        => $totales,
                    'ya_desp'        => $ya_desp,
                ];
            }

            return ['despacho' => $desp, 'clientes' => $clientes];
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    // ── Verificar que ninguna venta del array ya fue despachada ────────────────
    public function verificar_ventas_ya_despachadas(array $ventas_ids) {
        try {
            $placeholders = implode(',', array_fill(0, count($ventas_ids), '?'));
            $sql = "SELECT COUNT(*) AS total FROM ventas
                    WHERE id_venta IN ($placeholders)
                      AND venta_despachada = 1";
            $stm = $this->pdo->prepare($sql);
            $stm->execute($ventas_ids);
            $row = $stm->fetch();
            return $row->total > 0;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return true; // en caso de error, bloqueamos por seguridad
        }
    }

    // ── Generar correlativo OD-0001 ────────────────────────────────────────────
    public function generar_correlativo() {
        try {
            $cnt = $this->pdo->query('SELECT COUNT(*) AS c FROM despacho_correlativo')->fetch();
            if ((int)$cnt->c === 0) {
                $this->pdo->exec('INSERT INTO despacho_correlativo (ultimo_numero) VALUES (0)');
            }
            $this->pdo->exec('UPDATE despacho_correlativo SET ultimo_numero = ultimo_numero + 1');
            $stm = $this->pdo->query('SELECT ultimo_numero FROM despacho_correlativo LIMIT 1');
            $row = $stm->fetch();
            return 'OD-' . str_pad($row->ultimo_numero, 4, '0', STR_PAD_LEFT);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return 'OD-0000';
        }
    }

    // ── Guardar despacho completo en transacción ───────────────────────────────
    // $ventas_cantidades: [id_venta => [['id_tipo_tubo'=>X,'id_medida'=>Y,'cantidad'=>Z], ...]]
    public function guardar_despacho_completo($cabecera, array $ventas_ids, array $ventas_dirs = [], array $ventas_cantidades = []) {
        $fecha_actual = date('Y-m-d H:i:s');
        try {
            $this->pdo->beginTransaction();

            // 1. Insertar cabecera
            $sql = 'INSERT INTO despachos
                        (despacho_correlativo, despacho_fecha, despacho_observaciones,
                         despacho_transportista, despacho_vehiculo, despacho_placa,
                         despacho_ayudante, despacho_despachador,
                         despacho_estado, id_usuario,
                         despacho_creacion, despacho_modificacion)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([
                $cabecera['despacho_correlativo'],
                $cabecera['despacho_fecha'],
                $cabecera['despacho_observaciones'],
                $cabecera['despacho_transportista'],
                $cabecera['despacho_vehiculo']      ?? null,
                $cabecera['despacho_placa']         ?? null,
                $cabecera['despacho_ayudante']      ?? null,
                $cabecera['despacho_despachador']   ?? null,
                $cabecera['despacho_estado'],
                $cabecera['id_usuario'],
                $fecha_actual,
                $fecha_actual
            ]);
            $id_despacho = $this->pdo->lastInsertId();

            // 2. Insertar detalle por venta
            $sql_det = 'INSERT INTO despacho_detalle (id_despacho, id_venta, detalle_direccion, cantidades_json) VALUES (?,?,?,?)';
            $sql_upd_venta = 'UPDATE ventas SET venta_despachada = 1, venta_modificacion = ? WHERE id_venta = ?';

            foreach ($ventas_ids as $id_venta) {
                $dir  = !empty($ventas_dirs[$id_venta]) ? $ventas_dirs[$id_venta] : null;
                $cats = !empty($ventas_cantidades[$id_venta]) ? json_encode($ventas_cantidades[$id_venta]) : null;

                $stm = $this->pdo->prepare($sql_det);
                $stm->execute([$id_despacho, $id_venta, $dir, $cats]);

                // NOTA: venta_detalle ya NO se modifica ni se borra aquí — se mantiene
                // como el registro original de lo vendido (para reimpresión de comprobantes).
                // Lo despachado se controla exclusivamente vía despacho_detalle.cantidades_json.
                if (!empty($ventas_cantidades[$id_venta])) {
                    // Verificar si con este despacho ya se cubrió el 100% de lo vendido
                    if ($this->_venta_totalmente_despachada($id_venta)) {
                        $stm = $this->pdo->prepare($sql_upd_venta);
                        $stm->execute([$fecha_actual, $id_venta]);
                    }
                } else {
                    // Sin control de cantidades → despacho total
                    $stm = $this->pdo->prepare($sql_upd_venta);
                    $stm->execute([$fecha_actual, $id_venta]);
                }
            }

            $this->pdo->commit();
            return ['code' => 1, 'id_despacho' => $id_despacho];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return ['code' => 2];
        }
    }

    // ── Stock actual de tubos ──────────────────────────────────────────────────
    public function listar_stock_tubos() {
        try {
            $sql = 'SELECT st.id_tipo_tubo, st.id_medida, st.stock_cantidad,
                           tt.tipo_tubo_nombre, tt.tipo_tubo_descripcion,
                           mt.medida_valor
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

    // ── Listar todos los despachos ─────────────────────────────────────────────
    public function listar_despachos() {
        try {
            $sql = 'SELECT d.*,
                           COUNT(dd.id_venta) AS total_ventas
                    FROM despachos d
                    LEFT JOIN despacho_detalle dd ON d.id_despacho = dd.id_despacho
                    GROUP BY d.id_despacho
                    ORDER BY d.id_despacho DESC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }

    // ── Listar un despacho por ID ──────────────────────────────────────────────
    public function listar_despacho($id_despacho) {
        try {
            $sql = 'SELECT * FROM despachos WHERE id_despacho = ? LIMIT 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_despacho]);
            return $stm->fetch();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    // ── Detalle completo de un despacho (ventas + productos de cada venta) ─────
    public function listar_detalle_completo($id_despacho) {
        try {
            // Traemos las ventas del despacho
            $sql = 'SELECT v.id_venta, v.venta_correlativo,
                           v.venta_fecha_despacho,
                           c.cliente_razon_social, c.cliente_nombre,
                           c.cliente_apellidos,    c.cliente_direccion,
                           dd.detalle_direccion, dd.cantidades_json
                    FROM despacho_detalle dd
                    INNER JOIN ventas   v ON dd.id_venta    = v.id_venta
                    INNER JOIN clientes c ON v.id_cliente   = c.id_cliente
                    WHERE dd.id_despacho = ?
                    ORDER BY v.id_venta ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id_despacho]);
            $ventas = $stm->fetchAll();

            // Para cada venta mostramos lo que realmente se despachó EN ESTE despacho
            // (no el total original de venta_detalle, que ya no se modifica al despachar)
            foreach ($ventas as $v) {
                $productos = [];
                if ($v->cantidades_json) {
                    foreach ((array) json_decode($v->cantidades_json, true) as $it) {
                        $cant = (float) ($it['cantidad'] ?? 0);
                        if ($cant <= 0) continue;
                        $productos[] = (object) [
                            'detalle_cantidad' => $cant,
                            'tipo_tubo_nombre'  => $it['tipo_tubo_nombre'] ?? '',
                            'medida_valor'      => $it['medida_valor']     ?? '',
                        ];
                    }
                } else {
                    // Despachos antiguos sin cantidades_json: mostrar lo vendido originalmente
                    $sql_prod = 'SELECT vd.detalle_cantidad,
                                        tt.tipo_tubo_nombre, mt.medida_valor
                                 FROM venta_detalle vd
                                 INNER JOIN tipos_tubo   tt ON vd.id_tipo_tubo = tt.id_tipo_tubo
                                 INNER JOIN medidas_tubo mt ON vd.id_medida    = mt.id_medida
                                 WHERE vd.id_venta = ?
                                 ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC';
                    $stm_prod = $this->pdo->prepare($sql_prod);
                    $stm_prod->execute([$v->id_venta]);
                    $productos = $stm_prod->fetchAll();
                }
                $v->productos = $productos;
            }

            return $ventas;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return [];
        }
    }
}