// ─── GUARDAR (Agregar o Editar) ───────────────────────────────────────────────
$("#gestionarInfoProveedor").on('submit', function (e) {
    e.preventDefault();
    var valor = true;
    var boton = "btn-guardar-proveedor";

    var id_proveedor          = $('#id_proveedor').val();
    var proveedor_ruc         = $('#proveedor_ruc').val();
    var proveedor_razon_social = $('#proveedor_razon_social').val();
    var proveedor_direccion   = $('#proveedor_direccion').val();
    var proveedor_telefono    = $('#proveedor_telefono').val();
    var proveedor_email       = $('#proveedor_email').val();
    var proveedor_contacto    = $('#proveedor_contacto').val();
    // Validaciones obligatorias
    valor = validar_campo_vacio('proveedor_ruc', proveedor_ruc, valor);
    valor = validar_campo_vacio('proveedor_razon_social', proveedor_razon_social, valor);

    if (valor) {
        // Determinamos si es agregar o editar
        var url = (id_proveedor && id_proveedor !== "")
            ? urlweb + "api/Cliente/guardar_edicion_proveedor"
            : urlweb + "api/Cliente/guardar_nuevo_proveedor";

        $.ajax({
            type: "POST",
            url: url,
            data: new FormData(this),
            contentType: false,
            cache: false,
            processData: false,
            dataType: 'json',
            beforeSend: function () {
                cambiar_estado_boton(boton, 'Guardando...', true);
            },
            success: function (r) {
                cambiar_estado_boton(boton, "<i class=\"fa fa-save fa-sm text-white-50\"></i> Guardar", false);
                console.log(r);
                switch (r.result.code) {
                    case 1:
                        respuesta('¡Proveedor guardado! Recargando...', 'success');
                        setTimeout(function () { location.reload(); }, 1000);
                        break;
                    case 2:
                        respuesta('Error al guardar proveedor', 'error');
                        break;
                    case 3:
                        respuesta('El RUC/DNI ya se encuentra registrado', 'error');
                        $('#proveedor_ruc').css('border', 'solid red');
                        break;
                    case 4:
                        respuesta('El email ya se encuentra registrado', 'error');
                        $('#proveedor_email').css('border', 'solid red');
                        break;
                    default:
                        respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                        break;
                }
            }
        });
    }
});

// ─── CARGAR DATOS AL MODAL PARA EDITAR ───────────────────────────────────────
function editar_proveedor(id_proveedor, ruc, razon_social, direccion, telefono, email, contacto) {
    cambiar_texto_formulario('tituloModalProveedor', 'Editar Proveedor');

    $('#id_proveedor').val(id_proveedor);
    $('#proveedor_ruc').val(ruc);
    $('#proveedor_razon_social').val(razon_social);
    $('#proveedor_direccion').val(direccion);
    $('#proveedor_telefono').val(telefono);
    $('#proveedor_email').val(email);
    $('#proveedor_contacto').val(contacto);

    // ── NUEVO: al editar el RUC ya existe, deshabilitamos el onchange
    // para que no consulte la API y pise los datos ya guardados ──
    $('#proveedor_ruc').prop('readonly', true);
}

// ─── LIMPIAR FORMULARIO (Agregar nuevo) ──────────────────────────────────────
function limpiar_formulario_proveedor() {
    cambiar_texto_formulario('tituloModalProveedor', 'Agregar Proveedor');

    $('#id_proveedor').val('');
    $('#proveedor_ruc').val('');
    $('#proveedor_razon_social').val('');
    $('#proveedor_direccion').val('');
    $('#proveedor_telefono').val('');
    $('#proveedor_email').val('');
    $('#proveedor_contacto').val('');

    // Limpiar bordes rojos
    $('#proveedor_ruc').css('border', '');
    $('#proveedor_email').css('border', '');

    // ── NUEVO: habilitar RUC para que se pueda consultar al agregar ──
    $('#proveedor_ruc').prop('readonly', false);
}