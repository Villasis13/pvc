<?php /** Vista Reporte de Producción */ ?>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fa fa-industry text-primary"></i> Reporte de Producción
        </h1>
    </div>

    <!-- Filtros -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Filtros</h6>
        </div>
        <div class="card-body">
            <div class="row align-items-end mb-2">
                <div class="col-lg-3">
                    <label class="small font-weight-bold">Filtrar por</label>
                    <select class="form-control form-control-sm" id="tipo_filtro_prod"
                            onchange="cambiar_tipo_filtro_prod()">
                        <option value="dias" selected>Días</option>
                        <option value="semana">Semana</option>
                        <option value="meses">Meses</option>
                    </select>
                </div>
                <!-- Días -->
                <div class="col-lg-7" id="filtro_dias_prod">
                    <div class="row">
                        <div class="col-6">
                            <label class="small font-weight-bold">Desde</label>
                            <input type="date" class="form-control form-control-sm" id="fi_prod">
                        </div>
                        <div class="col-6">
                            <label class="small font-weight-bold">Hasta</label>
                            <input type="date" class="form-control form-control-sm" id="ff_prod">
                        </div>
                    </div>
                </div>
                <!-- Semana -->
                <div class="col-lg-7" id="filtro_semana_prod" style="display:none;">
                    <label class="small font-weight-bold">Número de Semana (1-53)</label>
                    <input type="number" class="form-control form-control-sm" id="num_semana_prod"
                           min="1" max="53" value="<?= date('W'); ?>" style="max-width:120px;">
                </div>
                <!-- Meses -->
                <div class="col-lg-7" id="filtro_meses_prod" style="display:none;">
                    <div class="row">
                        <div class="col-6">
                            <label class="small font-weight-bold">Mes Inicio</label>
                            <select class="form-control form-control-sm" id="mes_ini_prod">
                                <?php for ($m=1;$m<=12;$m++): ?>
                                <option value="<?=$m;?>" <?= $m==date('n')?'selected':''; ?>><?= date('F', mktime(0,0,0,$m,1)); ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="small font-weight-bold">Mes Fin</label>
                            <select class="form-control form-control-sm" id="mes_fin_prod">
                                <?php for ($m=1;$m<=12;$m++): ?>
                                <option value="<?=$m;?>" <?= $m==date('n')?'selected':''; ?>><?= date('F', mktime(0,0,0,$m,1)); ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2">
                    <button class="btn btn-primary btn-block btn-sm" onclick="buscar_prod_con_filtro()">
                        <i class="fa fa-search"></i> Buscar
                    </button>
                </div>
            </div>
<script>
function cambiar_tipo_filtro_prod() {
    var t = $('#tipo_filtro_prod').val();
    $('#filtro_dias_prod, #filtro_semana_prod, #filtro_meses_prod').hide();
    if (t === 'dias')   $('#filtro_dias_prod').show();
    if (t === 'semana') $('#filtro_semana_prod').show();
    if (t === 'meses')  $('#filtro_meses_prod').show();
}
function buscar_prod_con_filtro() {
    var t = $('#tipo_filtro_prod').val();
    var anio = new Date().getFullYear();
    if (t === 'dias') {
        // usa fi_prod y ff_prod directamente
    } else if (t === 'semana') {
        var semana = parseInt($('#num_semana_prod').val()) || 1;
        var d = semana_a_fechas(anio, semana);
        $('#fi_prod').val(d.inicio); $('#ff_prod').val(d.fin);
    } else if (t === 'meses') {
        var mi = parseInt($('#mes_ini_prod').val());
        var mf = parseInt($('#mes_fin_prod').val());
        $('#fi_prod').val(anio + '-' + String(mi).padStart(2,'0') + '-01');
        var ultimo = new Date(anio, mf, 0).getDate();
        $('#ff_prod').val(anio + '-' + String(mf).padStart(2,'0') + '-' + ultimo);
    }
    cargar_produccion();
}
function semana_a_fechas(anio, semana) {
    var d = new Date(anio, 0, 1 + (semana - 1) * 7);
    var dow = d.getDay(); if (dow === 0) dow = 7;
    d.setDate(d.getDate() + 1 - dow);
    var fin = new Date(d); fin.setDate(fin.getDate() + 6);
    return { inicio: d.toISOString().slice(0,10), fin: fin.toISOString().slice(0,10) };
}
$(function(){ var h = new Date(); var a=h.getFullYear(),m=String(h.getMonth()+1).padStart(2,'0'),d=String(h.getDate()).padStart(2,'0'); var hoy=a+'-'+m+'-'+d; $('#fi_prod').val(hoy); $('#ff_prod').val(hoy); });
</script>
            <div class="row mt-2" id="btns_descarga_prod" style="display:none;">
                <div class="col-lg-12 text-right">
                    <form id="form_prod_pdf" method="get"
                          action="<?= _SERVER_; ?>api.php"
                          target="_blank" style="display:inline;">
                        <input type="hidden" name="c" value="Reporte">
                        <input type="hidden" name="a" value="descargar_produccion_pdf">
                        <input type="hidden" name="fecha_inicio" id="prod_pdf_fi">
                        <input type="hidden" name="fecha_fin"    id="prod_pdf_ff">
                        <button type="submit" class="btn btn-danger btn-sm mr-1">
                            <i class="fa fa-file-pdf-o"></i> Descargar PDF
                        </button>
                    </form>
                    <form id="form_prod_excel" method="post"
                          action="<?= _SERVER_; ?>api.php?c=Reporte&a=descargar_produccion_excel"
                          target="_blank" style="display:inline;">
                        <input type="hidden" name="fecha_inicio" id="prod_excel_fi">
                        <input type="hidden" name="fecha_fin"    id="prod_excel_ff">
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fa fa-file-excel-o"></i> Descargar Excel
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Resultados -->
    <div id="contenido_produccion">
        <div class="alert alert-light text-center">
            <small class="text-muted"><i class="fa fa-arrow-up"></i> Configure los filtros y haga clic en "Buscar"</small>
        </div>
    </div>
</div>
</div>

<script src="<?= _SERVER_ . _JS_; ?>reporte_produccion.js?v=<?= time(); ?>"></script>
<script src="<?= _SERVER_ . _JS_; ?>domain.js?v=<?= time(); ?>"></script>
