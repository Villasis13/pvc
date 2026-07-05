<?php
/**
 * Created by PhpStorm
 * User: CESARJOSE39
 * Date: 13/10/2020
 * Time: 12:56
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title><?=_TITLE_;?> - Login</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="<?=_SERVER_ . _ICON_;?>"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@400;500;600;700&family=IBM+Plex+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="<?=_SERVER_ . _STYLES_LOGIN_;?>fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="<?=_SERVER_ . _LIBS_;?>sweetalert/sweetalert2.min.css">
    <link rel="stylesheet" type="text/css" href="<?=_SERVER_ . _STYLES_LOGIN_;?>css/login-pro.css">
</head>
<body>

<div class="lp-root">
    <div class="lp-bg-grid"></div>

    <div class="lp-card">

        <!-- Logo -->
        <div class="lp-card__logo">
            <img src="<?=_SERVER_;?>media/PVC-LOGO2.png" alt="Logo PVC">
        </div>

        <div class="lp-tagline">
            <span class="lp-tagline__line"></span>
            <span class="lp-tagline__text">Sistema de Gestión de Producción</span>
            <span class="lp-tagline__line lp-tagline__line--r"></span>
        </div>

        <div class="lp-form__divider"></div>

        <!-- Campos -->
        <div class="lp-field">
            <label class="lp-field__label" for="usuario_nickname">Usuario</label>
            <div class="lp-field__wrap">
                <span class="lp-field__icon"><i class="fa fa-user"></i></span>
                <input class="lp-field__input"
                       type="text"
                       id="usuario_nickname"
                       name="usuario_nickname"
                       placeholder="Nombre de usuario"
                       autocomplete="off">
                <span class="lp-field__bar"></span>
            </div>
        </div>

        <div class="lp-field">
            <label class="lp-field__label" for="usuario_contrasenha">Contraseña</label>
            <div class="lp-field__wrap">
                <span class="lp-field__icon"><i class="fa fa-lock"></i></span>
                <input class="lp-field__input"
                       type="password"
                       id="usuario_contrasenha"
                       name="usuario_contrasenha"
                       placeholder="••••••••">
                <span class="lp-field__bar"></span>
            </div>
        </div>

        <label class="lp-remember" for="recordar">
            <input type="checkbox" id="recordar">
            <span>Recordarme</span>
        </label>

        <button class="lp-btn" id="btn-iniciar-sesion" onclick="validar_usuario()">
            <span class="lp-btn__text">Iniciar Sesión</span>
            <span class="lp-btn__icon"><i class="fa fa-arrow-right"></i></span>
        </button>

        <div class="lp-form__footer">
            <span class="lp-form__footer-text"><?=date('Y');?></span>
            <span class="lp-form__footer-sep"></span>
            <span class="lp-form__footer-text">Sistema PVC</span>
            <span class="lp-form__footer-sep"></span>
            <span class="lp-form__footer-text">Uso Interno</span>
        </div>

    </div>
</div>

<script src="<?=_SERVER_ . _STYLES_LOGIN_;?>vendor/jquery/jquery-3.2.1.min.js"></script>
<script src="<?=_SERVER_ . _STYLES_LOGIN_;?>vendor/bootstrap/js/popper.js"></script>
<script src="<?=_SERVER_ . _STYLES_LOGIN_;?>vendor/bootstrap/js/bootstrap.min.js"></script>
<script src="<?=_SERVER_ . _LIBS_;?>sweetalert/sweetalert2.min.js"></script>
<script src="<?=_SERVER_ . _JS_;?>main-sweet.js"></script>
<script src="<?=_SERVER_ . _JS_;?>domain.js"></script>
<script src="<?=_SERVER_ . _JS_;?>login.js"></script>
<script>
    $(document).ready(function () {
        $('#usuario_contrasenha, #usuario_nickname').keypress(function (e) {
            if (e.which === 13) { validar_usuario(); }
        });
    });
</script>
</body>
</html>
