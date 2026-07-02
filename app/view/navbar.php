<?php
/**
 * Created by PhpStorm
 * User: CESARJOSE39
 * Date: 14/10/2020
 * Time: 21:48
 */
?>
<body id="page-top">
<style>
.sidebar-item-active > a.nav-link {
    font-weight: 700 !important;
    background: rgba(255,255,255,0.15) !important;
    border-left: 3px solid rgba(255,255,255,0.7);
}
/* Badges rectangulares en todo el sistema */
.badge { border-radius: 3px !important; }
/* Opción activa en sidebar */
a.collapse-item.active-option {
    font-weight: 700;
    color: #4e73df !important;
    background: #eaecf4 !important;
    border-left: 3px solid #4e73df;
}
/* Mini-calendario sidebar */
#sidebar-calendar { padding: 0 12px 10px; }
#sidebar-calendar table { width:100%; border-collapse:collapse; font-size:10px; color:rgba(255,255,255,0.65); }
#sidebar-calendar th { text-align:center; padding:2px 0; color:rgba(255,255,255,0.5); font-weight:600; }
#sidebar-calendar td { text-align:center; padding:2px 1px; }
#sidebar-calendar td.cal-today {
    background:rgba(255,255,255,0.25);
    border-radius:50%;
    font-weight:700;
    color:#fff;
    width:20px; height:20px;
    display:inline-flex; align-items:center; justify-content:center;
}
#sidebar-calendar td { width:20px; height:20px; }
#sidebar-date-info { text-align:center; padding:6px 12px 4px; color:rgba(255,255,255,0.85); }
#sidebar-date-info .fecha-dia { font-size:11px; font-weight:600; color:#fff; line-height:1.4; }
#sidebar-date-info .fecha-semana { font-size:10px; color:rgba(255,255,255,0.6); }
</style>
<!-- Modal Restablecer Contraseña-->
<div class="modal fade" id="ContrasenhaUsuario" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cambiar Contraseña</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="col-form-label">Nueva Contraseña</label>
                                <input class="form-control" type="password" id="contra1p" maxlength="16" placeholder="Ingrese Información...">
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="form-group">
                                <label class="col-form-label">Repetir Contraseña</label>
                                <input class="form-control" type="password" id="contra2p"  maxlength="16" placeholder="Ingrese Información...">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fa fa-close fa-sm text-white-50"></i> Cerrar</button>
                <button type="button" class="btn btn-success" id="btn-nueva_contra" onclick="guardar_contrasenha()"><i class="fa fa-save fa-sm text-white-50"></i> Guardar</button>
            </div>
        </div>
    </div>
</div>
<!-- Modal Editar Usuario-->
<div class="modal fade" id="DatosUsuario" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel1">Editar Usuario Personal</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form enctype="multipart/form-data" method="post" id="editarDatosDelUsuario">
                <div class="modal-body">
                    <div class="container-fluid">
                        <div id="usuario">
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label class="col-form-label">Usuario</label>
                                        <input class="form-control" type="text" id="usuario_nicknamep" name="usuario_nicknamep" value="<?= $this->encriptar->desencriptar($_SESSION['_n'],_FULL_KEY_)?>" maxlength="16" placeholder="Ingrese Información...">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label class="col-form-label">Email</label>
                                        <input class="form-control" type="text" id="usuario_emailp" name="usuario_emailp" value="<?= $this->encriptar->desencriptar($_SESSION['u_e'],_FULL_KEY_)?>" maxlength="40" placeholder="Ingrese Información...">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label class="col-form-label">Foto de Perfil</label>
                                        <input class="form-control" type="file" id="usuario_imagenp" name="usuario_imagenp" placeholder="Ingrese Información...">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fa fa-close fa-sm text-white-50"></i> Cerrar</button>
                    <button type="submit" class="btn btn-success" id="btn-editar-usuario-datos"><i class="fa fa-save fa-sm text-white-50"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Modal Editar Persona-->
<div class="modal fade" id="editarPersonaDatos" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Editar Datos Personales</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form enctype="multipart/form-data" method="post" id="gestionarInfoDatosPersona">
                <div class="modal-body">
                    <div class="container-fluid">
                        <div id="persona">
                            <div class="row">
                                <div class="col-lg-12">
                                    <div class="form-group">
                                        <label class="col-form-label">Nombre Persona</label>
                                        <input class="form-control" type="text" id="persona_nombrep" name="persona_nombrep" value="<?= $this->encriptar->desencriptar($_SESSION['p_n'],_FULL_KEY_)?>" maxlength="20" placeholder="Ingrese Información...">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="col-form-label">Apellido Paterno</label>
                                        <input class="form-control" type="text" id="persona_apellido_paternop" name="persona_apellido_paternop" value="<?= $this->encriptar->desencriptar($_SESSION['p_p'],_FULL_KEY_)?>" maxlength="30" placeholder="Ingrese Información...">
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="col-form-label">Apellido Materno</label>
                                        <input class="form-control" type="text" id="persona_apellido_maternop" name="persona_apellido_maternop" value="<?= $this->encriptar->desencriptar($_SESSION['p_m'],_FULL_KEY_)?>" maxlength="30" placeholder="Ingrese Información...">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="col-form-label">Fecha de Nacimiento</label>
                                        <input class="form-control" type="date" id="persona_nacimientop" name="persona_nacimientop" value="<?= $this->encriptar->desencriptar($_SESSION['p_nc'],_FULL_KEY_)?>" maxlength="30" placeholder="Ingrese Información...">
                                    </div>
                                </div>
                                <div class="col-lg-6">
                                    <div class="form-group">
                                        <label class="col-form-label">Número de Teléfono</label>
                                        <input class="form-control" type="text" id="persona_telefonop" value="<?= $this->encriptar->desencriptar($_SESSION['p_t'],_FULL_KEY_)?>" onkeyup="return validar_numeros(this.id)" name="persona_telefonop" maxlength="30" placeholder="Ingrese Información...">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fa fa-close fa-sm text-white-50"></i> Cerrar</button>
                    <button type="submit" class="btn btn-success" id="btn-editar-persona-datos"><i class="fa fa-save fa-sm text-white-50"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<!-- Page Wrapper -->
<div id="wrapper">
    <!-- Sidebar -->
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
        <!-- Sidebar - Brand -->
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= _SERVER_;?>">
            <img src="<?= _SERVER_ ?>media/PVC-LOGO2.png" alt="" width="140">
        </a>
        <hr class="sidebar-divider my-0">
        <?php
        //Variable usada como correlativo
        $raioz = 1;
        //Listamos las restricciones de opciones para el rol del usuario
        $restricciones = $this->nav->listar_restricciones($this->encriptar->desencriptar($_SESSION['ru'],_FULL_KEY_));
        foreach ($navs as $nav){
            //Clases necesarias para mostrar en el navbar
            $nav_link = "nav-link collapsed";
            $aria_expanded = "false";
            $collapse = "collapse";
            $es_nav_activo = false;
            //Validamos si es controlador en el que estamos ingresando
            if($nav->menu_controlador == $_SESSION['controlador']){
                $nav_link = "nav-link";
                $aria_expanded = "true";
                $collapse = "collapse show";
                $es_nav_activo = true;
                $_SESSION['controlador'] = $nav->menu_nombre;
                $_SESSION['icono'] = $nav->menu_icono;
                //Obtener el Nombre del Controlador y de la Funcion
                $name = $this->nav->listar_nombre_opcion($_SESSION['controlador'], $_SESSION['accion']);
                (isset($name->opcion_nombre)) ? $_SESSION['accion'] = $name->opcion_nombre : $_SESSION['accion'] = "";
                //Despues procedemos a llenar las las opciones del menú
            }?>
            <li class="nav-item <?= ($nav_link === 'nav-link') ? 'sidebar-item-active' : ''; ?>">
                <a class="<?= $nav_link;?>" href="#" data-toggle="collapse" data-target="#collapseMenu<?= $raioz;?>" aria-expanded="<?= $aria_expanded;?>" aria-controls="collapseMenu<?= $raioz;?>">
                    <i class="<?= $nav->menu_icono;?>"></i>
                    <span><?= $nav->menu_nombre;?></span>
                </a>
                <div id="collapseMenu<?= $raioz;?>" class="<?= $collapse;?>" aria-labelledby="headingMenu<?= $raioz;?>" data-parent="#accordionSidebar">
                    <div class="bg-white py-2 collapse-inner rounded">

                        <?php
                        $option = $this->nav->listar_opciones($nav->id_menu);
                        foreach ($option as $o){
                            //Validamos si la opcion no tiene restriccion por rol
                            $mostrar = true;
                            foreach ($restricciones as $r){
                                //Si entra al if, quiere decir que la opcion esta restringida para el rol del usuario
                                if($r->id_opcion == $o->id_opcion){
                                    //Si entra aquí, quiere decir que el usuario no puede acceder a la opción especificada
                                    $mostrar = false;
                                }
                            }
                            if($mostrar){
                                $active_opt = ($es_nav_activo && $o->opcion_nombre == $_SESSION['accion']) ? 'active-option' : '';
                                ?>
                                <a class="collapse-item <?= $active_opt; ?>" href="<?= _SERVER_. $nav->menu_controlador . '/'. $o->opcion_funcion;?>"><?= $o->opcion_nombre;?></a>
                                <?php
                            }
                        }
                        ?>
                    </div>
                </div>
            </li>
            <?php
            $raioz++;
        }
        ?>
        <!-- Divider -->
        <hr class="sidebar-divider d-none d-md-block">

        <?php
        /* ── Fecha y mini-calendario ── */
        $dias_es   = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
        $meses_es  = ['','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
        $hoy_d     = (int)date('j');
        $hoy_m     = (int)date('n');
        $hoy_y     = (int)date('Y');
        $semana_n  = (int)date('W');
        $dia_sem   = $dias_es[(int)date('w')];
        $mes_nom   = $meses_es[$hoy_m];
        // Construir grilla del mes
        $primer_dow = (int)date('N', mktime(0,0,0,$hoy_m,1,$hoy_y)); // 1=Lun, 7=Dom
        $dias_mes   = (int)date('t', mktime(0,0,0,$hoy_m,1,$hoy_y));
        $celdas = array_merge(array_fill(0, $primer_dow - 1, 0), range(1, $dias_mes));
        while (count($celdas) % 7 !== 0) $celdas[] = 0;
        $semanas_cal = array_chunk($celdas, 7);
        ?>

        <!-- Fecha actual y número de semana -->
        <div id="sidebar-date-info" class="d-none d-md-block">
            <div class="fecha-dia"><?= $dia_sem ?>, <?= $hoy_d ?> de <?= $mes_nom ?> <?= $hoy_y ?></div>
            <div class="fecha-semana">Semana <?= $semana_n ?></div>
        </div>

        <!-- Mini-calendario -->
        <div id="sidebar-calendar" class="d-none d-md-block">
            <table>
                <thead>
                    <tr><th>Lu</th><th>Ma</th><th>Mi</th><th>Ju</th><th>Vi</th><th>Sá</th><th>Do</th></tr>
                </thead>
                <tbody>
                <?php foreach ($semanas_cal as $sem_fila): ?>
                    <tr>
                    <?php foreach ($sem_fila as $nd): ?>
                        <?php if ($nd === 0): ?>
                            <td></td>
                        <?php elseif ($nd === $hoy_d): ?>
                            <td><span style="display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;background:rgba(255,255,255,0.3);border-radius:50%;font-weight:700;color:#fff;"><?= $nd ?></span></td>
                        <?php else: ?>
                            <td><?= $nd ?></td>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Sidebar Toggler (Sidebar) -->
        <div class="text-center d-none d-md-inline">
            <button class="rounded-circle border-0" id="sidebarToggle"></button>
        </div>
    </ul>
    <!-- End of Sidebar -->
    <!-- Content Wrapper -->
    <div id="content-wrapper" class="d-flex flex-column">
        <!-- Main Content -->
        <div id="content">
            <!-- Topbar -->
            <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                <!-- Sidebar Toggle (Topbar) -->
                <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                    <i class="fa fa-bars"></i>
                </button>
                <!-- Topbar Navbar -->
                <ul class="navbar-nav ml-auto">
                    <?php
                    /* ── Stock de tubos en topbar ── */
                    $stock_nav_raw = $this->nav->listar_stock_tubo();
                    $stock_nav_agrupado = [];
                    foreach ($stock_nav_raw as $sn) {
                        $stock_nav_agrupado[$sn->id_tipo_tubo]['nombre']      = $sn->tipo_tubo_nombre;
                        $stock_nav_agrupado[$sn->id_tipo_tubo]['descripcion'] = $sn->tipo_tubo_descripcion;
                        $stock_nav_agrupado[$sn->id_tipo_tubo]['medidas'][]   = $sn;
                    }
                    $color_map_nav = [
                        'SAL' => ['bg'=>'#ffd6d6','border'=>'#e57373','text'=>'#c62828'],
                        'SAP' => ['bg'=>'#d6eeff','border'=>'#64b5f6','text'=>'#1565c0'],
                        'SEL' => ['bg'=>'#d6dcff','border'=>'#7986cb','text'=>'#283593'],
                    ];
                    ?>
                    <li class="nav-item d-none d-lg-flex align-items-center mx-2">
                        <div style="display:flex;align-items:flex-start;gap:10px;font-size:11px;line-height:1.3;">
                            <?php foreach ($stock_nav_agrupado as $id_tipo_nav => $grupo_nav):
                                $nombre_nav = $grupo_nav['nombre'];
                                $col_nav    = $color_map_nav[$nombre_nav] ?? ['bg'=>'#f5f5f5','border'=>'#bdbdbd','text'=>'#424242'];
                            ?>
                            <div style="background:<?= $col_nav['bg']; ?>;border:1px solid <?= $col_nav['border']; ?>;border-radius:5px;padding:4px 7px;min-width:70px;">
                                <div style="font-weight:700;color:<?= $col_nav['text']; ?>;margin-bottom:2px;font-size:10px;letter-spacing:.5px;">
                                    <?= $nombre_nav; ?>
                                </div>
                                <?php foreach ($grupo_nav['medidas'] as $mn): ?>
                                <div style="display:flex;justify-content:space-between;gap:6px;color:<?= $mn->stock_cantidad > 0 ? $col_nav['text'] : '#e53935'; ?>;">
                                    <span><?= $mn->medida_valor; ?></span>
                                    <span style="font-weight:700;"><?= number_format($mn->stock_cantidad); ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($stock_nav_agrupado)): ?>
                            <span class="text-muted">Sin stock</span>
                            <?php endif; ?>
                        </div>
                    </li>
                    <div class="topbar-divider d-none d-sm-block"></div>
                    <!-- Nav Item - User Information -->
                    <li class="nav-item dropdown no-arrow">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?= $this->encriptar->desencriptar($_SESSION['p_n'],_FULL_KEY_);?></span>
                            <img class="img-profile rounded-circle" src="<?= _SERVER_ . $this->encriptar->desencriptar($_SESSION['u_i'],_FULL_KEY_);?>">
                        </a>
                        <!-- Dropdown - User Information -->
                        <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
                            <a class="dropdown-item" data-toggle="modal" data-target="#editarPersonaDatos" >
                                <i class="fa fa-user fa-sm fa-fw mr-2 text-gray-400"></i>
                                Datos Personales
                            </a>
                            <a class="dropdown-item" data-toggle="modal" data-target="#DatosUsuario">
                              <i class="fa fa-pencil-square-o fa-sm fa-fw mr-2 text-gray-400"></i>
                                Nombre de Usuario
                            </a>
                            <a class="dropdown-item" data-toggle="modal" data-target="#ContrasenhaUsuario">
                                <i class="fa fa-cogs fa-sm fa-fw mr-2 text-gray-400"></i>
                                Contraseña
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="<?= _SERVER_;?>Admin/finalizar_sesion">
                                <i class="fa fa-sign-out fa-sm fa-fw mr-2 text-gray-400"></i>
                                Cerrar Sesión
                            </a>
                            <!--<a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                            <i class="fa fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                            Logout
                          </a>-->
                        </div>
                    </li>
                </ul>
            </nav>
            <!-- End of Topbar -->