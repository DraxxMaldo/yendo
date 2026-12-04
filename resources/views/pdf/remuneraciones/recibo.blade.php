<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo de remuneración {{ $remuneracion->codigo_recibo }}</title>
    <style>
        @page { margin: 32px 38px; }
        body { font-family: DejaVu Sans, sans-serif; color: #263238; font-size: 11px; }
        .brand { font-size: 24px; font-weight: bold; letter-spacing: 3px; color: #252b48; }
        .status { float: right; border: 1px solid #2e7d32; color: #2e7d32; padding: 6px 14px; font-weight: bold; }
        h1 { font-size: 19px; margin: 18px 0 4px; color: #252b48; }
        .muted { color: #667085; }
        .section { margin-top: 20px; }
        .section-title { font-size: 10px; font-weight: bold; color: #667085; letter-spacing: 1px; margin-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 6px 8px; border: 1px solid #e3e7ed; }
        .info td:first-child { width: 28%; color: #667085; }
        .items th { background: #252b48; color: #fff; text-align: left; padding: 9px 8px; }
        .items td { border-bottom: 1px solid #e3e7ed; padding: 9px 8px; }
        .right { text-align: right; }
        .total { margin-top: 18px; padding: 14px; background: #f2f4f7; text-align: right; }
        .total-label { font-size: 11px; color: #667085; }
        .total-value { font-size: 23px; font-weight: bold; color: #252b48; }
        .footer { margin-top: 32px; text-align: center; color: #667085; font-size: 9px; }
    </style>
</head>
<body>
    <div>
        <span class="brand">YENDO</span>
        <span class="status">PAGADO · EFECTIVO</span>
    </div>
    <h1>RECIBO DE REMUNERACIÓN</h1>
    <div class="muted">Comprobante N.º {{ $remuneracion->codigo_recibo }}</div>

    @php
        $perfilRemitente = optional($remuneracion->remitente)->perfil;
        $perfilCajero = optional($remuneracion->cajero)->perfil;
        $nombreRemitente = trim(($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? ''));
        $nombreCajero = trim(($perfilCajero->nombres ?? '') . ' ' . ($perfilCajero->apellidos ?? ''));
    @endphp

    <div class="section">
        <div class="section-title">REMITENTE</div>
        <table class="info">
            <tr><td>Nombre</td><td>{{ $nombreRemitente !== '' ? $nombreRemitente : 'No disponible' }}</td></tr>
            <tr><td>Correo</td><td>{{ optional($remuneracion->remitente)->correo_electronico ?? 'No disponible' }}</td></tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">DATOS DE LA OPERACIÓN</div>
        <table class="info">
            <tr><td>Cajero</td><td>{{ $nombreCajero !== '' ? $nombreCajero : 'No disponible' }}</td></tr>
            <tr><td>Sucursal</td><td>{{ optional($remuneracion->establecimiento)->nombre ?? 'No disponible' }}</td></tr>
            <tr><td>Fecha</td><td>{{ optional($remuneracion->fecha_hora)->format('d/m/Y H:i') }}</td></tr>
            <tr><td>Paquetes</td><td>{{ $remuneracion->cantidad_encomiendas }}</td></tr>
            <tr><td>Medio de pago</td><td>{{ $remuneracion->medio_pago }}</td></tr>
        </table>
    </div>

    <div class="section">
        <div class="section-title">DETALLE DE LOS PAQUETES</div>
        <table class="items">
            <thead>
                <tr><th>Código</th><th>Contraentrega</th><th class="right">Importe</th></tr>
            </thead>
            <tbody>
                @foreach($remuneracion->detalles as $detalle)
                    <tr>
                        <td>{{ optional($detalle->encomienda)->codigo_rastreo ?? 'No disponible' }}</td>
                        <td>{{ optional($detalle->encomienda)->es_pago_contraentrega ? 'Sí' : 'No' }}</td>
                        <td class="right">US$ {{ number_format((float) $detalle->monto_remunerado, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="total">
        <div class="total-label">TOTAL RECIBIDO</div>
        <div class="total-value">US$ {{ number_format((float) $remuneracion->total_remunerado, 2) }}</div>
    </div>

    <div class="footer">Yendo · Comprobante de operación financiera · Documento generado con los datos registrados de la remuneración</div>
</body>
</html>
