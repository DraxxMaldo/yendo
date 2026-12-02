<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encomienda registrada - Yendo</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f6f5ef; font-family: Arial, sans-serif; color: #1D2038;">
    <div style="max-width: 600px; margin: 0 auto; padding: 28px; background-color: #ffffff; border: 2px solid #282B4A; border-radius: 8px;">
        <h2 style="margin-top: 0; color: #282B4A;">¡Tu encomienda fue ingresada con éxito!</h2>

        <p style="line-height: 1.6;">
            Te informamos que tu encomienda ha sido registrada correctamente en Yendo.
        </p>

        <h3 style="margin-bottom: 12px; color: #282B4A;">Información del remitente</h3>
        <p style="margin: 8px 0;"><strong>Nombre:</strong> {{ $nombreRemitente }}</p>
        <p style="margin: 8px 0;"><strong>Correo electrónico:</strong> {{ $correoRemitente }}</p>

        <h3 style="margin: 20px 0 12px; color: #282B4A;">Datos del registro</h3>
        <p style="margin: 8px 0;"><strong>Sucursal:</strong> {{ $nombreSucursalOrigen }}</p>
        <p style="margin: 8px 0;">
            <strong>Fecha y hora:</strong>
            {{ $fechaHoraRegistro->format('d/m/Y h:i:s A') }} (hora de El Salvador)
        </p>

        <p style="margin-bottom: 0; padding-top: 18px; border-top: 1px solid #DCD8C5; color: #4A4E73;">
            Gracias por utilizar Yendo.
        </p>
    </div>
</body>
</html>
