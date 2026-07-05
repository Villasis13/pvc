<?php
/**
 * DespachosController
 * Sistema PVC
 */
use Dompdf\Dompdf;
use Dompdf\Options;

require 'app/models/Despacho.php';

class DespachosController {

    private $despacho;
    private $encriptar;
    private $log;
    private $sesion;
    private $validar;

    public function __construct() {
        $this->despacho  = new Despacho();
        $this->encriptar = new Encriptar();
        $this->log       = new Log();
        $this->sesion    = new Sesion();
        $this->validar   = new Validar();
    }

    public function inicio() {
        try {
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus(
                $this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_)
            );
            $despachos         = $this->despacho->listar_despachos();
            $ventas_pendientes = $this->despacho->listar_ventas_pendientes();
            $clientes          = $this->despacho->listar_clientes_activos();
            $stock_tubos       = $this->despacho->listar_stock_tubos();

            // Pre-cargar direcciones comerciales por cliente para ventas pendientes
            $dirs_por_cliente = [];
            foreach ($ventas_pendientes as $vp) {
                if (!isset($dirs_por_cliente[$vp->id_cliente])) {
                    $dirs_por_cliente[$vp->id_cliente] = $this->despacho->listar_dirs_cliente($vp->id_cliente);
                }
            }

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'despachos/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            echo "<script>alert('Error Al Mostrar Contenido.');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }

    public function guardar_nuevo_despacho() {
        $result      = 2;
        $message     = 'OK';
        $correlativo = '';
        $id_despacho = 0;
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('despacho_fecha', 'POST', true, $ok_data, 10, 'fecha', 'fecha');

            if ($ok_data) {
                $ventas_ids = $_POST['ventas_ids'] ?? [];

                if (empty($ventas_ids) || !is_array($ventas_ids)) {
                    $result  = 8;
                    $message = "Debe seleccionar al menos una venta";
                } else {
                    $ventas_ids = array_map('intval', $ventas_ids);
                    $ventas_ids = array_filter($ventas_ids, fn($id) => $id > 0);

                    if ($this->despacho->verificar_ventas_ya_despachadas($ventas_ids)) {
                        $result  = 9;
                        $message = "Una o más ventas ya fueron despachadas";
                    } else {
                        $id_usuario  = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
                        $correlativo = $this->despacho->generar_correlativo();

                        $cabecera = [
                            'despacho_correlativo'   => $correlativo,
                            'despacho_fecha'         => $_POST['despacho_fecha'],
                            'despacho_observaciones' => $_POST['despacho_observaciones'] ?? null,
                            'despacho_transportista' => $_POST['despacho_transportista'] ?? null,
                            'despacho_vehiculo'      => $_POST['despacho_vehiculo']      ?? null,
                            'despacho_placa'         => $_POST['despacho_placa']         ?? null,
                            'despacho_ayudante'      => $_POST['despacho_ayudante']      ?? null,
                            'despacho_despachador'   => $_POST['despacho_despachador']   ?? null,
                            'despacho_estado'        => 'DESPACHADO',
                            'id_usuario'             => $id_usuario,
                        ];

                        // Direcciones por venta
                        $ventas_dirs = [];
                        if (!empty($_POST['venta_dir']) && is_array($_POST['venta_dir'])) {
                            foreach ($_POST['venta_dir'] as $id_v => $dir) {
                                $id_v = intval($id_v);
                                if ($id_v > 0 && !empty(trim($dir))) {
                                    $ventas_dirs[$id_v] = trim($dir);
                                }
                            }
                        }

                        // Cantidades por venta/producto
                        $ventas_cantidades = [];
                        if (!empty($_POST['venta_cantidades']) && is_array($_POST['venta_cantidades'])) {
                            foreach ($_POST['venta_cantidades'] as $id_v => $json_str) {
                                $id_v  = intval($id_v);
                                $items = json_decode($json_str, true);
                                if ($id_v > 0 && is_array($items)) {
                                    $ventas_cantidades[$id_v] = $items;
                                }
                            }
                        }

                        $res = $this->despacho->guardar_despacho_completo($cabecera, $ventas_ids, $ventas_dirs, $ventas_cantidades);
                        $result      = $res['code'];
                        $id_despacho = $res['id_despacho'] ?? 0;
                    }
                }
            } else {
                $result  = 6;
                $message = "Integridad de datos fallida";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array(
            "code"        => $result,
            "message"     => $message,
            "correlativo" => $correlativo,
            "id_despacho" => $id_despacho
        )));
    }

    // ── Generar PDF de un despacho (ticket 80mm) ──────────────────────────────
    public function generar_pdf_despacho() {
        if (ob_get_level()) ob_end_clean();
        try {
            $id_despacho = intval($_GET['id'] ?? $_POST['id_despacho'] ?? 0);
            if ($id_despacho <= 0) { echo 'ID inválido'; return; }

            $datos = $this->despacho->datos_pdf_despacho($id_despacho);
            if (!$datos) { echo 'Despacho no encontrado'; return; }

            $d        = $datos['despacho'];
            $clientes = $datos['clientes'];

            // ── helpers ──────────────────────────────────────────────────
            // utf8_decode + reemplazar chars fuera de Latin-1
            $u8 = fn($s) => utf8_decode(str_replace(['—', '–', '✆', '→'], ['-', '-', 'Tel.:', '->'], $s ?? ''));
            $lx  = 4;
            $rx  = 76;
            $tw  = 72;

            $solidSep = function() use (&$pdf, $lx, $rx) {
                $pdf->SetDrawColor(80, 80, 80);
                $pdf->Line($lx, $pdf->GetY(), $rx, $pdf->GetY());
                $pdf->Ln(1.5);
            };
            $dashedSep = function() use (&$pdf, $tw) {
                $pdf->SetFont('Courier', '', 6);
                $pdf->SetTextColor(150, 150, 150);
                $pdf->Cell($tw, 3, str_repeat('- ', 24), 0, 1, 'C');
                $pdf->SetTextColor(0, 0, 0);
            };
            $fieldRow = function($label, $value) use (&$pdf, $tw, $u8) {
                $lbl = $u8($label);
                $pdf->SetFont('Helvetica', 'B', 7);
                $wl = $pdf->GetStringWidth($lbl) + 1;
                $pdf->Cell($wl, 4, $lbl, 0, 0, 'L');
                $pdf->SetFont('Helvetica', '', 7);
                $pdf->MultiCell($tw - $wl, 4, $u8($value), 0, 'L');
            };

            // Un ticket por cliente
            $cli_keys   = array_keys($clientes);
            $total_clis = count($cli_keys);

            $pdf = new \FPDF('P', 'mm', [80, 297]);
            $pdf->SetMargins($lx, 4, $lx);
            $pdf->SetAutoPageBreak(false);

            foreach ($cli_keys as $idx => $idc) {
                $cli = $clientes[$idc];
                if ($idx > 0) $pdf->AddPage();
                else          $pdf->AddPage();

                // ── LOGO ─────────────────────────────────────────────────
                $logo_path = realpath('media/PVC-LOGO2.png');
                if ($logo_path && file_exists($logo_path)) {
                    $pdf->Image($logo_path, ($tw - 30) / 2 + $lx, $pdf->GetY(), 30);
                    $pdf->Ln(22);
                } else {
                    $pdf->SetFont('Helvetica', 'B', 13);
                    $pdf->Cell($tw, 7, 'CORPORACION PVC S.A.C.', 0, 1, 'C');
                }

                // ── SLOGAN ────────────────────────────────────────────────
                $pdf->SetFont('Helvetica', 'I', 7);
                $pdf->SetTextColor(80, 80, 80);
                $pdf->Cell($tw, 4, $u8('Tu mejor opción en tubos PVC'), 0, 1, 'C');
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Ln(1);

                // ── CUADRO ORDEN DE DESPACHO ──────────────────────────────
                $yb = $pdf->GetY();
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->Cell($tw, 5, 'ORDEN DE DESPACHO', 1, 1, 'C');
                $pdf->SetFont('Helvetica', 'B', 12);
                $pdf->Cell($tw, 7, $u8($d->despacho_correlativo), 1, 1, 'C');
                $pdf->Ln(2);

                // ── PUNTO DE ENTREGA ──────────────────────────────────────
                // Tomamos la primera venta para definir tipo de entrega
                $primera_venta = $cli['ventas'][0] ?? [];
                $es_recojo  = empty(trim($primera_venta['direccion'] ?? ''))
                    || (stripos($primera_venta['tipo_entrega'] ?? '', 'recojo') !== false
                        && stripos($primera_venta['tipo_entrega'] ?? '', 'obra') === false);
                $tipo_ent   = $es_recojo ? 'RECOJO EN FABRICA' : 'PUESTA EN OBRA';

                // "PUNTO DE ENTREGA:" centrado
                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->Cell($tw, 4, 'PUNTO DE ENTREGA:', 0, 1, 'C');

                // Tipo de entrega centrado con borde
                $pdf->SetFont('Helvetica', 'B', 8);
                $te_w = $pdf->GetStringWidth($u8($tipo_ent)) + 8;
                $te_x = $lx + ($tw - $te_w) / 2;
                $pdf->SetXY($te_x, $pdf->GetY());
                if ($es_recojo) {
                    $pdf->SetFillColor(0, 0, 0);
                    $pdf->SetTextColor(255, 255, 255);
                    $pdf->Cell($te_w, 6, $u8($tipo_ent), 1, 1, 'C', true);
                    $pdf->SetFillColor(255, 255, 255);
                    $pdf->SetTextColor(0, 0, 0);
                } else {
                    $pdf->Cell($te_w, 6, $u8($tipo_ent), 1, 1, 'C');
                }
                $pdf->Ln(1);

                // Dirección y contacto pegados a la izquierda
                $pdf->SetTextColor(50, 50, 50);
                if (!empty($primera_venta['direccion'])) {
                    $pdf->SetFont('Helvetica', '', 6.5);
                    $pdf->SetFont('Helvetica', 'B', 6.5);
                    $lbl_dir = $u8('Dirección: ');
                    $wld = $pdf->GetStringWidth($lbl_dir);
                    $pdf->Cell($wld, 3.5, $lbl_dir, 0, 0, 'L');
                    $pdf->SetFont('Helvetica', '', 6.5);
                    $pdf->MultiCell($tw - $wld, 3.5, $u8($primera_venta['direccion']), 0, 'L');
                }
                if (!empty($primera_venta['distrito'])) {
                    $pdf->SetFont('Helvetica', 'B', 6.5);
                    $lbl_dis = $u8('Distrito: ');
                    $wldi = $pdf->GetStringWidth($lbl_dis);
                    $pdf->Cell($wldi, 3.5, $lbl_dis, 0, 0, 'L');
                    $pdf->SetFont('Helvetica', '', 6.5);
                    $pdf->MultiCell($tw - $wldi, 3.5, $u8($primera_venta['distrito']), 0, 'L');
                }
                if (!empty($cli['telefono'])) {
                    $pdf->SetFont('Helvetica', 'B', 6.5);
                    $lbl_con = $u8('Contacto: ');
                    $wlc = $pdf->GetStringWidth($lbl_con);
                    $pdf->Cell($wlc, 3.5, $lbl_con, 0, 0, 'L');
                    $pdf->SetFont('Helvetica', '', 6.5);
                    $pdf->MultiCell($tw - $wlc, 3.5, $u8($cli['telefono']), 0, 'L');
                }
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Ln(1);

                // ── DATOS DEL TRANSPORTE ──────────────────────────────────
                $dashedSep();
                $pdf->SetFont('Helvetica', 'B', 7.5);
                $pdf->Cell($tw, 4, 'DATOS DEL TRANSPORTE', 0, 1, 'C');
                $pdf->Ln(0.5);
                $fieldRow('Vehiculo:   ', $d->despacho_vehiculo      ?: '-');
                $fieldRow('Placa:      ', $d->despacho_placa         ?: '-');
                $fieldRow('Conductor:  ', $d->despacho_transportista  ?: '-');
                $fieldRow('Ayudante:   ', $d->despacho_ayudante       ?: '-');
                $fieldRow('Despachador:', $d->despacho_despachador    ?: '-');
                $pdf->Ln(1);

                // ── DATOS DEL CLIENTE ─────────────────────────────────────
                $dashedSep();
                $pdf->SetFont('Helvetica', 'B', 7.5);
                $pdf->Cell($tw, 4, 'DATOS DEL CLIENTE', 0, 1, 'C');
                $pdf->Ln(0.5);
                $fieldRow('Cliente:    ', $cli['nombre']);
                if (!empty($cli['ruc_dni'])) {
                    $fieldRow('Doc.:       ', $cli['ruc_dni']);
                }

                // Ref BV/FT: correlativo(s) de venta
                $refs = array_map(fn($v) => $v['correlativo'], $cli['ventas']);
                $fieldRow('Ref BV/FT:  ', implode(', ', $refs));

                // Fecha de entrega (de la primera venta)
                $fecha_ent = $primera_venta['fecha_despacho'] ?? $d->despacho_fecha;
                $fmt_fecha = $fecha_ent ? date('d/m/Y', strtotime($fecha_ent)) : '—';
                $fmt_hora  = $d->despacho_creacion ? date('H:i', strtotime($d->despacho_creacion)) : '—';
                $fieldRow('F. Entrega: ', $fmt_fecha . '  ' . $fmt_hora);
                $pdf->Ln(1);

                // ── TABLA DE PRODUCTOS (por cada venta) ───────────────────
                $dashedSep();
                $wt1 = 30; $wt2 = 22; $wt3 = 20;
                $pdf->SetFillColor(50, 50, 50);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->Cell($wt1, 5, 'TIPO',    0, 0, 'L', true);
                $pdf->Cell($wt2, 5, 'MEDIDA',  0, 0, 'C', true);
                $pdf->Cell($wt3, 5, 'CANTIDAD',0, 1, 'C', true);
                $pdf->SetFillColor(255, 255, 255);
                $pdf->SetTextColor(0, 0, 0);

                $total_unidades = 0;
                $alt = false;
                foreach ($cli['ventas'] as $v) {
                    foreach ($v['cantidades'] as $it) {
                        $cant = intval($it['cantidad']);
                        if ($cant <= 0) continue;
                        $total_unidades += $cant;
                        if ($alt) $pdf->SetFillColor(242, 242, 242);
                        else      $pdf->SetFillColor(255, 255, 255);
                        $pdf->SetFont('Helvetica', '', 7);
                        $medida_txt = trim($it['medida_valor'] ?? '');
                        if ($medida_txt !== '' && substr($medida_txt, -1) !== '"') {
                            $medida_txt .= '"';
                        }
                        $pdf->Cell($wt1, 4.5, $u8($it['tipo_tubo_nombre'] ?? ''), 0, 0, 'L', $alt);
                        $pdf->Cell($wt2, 4.5, $u8($medida_txt),                   0, 0, 'C', $alt);
                        $pdf->Cell($wt3, 4.5, number_format($cant),               0, 1, 'C', $alt);
                        $alt = !$alt;
                    }
                }
                $pdf->SetFillColor(255, 255, 255);

                // Total unidades
                $solidSep();
                $pdf->SetFont('Helvetica', 'B', 7.5);
                $pdf->Cell($wt1 + $wt2, 5, 'UNIDADES TOTALES:', 0, 0, 'R');
                $pdf->Cell($wt3, 5, number_format($total_unidades), 0, 1, 'C');
                $pdf->Ln(20);

                // ── TEXTO LEGAL ───────────────────────────────────────────
                $solidSep();
                $pdf->SetFont('Helvetica', '', 6.5);
                $pdf->SetTextColor(60, 60, 60);
                $pdf->MultiCell($tw, 3.5, $u8(
                    'Guarda tu voucher, es el sustento para validar la recepción de tu pedido. ' .
                    'Este documento tiene validez de recibo conforme al ser firmado, sin derecho a reclamo.'
                ), 0, 'J');
                $pdf->Ln(1);
                $solidSep();

                // Quejas y reclamos
                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->SetFont('Helvetica', 'B', 7);
                $pdf->Cell($tw, 4.5, $u8('Quejas y reclamos'), 0, 1, 'C');
                // Logo WhatsApp + número centrados
                $wa_icon = realpath('media/whatsapp_logo.png');
                $num_text = '908078407';
                $pdf->SetFont('Helvetica', 'B', 8);
                $num_w  = $pdf->GetStringWidth($num_text);
                $icon_w = 5;  // 5mm
                $gap    = 1.5;
                $total_w = $icon_w + $gap + $num_w;
                $x_start = $lx + ($tw - $total_w) / 2;
                $y_now   = $pdf->GetY();
                if ($wa_icon) {
                    $pdf->Image($wa_icon, $x_start, $y_now + 0.2, $icon_w, $icon_w);
                }
                $pdf->SetXY($x_start + $icon_w + $gap, $y_now + 0.5);
                $pdf->Cell($num_w + 2, 4.5, $num_text, 0, 1, 'L');
                $pdf->Ln(15);

                // ── FIRMAS ────────────────────────────────────────────────
                $lineY = function($label, $nombre = '') use (&$pdf, $tw, $lx, $u8) {
                    $pdf->Ln(15);
                    $pdf->SetDrawColor(60, 60, 60);
                    $cx = $lx + ($tw / 2);
                    $pdf->Line($cx - 18, $pdf->GetY(), $cx + 18, $pdf->GetY());
                    $pdf->Ln(1.5);
                    if ($nombre !== '') {
                        $pdf->SetFont('Helvetica', 'B', 6.5);
                        $pdf->SetTextColor(0, 0, 0);
                        $pdf->Cell($tw, 3.5, $u8($nombre), 0, 1, 'C');
                    }
                    $pdf->SetFont('Helvetica', '', 6);
                    $pdf->SetTextColor(60, 60, 60);
                    $pdf->Cell($tw, 3, $u8($label), 0, 1, 'C');
                    $pdf->SetTextColor(0, 0, 0);
                    $pdf->Ln(2);
                };
                $lineY('Entregado(a) Despacho', $d->despacho_despachador ?? '');
                $lineY('Conductor - Nombre',    $d->despacho_transportista ?? '');
                $lineY('Cliente',               $cli['nombre']);
            }

            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="despacho-' . $d->despacho_correlativo . '.pdf"');
            $pdf->Output('I', 'despacho-' . $d->despacho_correlativo . '.pdf');
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            echo 'Error al generar PDF: ' . $e->getMessage();
        }
    }

    public function obtener_detalle_despacho() {
        $result   = 2;
        $despacho = [];
        $detalle  = [];
        try {
            $ok_data = $this->validar->validar_parametro('id_despacho', 'POST', true, true, 11, 'numero', 0);
            if ($ok_data) {
                $despacho = $this->despacho->listar_despacho($_POST['id_despacho']);
                $detalle  = $this->despacho->listar_detalle_completo($_POST['id_despacho']);
                $result   = $despacho ? 1 : 2;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        echo json_encode(array("result" => array(
            "code"     => $result,
            "despacho" => $despacho,
            "detalle"  => $detalle
        )));
    }

    // ── Obtener ventas pendientes de un cliente específico ────────────────────
    public function obtener_ventas_cliente() {
        $result = 2;
        $ventas = [];
        try {
            $ok_data = $this->validar->validar_parametro('id_cliente', 'POST', true, true, 11, 'numero', 0);
            if ($ok_data) {
                $ventas = $this->despacho->listar_ventas_pendientes_cliente($_POST['id_cliente']);
                $result = 1;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        echo json_encode(array("result" => array(
            "code"   => $result,
            "ventas" => $ventas
        )));
    }

    // ── Transferir stock de un cliente a otro ─────────────────────────────────
    public function transferir_stock() {
        $result      = 2;
        $message     = 'OK';
        $correlativo = '';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_venta_origen',    'POST', true,  $ok_data, 11, 'numero', 0);
            $ok_data = $this->validar->validar_parametro('id_cliente_destino', 'POST', true,  $ok_data, 11, 'numero', 0);

            if ($ok_data) {
                $id_venta_origen    = intval($_POST['id_venta_origen']);
                $id_cliente_destino = intval($_POST['id_cliente_destino']);
                $direccion_destino  = trim($_POST['direccion_destino'] ?? '');
                $items_json         = $_POST['items'] ?? '[]';
                $items              = json_decode($items_json, true);

                if (empty($items) || !is_array($items)) {
                    $result  = 6;
                    $message = "No se recibieron productos a transferir";
                } else {
                    // Validar que al menos un item tenga cantidad > 0
                    $items_validos = array_filter($items, fn($i) => isset($i['cantidad']) && $i['cantidad'] > 0);
                    if (empty($items_validos)) {
                        $result  = 7;
                        $message = "Debe ingresar al menos una cantidad mayor a 0";
                    } else {
                        $id_usuario = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
                        $res = $this->despacho->transferir_stock(
                            $id_venta_origen,
                            $id_cliente_destino,
                            array_values($items_validos),
                            $direccion_destino,
                            $id_usuario
                        );
                        $result      = $res['code'];
                        $correlativo = $res['correlativo'] ?? '';
                    }
                }
            } else {
                $result  = 6;
                $message = "Parámetros inválidos";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array(
            "code"        => $result,
            "message"     => $message,
            "correlativo" => $correlativo
        )));
    }

    // ── Obtener clientes activos (para selects del modal de transferencia) ─────
    public function obtener_clientes_pendientes() {
        $result   = 2;
        $clientes = [];
        try {
            $clientes = $this->despacho->listar_clientes_con_ventas_pendientes();
            $result   = 1;
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        echo json_encode(array("result" => array(
            "code"     => $result,
            "clientes" => $clientes
        )));
    }
}
