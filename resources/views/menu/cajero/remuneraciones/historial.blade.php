@extends('layouts.layout')

@section('titulo', 'Historial de remuneraciones | Yendo')

@section('contenido')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap mb-4">
        <div>
            <h1 class="h3 font-weight-bold mb-1">Historial de remuneraciones</h1>
            <p class="text-muted mb-1">Operaciones de remuneración registradas en esta sucursal.</p>
            <small class="text-muted"><i class="fas fa-map-marker-alt mr-1"></i>{{ $establecimiento->nombre ?? 'Sucursal asignada' }}</small>
        </div>
        <a href="{{ route('remuneraciones.index') }}" class="btn btn-outline-secondary mt-3 mt-md-0">
            <i class="fas fa-arrow-left mr-1"></i> Volver a remuneraciones
        </a>
    </div>

    <div id="historial-alerta" class="alert" style="display:none;" role="alert"></div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <form method="GET" action="{{ route('remuneraciones.historial') }}" class="form-row align-items-end">
                <div class="col-md-8 mb-2">
                    <label for="buscar-historial" class="font-weight-bold">Buscar recibo o remitente</label>
                    <input id="buscar-historial" name="buscar" value="{{ $buscar }}" class="form-control"
                           placeholder="Ej. REM-000001 o correo del remitente">
                </div>
                <div class="col-md-4 mb-2">
                    <button class="btn btn-dark btn-block" type="submit"><i class="fas fa-search mr-1"></i> Buscar</button>
                </div>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Recibo</th>
                        <th>Remitente</th>
                        <th>Encomiendas</th>
                        <th>Total</th>
                        <th>Cajero</th>
                        <th>Sucursal</th>
                        <th>Fecha</th>
                        <th>Correo</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($remuneraciones as $remuneracion)
                        @php
                            $perfilRemitente = optional($remuneracion->remitente)->perfil;
                            $perfilCajero = optional($remuneracion->cajero)->perfil;
                            $nombreRemitente = trim(($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? ''));
                            $nombreCajero = trim(($perfilCajero->nombres ?? '') . ' ' . ($perfilCajero->apellidos ?? ''));
                        @endphp
                        <tr>
                            <td class="font-weight-bold">{{ $remuneracion->codigo_recibo }}</td>
                            <td>
                                <div>{{ $nombreRemitente !== '' ? $nombreRemitente : 'No disponible' }}</div>
                                <small class="text-muted">{{ optional($remuneracion->remitente)->correo_electronico }}</small>
                            </td>
                            <td>{{ $remuneracion->cantidad_encomiendas }}</td>
                            <td class="font-weight-bold">US$ {{ number_format((float) $remuneracion->total_remunerado, 2) }}</td>
                            <td>{{ $nombreCajero !== '' ? $nombreCajero : 'No disponible' }}</td>
                            <td>{{ optional($remuneracion->establecimiento)->nombre ?? 'No disponible' }}</td>
                            <td>{{ optional($remuneracion->fecha_hora)->format('d/m/Y H:i') }}</td>
                            <td>
                                @if($remuneracion->estado_correo === 'Enviado')
                                    <span class="badge badge-success">Enviado</span>
                                @elseif($remuneracion->estado_correo === 'Fallido')
                                    <span class="badge badge-danger">Fallido</span>
                                @else
                                    <span class="badge badge-warning">{{ $remuneracion->estado_correo }}</span>
                                @endif
                            </td>
                            <td class="text-right text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary btn-detalle-lote"
                                        data-url="{{ route('remuneraciones.historial.detalle', $remuneracion->id_remuneracion) }}">
                                    <i class="fas fa-eye"></i> Detalles
                                </button>
                                <a href="{{ route('remuneraciones.pdf', $remuneracion->id_remuneracion) }}"
                                   class="btn btn-sm btn-outline-secondary" title="Descargar recibo PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-success btn-reenviar-correo"
                                        data-url="{{ route('remuneraciones.reenviar_correo', $remuneracion->id_remuneracion) }}">
                                    <i class="fas fa-paper-plane"></i> Reenviar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">Todavía no hay remuneraciones registradas en esta sucursal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($remuneraciones->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center">
                {{ $remuneraciones->links('pagination::bootstrap-4') }}
            </div>
        @endif
    </div>
</div>

<div class="modal fade" id="modal-detalle-lote" tabindex="-1" role="dialog" aria-labelledby="modal-detalle-lote-titulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header text-white" style="background:#252b48;">
                <h5 class="modal-title font-weight-bold" id="modal-detalle-lote-titulo">Detalle de remuneración</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="detalle-lote-resumen" class="mb-3"></div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light"><tr><th>Código</th><th>Contraentrega</th><th class="text-right">Importe</th></tr></thead>
                        <tbody id="detalle-lote-paquetes"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const csrf = $('meta[name="csrf-token"]').attr('content');

    function alerta(mensaje, tipo) {
        $('#historial-alerta').removeClass('alert-success alert-danger alert-warning')
            .addClass('alert-' + tipo).text(mensaje).show();
    }

    $('.btn-detalle-lote').on('click', function () {
        const boton = $(this);
        boton.prop('disabled', true);
        $.ajax({
            url: boton.data('url'),
            method: 'GET',
            headers: {'Accept': 'application/json'}
        }).done(function (data) {
            const resumen = $('#detalle-lote-resumen').empty();
            [
                ['Recibo', data.recibo],
                ['Remitente', data.remitente],
                ['Correo', data.correo],
                ['Cajero', data.cajero],
                ['Sucursal', data.sucursal],
                ['Fecha', data.fecha],
                ['Medio de pago', data.medio_pago],
                ['Total', 'US$ ' + data.total]
            ].forEach(function (item) {
                const fila = $('<div class="d-flex justify-content-between border-bottom py-2"></div>');
                $('<strong></strong>').text(item[0]).appendTo(fila);
                $('<span></span>').text(item[1] || 'No disponible').appendTo(fila);
                resumen.append(fila);
            });

            const paquetes = $('#detalle-lote-paquetes').empty();
            (data.paquetes || []).forEach(function (paquete) {
                const fila = $('<tr></tr>');
                $('<td></td>').text(paquete.codigo).appendTo(fila);
                $('<td></td>').text(paquete.contraentrega).appendTo(fila);
                $('<td class="text-right"></td>').text('US$ ' + paquete.importe).appendTo(fila);
                paquetes.append(fila);
            });
            $('#modal-detalle-lote').modal('show');
        }).fail(function () {
            alerta('No fue posible cargar el detalle de esta remuneración.', 'danger');
        }).always(function () {
            boton.prop('disabled', false);
        });
    });

    $('.btn-reenviar-correo').on('click', function () {
        const boton = $(this);
        if (!window.confirm('¿Deseas reenviar el recibo al correo registrado del remitente? Esto no realizará otro pago.')) return;

        boton.prop('disabled', true).text('Enviando...');
        $.ajax({
            url: boton.data('url'),
            method: 'POST',
            headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}
        }).done(function (data) {
            alerta(data.message, 'success');
            window.location.reload();
        }).fail(function (xhr) {
            const mensaje = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'No fue posible reenviar el comprobante. El pago no se modifica.';
            alerta(mensaje, 'danger');
            boton.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Reenviar');
        });
    });
});
</script>
@endpush
