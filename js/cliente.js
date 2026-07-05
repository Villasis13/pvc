var dir_index = 0;
function edicion_cliente(id_cliente) {
    $.ajax({
        type: "POST",
        url: urlweb + "api/Cliente/listar_cliente_por_id",
        data: "id_cliente=" + id_cliente,
        dataType: 'json',
        success: function (r) {
            $('#id_cliente').val(r.id_cliente);
            $('#id_tipo_documento').val(r.id_tipo_documento);
            $('#cliente_numero_documento').val(r.cliente_numero_documento);
            $('#cliente_razon_social').val(r.cliente_razon_social);
            $('#cliente_tipo').val(r.cliente_tipo);
            $('#cliente_direccion').val(r.cliente_direccion);
            $('#cliente_referencia').val(r.cliente_referencia);
            $('#cliente_ciudad').val(r.cliente_ciudad);
            $('#cliente_telefono_1').val(r.cliente_telefono_1);
            $('#cliente_telefono_2').val(r.cliente_telefono_2);
            $('#cliente_comentarios').val(r.cliente_comentarios);
            $('#containerCrearUsuario').hide(1000);

            // ── NUEVO: cargar direcciones comerciales ──
            $('#contenedor_direcciones_comerciales').empty();
            dir_index = 0;
            if (r.direcciones_comerciales && r.direcciones_comerciales.length > 0) {
                $.each(r.direcciones_comerciales, function (i, d) {
                    agregar_fila_direccion(d.id_direccion, d.direccion_texto);
                });
            }
        }
    });
}
function gestionar_cliente() {
    var valor = true;
    var boton = "btn-agregar-cliente";

    var id_cliente               = $('#id_cliente').val();
    var cliente_nombre           = $('#cliente_nombre').val();
    var cliente_apellidos        = $('#cliente_apellidos').val();
    var id_tipo_documento        = $('#id_tipo_documento').val();
    var cliente_razon_social     = $('#cliente_razon_social').val();
    var cliente_numero_documento = $('#cliente_numero_documento').val();
    var cliente_tipo             = $('#cliente_tipo').val();
    //var name_users               = $('#name_users').val();

    valor = validar_campo_vacio('cliente_razon_social',     cliente_razon_social,     valor);
    valor = validar_campo_vacio('id_tipo_documento',        id_tipo_documento,        valor);
    valor = validar_campo_vacio('cliente_numero_documento', cliente_numero_documento, valor);
    valor = validar_campo_vacio('cliente_tipo',             cliente_tipo,             valor);

    /*if (!id_cliente) {
        valor = validar_campo_vacio('name_users', name_users, valor);
    }*/

    // ── NUEVO: validar duplicados en direcciones comerciales ──
    if (validar_direcciones_duplicadas()) {
        respuesta('Hay direcciones comerciales duplicadas. Corrija las marcadas en rojo.', 'error');
        return;
    }

    if (!valor) return;

    // Usamos FormData para poder enviar los arrays de direcciones
    var form = document.getElementById('gestionCliente') ||
        document.querySelector('#gestionCliente form');

    // Construimos FormData manualmente
    var fd = new FormData();
    fd.append('id_cliente',               id_cliente);
    fd.append('cliente_nombre',           cliente_nombre);
    fd.append('cliente_apellidos',        cliente_apellidos);
    fd.append('id_tipo_documento',        id_tipo_documento);
    fd.append('cliente_numero_documento', cliente_numero_documento);
    fd.append('cliente_razon_social',     cliente_razon_social);
    fd.append('cliente_tipo',             cliente_tipo);
    fd.append('cliente_direccion',        $('#cliente_direccion').val());
    fd.append('cliente_referencia',       $('#cliente_referencia').val());
    fd.append('cliente_ciudad',           $('#cliente_ciudad').val());
    fd.append('cliente_telefono_1',       $('#cliente_telefono_1').val());
    fd.append('cliente_telefono_2',       $('#cliente_telefono_2').val());
    fd.append('cliente_recomendacion',    $('#cliente_recomendacion').val());
    fd.append('cliente_lugar_trabajo',    $('#cliente_lugar_trabajo').val());
    fd.append('cliente_comentarios',      $('#cliente_comentarios').val());
    //fd.append('name_users',               name_users);

    // Agregar arrays de direcciones comerciales
    $('input[name="dir_id[]"]').each(function () {
        fd.append('dir_id[]', $(this).val());
    });
    $('input[name="dir_texto[]"]').each(function () {
        var txt = $(this).val().trim();
        if (txt) fd.append('dir_texto[]', txt); // solo las que tienen texto
    });

    $.ajax({
        type: "POST",
        url: urlweb + "api/Cliente/guardar_cliente",
        data: fd,
        contentType: false,
        cache: false,
        processData: false,
        dataType: 'json',
        beforeSend: function () {
            cambiar_estado_boton(boton, 'Guardando...', true);
        },
        success: function (r) {
            cambiar_estado_boton(boton, "<i class=\"fa fa-save fa-sm text-white-50\"></i> Guardar", false);
            switch (r.result.code) {
                case 1:
                    respuesta(id_cliente ? '¡Cliente editado! Recargando...' :
                        '¡Cliente guardado! Recargando...', 'success');
                    setTimeout(function () { location.reload(); }, 700);
                    break;
                case 2:
                    respuesta('Error al guardar cliente', 'error');
                    break;
                case 3:
                    respuesta('El tipo y número de documento ya se encuentra registrado', 'error');
                    break;
                default:
                    respuesta('¡Algo catastrófico ha ocurrido!', 'error');
                    break;
            }
        }
    });
}
function agregar_cliente() {
    $('#id_cliente').val("");
    $('#cliente_nombre').val("");
    $('#cliente_apellidos').val("");
    $('#cliente_tipo_documento').val("");
    $('#cliente_razon_social').val("");
    $('#cliente_tipo').val("");
    $('#cliente_numero_documento').val("");
    $('#cliente_direccion').val("");
    $('#cliente_referencia').val("");
    $('#cliente_ciudad').val("");
    $('#cliente_telefono_1').val("");
    $('#cliente_telefono_2').val("");
    $('#cliente_recomendacion').val("");
    $('#cliente_lugar_trabajo').val("");
    $('#cliente_comentarios').val("");
    $('#containerCrearUsuario').show(1000);

    // ── NUEVO: limpiar direcciones comerciales ──
    $('#contenedor_direcciones_comerciales').empty();
    dir_index = 0;
}
function cambiarEstadoCliente(id_cliente,estado) {
    let boton =  "btnClienteCambiarEstado"+id_cliente;
    if (id_cliente){
        $.ajax({
            type: "POST",
            url: urlweb + "api/Cliente/cambiarEstadoCliente",
            data: {
                id_cli : id_cliente,
                estat : estado,
            },
            dataType: 'json',
            beforeSend: function () {
                cambiar_estado_boton(boton, estado == 1 ? 'Activando...' : 'Deshabilitando...', true);
            },
            success:function (r) {

                if (r.result.code == 1){
                    setTimeout(function () {location.reload();}, 1000);
                    respuesta(r.result.message, 'success');
                }else{
                    respuesta(r.result.message, 'error');
                }
                cambiar_estado_boton(boton, estado == 1 ? "<i class=\"fa fa-check\"></i>" : "<i class=\"fa fa-ban\"></i>", false);
            }
        });
    }

}
function agregar_fila_direccion(id_direccion, texto) {
    var idx = dir_index++;
    var html = '<div class="input-group mb-2" id="fila_dir_' + idx + '">' +
        '<input type="hidden" name="dir_id[]" value="' + (id_direccion || '') + '">' +
        '<input type="text" class="form-control form-control-sm inp_direccion_comercial"' +
        '       name="dir_texto[]"' +
        '       value="' + (texto || '') + '"' +
        '       placeholder="Ingrese dirección comercial..." maxlength="300">' +
        '<div class="input-group-append">' +
        '  <button type="button" class="btn btn-sm btn-danger"' +
        '          onclick="eliminar_fila_direccion(' + idx + ')">' +
        '    <i class="fa fa-times"></i>' +
        '  </button>' +
        '</div>' +
        '</div>';
    $('#contenedor_direcciones_comerciales').append(html);
}
function eliminar_fila_direccion(idx) {
    $('#fila_dir_' + idx).remove();
}
function validar_direcciones_duplicadas() {
    var textos   = [];
    var duplicado = false;
    $('.inp_direccion_comercial').each(function () {
        var val = $(this).val().trim().toLowerCase();
        if (!val) return; // vacías se ignoran
        if (textos.indexOf(val) !== -1) {
            duplicado = true;
            $(this).css('border', 'solid red');
        } else {
            textos.push(val);
            $(this).css('border', '');
        }
    });
    return duplicado;
}
// ─── VER DIRECCIONES COMERCIALES ─────────────────────────────────────────────
function ver_direcciones_comerciales(id_cliente, razon_social) {
    $('#label_cliente_direcciones').html(razon_social);
    $('#contenido_direcciones_comerciales').html(
        '<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Cargando...</div>'
    );

    $.ajax({
        type: "POST",
        url: urlweb + "api/Cliente/listar_direcciones_por_cliente",
        data: "id_cliente=" + id_cliente,
        dataType: 'json',
        success: function (r) {
            if (r.code === 1 && r.direcciones.length > 0) {
                var html = '<table class="table table-sm table-bordered">' +
                    '<thead class="thead-light">' +
                    '<tr><th>#</th><th>Dirección Comercial</th></tr>' +
                    '</thead><tbody>';
                $.each(r.direcciones, function (i, d) {
                    html += '<tr>' +
                        '<td>' + (i + 1) + '</td>' +
                        '<td>' + d.direccion_texto + '</td>' +
                        '</tr>';
                });
                html += '</tbody></table>';
                html += '<small class="text-muted">' +
                    '<i class="fa fa-info-circle"></i> Total: ' +
                    r.direcciones.length + ' dirección(es) comercial(es)</small>';
                $('#contenido_direcciones_comerciales').html(html);
            } else {
                $('#contenido_direcciones_comerciales').html(
                    '<div class="alert alert-warning mb-0">' +
                    '<i class="fa fa-warning"></i> ' +
                    'Este cliente no tiene direcciones comerciales registradas.</div>'
                );
            }
        }
    });
}