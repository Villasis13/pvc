<?php
/**
 * Created by PhpStorm
 * User: CESARJOSE39
 * Date: 17/09/2020
 * Time: 18:04
 */
//En caso el sistema sea consumido por app móviles, se puede inhabilitar
//el acceso a los WS por este medio
define('_MANTENIMIENTO_WS', 0);
//Si el sistema se encuentra en mantenimiento, habilitamos
//aqui para que nadie pueda acceder a la misma
define('_MANTENIMIENTO_WEB', 0);

//Variables globales de uso en todo el sistema
//Establecer Zona Horaria
date_default_timezone_set('America/Lima');
//Definicion de servidor del aplicativo
define('_SERVER_', 'http://127.0.0.1/pvc/');
//define('_SERVER_', 'https://intelligentprocessessac.com/intranet/');
//Definicion de variables para conexion de base de datos
define('_SERVER_DB_', '127.0.0.1');
define('_DB_', 'pvc_bd');
define('_USER_DB_', 'root');
define('_PASSWORD_DB_', '');
//define('_SERVER_DB_', 'localhost');
//define('_DB_', 'intelligentproce_0');
//define('_USER_DB_', 'intelligentproce_0');
//define('_PASSWORD_DB_', '7bS.pJ05]q');


//Definicion de clave de desencriptacion
define('_FULL_KEY_','ñklmqz');
//Titulo
define('_TITLE_', 'PVC');
//Rutas de Archivos
define('_STYLES_ALL_', 'styles/');
define('_STYLES_ADMIN_', 'styles/admin/');
define('_STYLES_LOGIN_', 'styles/login/');
define('_STYLES_INDEX_', 'styles/inicio/');
define('_ICON_', 'media/PVC-LOGO2.png');
define('_JS_','js/');
define('_VIEW_PATH_', 'app/view/');
define('_LIBS_', 'libs/');
//Tiempo de Cookies
//$tiempo_cookie = dias * horas * minutos * segundos;
define('_TIEMPO_COOKIE',1 * 24 * 60 * 60);
//Version
define('_VERSION_','0.1');
define('_MYSITE_','https://bufeotec.com');
// CREDENCIALES DE CORREO
define('_MAIL_HOST_','intelligentprocessessac.com');
define('_MAIL_PORT_','465');
define('_MAIL_USERNAME_','soporte@intelligentprocessessac.com');
define('_MAIL_PASSWORD_','wH{bU^.0Wv,O');
define('_MAIL_ENCRYPTION_','ssl');
// Manejo de Errores Personalizado de PHP a Try/Catch
function exception_error_handler($severidad, $mensaje, $fichero, $linea) {
    $cadena =  '[LEVEL]: ' . $severidad . ' IN ' . $fichero . ': ' . $linea . '[MESSAGGE]' . $mensaje . "\n";
    $log = new Log();
    $log->insertar($cadena, "Excepcion No Manejada");
    //echo $cadena;
}