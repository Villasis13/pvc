// ─── GUARDAR (Agregar o Editar) ───────────────────────────────────────────────
$("#gestionarInfoVendedor").on('submit', function (e) {
    e.preventDefault();
    var valor = true;
    var boton = "btn-guardar-vendedor";

    var id_vendedor     = $('#id_vendedor').val();
    var vendedor_nombre = $('#vendedor_nombre').val();

    // Validaciones obligatorias
    valor = validar_campo_vacio('vendedor_nombre', vendedor_nombre, valor);

    if (valor) {
        // Determinamos si es agregar o editar
        var url = (id_vendedor && id_vendedor !== "")
            ? urlweb + "api/Cliente/guardar_edicion_vendedor"
            : urlweb + "api/Cliente/guardar_nuevo_vendedor";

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
                        respuesta('¡Vendedor guardado! Recargando...', 'success');
                        setTimeout(function () { location.reload(); }, 1000);
                        break;
                    case 2:
                        respuesta('Error al guardar vendedor', 'error');
                        break;
                    case 3:
                        respuesta('Ya existe un vendedor con este nombre', 'error');
                        $('#vendedor_nombre').css('border', 'solid red');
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
function editar_vendedor(id_vendedor, nombre) {
    cambiar_texto_formulario('tituloModalVendedor', 'Editar Vendedor');

    $('#id_vendedor').val(id_vendedor);
    $('#vendedor_nombre').val(nombre);

    $('#vendedor_nombre').css('border', '');
}

// ─── LIMPIAR FORMULARIO (Agregar nuevo) ──────────────────────────────────────
function limpiar_formulario_vendedor() {
    cambiar_texto_formulario('tituloModalVendedor', 'Agregar Vendedor');

    $('#id_vendedor').val('');
    $('#vendedor_nombre').val('');

    $('#vendedor_nombre').css('border', '');
}

// ─── ACTIVAR / DESACTIVAR ─────────────────────────────────────────────────────
function cambiarEstadoVendedor(id_vendedor, estado) {
    let boton = "btnVendedorCambiarEstado" + id_vendedor;
    if (id_vendedor) {
        $.ajax({
            type: "POST",
            url: urlweb + "api/Cliente/cambiarEstadoVendedor",
            data: {
                id_ven: id_vendedor,
                estat: estado,
            },
            dataType: 'json',
            beforeSend: function () {
                cambiar_estado_boton(boton, estado == 1 ? 'Activando...' : 'Deshabilitando...', true);
            },
            success: function (r) {
                if (r.result.code == 1) {
                    setTimeout(function () { location.reload(); }, 1000);
                    respuesta(r.result.message, 'success');
                } else {
                    respuesta(r.result.message, 'error');
                }
                cambiar_estado_boton(boton, estado == 1 ? "<i class=\"fa fa-check\"></i>" : "<i class=\"fa fa-ban\"></i>", false);
            }
        });
    }
}
