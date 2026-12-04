<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light only">
    <title>Encomienda recibida - Yendo</title>
</head>
<body style="margin: 0; padding: 0; background-color: #EEEBDA; font-family: Arial, Helvetica, sans-serif; color: #282B4A;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#EEEBDA" style="background-color: #EEEBDA;">
    <tr>
        <td align="center" style="padding: 32px 12px;">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 600px; background-color: #F7F5E9; border: 3px solid #282B4A; box-shadow: 8px 8px 0 #282B4A;">
                <tr>
                    <td bgcolor="#282B4A" style="background-color: #282B4A; padding: 22px 28px; border-bottom: 5px solid #D9825B;">
                        <span style="font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 28px; font-weight: 900; letter-spacing: 3px; color: #EEEBDA;">YENDO</span>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 30px 28px 8px;">
                        <p style="margin: 0 0 12px; font-size: 12px; font-weight: 900; letter-spacing: 2px; text-transform: uppercase; color: {{ $recibidoConDano ? '#D9825B' : '#8DAA91' }};">
                            {{ $recibidoConDano ? 'Recepción con incidencia' : 'Recepción confirmada' }}
                        </p>
                        <h1 style="margin: 0; padding: 0 0 14px; font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 25px; line-height: 1.2; color: #282B4A; border-bottom: 3px solid #282B4A;">
                            {{ $recibidoConDano ? 'Tu encomienda llegó, pero presenta una incidencia' : '¡Tu encomienda llegó a su destino!' }}
                        </h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 18px 28px 6px;">
                        <p style="margin: 0; padding: 4px 0 4px 14px; border-left: 5px solid {{ $recibidoConDano ? '#D9825B' : '#8DAA91' }}; font-size: 15px; line-height: 1.6; color: #414568;">
                            Hola {{ $nombreRemitente }}, confirmamos que tu paquete fue recibido físicamente en la sucursal destino.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 22px 28px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 3px solid #282B4A; background-color: #ffffff; box-shadow: 4px 4px 0 #8DAA91;">
                            <tr>
                                <td bgcolor="#D8B45A" style="background-color: #D8B45A; padding: 10px 16px; border-bottom: 3px solid #282B4A;">
                                    <h2 style="margin: 0; font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 13px; letter-spacing: 1.5px; text-transform: uppercase; color: #282B4A;">Código de rastreo</h2>
                                </td>
                            </tr>
                            <tr>
                                <td align="center" style="padding: 22px 16px;">
                                    <p style="margin: 0; font-family: Arial Black, Arial, Helvetica, sans-serif; font-size: 26px; font-weight: 900; letter-spacing: 2px; color: #282B4A;">{{ $codigoRastreo }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 22px 28px 0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 3px solid #282B4A; background-color: #ffffff; box-shadow: 4px 4px 0 #D9825B;">
                            <tr>
                                <td style="padding: 18px 16px;">
                                    <p style="margin: 0 0 7px; font-size: 11px; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: #414568;">Sucursal donde fue recibido</p>
                                    <p style="margin: 0; font-size: 17px; font-weight: 700; color: #282B4A;">{{ $nombreSucursalDestino }}</p>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                @if($recibidoConDano)
                    <tr>
                        <td style="padding: 22px 28px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 3px solid #D9825B; background-color: #ffffff;">
                                <tr>
                                    <td bgcolor="#D9825B" style="padding: 10px 16px; background-color: #D9825B;">
                                        <h2 style="margin: 0; font-size: 13px; letter-spacing: 1px; text-transform: uppercase; color: #ffffff;">Observación de recepción</h2>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 17px 16px;">
                                        <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #282B4A;">{{ $observacionesIncidencia }}</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                @endif
                <tr>
                    <td style="padding: 22px 28px 28px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border: 3px solid #282B4A; background-color: #ffffff;">
                            <tr>
                                <td bgcolor="#282B4A" style="padding: 10px 16px; background-color: #282B4A;">
                                    <h2 style="margin: 0; font-size: 13px; letter-spacing: 1px; text-transform: uppercase; color: #EEEBDA;">Fecha y hora de recepción</h2>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding: 17px 16px;">
                                    <p style="margin: 0; font-size: 17px; font-weight: 700; color: #282B4A;">{{ $fechaHoraRecepcion->format('d/m/Y · h:i A') }}</p>
                                    <p style="margin: 6px 0 0; font-size: 12px; color: #414568;">Hora de El Salvador</p>
                                </td>
                            </tr>
                        </table>
                        <p style="margin: 22px 0 0; padding-top: 18px; border-top: 3px dashed #282B4A; font-size: 14px; font-weight: 700; color: #414568;">Gracias por utilizar Yendo.</p>
                    </td>
                </tr>
                <tr>
                    <td bgcolor="#D9825B" height="10" style="background-color: #D9825B; height: 10px; font-size: 0; line-height: 0; border-top: 3px solid #282B4A;">&nbsp;</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
