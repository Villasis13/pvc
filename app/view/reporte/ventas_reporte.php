<?php /** Vista Reporte de Ventas */ ?>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fa fa-shopping-cart text-primary"></i> Reporte de Ventas
        </h1>
    </div>

    <!-- Filtros -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filtros</h6>
        </div>
        <div class="card-body">
            <div class="row align-items-end">
                <div class="col-lg-3">
                    <label class="small font-weight-bold">Tipo de Informe</label>
                    <select class="form-control form-control-sm" id="tipo_reporte_vtas"
                            onchange="cambiar_tipo_reporte_vtas()">
                        <option value="1" selected>INFORME GENERAL DE VENTAS</option>
                        <option value="2">RESUMEN SEMANAL</option>
                    </select>
                </div>
                <div class="col-lg-2">
                    <label class="small font-weight-bold">Filtrar por</label>
                    <select class="form-control form-control-sm" id="tipo_filtro_vtas"
                            onchange="cambiar_tipo_filtro_vtas()">
                        <option value="dias" selected>Días</option>
                        <option value="semana">Semana</option>
                        <option value="meses">Meses</option>
                    </select>
                </div>
                <!-- Días -->
                <div class="col-lg-4" id="filtro_dias_vtas">
                    <div class="row">
                        <div class="col-6">
                            <label class="small font-weight-bold">Desde</label>
                            <input type="date" class="form-control form-control-sm" id="fi_vtas">
                        </div>
                        <div class="col-6">
                            <label class="small font-weight-bold">Hasta</label>
                            <input type="date" class="form-control form-control-sm" id="ff_vtas">
                        </div>
                    </div>
                </div>
                <!-- Semana -->
                <div class="col-lg-4" id="filtro_semana_vtas" style="display:none;">
                    <label class="small font-weight-bold">Número de Semana (1-53)</label>
                    <input type="number" class="form-control form-control-sm" id="num_semana_vtas"
                           min="1" max="53" value="<?= date('W'); ?>" style="max-width:120px;"
                           onchange="buscar_vtas_con_filtro()">
                </div>
                <!-- Meses -->
                <div class="col-lg-4" id="filtro_meses_vtas" style="display:none;">
                    <div class="row">
                        <div class="col-6">
                            <label class="small font-weight-bold">Mes Inicio</label>
                            <select class="form-control form-control-sm" id="mes_ini_vtas">
                                <?php for ($m=1;$m<=12;$m++): ?><option value="<?=$m;?>" <?= $m==date('n')?'selected':''; ?>><?= date('F', mktime(0,0,0,$m,1)); ?></option><?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="small font-weight-bold">Mes Fin</label>
                            <select class="form-control form-control-sm" id="mes_fin_vtas">
                                <?php for ($m=1;$m<=12;$m++): ?><option value="<?=$m;?>" <?= $m==date('n')?'selected':''; ?>><?= date('F', mktime(0,0,0,$m,1)); ?></option><?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
<script>
function cambiar_tipo_filtro_vtas(){var t=$('#tipo_filtro_vtas').val();$('#filtro_dias_vtas,#filtro_semana_vtas,#filtro_meses_vtas').hide();if(t==='dias')$('#filtro_dias_vtas').show();if(t==='semana')$('#filtro_semana_vtas').show();if(t==='meses')$('#filtro_meses_vtas').show();}
function cambiar_tipo_reporte_vtas(){
    var es_semanal = $('#tipo_reporte_vtas').val() === '2';
    if (es_semanal) {
        $('#tipo_filtro_vtas').val('semana').prop('disabled', true);
    } else {
        $('#tipo_filtro_vtas').prop('disabled', false);
    }
    cambiar_tipo_filtro_vtas();
    buscar_vtas_con_filtro();
}
function semana_a_fechas_vtas(a,s){var d=new Date(a,0,1+(s-1)*7),dow=d.getDay();if(dow===0)dow=7;d.setDate(d.getDate()+1-dow);var f=new Date(d);f.setDate(f.getDate()+6);return{inicio:d.toISOString().slice(0,10),fin:f.toISOString().slice(0,10)};}
function buscar_vtas_con_filtro(){var t=$('#tipo_filtro_vtas').val(),a=new Date().getFullYear();if(t==='semana'){var s=parseInt($('#num_semana_vtas').val())||1,d=semana_a_fechas_vtas(a,s);$('#fi_vtas').val(d.inicio);$('#ff_vtas').val(d.fin);}else if(t==='meses'){var mi=parseInt($('#mes_ini_vtas').val()),mf=parseInt($('#mes_fin_vtas').val());$('#fi_vtas').val(a+'-'+String(mi).padStart(2,'0')+'-01');var ul=new Date(a,mf,0).getDate();$('#ff_vtas').val(a+'-'+String(mf).padStart(2,'0')+'-'+ul);}cargar_ventas_reporte();}
$(function(){var h=new Date(),a=h.getFullYear(),m=String(h.getMonth()+1).padStart(2,'0'),d=String(h.getDate()).padStart(2,'0');$('#fi_vtas').val(a+'-'+m+'-'+d);$('#ff_vtas').val(a+'-'+m+'-'+d);});
</script>
                <div class="col-lg-3">
                    <label class="small font-weight-bold">Cliente</label>
                    <select class="form-control form-control-sm" id="fil_cliente_vtas">
                        <option value="">— Todos los clientes —</option>
                        <?php foreach ($clientes as $cl): ?>
                            <option value="<?= $cl->id_cliente; ?>">
                                <?= htmlspecialchars($cl->cliente_label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2">
                    <label class="small font-weight-bold">Tipo de Tubo</label>
                    <select class="form-control form-control-sm" id="fil_tipo_vtas">
                        <option value="">— Todos —</option>
                        <?php foreach ($tipos_tubo as $tt): ?>
                            <option value="<?= $tt->id_tipo_tubo; ?>">
                                <?= htmlspecialchars($tt->tipo_tubo_nombre); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-1">
                    <button class="btn btn-primary btn-block btn-sm" onclick="buscar_vtas_con_filtro()">
                        <i class="fa fa-search"></i>
                    </button>
                </div>
            </div>
            <div class="row mt-2" id="btns_descarga_vtas" style="display:none;">
                <div class="col-lg-12 text-right">
                    <form id="form_vtas_pdf" method="get"
                          action="<?= _SERVER_; ?>api.php"
                          target="_blank" style="display:inline;">
                        <input type="hidden" name="c" value="Reporte">
                        <input type="hidden" name="a" value="descargar_ventas_pdf">
                        <input type="hidden" name="fecha_inicio"  id="vtas_pdf_fi">
                        <input type="hidden" name="fecha_fin"     id="vtas_pdf_ff">
                        <input type="hidden" name="id_cliente"    id="vtas_pdf_cli">
                        <input type="hidden" name="id_tipo_tubo"  id="vtas_pdf_tipo">
                        <input type="hidden" name="tipo_filtro"   id="vtas_pdf_tipo_filtro">
                        <input type="hidden" name="num_semana"    id="vtas_pdf_num_semana">
                        <input type="hidden" name="tipo_reporte"  id="vtas_pdf_tipo_reporte">
                        <button type="submit" class="btn btn-danger btn-sm mr-1">
                            <i class="fa fa-file-pdf-o"></i> Descargar PDF
                        </button>
                    </form>
                    <form id="form_vtas_excel" method="post"
                          action="<?= _SERVER_; ?>api.php?c=Reporte&a=descargar_ventas_excel"
                          target="_blank" style="display:inline;">
                        <input type="hidden" name="fecha_inicio"  id="vtas_excel_fi">
                        <input type="hidden" name="fecha_fin"     id="vtas_excel_ff">
                        <input type="hidden" name="id_cliente"    id="vtas_excel_cli">
                        <input type="hidden" name="id_tipo_tubo"  id="vtas_excel_tipo">
                        <input type="hidden" name="num_semana"    id="vtas_excel_num_semana">
                        <input type="hidden" name="tipo_reporte"  id="vtas_excel_tipo_reporte">
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fa fa-file-excel-o"></i> Descargar Excel
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Resultados -->
    <div id="contenido_ventas_reporte">
        <div class="alert alert-light text-center">
            <small class="text-muted"><i class="fa fa-arrow-up"></i> Configure los filtros y haga clic en buscar</small>
        </div>
    </div>
</div>
</div>

<script src="<?= _SERVER_ . _JS_; ?>reporte_ventas.js?v=<?= time(); ?>"></script>
<script src="<?= _SERVER_ . _JS_; ?>domain.js?v=<?= time(); ?>"></script>

<script>
    $("#fil_cliente_vtas").select2();
</script>
