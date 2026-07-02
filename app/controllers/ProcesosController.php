<?php
require 'app/models/Builder.php';
require 'app/models/Preproceso.php';
require 'app/models/ProcesoProductivo.php';

class ProcesosController{
    private $preproceso;
    private $proceso;
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;

    public function __construct() {
        $this->preproceso = new Preproceso();
        $this->encriptar  = new Encriptar();
        $this->log        = new Log();
        $this->sesion     = new Sesion();
        $this->validar    = new Validar();
        $this->proceso    = new ProcesoProductivo();
    }

    // ── Funciones para Preprocesos ────────────────────────────────────────────────
    public function preproceso() {
        try {
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus(
                $this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_)
            );
            $preprocesos    = $this->preproceso->listar_preprocesos();
            $materias_primas = $this->preproceso->listar_materias_primas();

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'procesos/preproceso.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            echo "<script>alert('Error Al Mostrar Contenido. Redireccionando Al Inicio');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }
    public function guardar_nuevo_preproceso() {
        $result  = 2;
        $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('preproceso_descripcion', 'POST', true,  $ok_data, 200, 'texto',  0);
            $ok_data = $this->validar->validar_parametro('preproceso_cantidad',    'POST', true,  $ok_data, 11,  'numero', 0);
            $ok_data = $this->validar->validar_parametro('preproceso_fecha',       'POST', true,  $ok_data, 10,  'fecha',  'fecha');
            $ok_data = $this->validar->validar_parametro('preproceso_hora',        'POST', true,  $ok_data, 5,   'texto',  0);
            $ok_data = $this->validar->validar_parametro('preproceso_estado',      'POST', true,  $ok_data, 1,   'numero', 0);

            if ($ok_data) {
                $model = new Preproceso();
                $model->id_usuario = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
                $model->id_materia_prima       = intval($_POST['id_materia_prima'] ?? Preproceso::ID_MP_RE);
                $model->preproceso_descripcion = trim($_POST['preproceso_descripcion']);
                $model->preproceso_cantidad = (float) $_POST['preproceso_cantidad'];
                $model->preproceso_fecha       = $_POST['preproceso_fecha'];
                $model->preproceso_hora        = $_POST['preproceso_hora'];
                $model->preproceso_estado      = $_POST['preproceso_estado'];
                $result = $this->preproceso->guardar_preproceso($model);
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
    public function guardar_edicion_preproceso() {
        $preproceso = [];
        $result     = 2;
        $message    = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_preproceso',          'POST', true, $ok_data, 11,  'numero', 0);
            $ok_data = $this->validar->validar_parametro('preproceso_descripcion', 'POST', true, $ok_data, 200, 'texto',  0);
            $ok_data = $this->validar->validar_parametro('preproceso_cantidad',    'POST', true, $ok_data, 11,  'numero', 0);
            $ok_data = $this->validar->validar_parametro('preproceso_fecha',       'POST', true, $ok_data, 10,  'fecha',  'fecha');
            $ok_data = $this->validar->validar_parametro('preproceso_hora',        'POST', true, $ok_data, 5,   'texto',  0);
            $ok_data = $this->validar->validar_parametro('preproceso_estado',      'POST', true, $ok_data, 1,   'numero', 0);

            if ($ok_data) {
                $model = new Preproceso();
                $model->id_preproceso          = $_POST['id_preproceso'];
                $model->id_materia_prima       = intval($_POST['id_materia_prima'] ?? Preproceso::ID_MP_RE);
                $model->preproceso_descripcion = trim($_POST['preproceso_descripcion']);
                $model->preproceso_cantidad = (float) $_POST['preproceso_cantidad'];
                $model->preproceso_fecha       = $_POST['preproceso_fecha'];
                $model->preproceso_hora        = $_POST['preproceso_hora'];
                $model->preproceso_estado      = $_POST['preproceso_estado'];
                $result = $this->preproceso->guardar_preproceso($model);
                if ($result == 1) {
                    $preproceso = $this->preproceso->listar_preproceso($_POST['id_preproceso']);
                }
            } else {
                $result  = 6;
                $message = "Integridad de datos fallida. Algún parámetro se está enviando mal";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message, "preproceso" => $preproceso)));
    }
    public function eliminar_preproceso() {
        $result  = 2;
        $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_preproceso', 'POST', true, $ok_data, 11, 'numero', 0);

            if ($ok_data) {
                $result = $this->preproceso->eliminar_preproceso($_POST['id_preproceso']);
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



    // ── Funciones para Proceso Productivo ────────────────────────────────────────────────
    public function proceso_productivo() {
        try {
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus(
                $this->encriptar->desencriptar($_SESSION['ru'], _FULL_KEY_)
            );
            $filtro_desde   = isset($_GET['desde']) && $_GET['desde'] ? $_GET['desde'] : date('Y-m-d');
            $filtro_hasta   = isset($_GET['hasta']) && $_GET['hasta'] ? $_GET['hasta'] : date('Y-m-d');
            $procesos       = $this->proceso->listar_procesos_rango($filtro_desde, $filtro_hasta);
            $tipos_tubo     = $this->proceso->listar_tipos_tubo();
            $medidas        = $this->proceso->listar_medidas();
            $stock_detalle  = $this->proceso->listar_stock_por_tipo_medida();
            $materias_primas = $this->proceso->listar_materias_primas();

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'procesos/proceso_productivo.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            echo "<script>alert('Error Al Mostrar Contenido. Redireccionando Al Inicio');</script>";
            echo "<script>window.location.href='" . _SERVER_ . "';</script>";
        }
    }
    public function guardar_nuevo_proceso() {
        $result = 2; $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('proceso_linea',          'POST', true, $ok_data, 1,  'numero', 0);
            $ok_data = $this->validar->validar_parametro('proceso_fecha',          'POST', true, $ok_data, 10, 'fecha',  'fecha');
            $ok_data = $this->validar->validar_parametro('proceso_hora_encendido', 'POST', true, $ok_data, 5,  'texto',  0);
            $ok_data = $this->validar->validar_parametro('proceso_hora_inicio',    'POST', true, $ok_data, 5,  'texto',  0);
            $ok_data = $this->validar->validar_parametro('proceso_hora_fin',       'POST', true, $ok_data, 5,  'texto',  0);

            if ($ok_data) {
                $detalles = $this->_armar_detalles_proceso();
                if ($detalles === false) {
                    $result = 7; $message = "Datos de detalle inválidos";
                }elseif ($detalles === 'duplicado') {
                    $result = 8; $message = "Hay detalles con el mismo Tipo de Tubo y Medida";
                } else {
                    $id_usuario = $this->encriptar->desencriptar($_SESSION['c_u'], _FULL_KEY_);
                    $cabecera = [
                        'proceso_linea'          => $_POST['proceso_linea'],
                        'proceso_fecha'          => $_POST['proceso_fecha'],
                        'proceso_hora_encendido' => $_POST['proceso_hora_encendido'],
                        'proceso_hora_inicio'    => $_POST['proceso_hora_inicio'],
                        'proceso_hora_fin'       => $_POST['proceso_hora_fin'],
                        'id_usuario'             => $id_usuario,
                    ];
                    $result = $this->proceso->guardar_proceso_completo('NUEVO', $cabecera, $detalles);
                }
            } else {
                $result = 6; $message = "Integridad de datos fallida";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }
    public function guardar_edicion_proceso() {
        $result = 2; $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_proceso',             'POST', true, $ok_data, 11, 'numero', 0);
            $ok_data = $this->validar->validar_parametro('proceso_linea',          'POST', true, $ok_data, 1,  'numero', 0);
            $ok_data = $this->validar->validar_parametro('proceso_fecha',          'POST', true, $ok_data, 10, 'fecha',  'fecha');
            $ok_data = $this->validar->validar_parametro('proceso_hora_encendido', 'POST', true, $ok_data, 5,  'texto',  0);
            $ok_data = $this->validar->validar_parametro('proceso_hora_inicio',    'POST', true, $ok_data, 5,  'texto',  0);
            $ok_data = $this->validar->validar_parametro('proceso_hora_fin',       'POST', true, $ok_data, 5,  'texto',  0);

            if ($ok_data) {
                $detalles = $this->_armar_detalles_proceso();
                if ($detalles === false) {
                    $result = 7; $message = "Datos de detalle inválidos";
                } else {
                    $cabecera = [
                        'id_proceso'             => $_POST['id_proceso'],
                        'proceso_linea'          => $_POST['proceso_linea'],
                        'proceso_fecha'          => $_POST['proceso_fecha'],
                        'proceso_hora_encendido' => $_POST['proceso_hora_encendido'],
                        'proceso_hora_inicio'    => $_POST['proceso_hora_inicio'],
                        'proceso_hora_fin'       => $_POST['proceso_hora_fin'],
                    ];
                    $result = $this->proceso->guardar_proceso_completo('EDITAR', $cabecera, $detalles);
                }
            } else {
                $result = 6; $message = "Integridad de datos fallida";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }
    public function obtener_proceso() {
        $result = 2; $proceso = [];
        try {
            $ok_data = $this->validar->validar_parametro('id_proceso', 'POST', true, true, 11, 'numero', 0);
            if ($ok_data) {
                $proceso = $this->proceso->obtener_proceso_completo($_POST['id_proceso']);
                $result  = $proceso ? 1 : 2;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        echo json_encode(array("result" => array("code" => $result, "proceso" => $proceso)));
    }
    public function confirmar_proceso() {
        $result = 2; $message = 'OK';
        try {
            $ok_data = $this->validar->validar_parametro('id_proceso', 'POST', true, true, 11, 'numero', 0);
            if ($ok_data) {
                $result = $this->proceso->confirmar_proceso($_POST['id_proceso']);
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }
    public function verificar_clave_proceso() {
        $result = 2; $message = 'OK';
        try {
            $clave_correcta = '123456780';
            $clave_enviada  = $_POST['clave'] ?? '';
            if ($clave_enviada === $clave_correcta) {
                // Revertir confirmación para permitir edición
                $ok_data = $this->validar->validar_parametro('id_proceso', 'POST', true, true, 11, 'numero', 0);
                if ($ok_data) {
                    $result = $this->proceso->revertir_confirmacion($_POST['id_proceso']);
                }
            } else {
                $result  = 3;
                $message = 'Clave incorrecta';
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }
    public function eliminar_proceso() {
        $result = 2; $message = 'OK';
        try {
            $ok_data = $this->validar->validar_parametro('id_proceso', 'POST', true, true, 11, 'numero', 0);
            if ($ok_data) {
                $result = $this->proceso->eliminar_proceso($_POST['id_proceso']);
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message)));
    }
    private function _armar_detalles_proceso() {
        $detalles     = [];
        $combinaciones = []; // ← para detectar duplicados

        if (empty($_POST['det_tipo']) || !is_array($_POST['det_tipo'])) return false;

        $total = count($_POST['det_tipo']);
        for ($i = 0; $i < $total; $i++) {
            $id_tipo       = intval($_POST['det_tipo'][$i]           ?? 0);
            $id_medida     = intval($_POST['det_medida'][$i]         ?? 0);
            $id_mp         = intval($_POST['det_materia_prima'][$i]  ?? 0);
            $cantidad      = intval($_POST['det_cantidad'][$i]       ?? 0);
            $cantidad_kg   = floatval($_POST['det_cantidad_kg'][$i]  ?? 0);
            $merma_kg      = floatval($_POST['det_merma_kg'][$i]     ?? 0);

            if ($id_tipo <= 0 || $id_medida <= 0 || $id_mp <= 0 || $cantidad <= 0 || $cantidad_kg <= 0) return false;

            // Validar duplicado tipo+medida
            $clave = $id_tipo . '_' . $id_medida;
            if (in_array($clave, $combinaciones)) {
                return 'duplicado'; // ← código especial para duplicado
            }
            $combinaciones[] = $clave;

            $detalles[] = [
                'id_tipo_tubo'        => $id_tipo,
                'id_medida'           => $id_medida,
                'id_materia_prima'    => $id_mp,
                'detalle_cantidad'    => $cantidad,
                'detalle_cantidad_kg' => $cantidad_kg,
                'detalle_merma_kg'    => $merma_kg,
            ];
        }

        return empty($detalles) ? false : $detalles;
    }
}
