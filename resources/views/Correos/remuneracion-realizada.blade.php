<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Remuneración realizada - Yendo</title>
</head>
<body style="margin:0;padding:24px;background:#f4f4f4;font-family:Arial,sans-serif;color:#222;">
    <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:10px;padding:32px;">
        <h2 style="margin-top:0;color:#252b48;">Tu remuneración fue realizada</h2>
        <p>Hola {{ optional(optional($remuneracion->remitente)->perfil)->nombres ?? 'remitente' }},</p>
        <p>Te confirmamos que la sucursal realizó la entrega del dinero correspondiente a tus encomiendas.</p>
        <div style="background:#f5f6f8;border-radius:8px;padding:18px;margin:20px 0;">
            <p style="margin:0 0 8px;"><strong>Recibo:</strong> {{ $remuneracion->codigo_recibo }}</p>
            <p style="margin:0 0 8px;"><strong>Encomiendas:</strong> {{ $remuneracion->cantidad_encomiendas }}</p>
            <p style="margin:0 0 8px;"><strong>Total entregado:</strong> US$ {{ number_format((float) $remuneracion->total_remunerado, 2) }}</p>
            <p style="margin:0 0 8px;"><strong>Fecha y hora:</strong> {{ optional($remuneracion->fecha_hora)->format('d/m/Y H:i') }}</p>
            <p style="margin:0 0 8px;"><strong>Sucursal:</strong> {{ optional($remuneracion->establecimiento)->nombre ?? 'No disponible' }}</p>
            <p style="margin:0;"><strong>Cajero responsable:</strong> {{ trim((optional(optional($remuneracion->cajero)->perfil)->nombres ?? '') . ' ' . (optional(optional($remuneracion->cajero)->perfil)->apellidos ?? '')) ?: 'No disponible' }}</p>
        </div>
        <p>Adjuntamos tu recibo en formato PDF. Consérvalo como comprobante de esta operación.</p>
        <p style="margin-bottom:0;color:#777;font-size:12px;">Yendo · Comprobante de operación financiera. Este mensaje fue generado automáticamente.</p>
    </div>
</body>
</html>
