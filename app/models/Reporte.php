<?php
class Reporte{
    private $pdo;
    private $log;
    public function __construct(){
        $this->pdo = Database::getConnection();
        $this->log = new Log();
    }
    //Listamos todos los clientes creados en el sistema
    public function listar_clientes(){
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
    public function listar_clientes_activos(){
        try{
            $sql = 'select * from clientes c inner join contratos co on c.id_cliente=co.id_cliente where ? between co.contrato_fecha_i and co.contrato_fecha_f and c.cliente_estado = 1 and co.contrato_estado = 1';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([date('Y-m-d')]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function tareas_por_analista($id){
        try{
            $sql = 'select * from tareas t inner join archivos a on t.id_archivo = a.id_archivo inner join carpetas c on a.id_carpeta = c.id_carpeta inner join contratos co on co.id_contrato=c.id_contrato inner join clientes cl on co.id_cliente=cl.id_cliente inner join servicios_bases sb on sb.id_servicio_base=co.id_servicio where t.id_usuario=? and t.tarea_estado=0';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function tareas_por_analista_new($id){
        try{
            $sql = 'select * from archivos a 
            inner join carpetas c on a.id_carpeta = c.id_carpeta 
            inner join contratos co on co.id_contrato = c.id_contrato 
            inner join clientes cl on co.id_cliente = cl.id_cliente 
            inner join servicios_bases sb on sb.id_servicio_base = co.id_servicio 
            where c.carpeta_estado = 1 and co.contrato_estado = 1 and co.contrato_estado_contrato = 1 and a.archivo_estado = 1 and a.archivo_estado_tarea in (1,2,4) and (co.id_usuario = ? or co.id_usuario_gestor = ?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id,$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contratos_fecha_x_usuario_($id,$fecha){
        try{
            $sql = 'SELECT * FROM contratos co 
            WHERE co.contrato_estado = 1 
              AND co.contrato_estado_contrato = 1 
              AND (co.id_usuario = ? OR co.id_usuario_gestor = ?)
              AND DATE_FORMAT(co.contrato_fecha_i, "%Y-%m") <= ? 
              AND DATE_FORMAT(co.contrato_fecha_f, "%Y-%m") >= ?';

            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id, $id, $fecha,$fecha]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_contratos_x_usuario_($id){
        try{
            $sql = 'SELECT * FROM contratos co 
            inner join clientes as c on c.id_cliente = co.id_cliente
            inner join servicios_bases as sb on sb.id_servicio_base = co.id_servicio
            WHERE co.contrato_estado = 1 
            AND co.contrato_estado_contrato = 1 
            AND (co.id_usuario = ? OR co.id_usuario_gestor = ?)
            ';

            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id, $id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_tareas_programas_por_fecha($id,$fecha,$idContrato = null){
        try{
            if (!$idContrato){
                $sql = 'select * from archivos a 
                inner join carpetas c on a.id_carpeta = c.id_carpeta 
                inner join contratos co on co.id_contrato = c.id_contrato 
                inner join clientes cl on co.id_cliente = cl.id_cliente 
                inner join servicios_bases sb on sb.id_servicio_base = co.id_servicio 
                where c.carpeta_estado = 1 and co.contrato_estado = 1 
                  and co.contrato_estado_contrato = 1 
                  and a.archivo_estado = 1 
                AND (co.id_usuario = ? OR co.id_usuario_gestor = ?)
                  AND DATE_FORMAT(a.archivo_entrega, "%Y-%m") = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$id,$id,$fecha]);
                return $stm->fetchAll();
            }else{
                $sql = 'select * from archivos a 
                inner join carpetas c on a.id_carpeta = c.id_carpeta 
                inner join contratos co on co.id_contrato = c.id_contrato 
                inner join clientes cl on co.id_cliente = cl.id_cliente 
                inner join servicios_bases sb on sb.id_servicio_base = co.id_servicio 
                where c.carpeta_estado = 1 and co.contrato_estado = 1 
                  and co.contrato_estado_contrato = 1 
                  and a.archivo_estado = 1 
                AND (co.id_usuario = ? OR co.id_usuario_gestor = ?)
                  AND DATE_FORMAT(a.archivo_entrega, "%Y-%m") = ? and co.id_contrato = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$id,$id,$fecha,$idContrato]);
                return $stm->fetchAll();
            }

        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function listar_tareas_entregadas_por_fecha($id,$fecha,$estado,$idContrato = null){
        try{
            if(!$idContrato){
                $sql = 'SELECT * FROM archivos a
                INNER JOIN historial_actualizacion_archivo h 
                    ON h.id_archivo = a.id_archivo
                    AND h.historial_actualizacion_archivo_fecha = (
                        SELECT MAX(historial_actualizacion_archivo_fecha)
                        FROM historial_actualizacion_archivo
                        WHERE id_archivo = a.id_archivo
                    )
                INNER JOIN carpetas c ON a.id_carpeta = c.id_carpeta
                INNER JOIN contratos co ON co.id_contrato = c.id_contrato
                INNER JOIN clientes cl ON co.id_cliente = cl.id_cliente
                INNER JOIN servicios_bases sb ON sb.id_servicio_base = co.id_servicio
                WHERE c.carpeta_estado = 1 
                  AND co.contrato_estado = 1 
                  AND co.contrato_estado_contrato = 1 
                  AND a.archivo_estado = 1 
                  AND h.historial_actualizacion_archivo_status = ? 
                  AND (co.id_usuario = ? OR co.id_usuario_gestor = ?)
                  AND DATE_FORMAT(h.historial_actualizacion_archivo_fecha, "%Y-%m") = ?';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$estado,$id,$id,$fecha]);
                return $stm->fetchAll();
            }else{
                $sql = 'SELECT * FROM archivos a
                INNER JOIN historial_actualizacion_archivo h 
                    ON h.id_archivo = a.id_archivo
                    AND h.historial_actualizacion_archivo_fecha = (
                        SELECT MAX(historial_actualizacion_archivo_fecha)
                        FROM historial_actualizacion_archivo
                        WHERE id_archivo = a.id_archivo
                    )
                INNER JOIN carpetas c ON a.id_carpeta = c.id_carpeta
                INNER JOIN contratos co ON co.id_contrato = c.id_contrato
                INNER JOIN clientes cl ON co.id_cliente = cl.id_cliente
                INNER JOIN servicios_bases sb ON sb.id_servicio_base = co.id_servicio
                WHERE c.carpeta_estado = 1 
                  AND co.contrato_estado = 1 
                  AND co.contrato_estado_contrato = 1 
                  AND a.archivo_estado = 1 
                  AND h.historial_actualizacion_archivo_status = ? 
                  AND (co.id_usuario = ? OR co.id_usuario_gestor = ?)
                  AND DATE_FORMAT(h.historial_actualizacion_archivo_fecha, "%Y-%m") = ? AND co.id_contrato = ? ';
                $stm = $this->pdo->prepare($sql);
                $stm->execute([$estado,$id,$id,$fecha,$idContrato]);
                return $stm->fetchAll();
            }
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function contar_tareas_entregadas_por_fecha_variable($id, $fecha, $estado,$idContrato = null){
        try {
            if (!$idContrato){
                $sql = 'SELECT 
                    COUNT(*) AS total,
                    SUM(
                        CASE 
                            WHEN DATE(h.historial_actualizacion_archivo_fecha) <= DATE(a.archivo_entrega) THEN 1
                            ELSE 0
                        END
                    ) AS en_fecha,
                    SUM(
                        CASE 
                            WHEN DATE(h.historial_actualizacion_archivo_fecha) > DATE(a.archivo_entrega) THEN 1
                            ELSE 0
                        END
                    ) AS fuera_fecha
                FROM archivos a
                INNER JOIN historial_actualizacion_archivo h 
                    ON h.id_archivo = a.id_archivo
                    AND h.historial_actualizacion_archivo_fecha = (
                        SELECT MAX(historial_actualizacion_archivo_fecha)
                        FROM historial_actualizacion_archivo
                        WHERE id_archivo = a.id_archivo
                    )
                INNER JOIN carpetas c ON a.id_carpeta = c.id_carpeta
                INNER JOIN contratos co ON co.id_contrato = c.id_contrato
                INNER JOIN clientes cl ON co.id_cliente = cl.id_cliente
                INNER JOIN servicios_bases sb ON sb.id_servicio_base = co.id_servicio
                WHERE c.carpeta_estado = 1 
                  AND co.contrato_estado = 1 
                  AND co.contrato_estado_contrato = 1 
                  AND a.archivo_estado = 1 
                  AND h.historial_actualizacion_archivo_status = ? 
                  AND (co.id_usuario = ? OR co.id_usuario_gestor = ?)
                  AND DATE_FORMAT(h.historial_actualizacion_archivo_fecha, "%Y-%m") = ?';

                $stm = $this->pdo->prepare($sql);
                $stm->execute([$estado, $id, $id, $fecha]);
                return $stm->fetch(); // devuelve total, en_fecha, fuera_fecha
            }else{

                $sql = 'SELECT 
                    COUNT(*) AS total,
                    SUM(
                        CASE 
                            WHEN DATE(h.historial_actualizacion_archivo_fecha) <= DATE(a.archivo_entrega) THEN 1
                            ELSE 0
                        END
                    ) AS en_fecha,
                    SUM(
                        CASE 
                            WHEN DATE(h.historial_actualizacion_archivo_fecha) > DATE(a.archivo_entrega) THEN 1
                            ELSE 0
                        END
                    ) AS fuera_fecha
                FROM archivos a
                INNER JOIN historial_actualizacion_archivo h 
                    ON h.id_archivo = a.id_archivo
                    AND h.historial_actualizacion_archivo_fecha = (
                        SELECT MAX(historial_actualizacion_archivo_fecha)
                        FROM historial_actualizacion_archivo
                        WHERE id_archivo = a.id_archivo
                    )
                INNER JOIN carpetas c ON a.id_carpeta = c.id_carpeta
                INNER JOIN contratos co ON co.id_contrato = c.id_contrato
                INNER JOIN clientes cl ON co.id_cliente = cl.id_cliente
                INNER JOIN servicios_bases sb ON sb.id_servicio_base = co.id_servicio
                WHERE c.carpeta_estado = 1 
                  AND co.contrato_estado = 1 
                  AND co.contrato_estado_contrato = 1 
                  AND a.archivo_estado = 1 
                  AND h.historial_actualizacion_archivo_status = ? 
                  AND (co.id_usuario = ? OR co.id_usuario_gestor = ?)
                  AND DATE_FORMAT(h.historial_actualizacion_archivo_fecha, "%Y-%m") = ? AND co.id_contrato = ? ';

                $stm = $this->pdo->prepare($sql);
                $stm->execute([$estado, $id, $id, $fecha,$idContrato]);
                return $stm->fetch(); // devuelve total, en_fecha, fuera_fecha
            }

        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function contar_tareas_aprobadas_por_fecha_variable($id, $fecha, $estado,$idContrato = null){
        try {

            $con = 0;
            $sin = 0;
            $tareas = $this->listar_tareas_entregadas_por_fecha($id, $fecha, $estado,$idContrato);
            foreach ($tareas as $ta){
                $ob = $this->validarExisteObservacionesTarea($ta->id_archivo);
                if ($ob){
                    $con++;
                }else{
                    $sin++;
                }
            }
            return ['con'=>$con, 'sin'=>$sin];
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function validarExisteObservacionesTarea($id){
        try{
            $sql = 'select * from bitacora b 
            where id_archivo = ? 
           and bitacora_estado_tarea = 4 
           and bitacora_estado = 1 
           AND DATE_FORMAT(bitacora_fecha_registro, "%Y-%m") = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function tareas_por_analista_new_general($id){
        try{
            $sql = 'select * from archivos a 
            inner join carpetas c on a.id_carpeta = c.id_carpeta 
            inner join contratos co on co.id_contrato = c.id_contrato 
            inner join clientes cl on co.id_cliente = cl.id_cliente 
            inner join servicios_bases sb on sb.id_servicio_base = co.id_servicio 
            where c.carpeta_estado = 1 and co.contrato_estado = 1 and co.contrato_estado_contrato = 1 and a.archivo_estado = 1 and (co.id_usuario = ? or co.id_usuario_gestor = ?)';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id,$id]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function tareas_por_analista_new_general_contrato($id,$idContrato){
        try{
            $sql = 'select * from archivos a 
            inner join carpetas c on a.id_carpeta = c.id_carpeta 
            inner join contratos co on co.id_contrato = c.id_contrato 
            inner join clientes cl on co.id_cliente = cl.id_cliente 
            inner join servicios_bases sb on sb.id_servicio_base = co.id_servicio 
            where c.carpeta_estado = 1 and co.contrato_estado = 1 and co.contrato_estado_contrato = 1 and a.archivo_estado = 1 and (co.id_usuario = ? or co.id_usuario_gestor = ?) and co.id_contrato = ?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id,$id,$idContrato]);
            return $stm->fetchAll();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function tareas_pendientes($id){
        try{
            $sql = 'select count(*) as cant from tareas t where t.tarea_estado=0 and t.tarea_tipo=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function carpetas_por_analista($id){
        try{
            $sql = 'select * from carpetas c inner join contratos co on c.id_contrato=co.id_contrato where co.id_usuario=?';
            $stm = $this->pdo->prepare($sql);
            $stm->execute([$id]);
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
    public function cant_tareas_atrasadas(){
        try{
            $sql = 'SELECT COUNT(*) AS cant FROM tareas t INNER JOIN archivos a ON t.id_archivo = a.id_archivo  WHERE t.tarea_estado = 0 AND ((t.tarea_tipo = 0 AND CURDATE() > a.archivo_entrega) OR (t.tarea_tipo = 1 AND CURDATE() > a.archivo_vencimiento));';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetch();
        } catch (Throwable $e){
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  REPORTES PVC
    // ══════════════════════════════════════════════════════════════════════════

    public function listar_clientes_pvc() {
        try {
            $sql = 'SELECT id_cliente,
                           COALESCE(cliente_razon_social,
                               CONCAT(cliente_nombre," ",cliente_apellidos)) AS cliente_label
                    FROM clientes WHERE cliente_estado = 1 ORDER BY cliente_label ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function listar_tipos_tubo_pvc() {
        try {
            $stm = $this->pdo->query('SELECT id_tipo_tubo, tipo_tubo_nombre FROM tipos_tubo ORDER BY id_tipo_tubo ASC');
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // ══════════════════════════════════════════════════════════════════════════
    //  DASHBOARD PVC
    // ══════════════════════════════════════════════════════════════════════════

    public function dashboard_stock_tubos() {
        try {
            $sql = 'SELECT tt.id_tipo_tubo, tt.tipo_tubo_nombre,
                           mt.id_medida, mt.medida_valor,
                           COALESCE(st.stock_cantidad, 0) AS stock_cantidad
                    FROM tipos_tubo tt
                    CROSS JOIN medidas_tubo mt
                    LEFT JOIN stock_tubo st ON st.id_tipo_tubo = tt.id_tipo_tubo
                                           AND st.id_medida    = mt.id_medida
                    WHERE COALESCE(st.stock_cantidad, 0) > 0
                    ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function dashboard_stock_materia_prima() {
        try {
            $sql = 'SELECT id_materia_prima, materia_prima_nombre,
                           materia_prima_abreviatura, materia_prima_stock
                    FROM materias_primas
                    ORDER BY id_materia_prima ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    public function dashboard_produccion_hoy() {
        try {
            $sql = 'SELECT tt.tipo_tubo_nombre, mt.medida_valor,
                           SUM(d.detalle_cantidad)    AS total_und,
                           SUM(d.detalle_cantidad_kg) AS total_kg
                    FROM proceso_productivo pp
                    INNER JOIN proceso_productivo_detalle d  ON pp.id_proceso   = d.id_proceso
                    INNER JOIN tipos_tubo   tt ON d.id_tipo_tubo = tt.id_tipo_tubo
                    INNER JOIN medidas_tubo mt ON d.id_medida    = mt.id_medida
                    WHERE pp.proceso_fecha = CURDATE()
                    GROUP BY tt.id_tipo_tubo, mt.id_medida
                    ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            $detalle = $stm->fetchAll();

            $stm2 = $this->pdo->query(
                'SELECT COUNT(DISTINCT pp.id_proceso) AS procesos,
                        COALESCE(SUM(d.detalle_cantidad),    0) AS total_und,
                        COALESCE(SUM(d.detalle_cantidad_kg), 0) AS total_kg
                 FROM proceso_productivo pp
                 INNER JOIN proceso_productivo_detalle d ON pp.id_proceso = d.id_proceso
                 WHERE pp.proceso_fecha = CURDATE()'
            );
            $resumen = $stm2->fetch();
            return ['resumen' => $resumen, 'detalle' => $detalle];
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return ['resumen' => null, 'detalle' => []];
        }
    }

    public function dashboard_ventas_hoy() {
        try {
            $sql = 'SELECT v.id_venta, v.venta_correlativo, v.venta_total,
                           v.venta_despachada, v.venta_comprobante_tipo,
                           COALESCE(c.cliente_razon_social,
                               CONCAT(c.cliente_nombre," ",c.cliente_apellidos)) AS cliente_label
                    FROM ventas v
                    INNER JOIN clientes c ON v.id_cliente = c.id_cliente
                    WHERE v.venta_fecha = CURDATE() AND v.venta_estado = 1
                    ORDER BY v.id_venta DESC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute();
            $detalle = $stm->fetchAll();

            $total = array_reduce($detalle, function($carry, $v) {
                return $carry + (float)$v->venta_total;
            }, 0.0);

            return ['total' => $total, 'count' => count($detalle), 'detalle' => $detalle];
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return ['total' => 0, 'count' => 0, 'detalle' => []];
        }
    }

    // ── Resumen Semanal de Ventas (Lunes a Sábado) ──────────────────────────────
    // Columnas fijas de tipo/medida de tubo, en el orden exacto solicitado
    public static function columnas_resumen_semanal() {
        return [
            ['tipo' => 'SAP', 'medida' => '1"'],
            ['tipo' => 'SAP', 'medida' => '1/2"'],
            ['tipo' => 'SAP', 'medida' => '3/4"'],
            ['tipo' => 'SAP', 'medida' => '2"'],
            ['tipo' => 'SAL', 'medida' => '2"'],
            ['tipo' => 'SAL', 'medida' => '4"'],
            ['tipo' => 'SEL', 'medida' => '5/8"'],
            ['tipo' => 'SEL', 'medida' => '3/4"'],
            ['tipo' => 'SEL', 'medida' => '1"'],
        ];
    }

    public function datos_resumen_semanal_ventas($fecha_lunes, $fecha_sabado) {
        try {
            $columnas = self::columnas_resumen_semanal();
            $col_key  = fn($tipo, $medida) => trim($tipo) . '|' . rtrim(trim($medida ?? ''), '"') . '"';

            $vacio_cant = [];
            foreach ($columnas as $c) $vacio_cant[$col_key($c['tipo'], $c['medida'])] = 0;

            // Días Lunes a Sábado
            $dias_labels = ['LUN', 'MAR', 'MIE', 'JUE', 'VIE', 'SAB'];
            $dias = [];
            $dt   = new \DateTime($fecha_lunes);
            for ($i = 0; $i < 6; $i++) {
                $f = $dt->format('Y-m-d');
                $dias[$f] = [
                    'fecha'      => $f,
                    'label'      => $dias_labels[$i] . '-' . $dt->format('d'),
                    'importe'    => 0.0,
                    'cantidades' => $vacio_cant,
                ];
                $dt->modify('+1 day');
            }

            // Cabecera de ventas de la semana (Lunes a Sábado)
            $stm = $this->pdo->prepare(
                'SELECT v.id_venta, v.venta_fecha, v.venta_tipo_venta, v.venta_total,
                        v.id_cliente, c.cliente_tipo
                 FROM ventas v
                 INNER JOIN clientes c ON v.id_cliente = c.id_cliente
                 WHERE v.venta_estado = 1 AND v.venta_fecha BETWEEN ? AND ?'
            );
            $stm->execute([$fecha_lunes, $fecha_sabado]);
            $ventas = $stm->fetchAll();

            $subtotal_importe     = 0.0;
            $pago_credito_importe = 0.0;
            $ventas_contado       = 0;
            $ventas_credito       = 0;
            $resumen_tipo = [
                'CD'  => ['clientes' => [], 'volumen' => 0, 'soles' => 0.0],
                'FE'  => ['clientes' => [], 'volumen' => 0, 'soles' => 0.0],
                'RE'  => ['clientes' => [], 'volumen' => 0, 'soles' => 0.0],
                'OB'  => ['clientes' => [], 'volumen' => 0, 'soles' => 0.0],
                'SIN' => ['clientes' => [], 'volumen' => 0, 'soles' => 0.0],
            ];

            foreach ($ventas as $v) {
                $tipo_cli = isset($resumen_tipo[$v->cliente_tipo]) ? $v->cliente_tipo : 'SIN';
                $resumen_tipo[$tipo_cli]['clientes'][$v->id_cliente] = true;
                $resumen_tipo[$tipo_cli]['soles'] += (float) $v->venta_total;

                if ($v->venta_tipo_venta === 'credito') {
                    $pago_credito_importe += (float) $v->venta_total;
                    $ventas_credito++;
                } else {
                    if (isset($dias[$v->venta_fecha])) {
                        $dias[$v->venta_fecha]['importe'] += (float) $v->venta_total;
                    }
                    $subtotal_importe += (float) $v->venta_total;
                    $ventas_contado++;
                }
            }

            // Detalle de productos de la semana (Lunes a Sábado)
            $stm = $this->pdo->prepare(
                'SELECT v.venta_fecha, v.venta_tipo_venta, v.id_cliente, c.cliente_tipo,
                        vd.detalle_cantidad, tt.tipo_tubo_nombre, mt.medida_valor
                 FROM ventas v
                 INNER JOIN clientes c       ON v.id_cliente = c.id_cliente
                 INNER JOIN venta_detalle vd ON v.id_venta    = vd.id_venta
                 INNER JOIN tipos_tubo tt    ON vd.id_tipo_tubo = tt.id_tipo_tubo
                 INNER JOIN medidas_tubo mt  ON vd.id_medida    = mt.id_medida
                 WHERE v.venta_estado = 1 AND v.venta_fecha BETWEEN ? AND ?'
            );
            $stm->execute([$fecha_lunes, $fecha_sabado]);
            $detalles = $stm->fetchAll();

            $cantidades_subtotal     = $vacio_cant;
            $cantidades_pago_credito = $vacio_cant;

            foreach ($detalles as $d) {
                $k = $col_key($d->tipo_tubo_nombre, $d->medida_valor);
                if (!array_key_exists($k, $vacio_cant)) continue; // producto fuera de las 9 columnas fijas
                $cant = (float) $d->detalle_cantidad;

                $tipo_cli = isset($resumen_tipo[$d->cliente_tipo]) ? $d->cliente_tipo : 'SIN';
                $resumen_tipo[$tipo_cli]['volumen'] += $cant;

                if ($d->venta_tipo_venta === 'credito') {
                    $cantidades_pago_credito[$k] += $cant;
                } else {
                    if (isset($dias[$d->venta_fecha])) {
                        $dias[$d->venta_fecha]['cantidades'][$k] += $cant;
                    }
                    $cantidades_subtotal[$k] += $cant;
                }
            }

            $cantidades_totales = $vacio_cant;
            foreach ($vacio_cant as $k => $v0) {
                $cantidades_totales[$k] = $cantidades_subtotal[$k] + $cantidades_pago_credito[$k];
            }

            // Consolidar resumen por tipo de cliente (solo contar clientes distintos)
            $total_clientes = 0; $total_volumen = 0; $total_soles = 0.0;
            foreach ($resumen_tipo as $tipo => &$r) {
                $r['clientes'] = count($r['clientes']);
                $total_clientes += $r['clientes'];
                $total_volumen  += $r['volumen'];
                $total_soles    += $r['soles'];
            }
            unset($r);

            return [
                'dias'         => array_values($dias),
                'columnas'     => $columnas,
                'col_key'      => $col_key,
                'subtotal'     => ['importe' => $subtotal_importe,     'cantidades' => $cantidades_subtotal],
                'pago_credito' => ['importe' => $pago_credito_importe, 'cantidades' => $cantidades_pago_credito],
                'totales'      => ['importe' => $subtotal_importe + $pago_credito_importe, 'cantidades' => $cantidades_totales],
                'resumen_tipo' => $resumen_tipo,
                'total_tipo'   => ['clientes' => $total_clientes, 'volumen' => $total_volumen, 'soles' => $total_soles],
                'modalidad_pago' => [
                    'contado' => ['ventas' => $ventas_contado, 'volumen' => array_sum($cantidades_subtotal),     'soles' => $subtotal_importe],
                    'credito' => ['ventas' => $ventas_credito, 'volumen' => array_sum($cantidades_pago_credito), 'soles' => $pago_credito_importe],
                    'total'   => ['ventas' => $ventas_contado + $ventas_credito, 'volumen' => array_sum($cantidades_subtotal) + array_sum($cantidades_pago_credito), 'soles' => $subtotal_importe + $pago_credito_importe],
                ],
            ];
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            return null;
        }
    }

    // ── Time Life Cliente ─────────────────────────────────────────────────────
    // ── Saldo por entregar/recoger por tipo de tubo (kardex Time Life) ─────────
    public function datos_time_life_saldo($id_cliente, $fecha_inicio, $fecha_fin) {
        try {
            $stm = $this->pdo->prepare(
                'SELECT c.*, COALESCE(c.cliente_razon_social,
                    CONCAT(c.cliente_nombre," ",c.cliente_apellidos)) AS cliente_label
                 FROM clientes c WHERE c.id_cliente = ? LIMIT 1'
            );
            $stm->execute([$id_cliente]);
            $cliente = $stm->fetch();
            if (!$cliente) return ['cliente' => null, 'grupos' => []];

            $normalizar = function ($tipo, $medida) {
                $medida = rtrim(trim($medida ?? ''), '"');
                return trim(trim($tipo ?? '') . ' ' . $medida . '"');
            };

            // Ventas (ingresos) del período
            $stm = $this->pdo->prepare(
                'SELECT v.venta_correlativo, v.venta_fecha, v.venta_tipo_entrega,
                        vd.detalle_cantidad, vd.detalle_precio,
                        tt.tipo_tubo_nombre, mt.medida_valor
                 FROM ventas v
                 INNER JOIN venta_detalle vd ON v.id_venta = vd.id_venta
                 INNER JOIN tipos_tubo   tt  ON vd.id_tipo_tubo = tt.id_tipo_tubo
                 INNER JOIN medidas_tubo mt  ON vd.id_medida    = mt.id_medida
                 WHERE v.id_cliente = ? AND v.venta_estado = 1
                   AND v.venta_fecha BETWEEN ? AND ?
                 ORDER BY v.venta_fecha ASC, v.id_venta ASC'
            );
            $stm->execute([$id_cliente, $fecha_inicio, $fecha_fin]);
            $ventas = $stm->fetchAll();

            // Despachos (egresos) del período
            $stm = $this->pdo->prepare(
                'SELECT d.despacho_correlativo, d.despacho_fecha, dd.cantidades_json
                 FROM despacho_detalle dd
                 INNER JOIN despachos d ON dd.id_despacho = d.id_despacho
                 INNER JOIN ventas    v ON dd.id_venta    = v.id_venta
                 WHERE v.id_cliente = ?
                   AND d.despacho_fecha BETWEEN ? AND ?
                 ORDER BY d.despacho_fecha ASC, d.id_despacho ASC'
            );
            $stm->execute([$id_cliente, $fecha_inicio, $fecha_fin]);
            $despachos = $stm->fetchAll();

            $grupos = [];
            foreach ($ventas as $v) {
                $key = $normalizar($v->tipo_tubo_nombre, $v->medida_valor);
                if (!isset($grupos[$key])) $grupos[$key] = ['tipo_tubo' => $key, 'movimientos' => []];
                $cant   = (float) $v->detalle_cantidad;
                $precio = (float) $v->detalle_precio;
                $grupos[$key]['movimientos'][] = [
                    'fecha'         => $v->venta_fecha,
                    'recibo'        => $v->venta_correlativo,
                    'tipo'          => 'venta',
                    'cantidad'      => $cant,
                    'importe'       => $cant * $precio,
                    'precio_unidad' => $precio,
                    'modalidad'     => $v->venta_tipo_entrega,
                ];
            }
            foreach ($despachos as $d) {
                $items = $d->cantidades_json ? json_decode($d->cantidades_json, true) : [];
                foreach ((array) $items as $it) {
                    $cant = (float) ($it['cantidad'] ?? 0);
                    if ($cant <= 0) continue;
                    $key = $normalizar($it['tipo_tubo_nombre'] ?? '', $it['medida_valor'] ?? '');
                    if (trim($key, ' "') === '') continue;
                    if (!isset($grupos[$key])) $grupos[$key] = ['tipo_tubo' => $key, 'movimientos' => []];
                    $grupos[$key]['movimientos'][] = [
                        'fecha'         => $d->despacho_fecha,
                        'recibo'        => $d->despacho_correlativo,
                        'tipo'          => 'despacho',
                        'cantidad'      => -$cant,
                        'importe'       => null,
                        'precio_unidad' => null,
                        'modalidad'     => null,
                    ];
                }
            }

            foreach ($grupos as &$g) {
                usort($g['movimientos'], fn($a, $b) => strtotime($a['fecha']) <=> strtotime($b['fecha']));
                $saldo = 0;
                foreach ($g['movimientos'] as $m) $saldo += $m['cantidad'];
                $g['saldo_final'] = $saldo;
            }
            unset($g);
            ksort($grupos);

            return ['cliente' => $cliente, 'grupos' => $grupos];
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return ['cliente' => null, 'grupos' => []];
        }
    }

    public function datos_time_life_cliente($id_cliente, $fecha_inicio = null, $fecha_fin = null) {
        try {
            $con_fecha = !empty($fecha_inicio) && !empty($fecha_fin);

            // Datos del cliente
            $stm = $this->pdo->prepare(
                'SELECT c.*, COALESCE(c.cliente_razon_social,
                    CONCAT(c.cliente_nombre," ",c.cliente_apellidos)) AS cliente_label
                 FROM clientes c WHERE c.id_cliente = ? LIMIT 1'
            );
            $stm->execute([$id_cliente]);
            $cliente = $stm->fetch();

            // Ventas
            $sql_v    = 'SELECT v.id_venta, v.venta_correlativo, v.venta_fecha,
                        v.venta_fecha_despacho, v.venta_total, v.venta_estado,
                        v.venta_despachada, v.venta_comprobante_tipo, v.venta_tipo_venta,
                        v.venta_direccion, v.venta_observaciones
                 FROM ventas v
                 WHERE v.id_cliente = ?'
                 . ($con_fecha ? ' AND v.venta_fecha BETWEEN ? AND ?' : '') .
                 ' ORDER BY v.venta_fecha DESC, v.id_venta DESC';
            $params_v = $con_fecha ? [$id_cliente, $fecha_inicio, $fecha_fin] : [$id_cliente];
            $stm = $this->pdo->prepare($sql_v);
            $stm->execute($params_v);
            $ventas = $stm->fetchAll();

            // Detalles por venta
            foreach ($ventas as $v) {
                $stm2 = $this->pdo->prepare(
                    'SELECT vd.detalle_cantidad, vd.detalle_precio,
                            tt.tipo_tubo_nombre, mt.medida_valor
                     FROM venta_detalle vd
                     INNER JOIN tipos_tubo   tt ON vd.id_tipo_tubo = tt.id_tipo_tubo
                     INNER JOIN medidas_tubo mt ON vd.id_medida    = mt.id_medida
                     WHERE vd.id_venta = ?
                     ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC'
                );
                $stm2->execute([$v->id_venta]);
                $v->detalles = $stm2->fetchAll();
            }

            // Despachos
            $sql_d    = 'SELECT DISTINCT d.id_despacho, d.despacho_correlativo, d.despacho_fecha,
                        d.despacho_transportista, d.despacho_estado, dd.detalle_direccion,
                        v.venta_correlativo
                 FROM despacho_detalle dd
                 INNER JOIN despachos d ON dd.id_despacho = d.id_despacho
                 INNER JOIN ventas    v ON dd.id_venta    = v.id_venta
                 WHERE v.id_cliente = ?'
                 . ($con_fecha ? ' AND d.despacho_fecha BETWEEN ? AND ?' : '') .
                 ' ORDER BY d.despacho_fecha DESC, d.id_despacho DESC';
            $params_d = $con_fecha ? [$id_cliente, $fecha_inicio, $fecha_fin] : [$id_cliente];
            $stm = $this->pdo->prepare($sql_d);
            $stm->execute($params_d);
            $despachos = $stm->fetchAll();

            // Pagos
            $sql_p    = 'SELECT vp.id_venta_pago, vp.id_venta, vp.pago_tipo, vp.pago_monto,
                        vp.pago_creacion, v.venta_correlativo
                 FROM venta_pagos vp
                 INNER JOIN ventas v ON vp.id_venta = v.id_venta
                 WHERE v.id_cliente = ?'
                 . ($con_fecha ? ' AND DATE(vp.pago_creacion) BETWEEN ? AND ?' : '') .
                 ' ORDER BY vp.pago_creacion DESC';
            $params_p = $con_fecha ? [$id_cliente, $fecha_inicio, $fecha_fin] : [$id_cliente];
            $stm = $this->pdo->prepare($sql_p);
            $stm->execute($params_p);
            $pagos = $stm->fetchAll();

            return compact('cliente', 'ventas', 'despachos', 'pagos');
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // ── Resumen de todos los clientes para Time Life ──────────────────────────
    public function resumen_todos_clientes_tl($fecha_inicio = null, $fecha_fin = null) {
        try {
            $con_fecha = !empty($fecha_inicio) && !empty($fecha_fin);
            $join_fecha = $con_fecha ? ' AND v.venta_fecha BETWEEN ? AND ?' : '';
            $sql = 'SELECT c.id_cliente,
                           COALESCE(c.cliente_razon_social,
                               CONCAT(c.cliente_nombre," ",c.cliente_apellidos)) AS cliente_label,
                           COUNT(DISTINCT v.id_venta) AS total_ventas,
                           COALESCE(SUM(CASE WHEN v.venta_estado=1 THEN v.venta_total ELSE 0 END),0) AS monto_total,
                           SUM(CASE WHEN v.venta_estado=1 AND v.venta_despachada=0 THEN 1 ELSE 0 END) AS ventas_pendientes,
                           SUM(CASE WHEN v.venta_estado=1 AND v.venta_despachada=1 THEN 1 ELSE 0 END) AS ventas_despachadas,
                           SUM(CASE WHEN v.venta_estado=0 THEN 1 ELSE 0 END) AS ventas_anuladas,
                           MAX(v.venta_fecha) AS ultima_venta
                    FROM clientes c
                    LEFT JOIN ventas v ON c.id_cliente = v.id_cliente' . $join_fecha . '
                    WHERE c.cliente_estado = 1
                    GROUP BY c.id_cliente
                    ORDER BY cliente_label ASC';
            $stm = $this->pdo->prepare($sql);
            $stm->execute($con_fecha ? [$fecha_inicio, $fecha_fin] : []);
            return $stm->fetchAll();
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // ── Producción ────────────────────────────────────────────────────────────
    public function datos_produccion($fecha_inicio, $fecha_fin) {
        try {
            $stm = $this->pdo->prepare(
                'SELECT pp.id_proceso, pp.proceso_linea, pp.proceso_fecha,
                        pp.proceso_hora_encendido, pp.proceso_hora_inicio,
                        pp.proceso_hora_fin, pp.proceso_confirmado,
                        CONCAT(p.persona_nombre," ",p.persona_apellido_paterno) AS usuario_nombre
                 FROM proceso_productivo pp
                 INNER JOIN usuarios u  ON pp.id_usuario = u.id_usuario
                 INNER JOIN personas p  ON u.id_persona  = p.id_persona
                 WHERE pp.proceso_fecha BETWEEN ? AND ?
                 ORDER BY pp.proceso_fecha DESC, pp.id_proceso DESC'
            );
            $stm->execute([$fecha_inicio, $fecha_fin]);
            $procesos = $stm->fetchAll();

            foreach ($procesos as $proc) {
                $stm2 = $this->pdo->prepare(
                    'SELECT ppd.detalle_cantidad, ppd.detalle_cantidad_kg,
                            ppd.detalle_merma_kg,
                            tt.tipo_tubo_nombre, mt.medida_valor
                     FROM proceso_productivo_detalle ppd
                     INNER JOIN tipos_tubo   tt ON ppd.id_tipo_tubo = tt.id_tipo_tubo
                     INNER JOIN medidas_tubo mt ON ppd.id_medida    = mt.id_medida
                     WHERE ppd.id_proceso = ?
                     ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC'
                );
                $stm2->execute([$proc->id_proceso]);
                $proc->detalles = $stm2->fetchAll();
            }
            return $procesos;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // ── Ventas Reporte ────────────────────────────────────────────────────────
    public function datos_ventas_reporte($fecha_inicio, $fecha_fin, $id_cliente = null, $id_tipo_tubo = null) {
        try {
            $params = [$fecha_inicio, $fecha_fin];
            $where_extra = '';
            if ($id_cliente) {
                $where_extra .= ' AND v.id_cliente = ?';
                $params[] = $id_cliente;
            }
            if ($id_tipo_tubo) {
                $where_extra .= ' AND EXISTS (SELECT 1 FROM venta_detalle vdx WHERE vdx.id_venta=v.id_venta AND vdx.id_tipo_tubo=?)';
                $params[] = $id_tipo_tubo;
            }

            $stm = $this->pdo->prepare(
                "SELECT v.id_venta, v.venta_correlativo, v.venta_fecha, v.venta_total,
                        v.venta_estado, v.venta_despachada, v.venta_comprobante_tipo,
                        v.venta_tipo_venta, v.venta_direccion,
                        COALESCE(c.cliente_razon_social,
                            CONCAT(c.cliente_nombre,' ',c.cliente_apellidos)) AS cliente_label
                 FROM ventas v
                 INNER JOIN clientes c ON v.id_cliente = c.id_cliente
                 WHERE v.venta_fecha BETWEEN ? AND ?
                   AND v.venta_estado = 1
                   $where_extra
                 ORDER BY v.venta_fecha DESC, v.id_venta DESC"
            );
            $stm->execute($params);
            $ventas = $stm->fetchAll();

            foreach ($ventas as $v) {
                $det_params = [$v->id_venta];
                $det_where  = '';
                if ($id_tipo_tubo) {
                    $det_where = 'AND vd.id_tipo_tubo = ?';
                    $det_params[] = $id_tipo_tubo;
                }
                $stm2 = $this->pdo->prepare(
                    "SELECT vd.detalle_cantidad, vd.detalle_precio,
                            tt.tipo_tubo_nombre, mt.medida_valor
                     FROM venta_detalle vd
                     INNER JOIN tipos_tubo   tt ON vd.id_tipo_tubo = tt.id_tipo_tubo
                     INNER JOIN medidas_tubo mt ON vd.id_medida    = mt.id_medida
                     WHERE vd.id_venta = ? $det_where
                     ORDER BY tt.id_tipo_tubo ASC, mt.medida_orden ASC"
                );
                $stm2->execute($det_params);
                $v->detalles = $stm2->fetchAll();
            }
            return $ventas;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }

    // ── Consumo Materia Prima ─────────────────────────────────────────────────
    public function datos_materia_prima($fecha_inicio, $fecha_fin) {
        try {
            $stm = $this->pdo->prepare(
                'SELECT m.id_movimiento, m.movimiento_tipo, m.movimiento_fecha,
                        m.movimiento_hora,
                        COALESCE(pr.proveedor_razon_social,"—") AS proveedor_nombre,
                        CONCAT(p.persona_nombre," ",p.persona_apellido_paterno) AS usuario_nombre
                 FROM movimiento_materia_prima m
                 LEFT JOIN proveedores pr ON m.id_proveedor = pr.id_proveedor
                 INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
                 INNER JOIN personas p ON u.id_persona  = p.id_persona
                 WHERE m.movimiento_fecha BETWEEN ? AND ?
                   AND m.movimiento_estado = 1
                 ORDER BY m.movimiento_fecha DESC, m.id_movimiento DESC'
            );
            $stm->execute([$fecha_inicio, $fecha_fin]);
            $movimientos = $stm->fetchAll();

            foreach ($movimientos as $mov) {
                $stm2 = $this->pdo->prepare(
                    'SELECT mmd.detalle_cantidad, mp.materia_prima_nombre,
                            mp.materia_prima_abreviatura
                     FROM movimiento_materia_prima_detalle mmd
                     INNER JOIN materias_primas mp ON mmd.id_materia_prima = mp.id_materia_prima
                     WHERE mmd.id_movimiento = ?'
                );
                $stm2->execute([$mov->id_movimiento]);
                $mov->detalles = $stm2->fetchAll();
            }
            return $movimientos;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            return [];
        }
    }
}
