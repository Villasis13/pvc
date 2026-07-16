<?php
/**
 * VentasController
 * Sistema PVC
 */
require 'app/models/Venta.php';
require 'app/models/Cliente.php';
require 'app/models/Cotizacion.php';
require 'app/models/Vendedor.php';

class VentasController {

    private $venta;
    private $cliente;
    private $cotizacion;
    private $vendedor;
    private $encriptar;
    private $log;
    private $sesion;
    private $validar;

    public function __construct() {
        $this->venta      = new Venta();
        $this->cliente    = new Cliente();
        $this->cotizacion = new Cotizacion();
        $this->vendedor   = new Vendedor();
        $this->encriptar  = new Encriptar();
        $this->log        = new Log();
        $this->sesion     = new Sesion();
        $this->validar    = new Validar();
    }

    public function inicio() {
        try {
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus(
                $this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_)
            );
            $ventas           = $this->venta->listar_ventas();
            $clientes         = $this->cliente->listar_clientes_principal();
            $stock_disponible = $this->venta->listar_stock_disponible();
            $tipos_tubo       = $this->venta->listar_tipos_tubo();
            $bancos           = $this->venta->listar_bancos();
            $vendedores       = $this->vendedor->listar_vendedores_activos();

            // Próximos correlativos a mostrar en el modal
            $correlativo_boleta  = $this->venta->obtener_proximo_correlativo('boleta');
            $correlativo_factura = $this->venta->obtener_proximo_correlativo('factura');

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'ventas/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            echo "<script>alert('Error Al Mostrar Contenido.');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }
    public function guardar_nueva_venta() {
        $result      = 2;
        $message     = 'OK';
        $correlativo = '';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_cliente',            'POST', true,  $ok_data, 11, 'numero', 0);
            $ok_data = $this->validar->validar_parametro('venta_fecha',           'POST', true,  $ok_data, 10, 'fecha',  'fecha');
            $ok_data = $this->validar->validar_parametro('venta_fecha_despacho',  'POST', true,  $ok_data, 10, 'fecha',  'fecha');
            $ok_data = $this->validar->validar_parametro('venta_tipo_venta',      'POST', true,  $ok_data, 10, 'texto',  0);
            $ok_data = $this->validar->validar_parametro('venta_comprobante_tipo','POST', true,  $ok_data, 10, 'texto',  0);

            if ($ok_data) {
                // Armar detalles de productos
                $detalles   = [];
                $tipos      = $_POST['det_tipo']     ?? [];
                $medidas    = $_POST['det_medida']   ?? [];
                $cantidades = $_POST['det_cantidad'] ?? [];
                $precios    = $_POST['det_precio']   ?? [];

                foreach ($tipos as $i => $id_tipo) {
                    $cantidad     = intval($cantidades[$i]  ?? 0);
                    $medida_valor = trim($medidas[$i]       ?? '');
                    $precio       = floatval($precios[$i]   ?? 0);
                    if ($cantidad > 0 && $id_tipo > 0 && $medida_valor !== '' && $precio > 0) {
                        $detalles[] = [
                            'id_tipo_tubo'     => intval($id_tipo),
                            'medida_valor'     => $medida_valor,
                            'detalle_cantidad' => $cantidad,
                            'detalle_precio'   => $precio,
                        ];
                    }
                }

                if (empty($detalles)) {
                    $result = 8; $message = "Debe seleccionar al menos un producto";
                } else {
                    // Validar stock
                    foreach ($detalles as $d) {
                        $stock_actual = $this->venta->obtener_stock_por_valor(
                            $d['id_tipo_tubo'], $d['medida_valor']
                        );
                        if ($d['detalle_cantidad'] > $stock_actual) {
                            $result = 7; $message = "Stock insuficiente";
                            echo json_encode(["result" => ["code" => $result, "message" => $message]]);
                            return;
                        }
                    }

                    // Armar pagos (solo si es contado)
                    $tipo_venta  = $_POST['venta_tipo_venta'];
                    $pagos       = [];
                    if ($tipo_venta === 'contado') {
                        $pago_tipos         = $_POST['pago_tipo']         ?? [];
                        $pago_montos        = $_POST['pago_monto']        ?? [];
                        $pago_bancos        = $_POST['pago_banco']        ?? [];
                        $pago_banco_nombres = $_POST['pago_banco_nombre'] ?? [];
                        foreach ($pago_tipos as $i => $ptipo) {
                            $pmonto          = floatval($pago_montos[$i] ?? 0);
                            $id_banco_val    = intval($pago_bancos[$i] ?? 0);
                            $banco_nombre    = trim($pago_banco_nombres[$i] ?? '');
                            if ($ptipo && $pmonto > 0) {
                                $pagos[] = [
                                    'pago_tipo'         => $ptipo,
                                    'pago_monto'        => $pmonto,
                                    'id_banco'          => $id_banco_val > 0 ? $id_banco_val : null,
                                    'pago_banco_nombre' => $banco_nombre ?: null,
                                ];
                            }
                        }
                    }

                    $id_usuario       = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
                    $tipo_comprobante = $_POST['venta_comprobante_tipo'];
                    $serie            = ($tipo_comprobante === 'factura') ? 'F001' : 'B001';
                    $total            = array_sum(array_column($detalles, 'detalle_precio') + []);
                    // Calcular total correctamente: cantidad * precio
                    $total = 0;
                    foreach ($detalles as $d) {
                        $total += $d['detalle_cantidad'] * $d['detalle_precio'];
                    }

                    $cabecera = [
                        'venta_correlativo'     => 'TEMP',
                        'venta_serie'           => $serie,
                        'venta_comprobante_tipo'=> $tipo_comprobante,
                        'id_cliente'            => $_POST['id_cliente'],
                        'id_usuario'            => $id_usuario,
                        'venta_fecha'           => $_POST['venta_fecha'],
                        'venta_fecha_despacho'  => $_POST['venta_fecha_despacho'],
                        'venta_tipo_venta'      => $tipo_venta,
                        'venta_total'           => $total,
                        'venta_vendedor'        => $_POST['venta_vendedor']     ?? null,
                        'venta_direccion'       => $_POST['venta_direccion']    ?? null,
                        'venta_distrito'        => $_POST['venta_distrito']     ?? null,
                        'venta_tipo_entrega'    => $_POST['venta_tipo_entrega'] ?? null,
                        'venta_observaciones'   => $_POST['venta_observaciones'] ?? null,
                        'venta_celular'         => $_POST['venta_celular']      ?? null,
                        'venta_whatsapp'        => $_POST['venta_whatsapp']     ?? null,
                    ];

                    $res         = $this->venta->guardar_venta_completa($cabecera, $detalles, $pagos);
                    $result      = $res['code'];
                    $correlativo = $res['correlativo'];
                }
            } else {
                $result = 6; $message = "Integridad de datos fallida";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(["result" => ["code" => $result, "message" => $message, "correlativo" => $correlativo]]);
    }
    public function eliminar_venta() {
        $result  = 2;
        $message = 'Error';
        try {
            $ok_data = $this->validar->validar_parametro('id_venta', 'POST', true, true, 11, 'numero', 0);
            $clave   = trim($_POST['clave_eliminar'] ?? '');
            if (!$ok_data) {
                $result  = 6; $message = 'Datos inválidos';
            } elseif ($clave !== '123456780') {
                $result  = 3; $message = 'Clave incorrecta';
            } else {
                $ok = $this->venta->anular_venta((int)$_POST['id_venta']);
                if ($ok) { $result = 1; $message = 'Venta anulada'; }
                else     { $result = 2; $message = 'Error al anular la venta'; }
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(['result' => ['code' => $result, 'message' => $message]]);
    }

    public function generar_pdf_venta() {
        try {
            $id_venta = (int)($_GET['id_venta'] ?? 0);
            $tipo     = trim($_GET['tipo'] ?? 'comprobante');
            if (!$id_venta) { http_response_code(400); exit; }

            $venta    = $this->venta->listar_venta($id_venta);
            $detalles = $this->venta->listar_detalles_venta($id_venta);
            $pagos    = $this->venta->listar_pagos_venta($id_venta);
            if (!$venta) { http_response_code(404); exit; }
            // ──────────────────────────────────────────────────────────────
            // NUEVA IMPLEMENTACIÓN A4

            // ── Datos empresa ─────────────────────────────────────────────
            $emp_nombre = 'CORPORACIÓN PVC S.A.C.';
            $emp_ruc    = 'RUC: 20600000001';
            $emp_dir    = 'Av. La Marina 100, Iquitos - Loreto';
            $emp_tel    = 'TEL: (065) 000-000';

            // ── Datos cliente ─────────────────────────────────────────────
            $cliente_nombre = $venta->cliente_razon_social
                ?: trim($venta->cliente_nombre . ' ' . $venta->cliente_apellidos);
            $doc_abr     = strtoupper($venta->tipo_documento_abr ?? '');
            $cliente_doc = ($venta->cliente_numero_documento ?? '')
                ? ($doc_abr ? $doc_abr . ': ' : '') . $venta->cliente_numero_documento
                : '';

            // ── Comprobante ───────────────────────────────────────────────
            $es_factura = $venta->venta_comprobante_tipo === 'factura';
            if ($tipo === 'recibo') {
                $tipo_comp_label = 'RECIBO DE PAGO';
            } elseif ($es_factura) {
                $tipo_comp_label = utf8_decode('FACTURA DE VENTA ELECTRÓNICA');
            } else {
                $tipo_comp_label = utf8_decode('BOLETA DE VENTA ELECTRÓNICA');
            }
            $serie_corr = ($venta->venta_serie && $venta->venta_correlativo_num)
                ? $venta->venta_serie . '-' . (int)$venta->venta_correlativo_num
                : $venta->venta_correlativo;

            // ── Fecha / hora ─────────────────────────────────────────────
            try {
                $dt        = new DateTime($venta->venta_creacion ?: $venta->venta_fecha);
                $fecha_fmt = $dt->format('d/m/Y');
                $hora_fmt  = $dt->format('H:i');
            } catch (Exception $ex) {
                $fecha_fmt = date('d/m/Y');
                $hora_fmt  = '';
            }

            // ── Pagos / totales ───────────────────────────────────────────
            $total_pagado = 0;
            foreach ($pagos as $p) {
                $total_pagado += (float)$p->pago_monto;
            }
            $total     = (float)($venta->venta_total ?: 0);
            $condicion = strtoupper($venta->venta_tipo_venta ?? 'CONTADO');
            $en_letras = 'SON: ' . $this->numero_a_letras($total);
            $tipo_doc_texto = $es_factura ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA';
            $bancos_cta = [
                ['nombre' => 'BCP',       'soles' => '390-1734749-0-08',     'cci' => '002-390-001734749008-32'],
                ['nombre' => 'BBVA',      'soles' => '0011-0305-0100007248', 'cci' => '011-305-000100007248-06'],
                ['nombre' => 'INTERBANK', 'soles' => '740-300-2943996',      'cci' => '003-740-003002943996-82'],
            ];

            // ════════════════════════════════════════════════════════════════
            // TICKET 80mm  (tipo=recibo y tipo=comprobante)
            // ════════════════════════════════════════════════════════════════
            if ($tipo === 'recibo' || $tipo === 'comprobante') {
                $es_comprobante = $tipo === 'comprobante';
                $dir_ent = trim(($venta->venta_direccion ?? '') . ($venta->venta_distrito ? ', ' . $venta->venta_distrito : ''));

                $pdf = new \FPDF('P', 'mm', [80, $es_comprobante ? 350 : 250]);
                $pdf->SetMargins(4, 4, 4);
                $pdf->AddPage();
                $pdf->SetAutoPageBreak(false);

                $tw = 72;  // ancho útil
                $lx = 4;   // margen izquierdo
                $rx = 76;  // margen derecho

                // Closure para separador punteado
                $dashedSep = function() use ($pdf, $tw, $lx) {
                    $pdf->SetFont('Courier', '', 6);
                    $pdf->SetTextColor(150, 150, 150);
                    $pdf->Cell($tw, 3, str_repeat('- ', 24), 0, 1, 'C');
                    $pdf->SetTextColor(0, 0, 0);
                };
                // Closure para separador sólido
                $solidSep = function() use ($pdf, $lx, $rx) {
                    $pdf->SetDrawColor(80, 80, 80);
                    $pdf->Line($lx, $pdf->GetY(), $rx, $pdf->GetY());
                    $pdf->Ln(1);
                };

                // ════ LOGO ARRIBA AL CENTRO ══════════════════════════════
                $logo_path_t = realpath('media/PVC-LOGO2.png');
                if ($logo_path_t && file_exists($logo_path_t)) {
                    $logo_w_t = 40;
                    $logo_x_t = $lx + ($tw - $logo_w_t) / 2;
                    $pdf->Image($logo_path_t, $logo_x_t, $pdf->GetY(), $logo_w_t);
                    $pdf->Ln(16);
                }

                // ════ CABECERA EMPRESA (con recuadro) ════════════════════
                $y0 = $pdf->GetY();
                $pdf->SetFont('Helvetica', 'B', 11);
                $pdf->Cell($tw, 6, utf8_decode($emp_nombre), 0, 1, 'C');
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->Cell($tw, 4, $emp_ruc, 0, 1, 'C');
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->MultiCell($tw, 4, utf8_decode($emp_dir), 0, 'C');
                $pdf->Cell($tw, 4, utf8_decode($emp_tel), 0, 1, 'C');
                $y1 = $pdf->GetY();
                $pdf->SetDrawColor(60, 60, 60);
                $pdf->Rect($lx, $y0, $tw, $y1 - $y0);
                $pdf->Ln(2);

                // ════ TIPO COMPROBANTE (fondo gris) ══════════════════════
                $pdf->SetFillColor(50, 50, 50);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('Helvetica', 'B', 9);
                $pdf->MultiCell($tw, 6, $tipo_comp_label, 0, 'C', true);
                $pdf->SetFillColor(220, 220, 220);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetFont('Helvetica', 'B', 8);
                $serie_corr_t = $es_comprobante ? $serie_corr : $venta->venta_correlativo;
                $pdf->Cell($tw, 5, utf8_decode($serie_corr_t), 0, 1, 'C', true);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->Ln(2);

                // ════ FECHA / CONDICIÓN ═══════════════════════════════════
                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->Cell(18, 4, 'FECHA:', 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->Cell(20, 4, $fecha_fmt, 0, 0, 'L');
                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->Cell(12, 4, 'HORA:', 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->Cell(22, 4, $hora_fmt, 0, 1, 'L');

                if ($es_comprobante) {
                    $fecha_venc_t = $venta->venta_fecha_vencimiento ?? null;
                    if ($fecha_venc_t) {
                        $pdf->SetFont('Helvetica', 'B', 7);
                        $pdf->Cell(24, 4, 'F. VENCIM.:', 0, 0, 'L');
                        $pdf->SetFont('Helvetica', '', 7);
                        $pdf->Cell(48, 4, date('d/m/Y', strtotime($fecha_venc_t)), 0, 1, 'L');
                    }
                }

                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->Cell(22, 4, utf8_decode('CONDICIÓN:'), 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->Cell(50, 4, $condicion, 0, 1, 'L');

                if ($es_comprobante) {
                    $pdf->SetFont('Helvetica', 'B', 7);
                    $pdf->Cell(18, 4, 'MONEDA:', 0, 0, 'L');
                    $pdf->SetFont('Helvetica', '', 7);
                    $pdf->Cell(54, 4, 'SOLES', 0, 1, 'L');
                }
                $pdf->Ln(1);

                // ════ CLIENTE ════════════════════════════════════════════
                $dashedSep();
                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->Cell(18, 4, 'CLIENTE:', 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->MultiCell(54, 4, utf8_decode($cliente_nombre), 0, 'L');

                if ($cliente_doc) {
                    $pdf->SetFont('Helvetica', 'B', 7);
                    $pdf->Cell(18, 4, 'DOCUMENTO:', 0, 0, 'L');
                    $pdf->SetFont('Helvetica', '', 7);
                    $pdf->Cell(54, 4, utf8_decode($cliente_doc), 0, 1, 'L');
                }
                if ($dir_ent) {
                    $pdf->SetFont('Helvetica', 'B', 7);
                    $pdf->Cell(18, 4, utf8_decode('DIRECCIÓN:'), 0, 0, 'L');
                    $pdf->SetFont('Helvetica', '', 7);
                    $pdf->MultiCell(54, 4, utf8_decode($dir_ent), 0, 'L');
                }
                if ($es_comprobante) {
                    if ($venta->venta_celular) {
                        $pdf->SetFont('Helvetica', 'B', 7);
                        $pdf->Cell(18, 4, 'CELULAR:', 0, 0, 'L');
                        $pdf->SetFont('Helvetica', '', 7);
                        $pdf->Cell(54, 4, $venta->venta_celular, 0, 1, 'L');
                    }
                    if ($venta->venta_vendedor) {
                        $pdf->SetFont('Helvetica', 'B', 7);
                        $pdf->Cell(18, 4, 'VENDEDOR:', 0, 0, 'L');
                        $pdf->SetFont('Helvetica', '', 7);
                        $pdf->MultiCell(54, 4, utf8_decode($venta->venta_vendedor), 0, 'L');
                    }
                    if ($venta->venta_observaciones) {
                        $pdf->SetFont('Helvetica', 'B', 7);
                        $pdf->Cell(18, 4, 'OBSERV.:', 0, 0, 'L');
                        $pdf->SetFont('Helvetica', '', 7);
                        $pdf->MultiCell(54, 4, utf8_decode($venta->venta_observaciones), 0, 'L');
                    }
                }
                $pdf->Ln(1);

                // ════ TABLA DE PRODUCTOS ══════════════════════════════════
                $dashedSep();
                $wqty  = 8; $wdesc = 37; $wpu = 13; $wsub = 14;

                // Encabezado tabla con fondo
                $pdf->SetFillColor(50, 50, 50);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->Cell($wqty,  5, 'CANT', 0, 0, 'C', true);
                $pdf->Cell($wdesc, 5, utf8_decode('DESCRIPCIÓN'), 0, 0, 'L', true);
                $pdf->Cell($wpu,   5, 'P.U.', 0, 0, 'R', true);
                $pdf->Cell($wsub,  5, 'TOTAL', 0, 1, 'R', true);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->SetTextColor(0, 0, 0);

                // Filas de productos
                $pdf->SetFont('Helvetica', '', 7);
                $alt = false;
                foreach ($detalles as $d) {
                    $t_desc = utf8_decode($d->tipo_tubo_descripcion . ' ' . $d->tipo_tubo_nombre . ' ' . $d->medida_valor);
                    $t_cant = number_format((float)$d->detalle_cantidad, 0, '.', ',');
                    $t_pu   = number_format((float)$d->detalle_precio, 2, '.', ',');
                    $t_sub  = number_format((float)$d->detalle_cantidad * (float)$d->detalle_precio, 2, '.', ',');

                    $n_lines = max(1, (int)ceil($pdf->GetStringWidth($t_desc) / ($wdesc - 1)));
                    $rh = 4 * $n_lines;
                    $yA = $pdf->GetY();

                    if ($alt) { $pdf->SetFillColor(242, 242, 242); } else { $pdf->SetFillColor(255, 255, 255); }
                    $pdf->Cell($wqty, $rh, $t_cant, 0, 0, 'C', $alt);
                    $x_desc = $pdf->GetX();
                    $pdf->MultiCell($wdesc, 4, $t_desc, 0, 'L', $alt);
                    $yB = $pdf->GetY();
                    $pdf->SetXY($x_desc + $wdesc, $yA);
                    $pdf->Cell($wpu,  $rh, $t_pu,  0, 0, 'R', $alt);
                    $pdf->Cell($wsub, $rh, $t_sub, 0, 1, 'R', $alt);
                    $pdf->SetXY($lx, max($yB, $yA + $rh));
                    $alt = !$alt;
                }
                $pdf->SetFillColor(255, 255, 255);
                $pdf->Ln(1);

                // ════ TOTAL ════════════════════════════════════════════════
                $solidSep();
                $wlbl = 50; $wval = 22;
                if ($es_comprobante) {
                    $pdf->SetFont('Helvetica', '', 6);
                    $pdf->Cell($wlbl, 4, utf8_decode('TOTAL OPERACIÓN EXONERADA:'), 0, 0, 'R');
                    $pdf->Cell($wval, 4, 'S/ ' . number_format($total, 2), 0, 1, 'R');
                    $pdf->Cell($wlbl, 4, 'TOTAL IGV:', 0, 0, 'R');
                    $pdf->Cell($wval, 4, 'S/ 0.00', 0, 1, 'R');
                    $pdf->Ln(0.5);
                    $pdf->SetFont('Helvetica', 'B', 9);
                    $pdf->Cell($wlbl, 6, 'IMPORTE TOTAL:', 0, 0, 'R');
                } else {
                    $pdf->SetFont('Helvetica', 'B', 9);
                    $pdf->Cell($wlbl, 6, 'TOTAL A PAGAR:', 0, 0, 'R');
                }
                $pdf->Cell($wval, 6, 'S/ ' . number_format($total, 2), 0, 1, 'R');
                $pdf->SetFont('Helvetica', 'I', 6);
                $pdf->SetTextColor(80, 80, 80);
                $pdf->MultiCell($tw, 3, utf8_decode($en_letras), 0, 'C');
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Ln(1);

                // ════ DETALLE DE PAGOS ════════════════════════════════════
                if (!empty($pagos)) {
                    $dashedSep();
                    $pdf->SetFillColor(50, 50, 50);
                    $pdf->SetTextColor(255, 255, 255);
                    $pdf->SetFont('Helvetica', 'B', 7);
                    $pdf->Cell($tw, 5, 'FORMA DE PAGO', 0, 1, 'C', true);
                    $pdf->SetFillColor(255, 255, 255);
                    $pdf->SetTextColor(0, 0, 0);

                    $pdf->SetFont('Helvetica', '', 7);
                    foreach ($pagos as $p) {
                        $pm    = utf8_decode(strtoupper($p->pago_tipo ?? ''));
                        $banco = $p->banco_nombre_comercial ?: ($p->pago_banco_nombre ?? '');
                        if ($banco) {
                            $pdf->Cell($tw, 4, $pm . ' - ' . utf8_decode($banco), 0, 1, 'L');
                        } else {
                            $pdf->Cell($tw / 2, 4, $pm, 0, 0, 'L');
                            $pdf->Cell($tw / 2, 4, 'S/ ' . number_format((float)$p->pago_monto, 2), 0, 1, 'R');
                        }
                        if ($banco) {
                            $pdf->Cell($tw / 2, 4, '', 0, 0, 'L');
                            $pdf->Cell($tw / 2, 4, 'S/ ' . number_format((float)$p->pago_monto, 2), 0, 1, 'R');
                        }
                    }
                    $vuelto = $total_pagado - $total;
                    if ($vuelto > 0.005) {
                        $pdf->SetFont('Helvetica', 'B', 7);
                        $pdf->Cell($tw / 2, 4, 'VUELTO:', 0, 0, 'L');
                        $pdf->Cell($tw / 2, 4, 'S/ ' . number_format($vuelto, 2), 0, 1, 'R');
                    }
                }

                // ════ PIE ══════════════════════════════════════════════════
                $pdf->Ln(2);
                $solidSep();
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetTextColor(50, 50, 50);
                $pdf->Cell($tw, 5, utf8_decode('¡Gracias por su compra!'), 0, 1, 'C');
                $pdf->SetTextColor(0, 0, 0);

                // ════ QR + TEXTO LEGAL ════════════════════════════════════
                $pdf->Ln(2);
                $y_qr_t   = $pdf->GetY();
                $qr_url_t = 'https://grupo-pvc-lima.com/pvc/';
                $qr_sz_t  = 25;
                try {
                    $qr_writer_t = new \Endroid\QrCode\Writer\PngWriter();
                    $qr_code_t   = new \Endroid\QrCode\QrCode(
                        data: $qr_url_t,
                        encoding: new \Endroid\QrCode\Encoding\Encoding('UTF-8'),
                        errorCorrectionLevel: \Endroid\QrCode\ErrorCorrectionLevel::Low,
                        size: 150,
                        margin: 5,
                        roundBlockSizeMode: \Endroid\QrCode\RoundBlockSizeMode::Margin
                    );
                    $tmpQr_t = tempnam(sys_get_temp_dir(), 'qr') . '.png';
                    file_put_contents($tmpQr_t, $qr_writer_t->write($qr_code_t)->getString());
                    $pdf->Image($tmpQr_t, $lx, $y_qr_t, $qr_sz_t, $qr_sz_t);
                    unlink($tmpQr_t);
                } catch (\Throwable $qr_ex_t) {
                    $pdf->SetDrawColor(180, 180, 180);
                    $pdf->Rect($lx, $y_qr_t, $qr_sz_t, $qr_sz_t);
                    $pdf->SetDrawColor(60, 60, 60);
                }
                $texto_doc_legal_t = $es_comprobante ? $tipo_doc_texto : 'RECIBO DE PAGO';
                $texto_legal_t = utf8_decode(
                    "Representación impresa de la {$texto_doc_legal_t}. " .
                    "Para ver el documento visita {$qr_url_t} " .
                    "Emitido mediante un proveedor autorizado por SUNAT " .
                    "mediante resolución de intendencia Nro 034-005-0005315"
                );
                $pdf->SetXY($lx + $qr_sz_t + 2, $y_qr_t + 1);
                $pdf->SetFont('Helvetica', '', 5.5);
                $pdf->SetTextColor(60, 60, 60);
                $pdf->MultiCell($tw - $qr_sz_t - 2, 3.5, $texto_legal_t, 0, 'L');
                $pdf->SetTextColor(0, 0, 0);

                // ════ CUENTAS BANCARIAS ═══════════════════════════════════
                if ($es_comprobante) {
                    $pdf->Ln(3);
                    $solidSep();
                    $pdf->SetFont('Helvetica', 'B', 7);
                    $pdf->MultiCell($tw, 4, utf8_decode('Nuestras cuentas - CONTRATISTAS Y MAQUINARIAS SELVA EIRL'), 0, 'L');
                    foreach ($bancos_cta as $b) {
                        $pdf->SetFont('Helvetica', 'B', 7);
                        $pdf->Cell($tw, 4, utf8_decode($b['nombre']), 0, 1, 'L');
                        $pdf->SetFont('Helvetica', '', 6.5);
                        $pdf->Cell($tw, 3.5, 'Soles: ' . $b['soles'], 0, 1, 'L');
                        $pdf->Cell($tw, 3.5, 'CCI: ' . $b['cci'], 0, 1, 'L');
                    }
                }

                $nombre_pdf_t = ($es_comprobante ? 'comprobante' : 'recibo') . '_' . $id_venta . '.pdf';
                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; filename="' . $nombre_pdf_t . '"');
                $pdf->Output('I', $nombre_pdf_t);
                exit;
            }

            // ════════════════════════════════════════════════════════════════
            // PDF A4
            // ════════════════════════════════════════════════════════════════
            $pdf = new \FPDF('P', 'mm', 'A4');
            $pdf->SetMargins(10, 10, 10);
            $pdf->AddPage();
            $pdf->SetAutoPageBreak(true, 15);
            $pdf->SetDrawColor(60, 60, 60);

            // ── CABECERA: empresa (izquierda) + recuadro comprobante (derecha) ──
            $rx = 137;  // X del recuadro
            $rw = 63;   // ancho del recuadro

            // Logo a la izquierda
            $logo_path_a4 = realpath('media/PVC-LOGO2.png');
            $logo_w_a4 = 50;
            if ($logo_path_a4 && file_exists($logo_path_a4)) {
                $pdf->Image($logo_path_a4, 10, 10, $logo_w_a4);
            }

            // Info de empresa a la derecha del logo
            $emp_x = 10 + $logo_w_a4 + 5;  // X=65
            $emp_w = $rx - $emp_x - 4;      // ancho hasta el recuadro
            $pdf->SetFont('Helvetica', 'B', 12);
            $pdf->SetXY($emp_x, 10);
            $pdf->Cell($emp_w, 6, utf8_decode($emp_nombre), 0, 1, 'L');
            $pdf->SetFont('Helvetica', '', 9);
            $pdf->SetXY($emp_x, $pdf->GetY());
            $pdf->Cell($emp_w, 5, $emp_ruc, 0, 1, 'L');
            $pdf->SetXY($emp_x, $pdf->GetY());
            $pdf->MultiCell($emp_w, 5, utf8_decode($emp_dir), 0, 'L');
            $pdf->SetXY($emp_x, $pdf->GetY());
            $pdf->Cell($emp_w, 5, utf8_decode($emp_tel), 0, 1, 'L');

            // Recuadro comprobante — sin fondo de color, solo bordes.
            // El borde 'T' hace de separador sin dejar gaps de 1mm.
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetDrawColor(60, 60, 60);

            $pdf->SetFont('Helvetica', 'B', 9);
            $pdf->SetXY($rx, 10);
            $pdf->Cell($rw, 7, $emp_ruc, 0, 1, 'C', false);

            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetXY($rx, $pdf->GetY());
            $pdf->MultiCell($rw, 6, $tipo_comp_label, 'T', 'C', false);

            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->SetXY($rx, $pdf->GetY());
            $pdf->Cell($rw, 7, utf8_decode($serie_corr), 'T', 1, 'C', false);
            $y_rb = $pdf->GetY();  // sin +1 para no dejar gap blanco al fondo

            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetDrawColor(60, 60, 60);
            $pdf->Rect($rx, 10, $rw, $y_rb - 10);

            // ── DATOS GENERALES: 70% cliente | 30% fechas ────────────────
            $y_dat   = max($pdf->GetY(), 42) + 3;
            $lm      = 10;
            $w_left  = 133;  // 70% de 190
            $w_right = 57;   // 30% de 190
            $x_right = $lm + $w_left;
            $pad     = 2;

            // ─ COLUMNA IZQUIERDA: datos cliente ──────────────────────────
            $y_cur = $y_dat + $pad;
            $wl    = 30;
            $wv    = $w_left - $wl - $pad * 2;

            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetXY($lm + $pad, $y_cur);
            $pdf->Cell($wl, 5, 'CLIENTE:', 0, 0, 'L');
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->Cell($wv, 5, utf8_decode($cliente_nombre), 0, 1, 'L');
            $y_cur = $pdf->GetY();

            if ($cliente_doc) {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetXY($lm + $pad, $y_cur);
                $pdf->Cell($wl, 5, 'DOCUMENTO:', 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 8);
                $pdf->Cell($wv, 5, utf8_decode($cliente_doc), 0, 1, 'L');
                $y_cur = $pdf->GetY();
            }

            $dir_ent = trim(($venta->venta_direccion ?? '') . ($venta->venta_distrito ? ', ' . $venta->venta_distrito : ''));
            if ($dir_ent) {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetXY($lm + $pad, $y_cur);
                $pdf->Cell($wl, 5, utf8_decode('DIRECCIÓN:'), 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 8);
                $pdf->MultiCell($wv, 5, utf8_decode($dir_ent), 0, 'L');
                $y_cur = $pdf->GetY();
            }
            if ($venta->venta_celular) {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetXY($lm + $pad, $y_cur);
                $pdf->Cell($wl, 5, 'CELULAR:', 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 8);
                $pdf->Cell($wv, 5, $venta->venta_celular, 0, 1, 'L');
                $y_cur = $pdf->GetY();
            }
            if ($venta->venta_vendedor) {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetXY($lm + $pad, $y_cur);
                $pdf->Cell($wl, 5, 'VENDEDOR:', 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 8);
                $pdf->Cell($wv, 5, utf8_decode($venta->venta_vendedor), 0, 1, 'L');
                $y_cur = $pdf->GetY();
            }
            if ($venta->venta_observaciones) {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetXY($lm + $pad, $y_cur);
                $pdf->Cell($wl, 5, 'OBSERVACIONES:', 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 8);
                $pdf->MultiCell($wv, 5, utf8_decode($venta->venta_observaciones), 0, 'L');
                $y_cur = $pdf->GetY();
            }
            $y_left_end = $y_cur + $pad;

            // ─ COLUMNA DERECHA: fechas y moneda ──────────────────────────
            $y_rcur = $y_dat + $pad;
            $wrl    = 22;
            $wrv    = $w_right - $wrl - $pad * 2;

            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetXY($x_right + $pad, $y_rcur);
            $pdf->Cell($wrl, 5, utf8_decode('F. EMISIÓN:'), 0, 0, 'L');
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->Cell($wrv, 5, $fecha_fmt, 0, 1, 'L');
            $y_rcur = $pdf->GetY();

            $fecha_venc = $venta->venta_fecha_vencimiento ?? null;
            if ($fecha_venc) {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetXY($x_right + $pad, $y_rcur);
                $pdf->Cell($wrl, 5, 'F. VENCIM.:', 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 8);
                $pdf->Cell($wrv, 5, date('d/m/Y', strtotime($fecha_venc)), 0, 1, 'L');
                $y_rcur = $pdf->GetY();
            }

            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetXY($x_right + $pad, $y_rcur);
            $pdf->Cell($wrl, 5, utf8_decode('CONDICIÓN:'), 0, 0, 'L');
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->Cell($wrv, 5, $condicion, 0, 1, 'L');
            $y_rcur = $pdf->GetY();

            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetXY($x_right + $pad, $y_rcur);
            $pdf->Cell($wrl, 5, 'MONEDA:', 0, 0, 'L');
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->Cell($wrv, 5, 'SOLES', 0, 1, 'L');
            $y_rcur = $pdf->GetY();
            $y_right_end = $y_rcur + $pad;

            // ─ Bordes de ambos cuadros ────────────────────────────────────
            $y_box_end = max($y_left_end, $y_right_end);
            $pdf->SetDrawColor(60, 60, 60);
            $pdf->Rect($lm, $y_dat, $w_left, $y_box_end - $y_dat);
            $pdf->Rect($x_right, $y_dat, $w_right, $y_box_end - $y_dat);
            $pdf->SetY($y_box_end);

            // ── TABLA DE PRODUCTOS ────────────────────────────────────────
            $pdf->Ln(3);
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetDrawColor(60, 60, 60);

            $wc = 15;   // CANT
            $wu = 25;   // UNID. MEDIDA
            $wd = 100;  // DESCRIPCION
            $wp = 25;   // P.UNIT.
            $wt = 25;   // TOTAL

            $pdf->Cell($wc, 8, 'CANT',                     1, 0, 'C', false);
            $pdf->Cell($wu, 8, 'UNID. MEDIDA',             1, 0, 'C', false);
            $pdf->Cell($wd, 8, utf8_decode('DESCRIPCIÓN'), 1, 0, 'C', false);
            $pdf->Cell($wp, 8, 'P.UNIT.',                  1, 0, 'C', false);
            $pdf->Cell($wt, 8, 'TOTAL',                    1, 1, 'C', false);

            $pdf->SetFont('Helvetica', '', 8);
            foreach ($detalles as $d) {
                $desc   = utf8_decode($d->tipo_tubo_descripcion . ' ' . $d->tipo_tubo_nombre . ' ' . $d->medida_valor);
                $cant   = number_format((float)$d->detalle_cantidad, 0, '.', ',');
                $precio = number_format((float)$d->detalle_precio, 2, '.', ',');
                $sub    = number_format((float)$d->detalle_cantidad * (float)$d->detalle_precio, 2, '.', ',');

                $n_lines = max(1, (int)ceil($pdf->GetStringWidth($desc) / ($wd - 2)));
                $row_h   = 5 * $n_lines;

                $yA = $pdf->GetY();
                $pdf->Cell($wc, $row_h, $cant,    1, 0, 'C');
                $pdf->Cell($wu, $row_h, 'UNIDAD', 1, 0, 'C');
                $x_d = $pdf->GetX();
                $pdf->MultiCell($wd, 5, $desc, 1, 'L');
                $yB = $pdf->GetY();
                $pdf->SetXY($x_d + $wd, $yA);
                $pdf->Cell($wp, $row_h, $precio, 1, 0, 'R');
                $pdf->Cell($wt, $row_h, $sub,    1, 1, 'R');
                $pdf->SetXY($lm, max($yB, $yA + $row_h));
            }

            // ── TABLA DE TOTALES (alineada a la derecha) ──────────────────
            $pdf->Ln(15);
            $col_d = 65;
            $col_v = 25;
            $x_tot = 200 - $col_d - $col_v;  // x=110

            $totales_data = [
                ['TOTAL OPERACION EXONERADA', 'S/ ' . number_format($total, 2),       true ],
                ['TOTAL IGV',                 'S/ 0.00',                              false],
            ];
            foreach ($totales_data as [$t_lbl, $t_val, $t_bold]) {
                $pdf->SetXY($x_tot, $pdf->GetY());
                $pdf->SetFont('Helvetica', $t_bold ? 'B' : '', 6);
                $pdf->Cell($col_d, 3.5, $t_lbl, 0, 0, 'L');
                $pdf->Cell($col_v, 3.5, $t_val, 0, 1, 'R');
            }
            $pdf->SetXY($x_tot, $pdf->GetY());
            $pdf->SetDrawColor(60, 60, 60);
            $pdf->Cell($col_d + $col_v, 0.3, '', 'T', 1);
            $pdf->SetXY($x_tot, $pdf->GetY());
            $pdf->SetFont('Helvetica', 'B', 7.5);
            $pdf->Cell($col_d, 5, 'IMPORTE TOTAL', 0, 0, 'L');
            $pdf->Cell($col_v, 5, 'S/ ' . number_format($total, 2), 0, 1, 'R');

            // ── IMPORTE EN LETRAS ─────────────────────────────────────────
            $pdf->Ln(2);
            $pdf->SetX($lm);
            $pdf->SetFont('Helvetica', 'I', 8);
            $pdf->Cell(190, 5, utf8_decode($en_letras), 'TB', 1, 'L');

            // ── FORMA DE PAGO ──────────────────────────────────────────────
            $pdf->Ln(12);
            $pdf->SetX($lm);
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetDrawColor(60, 60, 60);
            $pdf->Cell(100, 6, 'FORMA DE PAGO', 1, 0, 'C', false);
            $pdf->Cell(50,  6, 'BANCO',         1, 0, 'C', false);
            $pdf->Cell(40,  6, 'MONTO',         1, 1, 'C', false);
            $pdf->SetFont('Helvetica', '', 8);
            if (empty($pagos)) {
                $pdf->SetX($lm);
                $pdf->Cell(190, 5, utf8_decode('VENTA A CRÉDITO'), 1, 1, 'C');
            } else {
                foreach ($pagos as $p) {
                    $banco = utf8_decode($p->banco_nombre_comercial ?: ($p->pago_banco_nombre ?? ''));
                    $pdf->SetX($lm);
                    $pdf->Cell(100, 5, utf8_decode(strtoupper($p->pago_tipo ?? '')), 1, 0, 'L');
                    $pdf->Cell(50,  5, $banco,                                        1, 0, 'L');
                    $pdf->Cell(40,  5, 'S/ ' . number_format((float)$p->pago_monto, 2), 1, 1, 'R');
                }
            }

            // ── QR + TEXTO LEGAL ───────────────────────────────────────────
            $pdf->Ln(5);
            $y_qr    = $pdf->GetY();
            $qr_size = 30;
            $qr_url  = 'https://grupo-pvc-lima.com/pvc/';
            try {
                $qr_writer = new \Endroid\QrCode\Writer\PngWriter();
                $qr_code   = new \Endroid\QrCode\QrCode(
                    data: $qr_url,
                    encoding: new \Endroid\QrCode\Encoding\Encoding('UTF-8'),
                    errorCorrectionLevel: \Endroid\QrCode\ErrorCorrectionLevel::Low,
                    size: 150,
                    margin: 5,
                    roundBlockSizeMode: \Endroid\QrCode\RoundBlockSizeMode::Margin
                );
                $tmpQr = tempnam(sys_get_temp_dir(), 'qr') . '.png';
                file_put_contents($tmpQr, $qr_writer->write($qr_code)->getString());
                $pdf->Image($tmpQr, $lm, $y_qr, $qr_size, $qr_size);
                unlink($tmpQr);
            } catch (\Throwable $qr_ex) {
                $pdf->SetDrawColor(180, 180, 180);
                $pdf->Rect($lm, $y_qr, $qr_size, $qr_size);
                $pdf->SetDrawColor(60, 60, 60);
            }

            $tipo_doc_texto = $es_factura ? 'FACTURA ELECTRÓNICA' : 'BOLETA DE VENTA ELECTRÓNICA';
            $texto_legal = utf8_decode(
                "Representación impresa de la {$tipo_doc_texto} para ver el documento " .
                "visita {$qr_url} emitido mediante un proveedor autorizado por SUNAT " .
                "mediante resolución de intendencia Nro 034-005-0005315"
            );
            $pdf->SetXY($lm + $qr_size + 3, $y_qr + 3);
            $pdf->SetFont('Helvetica', '', 7);
            $pdf->MultiCell(190 - $qr_size - 3, 4, $texto_legal, 0, 'L');

            // ── PIE DE PÁGINA + CUENTAS BANCARIAS (anclado al final de la página) ──
            $pdf->SetY(-48);
            $pdf->SetX($lm);
            $pdf->SetDrawColor(200, 200, 200);
            $pdf->Line($lm, $pdf->GetY(), 200, $pdf->GetY());
            $pdf->Ln(2);
            $wa_icon = realpath('media/whatsapp_logo.png');
            $pdf->SetFont('Helvetica', '', 7.5); $pdf->SetTextColor(80, 80, 80);
            $footer_y = $pdf->GetY();
            if ($wa_icon) {
                $pdf->Image($wa_icon, $lm, $footer_y, 5, 5);
                $pdf->SetXY($lm + 6, $footer_y + 0.5);
                $pdf->Cell(50, 5, '908078407', 0, 0, 'L');
            } else {
                $pdf->SetX($lm);
                $pdf->Cell(55, 5, 'Tel.: 908078407', 0, 0, 'L');
            }
            $pdf->SetX($lm + 55);
            $pdf->Cell(65, 5, utf8_decode('www.corporacionpvc.com.pe'), 0, 0, 'C');
            $pdf->Cell(70, 5, utf8_decode('RUC: 20605939731'), 0, 1, 'R');
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Ln(3);

            $pdf->SetX($lm);
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->Cell(190, 5, utf8_decode('Nuestras cuentas - A nombre de: CONTRATISTAS Y MAQUINARIAS SELVA EIRL'), 0, 1, 'L');
            $bancos_cta = [
                ['nombre' => 'BCP',       'soles' => '390-1734749-0-08',     'cci' => '002-390-001734749008-32'],
                ['nombre' => 'BBVA',      'soles' => '0011-0305-0100007248', 'cci' => '011-305-000100007248-06'],
                ['nombre' => 'INTERBANK', 'soles' => '740-300-2943996',      'cci' => '003-740-003002943996-82'],
            ];
            $wb = 190 / count($bancos_cta);
            $pdf->SetX($lm);
            $pdf->SetFont('Helvetica', 'B', 8); $pdf->SetFillColor(240, 240, 240);
            foreach ($bancos_cta as $idx => $b) {
                $pdf->Cell($wb, 6, utf8_decode($b['nombre']), 1, ($idx == count($bancos_cta) - 1) ? 1 : 0, 'C', true);
                if ($idx == count($bancos_cta) - 1) $pdf->SetX($lm);
            }
            $pdf->SetX($lm);
            $pdf->SetFont('Helvetica', '', 7);
            foreach ($bancos_cta as $idx => $b) {
                $pdf->Cell($wb, 5, utf8_decode('Soles: ' . $b['soles']), 1, ($idx == count($bancos_cta) - 1) ? 1 : 0, 'C');
                if ($idx == count($bancos_cta) - 1) $pdf->SetX($lm);
            }
            $pdf->SetX($lm);
            foreach ($bancos_cta as $idx => $b) {
                $pdf->Cell($wb, 5, utf8_decode('CCI: ' . $b['cci']), 1, ($idx == count($bancos_cta) - 1) ? 1 : 0, 'C');
            }

            $nombre_pdf = ($tipo === 'recibo' ? 'recibo' : 'comprobante') . '-' . $venta->venta_correlativo . '.pdf';
            $pdf->Output('I', $nombre_pdf);
            exit;
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            http_response_code(500);
            echo 'Error al generar PDF';
        }
    }

    public function obtener_detalle_venta() {
        $result   = 2;
        $venta    = [];
        $detalles = [];
        $pagos    = [];
        try {
            $ok_data = $this->validar->validar_parametro('id_venta', 'POST', true, true, 11, 'numero', 0);
            if ($ok_data) {
                $venta    = $this->venta->listar_venta($_POST['id_venta']);
                $detalles = $this->venta->listar_detalles_venta($_POST['id_venta']);
                $pagos    = $this->venta->listar_pagos_venta($_POST['id_venta']);
                $result   = $venta ? 1 : 2;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        echo json_encode(["result" => [
            "code"     => $result,
            "venta"    => $venta,
            "detalles" => $detalles,
            "pagos"    => $pagos
        ]]);
    }

    // ── Helpers importe en letras ──────────────────────────────────────────────
    private function numero_a_letras($numero) {
        $numero   = round((float)$numero, 2);
        $entero   = (int)floor($numero);
        $decimals = (int)round(($numero - $entero) * 100);
        if ($decimals >= 100) { $entero++; $decimals = 0; }
        return $this->_entero_a_letras($entero) . ' Y ' . str_pad((string)$decimals, 2, '0', STR_PAD_LEFT) . '/100 SOLES';
    }

    private function _entero_a_letras($n) {
        if ($n == 0) return 'CERO';
        if ($n < 0)  return 'MENOS ' . $this->_entero_a_letras(-$n);
        $u = ['','UNO','DOS','TRES','CUATRO','CINCO','SEIS','SIETE','OCHO','NUEVE',
              'DIEZ','ONCE','DOCE','TRECE','CATORCE','QUINCE',
              'DIECISEIS','DIECISIETE','DIECIOCHO','DIECINUEVE','VEINTE'];
        $veinti = ['','VEINTIUNO','VEINTIDOS','VEINTITRES','VEINTICUATRO','VEINTICINCO',
                   'VEINTISEIS','VEINTISIETE','VEINTIOCHO','VEINTINUEVE'];
        $d = ['','','VEINTE','TREINTA','CUARENTA','CINCUENTA','SESENTA','SETENTA','OCHENTA','NOVENTA'];
        $c = ['','CIENTO','DOSCIENTOS','TRESCIENTOS','CUATROCIENTOS','QUINIENTOS',
              'SEISCIENTOS','SETECIENTOS','OCHOCIENTOS','NOVECIENTOS'];
        $r = '';
        if ($n >= 1000000) {
            $m = (int)($n / 1000000);
            $r .= ($m == 1 ? 'UN MILLON' : $this->_entero_a_letras($m) . ' MILLONES') . ' ';
            $n %= 1000000;
        }
        if ($n >= 1000) {
            $m = (int)($n / 1000);
            $r .= ($m == 1 ? 'MIL' : $this->_entero_a_letras($m) . ' MIL') . ' ';
            $n %= 1000;
        }
        if ($n >= 100) {
            $r .= ($n == 100 ? 'CIEN' : $c[(int)($n / 100)]) . ' ';
            $n %= 100;
        }
        if ($n >= 21 && $n <= 29) {
            $r .= $veinti[$n - 20] . ' ';
        } elseif ($n >= 30) {
            $r .= $d[(int)($n / 10)];
            if ($n % 10) $r .= ' Y ' . $u[$n % 10];
            $r .= ' ';
        } elseif ($n > 0) {
            $r .= $u[$n] . ' ';
        }
        return trim($r);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // MÓDULO COTIZACIONES (submódulo de Ventas)
    // ══════════════════════════════════════════════════════════════════════════

    public function cotizaciones() {
        try {
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus(
                $this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_)
            );
            $cotizaciones     = $this->cotizacion->listar_cotizaciones();
            $clientes         = $this->cliente->listar_clientes_principal();
            $tipos_tubo       = $this->venta->listar_tipos_tubo();
            $stock_disponible = $this->venta->listar_stock_disponible();

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'cotizaciones/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script>alert('Error al mostrar contenido.');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }

    public function cot_listar() {
        try {
            echo json_encode(['result' => ['code' => 1, 'data' => $this->cotizacion->listar_cotizaciones()]]);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2]]);
        }
    }

    public function cot_obtener() {
        try {
            $id = intval($_POST['id_cotizacion'] ?? 0);
            if ($id <= 0) { echo json_encode(['result' => ['code' => 2]]); return; }
            $datos = $this->cotizacion->obtener_cotizacion($id);
            if (!$datos) { echo json_encode(['result' => ['code' => 2]]); return; }
            echo json_encode(['result' => ['code' => 1, 'cotizacion' => $datos['cotizacion'], 'detalle' => $datos['detalle']]]);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2]]);
        }
    }

    public function cot_guardar() {
        $result = 2; $message = 'OK'; $correlativo = '';
        try {
            $ok = true;
            $ok = $this->validar->validar_parametro('id_cliente',       'POST', true, $ok, 11, 'numero', 0);
            $ok = $this->validar->validar_parametro('cotizacion_fecha', 'POST', true, $ok, 10, 'fecha',  'fecha');
            if ($ok) {
                $id_usuario  = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
                $correlativo = $this->cotizacion->generar_correlativo();
                $cabecera = [
                    'cotizacion_correlativo'  => $correlativo,
                    'id_cliente'              => intval($_POST['id_cliente']),
                    'id_usuario'              => $id_usuario,
                    'cotizacion_fecha'        => $_POST['cotizacion_fecha'],
                    'cotizacion_validez'      => intval($_POST['cotizacion_validez'] ?? 1),
                    'cotizacion_plazo_pago'   => $_POST['cotizacion_plazo_pago']   ?? 'CONTADO',
                    'cotizacion_vendedor'     => $_POST['cotizacion_vendedor']     ?? null,
                    'cotizacion_tipo_entrega' => $_POST['cotizacion_tipo_entrega'] ?? null,
                    'cotizacion_direccion'    => $_POST['cotizacion_direccion']    ?? null,
                    'cotizacion_observaciones'=> $_POST['cotizacion_observaciones'] ?? null,
                ];
                $detalles = [];
                $tipos = $_POST['det_tipo'] ?? []; $medidas = $_POST['det_medida'] ?? [];
                $cantidades = $_POST['det_cantidad'] ?? []; $precios = $_POST['det_precio'] ?? [];
                foreach ($tipos as $i => $id_tipo) {
                    $cant = intval($cantidades[$i] ?? 0); $id_med = intval($medidas[$i] ?? 0);
                    $precio = floatval($precios[$i] ?? 0);
                    if ($cant > 0 && intval($id_tipo) > 0 && $id_med > 0) {
                        $detalles[] = ['id_tipo_tubo'=>intval($id_tipo),'id_medida'=>$id_med,
                                       'detalle_cantidad'=>$cant,'detalle_precio'=>$precio,
                                       'detalle_total'=>round($cant*$precio,2)];
                    }
                }
                if (empty($detalles)) { $result = 7; $message = 'Debe agregar al menos un producto'; }
                else {
                    $res = $this->cotizacion->guardar_cotizacion($cabecera, $detalles);
                    $result = $res['code']; if ($result !== 1) $correlativo = '';
                }
            } else { $result = 6; $message = 'Datos inválidos'; }
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(['result' => ['code'=>$result,'message'=>$message,'correlativo'=>$correlativo]]);
    }

    public function cot_confirmar() {
        $result = 2; $message = 'OK'; $correlativo_venta = '';
        try {
            $id = intval($_POST['id_cotizacion'] ?? 0);
            if ($id <= 0) { echo json_encode(['result'=>['code'=>2,'message'=>'ID inválido']]); return; }
            $id_usuario  = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
            $venta_extra = [
                'venta_fecha'            => $_POST['venta_fecha']            ?? date('Y-m-d'),
                'venta_fecha_despacho'   => $_POST['venta_fecha_despacho']   ?? date('Y-m-d'),
                'venta_comprobante_tipo' => $_POST['venta_comprobante_tipo'] ?? 'boleta',
                'venta_tipo_venta'       => $_POST['venta_tipo_venta']       ?? 'Normal',
                'venta_celular'          => $_POST['venta_celular']          ?? null,
                'venta_whatsapp'         => $_POST['venta_whatsapp']         ?? null,
            ];
            $res = $this->cotizacion->confirmar_cotizacion($id, $venta_extra, $id_usuario);
            $result = $res['code'];
            $correlativo_venta = $res['correlativo_venta'] ?? '';
            if ($result !== 1) $message = $res['message'] ?? 'Error al confirmar';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(['result'=>['code'=>$result,'message'=>$message,'correlativo_venta'=>$correlativo_venta]]);
    }

    public function cot_anular() {
        try {
            $id = intval($_POST['id_cotizacion'] ?? 0);
            if ($id <= 0) { echo json_encode(['result'=>['code'=>2]]); return; }
            echo json_encode(['result'=>['code'=>$this->cotizacion->anular_cotizacion($id)]]);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result'=>['code'=>2]]);
        }
    }

    public function cot_generar_pdf() {
        if (ob_get_level()) ob_end_clean();
        try {
            $id = intval($_GET['id'] ?? 0);
            if ($id <= 0) { echo 'ID inválido'; return; }
            $datos = $this->cotizacion->obtener_cotizacion($id);
            if (!$datos) { echo 'Cotización no encontrada'; return; }
            $cot = $datos['cotizacion']; $detalle = $datos['detalle'];
            $u8 = fn($s) => utf8_decode(str_replace(['—','–'], ['-','-'], $s ?? ''));
            $pdf = new \FPDF('P','mm','A4');
            $pdf->SetMargins(15,15,15); $pdf->SetAutoPageBreak(true,20); $pdf->AddPage();
            $pw = 180;
            $logo = realpath('media/PVC-LOGO2.png');
            if ($logo && file_exists($logo)) $pdf->Image($logo,15,12,38);
            $pdf->SetXY(55,12); $pdf->SetFont('Helvetica','B',10);
            $pdf->Cell($pw-40,5,$u8('CORPORACION PVC S.A.C.'),0,1,'L');
            $pdf->SetX(55); $pdf->SetFont('Helvetica','',8);
            $pdf->Cell($pw-40,4,$u8('Jr. Los Pinos 123, Iquitos, Loreto'),0,1,'L');
            $pdf->SetX(55); $pdf->Cell($pw-40,4,$u8('RUC: 20605939731'),0,1,'L');
            $pdf->SetX(55); $pdf->Cell($pw-40,4,$u8('Tel.: 908078407'),0,1,'L');
            $pdf->SetY(max($pdf->GetY(),42));
            $pdf->SetDrawColor(200,200,200); $pdf->Line(15,$pdf->GetY(),195,$pdf->GetY()); $pdf->Ln(3);
            $y_bloque = $pdf->GetY();
            $pdf->SetFont('Helvetica','B',8); $pdf->Cell(90,4,$u8('Dirección de facturación:'),0,1,'L');
            $pdf->SetFont('Helvetica','',8); $pdf->MultiCell(90,4,$u8($cot->cliente_nombre),0,'L');
            if (!empty($cot->cliente_direccion)) $pdf->MultiCell(90,4,$u8($cot->cliente_direccion),0,'L');
            $pdf->Ln(1);
            if (!empty($cot->cotizacion_direccion)) {
                $pdf->SetFont('Helvetica','B',8); $pdf->Cell(90,4,$u8('Dirección de despacho:'),0,1,'L');
                $pdf->SetFont('Helvetica','',8); $pdf->MultiCell(90,4,$u8($cot->cotizacion_direccion),0,'L'); $pdf->Ln(1);
            }
            $pdf->SetXY(105,$y_bloque); $pdf->SetFont('Helvetica','B',8);
            $pdf->Cell(85,4,$u8('Empresa emisora:'),0,1,'L'); $pdf->SetX(105);
            $pdf->SetFont('Helvetica','',8);
            $pdf->Cell(85,4,$u8('CORPORACION PVC S.A.C.'),0,1,'L'); $pdf->SetX(105);
            $pdf->MultiCell(85,4,$u8('Jr. Los Pinos 123, Iquitos, Loreto'),0,'L');
            $pdf->SetX(105);
            $pdf->Cell(85,4,$u8('RUC: 20605939731'),0,1,'L');
            $pdf->Ln(14);
            $pdf->SetFont('Helvetica','B',20); $pdf->SetTextColor(50,100,200);
            $pdf->Cell($pw,10,$u8('Cotización # '.$cot->cotizacion_correlativo),0,1,'L');
            $pdf->SetTextColor(0,0,0); $pdf->Ln(1);
            $pdf->SetFillColor(240,240,240); $cw=$pw/3;
            $pdf->SetFont('Helvetica','B',8);
            $pdf->Cell($cw,6,$u8('Fecha del presupuesto:'),1,0,'L',true);
            $pdf->Cell($cw,6,$u8('Responsable / Vendedor:'),1,0,'L',true);
            $pdf->Cell($cw,6,$u8('Plazo de pago:'),1,1,'L',true);
            $pdf->SetFont('Helvetica','',8);
            $fecha_fmt = $cot->cotizacion_fecha ? date('d/m/Y',strtotime($cot->cotizacion_fecha)) : '-';
            $pdf->Cell($cw,6,$u8($fecha_fmt),1,0,'L');
            $pdf->Cell($cw,6,$u8($cot->cotizacion_vendedor ?? '-'),1,0,'L');
            $pdf->Cell($cw,6,$u8($cot->cotizacion_plazo_pago ?? 'CONTADO'),1,1,'L');
            $pdf->Ln(4);
            $pdf->SetFillColor(50,50,50); $pdf->SetTextColor(255,255,255); $pdf->SetFont('Helvetica','B',8);
            $wn=8;$wd=68;$wcant=22;$wprice=28;$wimp=22;$wtot=32;
            $pdf->Cell($wn,7,'No.',1,0,'C',true); $pdf->Cell($wd,7,$u8('Descripción'),1,0,'L',true);
            $pdf->Cell($wcant,7,'Cantidad',1,0,'C',true); $pdf->Cell($wprice,7,'Precio unit.',1,0,'C',true);
            $pdf->Cell($wimp,7,'Impuestos',1,0,'C',true); $pdf->Cell($wtot,7,'Importe',1,1,'C',true);
            $pdf->SetTextColor(0,0,0);
            $subtotal=0; $i=1; $alt=false;
            foreach ($detalle as $d) {
                $pdf->SetFillColor($alt?245:255,$alt?245:255,$alt?245:255);
                $pdf->SetFont('Helvetica','',8);
                $desc=$u8(($d->tipo_tubo_nombre??'').' '.($d->medida_valor??''));
                $pdf->Cell($wn,6,$i,1,0,'C',$alt); $pdf->Cell($wd,6,$desc,1,0,'L',$alt);
                $pdf->Cell($wcant,6,number_format($d->detalle_cantidad).' Unidad',1,0,'C',$alt);
                $pdf->Cell($wprice,6,'S/ '.number_format($d->detalle_precio,3),1,0,'R',$alt);
                $pdf->Cell($wimp,6,'Exonerado',1,0,'C',$alt);
                $pdf->Cell($wtot,6,'S/ '.number_format($d->detalle_total,2),1,1,'R',$alt);
                $subtotal+=$d->detalle_total; $alt=!$alt; $i++;
            }
            $pdf->Ln(2);
            $wleft=$wn+$wd+$wcant+$wprice+$wimp;
            $pdf->SetFont('Helvetica','B',8); $pdf->SetFillColor(240,240,240);
            $pdf->Cell($wleft,6,'Subtotal',1,0,'R',true); $pdf->Cell($wtot,6,'S/ '.number_format($subtotal,2),1,1,'R');
            $pdf->Cell($wleft,6,'Total',1,0,'R',true); $pdf->Cell($wtot,6,'S/ '.number_format($subtotal,2),1,1,'R');
            $pdf->Ln(4);
            $pdf->SetFont('Helvetica','',7.5); $pdf->SetTextColor(80,80,80);
            $validez=intval($cot->cotizacion_validez??1);
            $pdf->MultiCell($pw,4,$u8('Precios sujetos a variación sin previo aviso. Validez de la oferta: '.$validez.' día(s).'),0,'L');
            if (!empty($cot->cotizacion_observaciones)) {
                $pdf->Ln(1); $pdf->SetFont('Helvetica','I',7.5);
                $pdf->MultiCell($pw,4,$u8('Términos de pago: '.$cot->cotizacion_observaciones),0,'L');
            }
            $pdf->SetTextColor(0,0,0);

            // ── PIE DE PÁGINA (anclado al final de la página, no al final del contenido) ──
            $pdf->SetY(-58);
            $pdf->SetDrawColor(200,200,200); $pdf->Line(15,$pdf->GetY(),195,$pdf->GetY()); $pdf->Ln(2);
            $wa_icon=realpath('media/whatsapp_logo.png');
            $pdf->SetFont('Helvetica','',7.5); $pdf->SetTextColor(80,80,80);
            $footer_y=$pdf->GetY();
            if ($wa_icon) {
                $pdf->Image($wa_icon,15,$footer_y,5,5); $pdf->SetXY(21,$footer_y+0.5);
                $pdf->Cell(50,5,'908078407',0,0,'L');
            } else { $pdf->Cell(65,5,'Tel.: 908078407',0,0,'L'); }
            $pdf->SetX(80); $pdf->Cell(60,5,$u8('www.corporacionpvc.com.pe'),0,0,'C');
            $pdf->Cell(55,5,$u8('RUC: 20605939731'),0,1,'R');
            $pdf->SetTextColor(0,0,0); $pdf->Ln(4);

            // ── CUENTAS BANCARIAS ────────────────────────────────────────
            $pdf->SetFont('Helvetica','B',8);
            $pdf->Cell($pw,5,$u8('Nuestras cuentas - A nombre de: CONTRATISTAS Y MAQUINARIAS SELVA EIRL'),0,1,'L');
            $bancos_cta = [
                ['nombre' => 'BCP',       'soles' => '390-1734749-0-08',     'cci' => '002-390-001734749008-32'],
                ['nombre' => 'BBVA',      'soles' => '0011-0305-0100007248', 'cci' => '011-305-000100007248-06'],
                ['nombre' => 'INTERBANK', 'soles' => '740-300-2943996',      'cci' => '003-740-003002943996-82'],
            ];
            $wb = $pw / count($bancos_cta);
            $pdf->SetFont('Helvetica','B',8); $pdf->SetFillColor(240,240,240);
            foreach ($bancos_cta as $idx => $b) {
                $pdf->Cell($wb,6,$u8($b['nombre']),1,($idx == count($bancos_cta)-1) ? 1 : 0,'C',true);
            }
            $pdf->SetFont('Helvetica','',7);
            foreach ($bancos_cta as $idx => $b) {
                $pdf->Cell($wb,5,$u8('Soles: '.$b['soles']),1,($idx == count($bancos_cta)-1) ? 1 : 0,'C');
            }
            foreach ($bancos_cta as $idx => $b) {
                $pdf->Cell($wb,5,$u8('CCI: '.$b['cci']),1,($idx == count($bancos_cta)-1) ? 1 : 0,'C');
            }
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="cotizacion-'.$cot->cotizacion_correlativo.'.pdf"');
            $pdf->Output('I','cotizacion-'.$cot->cotizacion_correlativo.'.pdf');
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo 'Error al generar PDF: '.$e->getMessage();
        }
    }
}