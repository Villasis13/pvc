<?php
$correo_atendido = "
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv=\"Content-Type\" content=\"text/html; charset=utf-8\" />
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">
    <meta http-equiv=\"X-UA-Compatible\" content=\"IE=edge\" />
    <style type=\"text/css\">
        /* CLIENT-SPECIFIC STYLES */
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; }
        /* RESET STYLES */
        img { border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        table { border-collapse: collapse !important; }
        body { height: 100% !important; margin: 0 !important; padding: 0 !important; width: 100% !important; }
        .blanquito { background-color: #ffffff !important; }
        /* iOS BLUE LINKS */
        a[x-apple-data-detectors] {
            color: inherit !important;
            text-decoration: none !important;
            font-size: inherit !important;
            font-family: inherit !important;
            font-weight: inherit !important;
            line-height: inherit !important;
        }
        /* MEDIA QUERIES */
        @media screen and (max-width: 480px) {
            .mobile-hide { display: none !important; }
            .mobile-center { text-align: center !important; }
        }
        /* ANDROID CENTER FIX */
        div[style*=\"margin: 16px 0;\"] { margin: 0 !important; }
        .circleIcons{
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 2%;
            background: #f2f4f8;
            margin-right: 4%;
        }
        .circleIcons img{
            width: 70%;
        }
        .btn_link{
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol';
            border-radius: 4px;
            color: #fff;
            display: inline-block;
            overflow: hidden;
            text-decoration: none;
            background-color: #2d3748;
            border-bottom: 8px solid #2d3748;
            border-left: 18px solid #2d3748;
            border-right: 18px solid #2d3748;
            border-top: 8px solid #2d3748;
        }
        .textEmail{
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol';
            font-size: 15px;
            line-height: 1.5em;
            margin-top: 0;
            text-align: left;
            color:#142f8e;
            /*margin:16px 0px 16px 0px;color:#142f8e;font-size:16px;line-height:32px;font-weight: 500;*/
        }
        .coloBru {
            color: rgba(41,147,68,1);
        }
        .titleSalu{
            box-sizing: border-box;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol';
            color: #142f8e;
            font-size: 16px;
            margin-top: 0;
            text-align: left;
        }
        
    </style>
</head>
<body style=\"margin: 0 !important; padding: 0 !important; background-color: #eeeeee; \">";
$correo_atendido .= "
<table border=\"0\" cellpadding=\"0\" cellspacing=\"0\" width=\"100%\">
    <tr>
        <td align=\"center\" style=\"background-color: #edf2f7;height: 100vh;\" bgcolor=\"#eeeeee\"> <!--height: 100vh;-->
            <table align=\"center\" border=\"0\" cellpadding=\"0\" cellspacing=\"0\" width=\"100%\" style=\"max-width:600px;\"><!-- height: 100vh -->
                <tr>
                    <td align=\"center\" style=\"background-color: white;border-radius: 10px;\" bgcolor=\"#ffffff\">
                        <table align=\"center\" border=\"0\" cellpadding=\"0\" cellspacing=\"0\" width=\"100%\" style=\"max-width:600px;\">
                            <tr>
                                <td align=\"center\" style=\"font-family: Open Sans, Helvetica, Arial, sans-serif; font-size: 16px; font-weight: 400; line-height: 24px;\">
                                    <div style=\"display: flex;align-items: center;justify-content: end;padding: 5px 20px 5px 20px;background:white ;border-top-right-radius: 10px;border-top-left-radius: 10px\">
                                        <img src=\"https://intelligentprocessessac.com/intranet/media/logoSin.png\" style=\"width: 60px;height: 50px;\" />
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td align=\"left\" style=\"font-family: Open Sans, Helvetica, Arial, sans-serif; font-size: 16px; font-weight: 400; line-height: 24px;padding: 10px 20px 0px 20px\">
                                    <br>
                                    <br>
                                    <p class=\"titleSalu\">
                                          <strong class='coloBru'>
                                            ¡
                                        </strong>
                                        Estimado/a Sr./Sra.
                                        <strong class='coloBru'>
                                             !
                                        </strong>
                                        <br>
                                    </p>
                                    <br>
                                    <p class=\"textEmail\" style='text-align: justify!important;'>
                                        $contenido
                                    </p>
                                    <br>
                                    <p class=\"textEmail\">
                                          Quedamos a su disposición para cualquier consulta adicional.
                                        <br>
                                    </p>
                                    <br>
                                    <p class=\"textEmail\">
                                        Atentamente, <br>
                                       <p class=\"textEmail\" style='margin-bottom: 0px!important;'>PVC</p>
                                       <p class=\"textEmail\" style='margin-top: 0px!important;'><strong class='coloBru'></strong> </p>
                                    </p>
                                    <br>
                                    <br>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
";
$correo_atendido .= "
</body>
</html>
";
