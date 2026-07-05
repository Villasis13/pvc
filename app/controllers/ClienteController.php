<?php
require 'app/models/Cliente.php';
require 'app/models/Proveedor.php';
require 'app/models/Vendedor.php';
require 'app/models/Builder.php';
class ClienteController{
    private $cliente;
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;
    private $builder;
    private $proveedor;
    private $vendedor;
    public function __construct()
    {
        $this->cliente = new Cliente();
        $this->encriptar = new Encriptar();
        $this->log = new Log();
        $this->sesion = new Sesion();
        $this->validar = new Validar();
        $this->builder = new Builder();
        $this->proveedor = new Proveedor();
        $this->vendedor = new Vendedor();
    }

    // ── Funciones para Cliente ────────────────────────────────────────────────
    public function inicio(){
        try{
            //Llamamos a la clase del Navbar, que sólo se usa
            // en funciones para llamar vistas y la instaciamos
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            //Traemos los menus registrados
            $clientes = $this->cliente->listar_clientes_principal();
            $tipo_documento = $this->cliente->listar_tipo_documento();
            //Hacemos el require de los archivos a usar en las vistas
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'cliente/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            //En caso de errores insertamos el error generado y redireccionamos a la vista de inicio
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    public function imprimible_cliente(){
        try{
            //Llamamos a la clase del Navbar, que sólo se usa
            // en funciones para llamar vistas y la instaciamos
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            //Traemos los menus registrados
            $cliente = $this->cliente->listar_cliente_id($_GET['id']);
            //Hacemos el require de los archivos a usar en las vistas
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'cliente/imprimible_cliente.php';
        } catch (Throwable $e){
            //En caso de errores insertamos el error generado y redireccionamos a la vista de inicio
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    public function guardar_cliente() {
        $menu    = [];
        $result  = 2;
        $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_tipo_documento',        'POST', true,  $ok_data, 11,  'numero', 0);
            $ok_data = $this->validar->validar_parametro('cliente_numero_documento', 'POST', true,  $ok_data, 20,  'texto',  0);
            $ok_data = $this->validar->validar_parametro('cliente_tipo',             'POST', true,  $ok_data, 2,   'texto',  0);
            $ok_data = $this->validar->validar_parametro('cliente_direccion',        'POST', false, $ok_data, 200, 'texto',  0);
            $ok_data = $this->validar->validar_parametro('cliente_referencia',       'POST', false, $ok_data, 400, 'texto',  0);
            $ok_data = $this->validar->validar_parametro('cliente_ciudad',           'POST', false, $ok_data, 200, 'texto',  0);
            $ok_data = $this->validar->validar_parametro('cliente_telefono_1',       'POST', false, $ok_data, 30,  'texto',  0);
            $ok_data = $this->validar->validar_parametro('cliente_telefono_2',       'POST', false, $ok_data, 30,  'texto',  0);
            $ok_data = $this->validar->validar_parametro('cliente_comentarios',      'POST', false, $ok_data, 600, 'texto',  0);
            $ok_data = $this->validar->validar_parametro('id_cliente',               'POST', false, $ok_data, 11,  'numero', 0);

            if ($ok_data) {
                $microtime = microtime(true);

                $model = new Cliente();
                if (!empty($_POST['id_cliente'])) {
                    $model->id_cliente = $_POST['id_cliente'];
                }
                $model->cliente_nombre           = $_POST['cliente_nombre'];
                $model->cliente_apellidos        = $_POST['cliente_apellidos'];
                $model->id_tipo_documento        = $_POST['id_tipo_documento'];
                $model->cliente_numero_documento = $_POST['cliente_numero_documento'];
                $model->cliente_razon_social     = $_POST['cliente_razon_social'];
                $model->cliente_tipo             = $_POST['cliente_tipo'];
                $model->cliente_direccion        = $_POST['cliente_direccion'];
                $model->cliente_referencia       = $_POST['cliente_referencia'];
                $model->cliente_ciudad           = $_POST['cliente_ciudad'];
                $model->cliente_telefono_1       = $_POST['cliente_telefono_1'];
                $model->cliente_telefono_2       = $_POST['cliente_telefono_2'];
                $model->cliente_recomendacion    = $_POST['cliente_recomendacion'];
                $model->cliente_lugar_trabajo    = $_POST['cliente_lugar_trabajo'];
                $model->cliente_comentarios      = $_POST['cliente_comentarios'];
                $model->cliente_microtine        = $microtime;

                $result = $this->cliente->guardar_cliente($model);

                if ($result == 1) {

                    // ── Obtener id del cliente guardado ──────────────────────────
                    if (!empty($_POST['id_cliente'])) {
                        $id_cliente_guardado = $_POST['id_cliente'];
                    } else {
                        $clienteCreado       = $this->cliente->listarClienteCreada($microtime);
                        $id_cliente_guardado = $clienteCreado ? $clienteCreado->id_cliente : null;
                    }

                    // ── Sincronizar direcciones comerciales ──────────────────────
                    if ($id_cliente_guardado) {
                        $dir_ids    = $_POST['dir_id']    ?? [];
                        $dir_textos = $_POST['dir_texto'] ?? [];
                        $this->cliente->sincronizar_direcciones_comerciales(
                            $id_cliente_guardado,
                            $dir_ids,
                            $dir_textos
                        );
                    }

                    // ── Crear usuario solo si es cliente nuevo ───────────────────
                    /*if (empty($_POST['id_cliente']) && !empty($_POST['name_users'])) {
                        if ($id_cliente_guardado) {
                            $result = $this->builder->save("personas", array(
                                'persona_nombre'            => $_POST['cliente_razon_social'],
                                'persona_apellido_paterno'  => null,
                                'persona_apellido_materno'  => null,
                                'persona_nacimiento'        => null,
                                'persona_telefono'          => null,
                                'persona_creacion'          => date('Y-m-d H:i:s'),
                                'persona_modificacion'      => date('Y-m-d H:i:s'),
                                'person_codigo'             => $microtime,
                            ));

                            if ($result == 1) {
                                $personaCreado = $this->cliente->listarPersonaCreada($microtime);
                                if ($personaCreado) {
                                    $result = $this->builder->save("usuarios", array(
                                        'id_persona'               => $personaCreado->id_persona,
                                        'id_rol'                   => 6,
                                        'usuario_nickname'         => $_POST['name_users'],
                                        'usuario_contrasenha'      => password_hash(
                                            $_POST['cliente_numero_documento'],
                                            PASSWORD_BCRYPT
                                        ),
                                        'usuario_email'            => null,
                                        'usuario_imagen'           => null,
                                        'usuario_estado'           => 1,
                                        'usuario_creacion'         => date('Y-m-d H:i:s'),
                                        'usuario_ultimo_login'     => date('Y-m-d H:i:s'),
                                        'usuario_ultima_modificacion' => date('Y-m-d H:i:s'),
                                        'id_cliente'               => $id_cliente_guardado,
                                    ));
                                }
                            }
                        }
                    }*/
                }

            } else {
                $result  = 6;
                $message = "Integridad de datos fallida. Algún parámetro se está enviando mal";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message, "menu" => $menu)));
    }
    public function listar_cliente_por_id() {
        $cliente = [];
        try {
            $ok_data = $this->validar->validar_parametro('id_cliente', 'POST', true, true, 11, 'numero', 0);
            if ($ok_data) {
                $cliente = $this->cliente->listar_cliente($_POST['id_cliente']);
                if ($cliente) {
                    // ── NUEVO: agregar direcciones comerciales al objeto ──
                    $cliente->direcciones_comerciales =
                        $this->cliente->listar_direcciones_comerciales($_POST['id_cliente']);
                }
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        echo json_encode($cliente);
    }
    public function cambiarEstadoCliente(){
        try{
            $result = 2;
            $message = "";

            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_cli', 'POST',false,$ok_data,11,'numero',0);
            $ok_data = $this->validar->validar_parametro('estat', 'POST',false,$ok_data,11,'numero',0);
            if($ok_data){

                $this->builder->beginTransaction();

                $result = $this->builder->update("clientes", array(
                    'cliente_estado' => $_POST['estat'],
                ),array(
                    'id_cliente'=> $_POST['id_cli']
                ));

                if ($result == 1){
                    $result = 1;
                    $message = ($_POST['estat'] == 1) ? "Cliente activado correctamente." : "Cliente deshabilitado correctamente.";
                    $this->builder->commit();
                }else{
                    $this->builder->rollBack();
                    $message = "Ocurrió un error al cambiar el estado del cliente.";
                }
            }else{
                $message = "Integridad de datos fallida. Algún parametro se está enviando mal";
            }
        } catch (Exception $e){
            $this->builder->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
        echo json_encode(array("result" => array("code" => $result,'message'=>$message)));
    }
    public function listar_direcciones_por_cliente() {
        $code       = 2;
        $direcciones = [];
        try {
            $ok_data = $this->validar->validar_parametro('id_cliente', 'POST', true, true, 11, 'numero', 0);
            if ($ok_data) {
                $direcciones = $this->cliente->listar_direcciones_comerciales($_POST['id_cliente']);
                $code        = 1;
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
        }
        echo json_encode(array("code" => $code, "direcciones" => $direcciones));
    }



    // ── Funciones para Proveedor ────────────────────────────────────────────────
    public function proveedores(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            $proveedores = $this->proveedor->listar_proveedores();
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'cliente/proveedores.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            //En caso de errores insertamos el error generado y redireccionamos a la vista de inicio
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    public function guardar_nuevo_proveedor() {
        $result  = 2;
        $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('proveedor_ruc',          'POST', true,  $ok_data, 20,  'texto', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_razon_social', 'POST', true,  $ok_data, 150, 'texto', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_direccion',    'POST', false, $ok_data, 200, 'texto', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_telefono',     'POST', false, $ok_data, 20,  'texto', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_email',        'POST', false, $ok_data, 100, 'email', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_contacto',     'POST', false, $ok_data, 100, 'texto', 0);

            if ($ok_data) {
                // Validar duplicidad RUC
                if ($this->proveedor->validar_ruc($_POST['proveedor_ruc'])) {
                    $result  = 3;
                    $message = "Ya existe un proveedor con este RUC/DNI registrado";
                } else {
                    // Validar duplicidad Email (solo si no viene vacío)
                    if (!empty($_POST['proveedor_email']) && $this->proveedor->validar_email($_POST['proveedor_email'])) {
                        $result  = 4;
                        $message = "Ya existe un proveedor con este email registrado";
                    } else {
                        $model = new Proveedor();
                        $model->proveedor_ruc          = strtoupper(trim($_POST['proveedor_ruc']));
                        $model->proveedor_razon_social = trim($_POST['proveedor_razon_social']);
                        $model->proveedor_direccion    = $_POST['proveedor_direccion']  ?: null;
                        $model->proveedor_telefono     = $_POST['proveedor_telefono']   ?: null;
                        $model->proveedor_email        = $_POST['proveedor_email']      ?: null;
                        $model->proveedor_contacto     = $_POST['proveedor_contacto']   ?: null;
                        $model->proveedor_estado       = 1;
                        $result = $this->proveedor->guardar_proveedor($model);
                    }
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
    public function guardar_edicion_proveedor() {
        $proveedor = [];
        $result    = 2;
        $message   = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_proveedor',           'POST', true,  $ok_data, 11,  'numero', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_ruc',          'POST', true,  $ok_data, 20,  'texto', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_razon_social', 'POST', true,  $ok_data, 150, 'texto', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_direccion',    'POST', false, $ok_data, 200, 'texto', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_telefono',     'POST', false, $ok_data, 20,  'texto', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_email',        'POST', false, $ok_data, 100, 'email', 0);
            $ok_data = $this->validar->validar_parametro('proveedor_contacto',     'POST', false, $ok_data, 100, 'texto', 0);

            if ($ok_data) {
                // Validar duplicidad RUC excluyendo el registro actual
                if ($this->proveedor->validar_ruc_edicion($_POST['proveedor_ruc'], $_POST['id_proveedor'])) {
                    $result  = 3;
                    $message = "Ya existe un proveedor con este RUC/DNI registrado";
                } else {
                    if (!empty($_POST['proveedor_email']) && $this->proveedor->validar_email_edicion($_POST['proveedor_email'], $_POST['id_proveedor'])) {
                        $result  = 4;
                        $message = "Ya existe un proveedor con este email registrado";
                    } else {
                        $model = new Proveedor();
                        $model->id_proveedor           = $_POST['id_proveedor'];
                        $model->proveedor_ruc          = strtoupper(trim($_POST['proveedor_ruc']));
                        $model->proveedor_razon_social = trim($_POST['proveedor_razon_social']);
                        $model->proveedor_direccion    = $_POST['proveedor_direccion']  ?: null;
                        $model->proveedor_telefono     = $_POST['proveedor_telefono']   ?: null;
                        $model->proveedor_email        = $_POST['proveedor_email']      ?: null;
                        $model->proveedor_contacto     = $_POST['proveedor_contacto']   ?: null;
                        $model->proveedor_estado       = 1;
                        $result = $this->proveedor->guardar_proveedor($model);
                        if ($result == 1) {
                            $proveedor = $this->proveedor->listar_proveedor($_POST['id_proveedor']);
                        }
                    }
                }
            } else {
                $result  = 6;
                $message = "Integridad de datos fallida. Algún parámetro se está enviando mal";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message, "proveedor" => $proveedor)));
    }



    // ── Funciones para Vendedor ─────────────────────────────────────────────────
    public function vendedores(){
        try{
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            $vendedores = $this->vendedor->listar_vendedores();
            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'cliente/vendedores.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            //En caso de errores insertamos el error generado y redireccionamos a la vista de inicio
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }
    public function guardar_nuevo_vendedor() {
        $result  = 2;
        $message = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('vendedor_nombre', 'POST', true, $ok_data, 150, 'texto', 0);

            if ($ok_data) {
                if ($this->vendedor->validar_nombre(trim($_POST['vendedor_nombre']))) {
                    $result  = 3;
                    $message = "Ya existe un vendedor con este nombre registrado";
                } else {
                    $model = new Vendedor();
                    $model->vendedor_nombre = trim($_POST['vendedor_nombre']);
                    $model->vendedor_estado = 1;
                    $result = $this->vendedor->guardar_vendedor($model);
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
    public function guardar_edicion_vendedor() {
        $vendedor = [];
        $result   = 2;
        $message  = 'OK';
        try {
            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_vendedor',     'POST', true, $ok_data, 11,  'numero', 0);
            $ok_data = $this->validar->validar_parametro('vendedor_nombre', 'POST', true, $ok_data, 150, 'texto',  0);

            if ($ok_data) {
                if ($this->vendedor->validar_nombre_edicion(trim($_POST['vendedor_nombre']), $_POST['id_vendedor'])) {
                    $result  = 3;
                    $message = "Ya existe un vendedor con este nombre registrado";
                } else {
                    $model = new Vendedor();
                    $model->id_vendedor     = $_POST['id_vendedor'];
                    $model->vendedor_nombre = trim($_POST['vendedor_nombre']);
                    $model->vendedor_estado = 1;
                    $result = $this->vendedor->guardar_vendedor($model);
                    if ($result == 1) {
                        $vendedor = $this->vendedor->listar_vendedor($_POST['id_vendedor']);
                    }
                }
            } else {
                $result  = 6;
                $message = "Integridad de datos fallida. Algún parámetro se está enviando mal";
            }
        } catch (Exception $e) {
            $this->log->insertar($e->getMessage(), get_class($this) . '|' . __FUNCTION__);
            $message = $e->getMessage();
        }
        echo json_encode(array("result" => array("code" => $result, "message" => $message, "vendedor" => $vendedor)));
    }
    public function cambiarEstadoVendedor(){
        try{
            $result = 2;
            $message = "";

            $ok_data = true;
            $ok_data = $this->validar->validar_parametro('id_ven', 'POST',false,$ok_data,11,'numero',0);
            $ok_data = $this->validar->validar_parametro('estat', 'POST',false,$ok_data,11,'numero',0);
            if($ok_data){

                $this->builder->beginTransaction();

                $result = $this->builder->update("vendedores", array(
                    'vendedor_estado' => $_POST['estat'],
                ),array(
                    'id_vendedor'=> $_POST['id_ven']
                ));

                if ($result == 1){
                    $result = 1;
                    $message = ($_POST['estat'] == 1) ? "Vendedor activado correctamente." : "Vendedor deshabilitado correctamente.";
                    $this->builder->commit();
                }else{
                    $this->builder->rollBack();
                    $message = "Ocurrió un error al cambiar el estado del vendedor.";
                }
            }else{
                $message = "Integridad de datos fallida. Algún parametro se está enviando mal";
            }
        } catch (Exception $e){
            $this->builder->rollBack();
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
        }
        echo json_encode(array("result" => array("code" => $result,'message'=>$message)));
    }
}
