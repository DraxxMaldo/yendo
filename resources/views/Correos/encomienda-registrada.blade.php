<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light only">
    <title>Encomienda registrada - Yendo</title>
</head>
<body style="margin: 0; padding: 0; background-color: #EEEBDA; font-family: Arial, Helvetica, sans-serif; color: #282B4A;">

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#EEEBDA" style="background-color: #EEEBDA;">
    <tr>
        <td align="center" style="padding: 32px 12px;">

            <!-- TARJETA PRINCIPAL -->
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #F7F5E9; border: 3px solid #282B4A; box-shadow: 8px 8px 0 #282B4A;">

                <!-- ENCABEZADO DE MARCA -->
                <tr>
                    <td bgcolor="#282B4A" style="background-color: #282B4A; padding: 22px 28px; border-bottom: 5px solid #D9825B;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td align="left" style="font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 28px; font-weight: 900; letter-spacing: 3px; text-transform: uppercase; color: #EEEBDA;">
                                    YENDO
                                </td>
                                <td align="right" width="40" style="width: 40px;">
                                    <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                        <tr>
                                            <td width="28" height="28" bgcolor="#D8B45A" style="width: 28px; height: 28px; background-color: #D8B45A; border: 2px solid #EEEBDA; font-size: 0; line-height: 0;">&nbsp;</td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- TÍTULO -->
                <tr>
                    <td style="padding: 30px 28px 8px;">
                        <h2 style="margin: 0; padding: 0 0 14px; font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 24px; line-height: 1.2; font-weight: 900; letter-spacing: -0.5px; text-transform: uppercase; color: #282B4A; border-bottom: 3px solid #282B4A;">
                            ¡Tu encomienda fue ingresada con éxito!
                        </h2>
                    </td>
                </tr>

                <!-- INTRODUCCIÓN -->
                <tr>
                    <td style="padding: 18px 28px 6px;">
                        <p style="margin: 0; padding: 4px 0 4px 14px; border-left: 5px solid #8DAA91; font-size: 15px; line-height: 1.6; color: #414568;">
                            Te informamos que tu encomienda ha sido registrada correctamente en Yendo.
                        </p>
                    </td>
                </tr>

                <!-- CÓDIGO DE RASTREO -->
                <tr>
                    <td style="padding: 20px 28px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 3px solid #282B4A; background-color: #ffffff; box-shadow: 4px 4px 0 #8DAA91;">
                            <tr>
                                <td bgcolor="#D8B45A" style="background-color: #D8B45A; padding: 10px 16px; border-bottom: 3px solid #282B4A;">
                                    <h3 style="margin: 0; font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 14px; font-weight: 900; letter-spacing: 1.5px; text-transform: uppercase; color: #282B4A;">
                                        Código de rastreo
                                    </h3>
                                </td>
                            </tr>
                            <tr>
                                <td align="center" style="padding: 22px 16px;">
                                    <p style="margin: 0; font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 25px; line-height: 1.3; font-weight: 900; letter-spacing: 2px; color: #282B4A;">
                                        {{ $codigoRastreo }}
                                    </p>
                                    <p style="margin: 10px 0 0; font-size: 13px; line-height: 1.5; color: #414568;">
                                        Conserva este código para identificar tu encomienda.
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- INFORMACIÓN DEL REMITENTE -->
                <tr>
                    <td style="padding: 24px 28px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 3px solid #282B4A; background-color: #ffffff; box-shadow: 4px 4px 0 #D9825B;">
                            <tr>
                                <td bgcolor="#D8B45A" style="background-color: #D8B45A; padding: 10px 16px; border-bottom: 3px solid #282B4A;">
                                    <h3 style="margin: 0; font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 14px; font-weight: 900; letter-spacing: 1.5px; text-transform: uppercase; color: #282B4A;">
                                        Información del remitente
                                    </h3>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 16px;">
                                    <p style="margin: 0 0 12px; font-size: 15px; line-height: 1.5; color: #282B4A;">
                                        <strong style="display: inline-block; font-size: 11px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: #414568;">Nombre:</strong><br>
                                        <span style="font-size: 16px; font-weight: 700;">{{ $nombreRemitente }}</span>
                                    </p>
                                    <p style="margin: 0; font-size: 15px; line-height: 1.5; color: #282B4A;">
                                        <strong style="display: inline-block; font-size: 11px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: #414568;">Correo electrónico:</strong><br>
                                        <span style="font-size: 16px; font-weight: 700;">{{ $correoRemitente }}</span>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- DATOS DEL REGISTRO -->
                <tr>
                    <td style="padding: 26px 28px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 3px solid #282B4A; background-color: #ffffff; box-shadow: 4px 4px 0 #8DAA91;">
                            <tr>
                                <td bgcolor="#282B4A" style="background-color: #282B4A; padding: 10px 16px; border-bottom: 3px solid #282B4A;">
                                    <h3 style="margin: 0; font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 14px; font-weight: 900; letter-spacing: 1.5px; text-transform: uppercase; color: #EEEBDA;">
                                        Datos del registro
                                    </h3>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 16px;">
                                    <p style="margin: 0 0 12px; font-size: 15px; line-height: 1.5; color: #282B4A;">
                                        <strong style="display: inline-block; font-size: 11px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: #414568;">Sucursal:</strong><br>
                                        <span style="font-size: 16px; font-weight: 700;">{{ $nombreSucursalOrigen }}</span>
                                    </p>
                                    <p style="margin: 0; font-size: 15px; line-height: 1.5; color: #282B4A;">
                                        <strong style="display: inline-block; font-size: 11px; font-weight: 800; letter-spacing: 1.2px; text-transform: uppercase; color: #414568;">Fecha y hora:</strong><br>
                                        <span style="font-size: 16px; font-weight: 700;">{{ $fechaHoraRegistro->format('d/m/Y h:i:s A') }}</span>
                                        <span style="font-size: 13px; color: #414568;">(hora de El Salvador)</span>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

                <!-- PIE -->
                <tr>
                    <td style="padding: 30px 28px 28px;">
                        <p style="margin: 0; padding-top: 18px; border-top: 3px dashed #282B4A; font-size: 14px; font-weight: 700; letter-spacing: 0.5px; color: #414568;">
                            Gracias por utilizar Yendo.
                        </p>
                    </td>
                </tr>

                <!-- FRANJA FINAL -->
                <tr>
                    <td bgcolor="#D9825B" height="10" style="background-color: #D9825B; height: 10px; font-size: 0; line-height: 0; border-top: 3px solid #282B4A;">&nbsp;</td>
                </tr>

            </table>

        </td>
    </tr>
</table>

</body>
</html>
