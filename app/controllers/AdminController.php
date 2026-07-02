<?php
require 'app/models/Reporte.php';
require 'app/models/Contrato.php';
require 'app/models/Builder.php';
require 'app/models/ProcesoProductivo.php';
class AdminController{
    //Variables fijas para cada llamada al controlador
    private $reporte;
    private $sesion;
    private $encriptar;
    private $log;
    private $validar;
    private $contratos;
    private $builder;
    public function __construct()
    {
        //Instancias fijas para cada llamada al controlador
        $this->reporte = new Reporte();
        $this->encriptar = new Encriptar();
        $this->log = new Log();
        $this->sesion = new Sesion();
        $this->validar = new Validar();
        $this->contratos = new Contrato();
        $this->builder = new Builder();
    }
    //Vistas/Opciones
    //Vista de acceso al panel de inicio
    public function inicio(){
        try{
            //Llamamos a la clase del Navbar, que sólo se usa
            // en funciones para llamar vistas y la instaciamos
            $this->nav = new Navbar();
            $navs = $this->nav->listar_menus($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
            $id_rol             = $this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_);
            $dash_stock_tubos       = $this->reporte->dashboard_stock_tubos();
            $dash_stock_mp          = $this->reporte->dashboard_stock_materia_prima();
            $dash_produccion        = $this->reporte->dashboard_produccion_hoy();
            $dash_ventas            = $this->reporte->dashboard_ventas_hoy();
            $proceso_obj            = new ProcesoProductivo();
            $dash_procesos_pendientes = $proceso_obj->listar_procesos_pendientes();

            require _VIEW_PATH_ . 'header.php';
            require _VIEW_PATH_ . 'navbar.php';
            require _VIEW_PATH_ . 'admin/inicio.php';
            require _VIEW_PATH_ . 'footer.php';
        } catch (Throwable $e){
            //En caso de errores insertamos el error generado y redireccionamos a la vista de inicio
            $this->log->insertar($e->getMessage(), get_class($this).'|'.__FUNCTION__);
            echo "<script language=\"javascript\">alert(\"Error Al Mostrar Contenido. Redireccionando Al Inicio\");</script>";
            echo "<script language=\"javascript\">window.location.href=\"". _SERVER_ ."\";</script>";
        }
    }

    public function finalizar_sesion(){
        $this->sesion->finalizar_sesion();
    }
}

