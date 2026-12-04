<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación de remuneración - Yendo</title>
</head>
<body style="margin:0;padding:24px;background:#f4f4f4;font-family:Arial,sans-serif;color:#222;">
    <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:10px;padding:32px;">
        <h2 style="margin-top:0;color:#2b2d50;">Verificación de remuneración</h2>
        <p>Hola {{ $nombreRemitente }},</p>
        <p>Se solicitó verificar tu identidad para autorizar la recepción de una remuneración de Yendo.</p>
        <p>Resumen de la selección:</p>
        <ul>
            <li><strong>Encomiendas:</strong> {{ $cantidadEncomiendas }}</li>
            <li><strong>Importe total:</strong> US$ {{ number_format((float) $totalRemunerado, 2) }}</li>
        </ul>
        <p>Para confirmar tu identidad, proporciona este código de seis dígitos al cajero de la sucursal:</p>
        <div style="margin:24px 0;padding:18px;text-align:center;background:#f3f1e8;border-radius:8px;font-size:30px;font-weight:bold;letter-spacing:8px;color:#2b2d50;">
            {{ $codigo }}
        </div>
        <p>El código vence en <strong>10 minutos</strong> y solo puede utilizarse una vez.</p>
        <p>Este código autoriza únicamente la selección de encomiendas que se mostró al solicitarlo. Si se modifica algún paquete o importe, será necesario verificar nuevamente.</p>
        <p>Si no solicitaste esta verificación, no compartas el código y comunícate con Yendo.</p>
        <p style="margin-bottom:0;color:#777;font-size:12px;">Este mensaje fue generado automáticamente. No respondas a este correo.</p>
    </div>
</body>
</html>
