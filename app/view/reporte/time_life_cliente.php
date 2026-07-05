<?php /** Vista Time Life Cliente */ ?>

<!-- Begin Page Content -->
<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fa fa-user-o text-primary"></i> Time Life Cliente
        </h1>
    </div>

    <!-- Filtros -->
    <div class="card shadow mb-3">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">Filtrar por Cliente y Fecha</h6>
            <small class="text-muted">— o seleccione directamente desde la tabla</small>
        </div>
        <div class="card-body py-2">
            <div class="row align-items-end">
                <div class="col-lg-4">
                    <label class="small font-weight-bold">Cliente</label>
                    <select class="form-control" id="sel_cliente_tl">
                        <option value="">-- Todos los clientes --</option>
                        <?php foreach ($clientes as $cl): ?>
                            <option value="<?= $cl->id_cliente; ?>">
                                <?= htmlspecialchars($cl->cliente_label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-2">
                    <label class="small font-weight-bold">Fecha Inicio</label>
                    <input type="date" class="form-control" id="tl_fecha_inicio" value="<?= date('Y-m-01'); ?>">
                </div>
                <div class="col-lg-2">
                    <label class="small font-weight-bold">Fecha Fin</label>
                    <input type="date" class="form-control" id="tl_fecha_fin" value="<?= date('Y-m-d'); ?>">
                </div>
                <div class="col-lg-2">
                    <button class="btn btn-primary btn-block" onclick="cargar_time_life()">
                        <i class="fa fa-search"></i> Filtrar
                    </button>
                </div>
                <div class="col-lg-2 text-right">
                    <button class="btn btn-secondary" onclick="limpiar_filtros_tl()">
                        <i class="fa fa-eraser"></i> Limpiar
                    </button>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-lg-12 text-right">
                    <div id="btns_descarga_tl" style="display:inline-block;display:none;">
                        <form id="form_tl_pdf" method="post"
                              action="<?= _SERVER_; ?>api.php?c=Reporte&a=descargar_time_life_pdf"
                              target="_blank" style="display:inline;">
                            <input type="hidden" name="id_cliente" id="tl_pdf_cliente">
                            <input type="hidden" name="fecha_inicio" id="tl_pdf_fecha_inicio">
                            <input type="hidden" name="fecha_fin" id="tl_pdf_fecha_fin">
                            <button type="submit" class="btn btn-danger btn-sm ml-1">
                                <i class="fa fa-file-pdf-o"></i> PDF
                            </button>
                        </form>
                        <form id="form_tl_excel" method="post"
                              action="<?= _SERVER_; ?>api.php?c=Reporte&a=descargar_time_life_excel"
                              target="_blank" style="display:inline;">
                            <input type="hidden" name="id_cliente" id="tl_excel_cliente">
                            <input type="hidden" name="fecha_inicio" id="tl_excel_fecha_inicio">
                            <input type="hidden" name="fecha_fin" id="tl_excel_fecha_fin">
                            <button type="submit" class="btn btn-success btn-sm ml-1">
                                <i class="fa fa-file-excel-o"></i> Excel
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Resultados -->
    <div id="contenido_time_life">
        <div class="text-center py-3">
            <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
            <div class="text-muted mt-2 small">Cargando resumen de clientes...</div>
        </div>
    </div>
</div>
</div>

<script src="<?= _SERVER_ . _JS_; ?>reporte_time_life.js?v=<?= time(); ?>"></script>
<script src="<?= _SERVER_ . _JS_; ?>domain.js?v=<?= time(); ?>"></script>

<script>
    $(function(){
        $("#sel_cliente_tl").select2();
        // Carga automática del resumen al abrir la página
        cargar_resumen_todos();
    });

    // Cuando el select cambia, carga el detalle automáticamente
    $('#sel_cliente_tl').on('change', function(){
        var v = $(this).val();
        if (v) cargar_time_life();
        else   cargar_resumen_todos();
    });
</script>
