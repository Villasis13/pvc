<?php
/**
 * MovimientosController
 * Sistema PVC
 */
require 'app/models/Builder.php';
require 'app/models/Movimiento.php';

class MovimientosController {

    private $movimiento;
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;
    private $builder;

    public function __construct() {
        $this->movimiento = new Movimiento();
        $this->encriptar  = new Encriptar();
        $this->log        = new Log();
        $this->sesion     = new Sesion();
        $this->validar    = new Validar();
        $this->builder    = new Builder();
    }

    public function movimiento_materia_prima() {
        try {
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus(
                $this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_)
            );
            $movimientos     = $this->movimiento->listar_movimientos();
            $materias_primas = $this->movimiento->listar_materias_primas();
            $proveedores     = $this->movimiento->listar_proveedores_activos(); // ── NUEVO

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'movimientos/movimiento_materia_prima.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            echo "<script>alert('Error Al Mostrar Contenido.');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }
    public function guardar_nuevo_movimiento() {
        $result  = 2;
        $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('movimiento_tipo',  'POST', true, $ok_data, 10, 'texto', 0);
            $ok_data = $this->validar->validar_parametro('movimiento_fecha', 'POST', true, $ok_data, 10, 'fecha', 'fecha');
            $ok_data = $this->validar->validar_parametro('movimiento_hora',  'POST', true, $ok_data, 5,  'texto', 0);

            if ($ok_data) {
                // Validar que vengan las cantidades y los ids de materia prima
                if (empty($_POST['id_materia_prima']) || !is_array($_POST['id_materia_prima'])) {
                    $result  = 6;
                    $message = "No se recibieron las materias primas";
                } else {
                    $id_usuario = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);

                    // Validar y armar detalles
                    $detalles = [];
//                    foreach ($_POST['id_materia_prima'] as $id_mp) {
//                        $cantidad = isset($_POST['cantidad_mp' . $id_mp])
//                            ? floatval($_POST['cantidad_mp' . $id_mp]) : 0;
//                        if ($cantidad <= 0) {
//                            $result  = 7;
//                            $message = "Todas las cantidades deben ser mayores a 0";
//                            echo json_encode(array("result" => array("code" => $result, "message" => $message)));
//                            return;
//                        }
//                        $detalles[] = [
//                            'id_materia_prima' => (int) $id_mp,
//                            'detalle_cantidad' => $cantidad
//                        ];
//                    }
                    foreach ($_POST['id_materia_prima'] as $id_mp) {
                        $cantidad = isset($_POST['cantidad_mp' . $id_mp])
                            ? floatval($_POST['cantidad_mp' . $id_mp]) : 0;
                        if ($cantidad > 0) {
                            $detalles[] = [
                                'id_materia_prima' => (int) $id_mp,
                                'detalle_cantidad' => $cantidad
                            ];
                        }
                    }
// Validar que al menos 1 detalle tenga cantidad
                    if (empty($detalles)) {
                        $result  = 7;
                        $message = "Debe ingresar cantidad en al menos una materia prima";
                        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
                        return;
                    }

                    // Guardamos cabecera + detalles + stock en transacción
                    $result = $this->movimiento->guardar_movimiento_completo(
                        'NUEVO',
                        [
                            'movimiento_tipo'  => $_POST['movimiento_tipo'],
                            'movimiento_fecha' => $_POST['movimiento_fecha'],
                            'movimiento_hora'  => $_POST['movimiento_hora'],
                            'movimiento_estado' => 1,
                            'id_usuario'       => $id_usuario,
                            'id_proveedor'      => !empty($_POST['id_proveedor']) ? $_POST['id_proveedor'] : null,
                        ],
                        $detalles
                    );
                }
            } else {
                $result  = 6;
                $message = "Integridad de datos fallida. Algún parámetro se está enviando mal";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }
    public function guardar_edicion_movimiento() {
        $result  = 2;
        $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_movimiento',    'POST', true, $ok_data, 11, 'numero', 0);
            $ok_data = $this->validar->validar_parametro('movimiento_tipo',  'POST', true, $ok_data, 10, 'texto',  0);
            $ok_data = $this->validar->validar_parametro('movimiento_fecha', 'POST', true, $ok_data, 10, 'fecha',  'fecha');
            $ok_data = $this->validar->validar_parametro('movimiento_hora',  'POST', true, $ok_data, 5,  'texto',  0);

            if ($ok_data) {
                if (empty($_POST['id_materia_prima']) || !is_array($_POST['id_materia_prima'])) {
                    $result  = 6;
                    $message = "No se recibieron las materias primas";
                } else {
                    $detalles = [];
                    foreach ($_POST['id_materia_prima'] as $id_mp) {
                        $cantidad = isset($_POST['cantidad_mp' . $id_mp])
                            ? floatval($_POST['cantidad_mp' . $id_mp]) : 0;
                        if ($cantidad <= 0) {
                            $result  = 7;
                            $message = "Todas las cantidades deben ser mayores a 0";
                            echo json_encode(array("result" => array("code" => $result, "message" => $message)));
                            return;
                        }
                        $detalles[] = [
                            'id_materia_prima' => (int) $id_mp,
                            'detalle_cantidad' => $cantidad
                        ];
                    }

                    $result = $this->movimiento->guardar_movimiento_completo(
                        'EDITAR',
                        [
                            'id_movimiento'    => $_POST['id_movimiento'],
                            'movimiento_tipo'  => $_POST['movimiento_tipo'],
                            'movimiento_fecha' => $_POST['movimiento_fecha'],
                            'movimiento_hora'  => $_POST['movimiento_hora'],
                            'movimiento_estado' => 1,
                            'id_proveedor'      => !empty($_POST['id_proveedor']) ? $_POST['id_proveedor'] : null,
                        ],
                        $detalles
                    );
                }
            } else {
                $result  = 6;
                $message = "Integridad de datos fallida. Algún parámetro se está enviando mal";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }
    public function eliminar_movimiento() {
        $result  = 2;
        $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_movimiento', 'POST', true, $ok_data, 11, 'numero', 0);

            if ($ok_data) {
                $result = $this->movimiento->eliminar_movimiento($_POST['id_movimiento']);
            } else {
                $result  = 6;
                $message = "Integridad de datos fallida. Algún parámetro se está enviando mal";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }
    public function filtrar_compras() {
        $result     = 2;
        $movimientos = [];
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('desde', 'POST', true,  $ok_data, 10, 'fecha', 'fecha');
            $ok_data = $this->validar->validar_parametro('hasta', 'POST', true,  $ok_data, 10, 'fecha', 'fecha');
            $ok_data = $this->validar->validar_parametro('id_proveedor', 'POST', false, $ok_data, 11, 'numero', 0);

            if ($ok_data) {
                $id_proveedor = !empty($_POST['id_proveedor']) ? $_POST['id_proveedor'] : null;
                $movimientos  = $this->movimiento->listar_movimientos_filtro(
                    $_POST['desde'],
                    $_POST['hasta'],
                    $id_proveedor
                );
                $result = 1;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        echo json_encode(array("result" => array(
            "code"        => $result,
            "movimientos" => $movimientos
        )));
    }
}