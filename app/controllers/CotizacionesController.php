<?php
require 'app/models/Cotizacion.php';
require 'app/models/Cliente.php';
require 'app/models/Venta.php';

class CotizacionesController {

    private $cotizacion;
    private $cliente;
    private $venta;
    private $encriptar;
    private $log;
    private $sesion;
    private $validar;

    public function __construct() {
        $this->cotizacion = new Cotizacion();
        $this->cliente    = new Cliente();
        $this->venta      = new Venta();
        $this->encriptar  = new Encriptar();
        $this->log        = new Log();
        $this->sesion     = new Sesion();
        $this->validar    = new Validar();
    }

    // ── Vista principal ────────────────────────────────────────────────────────
    public function inicio() {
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

    // ── Listar cotizaciones (JSON) ─────────────────────────────────────────────
    public function listar_cotizaciones() {
        try {
            $lista = $this->cotizacion->listar_cotizaciones();
            echo json_encode(['result' => ['code' => 1, 'data' => $lista]]);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2]]);
        }
    }

    // ── Obtener detalle de una cotización ──────────────────────────────────────
    public function obtener_cotizacion() {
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

    // ── Guardar nueva cotización ───────────────────────────────────────────────
    public function guardar_cotizacion() {
        $result  = 2;
        $message = 'OK';
        $correlativo = '';
        try {
            $ok = true;
            $ok = $this->validar->validar_parametro('id_cliente',         'POST', true, $ok, 11, 'numero', 0);
            $ok = $this->validar->validar_parametro('cotizacion_fecha',   'POST', true, $ok, 10, 'fecha',  'fecha');

            if ($ok) {
                $id_usuario  = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
                $correlativo = $this->cotizacion->generar_correlativo();

                $cabecera = [
                    'cotizacion_correlativo' => $correlativo,
                    'id_cliente'             => intval($_POST['id_cliente']),
                    'id_usuario'             => $id_usuario,
                    'cotizacion_fecha'       => $_POST['cotizacion_fecha'],
                    'cotizacion_validez'     => intval($_POST['cotizacion_validez'] ?? 1),
                    'cotizacion_plazo_pago'  => $_POST['cotizacion_plazo_pago']  ?? 'CONTADO',
                    'cotizacion_vendedor'    => $_POST['cotizacion_vendedor']    ?? null,
                    'cotizacion_tipo_entrega'=> $_POST['cotizacion_tipo_entrega'] ?? null,
                    'cotizacion_direccion'   => $_POST['cotizacion_direccion']   ?? null,
                    'cotizacion_observaciones'=> $_POST['cotizacion_observaciones'] ?? null,
                ];

                // Armar detalles
                $detalles   = [];
                $tipos      = $_POST['det_tipo']     ?? [];
                $medidas    = $_POST['det_medida']   ?? [];
                $cantidades = $_POST['det_cantidad'] ?? [];
                $precios    = $_POST['det_precio']   ?? [];

                foreach ($tipos as $i => $id_tipo) {
                    $cant   = intval($cantidades[$i]  ?? 0);
                    $id_med = intval($medidas[$i]     ?? 0);
                    $precio = floatval($precios[$i]   ?? 0);
                    if ($cant > 0 && intval($id_tipo) > 0 && $id_med > 0) {
                        $detalles[] = [
                            'id_tipo_tubo'  => intval($id_tipo),
                            'id_medida'     => $id_med,
                            'detalle_cantidad' => $cant,
                            'detalle_precio'   => $precio,
                            'detalle_total'    => round($cant * $precio, 2),
                        ];
                    }
                }

                if (empty($detalles)) {
                    $result  = 7;
                    $message = 'Debe agregar al menos un producto';
                } else {
                    $res = $this->cotizacion->guardar_cotizacion($cabecera, $detalles);
                    $result = $res['code'];
                    if ($result !== 1) $correlativo = '';
                }
            } else {
                $result  = 6;
                $message = 'Datos inválidos';
            }
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(['result' => ['code' => $result, 'message' => $message, 'correlativo' => $correlativo]]);
    }

    // ── Confirmar cotización → genera venta ───────────────────────────────────
    public function confirmar_cotizacion() {
        $result  = 2;
        $message = 'OK';
        $correlativo_venta = '';
        try {
            $id = intval($_POST['id_cotizacion'] ?? 0);
            if ($id <= 0) { echo json_encode(['result' => ['code' => 2, 'message' => 'ID inválido']]); return; }

            $id_usuario = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
            $venta_extra = [
                'venta_fecha'           => $_POST['venta_fecha']           ?? date('Y-m-d'),
                'venta_fecha_despacho'  => $_POST['venta_fecha_despacho']  ?? date('Y-m-d'),
                'venta_comprobante_tipo'=> $_POST['venta_comprobante_tipo'] ?? 'boleta',
                'venta_tipo_venta'      => $_POST['venta_tipo_venta']      ?? 'Normal',
                'venta_celular'         => $_POST['venta_celular']         ?? null,
                'venta_whatsapp'        => $_POST['venta_whatsapp']        ?? null,
            ];

            $res = $this->cotizacion->confirmar_cotizacion($id, $venta_extra, $id_usuario);
            $result = $res['code'];
            $correlativo_venta = $res['correlativo_venta'] ?? '';
            if ($result !== 1) $message = $res['message'] ?? 'Error al confirmar';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(['result' => ['code' => $result, 'message' => $message, 'correlativo_venta' => $correlativo_venta]]);
    }

    // ── Anular cotización ──────────────────────────────────────────────────────
    public function anular_cotizacion() {
        try {
            $id = intval($_POST['id_cotizacion'] ?? 0);
            if ($id <= 0) { echo json_encode(['result' => ['code' => 2]]); return; }
            $code = $this->cotizacion->anular_cotizacion($id);
            echo json_encode(['result' => ['code' => $code]]);
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo json_encode(['result' => ['code' => 2]]);
        }
    }

    // ── Generar PDF de cotización ──────────────────────────────────────────────
    public function generar_pdf_cotizacion() {
        if (ob_get_level()) ob_end_clean();
        try {
            $id = intval($_GET['id'] ?? 0);
            if ($id <= 0) { echo 'ID inválido'; return; }

            $datos = $this->cotizacion->obtener_cotizacion($id);
            if (!$datos) { echo 'Cotización no encontrada'; return; }

            $cot     = $datos['cotizacion'];
            $detalle = $datos['detalle'];

            $u8 = fn($s) => utf8_decode(str_replace(['—','–','✆','→'], ['-','-','Tel.:','->'], $s ?? ''));

            $pdf = new \FPDF('P', 'mm', 'A4');
            $pdf->SetMargins(15, 15, 15);
            $pdf->SetAutoPageBreak(true, 20);
            $pdf->AddPage();

            $pw = 180; // page width usable

            // ── CABECERA ──────────────────────────────────────────────────────
            $logo = realpath('media/PVC-LOGO2.png');
            if ($logo && file_exists($logo)) {
                $pdf->Image($logo, 15, 12, 38);
            }
            // Datos empresa (columna derecha)
            $pdf->SetXY(55, 12);
            $pdf->SetFont('Helvetica', 'B', 10);
            $pdf->Cell($pw - 40, 5, $u8('CORPORACION PVC S.A.C.'), 0, 1, 'L');
            $pdf->SetX(55);
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->Cell($pw - 40, 4, $u8('Jr. Los Pinos 123, Iquitos, Loreto'), 0, 1, 'L');
            $pdf->SetX(55);
            $pdf->Cell($pw - 40, 4, $u8('RUC: 20605939731'), 0, 1, 'L');
            $pdf->SetX(55);
            $pdf->Cell($pw - 40, 4, $u8('Tel.: 908078407'), 0, 1, 'L');

            // Slogan (extremo derecho, alineado arriba)
            $pdf->SetFont('Helvetica', 'BI', 13);
            $pdf->SetTextColor(220, 50, 50);
            $pdf->SetXY(130, 12);
            $pdf->MultiCell(65, 7, $u8('Soluciones en Acero'), 0, 'R');
            $pdf->SetTextColor(0, 0, 0);

            $pdf->SetY(max($pdf->GetY(), 42));
            $pdf->SetDrawColor(200, 200, 200);
            $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
            $pdf->Ln(3);

            // ── BLOQUE CLIENTE + NÚMERO COTIZACIÓN ────────────────────────────
            $y_bloque = $pdf->GetY();

            // Columna izquierda: datos cliente
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->Cell(90, 4, $u8('Dirección de facturación:'), 0, 1, 'L');
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->MultiCell(90, 4, $u8($cot->cliente_nombre), 0, 'L');
            if (!empty($cot->cliente_direccion)) {
                $pdf->MultiCell(90, 4, $u8($cot->cliente_direccion), 0, 'L');
            }
            $pdf->Ln(1);

            if (!empty($cot->cotizacion_direccion) && $cot->cotizacion_direccion !== $cot->cliente_direccion) {
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->Cell(90, 4, $u8('Dirección de despacho:'), 0, 1, 'L');
                $pdf->SetFont('Helvetica', '', 8);
                $pdf->MultiCell(90, 4, $u8($cot->cotizacion_direccion), 0, 'L');
                $pdf->Ln(1);
            }

            // Columna derecha: datos empresa + RUC cliente
            $y_right = $y_bloque;
            $pdf->SetXY(105, $y_right);
            $pdf->SetFont('Helvetica', '', 8);
            $pdf->Cell(85, 4, $u8($cot->cliente_nombre), 0, 1, 'L');
            $pdf->SetX(105);
            if (!empty($cot->cliente_direccion)) {
                $pdf->MultiCell(85, 4, $u8($cot->cliente_direccion), 0, 'L');
            }
            $pdf->SetX(105);
            if (!empty($cot->cliente_numero_documento)) {
                $doc_abr = $cot->tipo_documento_abr ?? 'Doc.';
                $pdf->Cell(85, 4, $u8($doc_abr . ': ' . $cot->cliente_numero_documento), 0, 1, 'L');
            }

            $pdf->Ln(4);

            // ── TÍTULO COTIZACIÓN ─────────────────────────────────────────────
            $pdf->SetFont('Helvetica', 'B', 20);
            $pdf->SetTextColor(50, 100, 200);
            $pdf->Cell($pw, 10, $u8('Cotización # ' . $cot->cotizacion_correlativo), 0, 1, 'L');
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Ln(1);

            // ── FILA: Fecha / Comercial / Plazo ──────────────────────────────
            $pdf->SetFillColor(240, 240, 240);
            $cw = $pw / 3;
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->Cell($cw, 6, $u8('Fecha del presupuesto:'), 1, 0, 'L', true);
            $pdf->Cell($cw, 6, $u8('Comercial:'),             1, 0, 'L', true);
            $pdf->Cell($cw, 6, $u8('Plazo de pago:'),         1, 1, 'L', true);
            $pdf->SetFont('Helvetica', '', 8);
            $fecha_fmt = $cot->cotizacion_fecha ? date('d/m/Y', strtotime($cot->cotizacion_fecha)) : '-';
            $pdf->Cell($cw, 6, $u8($fecha_fmt),                                    1, 0, 'L');
            $pdf->Cell($cw, 6, $u8($cot->cotizacion_vendedor ?? '-'),              1, 0, 'L');
            $pdf->Cell($cw, 6, $u8($cot->cotizacion_plazo_pago ?? 'CONTADO'),     1, 1, 'L');
            $pdf->Ln(4);

            // ── TABLA DE PRODUCTOS ────────────────────────────────────────────
            $pdf->SetFillColor(50, 50, 50);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('Helvetica', 'B', 8);
            $wn = 8; $wd = 68; $wcant = 22; $wprice = 28; $wimp = 22; $wtot = 32;
            $pdf->Cell($wn,    7, 'No.',            1, 0, 'C', true);
            $pdf->Cell($wd,    7, $u8('Descripción'), 1, 0, 'L', true);
            $pdf->Cell($wcant, 7, 'Cantidad',        1, 0, 'C', true);
            $pdf->Cell($wprice,7, 'Precio unit.',    1, 0, 'C', true);
            $pdf->Cell($wimp,  7, 'Impuestos',       1, 0, 'C', true);
            $pdf->Cell($wtot,  7, 'Importe',         1, 1, 'C', true);
            $pdf->SetTextColor(0, 0, 0);

            $subtotal = 0;
            $i = 1;
            $alt = false;
            foreach ($detalle as $d) {
                $pdf->SetFillColor($alt ? 245 : 255, $alt ? 245 : 255, $alt ? 245 : 255);
                $pdf->SetFont('Helvetica', '', 8);
                $desc = $u8(($d->tipo_tubo_nombre ?? '') . ' ' . ($d->medida_valor ?? ''));
                $precio_fmt = 'S/ ' . number_format($d->detalle_precio, 3);
                $total_fmt  = 'S/ ' . number_format($d->detalle_total,  2);
                $pdf->Cell($wn,    6, $i,            1, 0, 'C', $alt);
                $pdf->Cell($wd,    6, $desc,         1, 0, 'L', $alt);
                $pdf->Cell($wcant, 6, number_format($d->detalle_cantidad) . ' Unidad', 1, 0, 'C', $alt);
                $pdf->Cell($wprice,6, $precio_fmt,   1, 0, 'R', $alt);
                $pdf->Cell($wimp,  6, 'Exonerado',   1, 0, 'C', $alt);
                $pdf->Cell($wtot,  6, $total_fmt,    1, 1, 'R', $alt);
                $subtotal += $d->detalle_total;
                $alt = !$alt;
                $i++;
            }
            $pdf->Ln(2);

            // ── TOTALES ───────────────────────────────────────────────────────
            $wleft = $wn + $wd + $wcant + $wprice + $wimp;
            $pdf->SetFont('Helvetica', 'B', 8);
            $pdf->SetFillColor(240, 240, 240);
            $pdf->Cell($wleft, 6, 'Subtotal',         1, 0, 'R', true);
            $pdf->Cell($wtot,  6, 'S/ ' . number_format($subtotal, 2), 1, 1, 'R');
            $pdf->Cell($wleft, 6, 'Exonerado',        1, 0, 'R', true);
            $pdf->Cell($wtot,  6, 'S/ ' . number_format($subtotal, 2), 1, 1, 'R');
            $pdf->Cell($wleft, 6, 'Total',            1, 0, 'R', true);
            $pdf->Cell($wtot,  6, 'S/ ' . number_format($subtotal, 2), 1, 1, 'R');
            $pdf->Ln(4);

            // ── NOTAS ─────────────────────────────────────────────────────────
            $pdf->SetFont('Helvetica', '', 7.5);
            $pdf->SetTextColor(80, 80, 80);
            $validez = intval($cot->cotizacion_validez ?? 1);
            $pdf->MultiCell($pw, 4, $u8('Precios sujetos a variación sin previo aviso. Las cotizaciones no garantizan el stock del producto. Validez de la oferta: ' . $validez . ' día(s).'), 0, 'L');
            if (!empty($cot->cotizacion_observaciones)) {
                $pdf->Ln(1);
                $pdf->SetFont('Helvetica', 'I', 7.5);
                $pdf->MultiCell($pw, 4, $u8('Términos de pago: ' . $cot->cotizacion_observaciones), 0, 'L');
            }
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Ln(3);

            // ── PIE DE PÁGINA ─────────────────────────────────────────────────
            $pdf->SetDrawColor(200, 200, 200);
            $pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
            $pdf->Ln(2);

            // Footer con WhatsApp
            $wa_icon = realpath('media/whatsapp_logo.png');
            $pdf->SetFont('Helvetica', '', 7.5);
            $pdf->SetTextColor(80, 80, 80);
            $footer_y = $pdf->GetY();
            if ($wa_icon) {
                $pdf->Image($wa_icon, 15, $footer_y, 5, 5);
                $pdf->SetXY(21, $footer_y + 0.5);
                $pdf->Cell(50, 5, '908078407', 0, 0, 'L');
            } else {
                $pdf->Cell(65, 5, 'Tel.: 908078407', 0, 0, 'L');
            }
            $pdf->SetX(80);
            $pdf->Cell(60, 5, $u8('www.corporacionpvc.com.pe'), 0, 0, 'C');
            $pdf->Cell(55, 5, $u8('RUC: 20605939731'), 0, 1, 'R');

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="cotizacion-' . $cot->cotizacion_correlativo . '.pdf"');
            $pdf->Output('I', 'cotizacion-' . $cot->cotizacion_correlativo . '.pdf');

        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo 'Error al generar PDF: ' . $e->getMessage();
        }
    }
}
