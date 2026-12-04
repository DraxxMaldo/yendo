@extends('layouts.layout')

@section('titulo', 'Mis viajes asignados | Yendo')

@section('contenido')
    <div class="container-fluid py-4">
        <div class="mb-4">
            <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                <i class="fas fa-route mr-2" style="color: var(--accent-primary);"></i>
                Mis viajes asignados
            </h2>
            <p class="text-muted mb-0">
                Consulta los viajes que logística ha asignado a tu usuario y revisa las encomiendas que transportas.
            </p>
        </div>

        <div class="card border-0 shadow-sm mb-4"
             style="border-left: 5px solid var(--midnight-indigo) !important; border-radius: 10px;">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small text-uppercase font-weight-bold">Viajes asignados</span>
                    <h3 class="font-weight-bold text-dark mb-0">
                        {{ $viajes->total() }}
                        <small class="text-muted font-weight-normal">viaje(s)</small>
                    </h3>
                </div>
                <div class="rounded p-3 text-white" style="background-color: var(--midnight-indigo);">
                    <i class="fas fa-truck-moving fa-2x" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="row">
            @forelse($viajes as $viaje)
                <div class="col-12 mb-4">
                    <div class="card border-0 shadow-sm h-100"
                         style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                        <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center"
                             style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                            <div>
                                <small class="text-uppercase font-weight-bold" style="opacity: .8;">{{ $viaje->tipo_viaje === 'Devolucion' ? 'Manifiesto de devolución' : 'Manifiesto de viaje' }}</small>
                                <h5 class="font-weight-bold mb-0">
                                    <i class="fas fa-clipboard-list mr-2"></i>
                                    Viaje #{{ $viaje->id_viaje }}
                                </h5>
                            </div>
                            <div class="mt-2 mt-md-0">
                                @if($viaje->estado_viaje === 'Programado')
                                    <span class="badge badge-warning text-dark px-3 py-2">Programado</span>
                                @elseif($viaje->estado_viaje === 'En Curso')
                                    <span class="badge badge-info px-3 py-2">En Curso</span>
                                @else
                                    <span class="badge badge-success px-3 py-2">{{ $viaje->estado_viaje }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="row align-items-center mb-4">
                                <div class="col-md-4 mb-3 mb-md-0">
                                    <small class="text-uppercase text-muted font-weight-bold d-block">Sucursal de origen</small>
                                    <div class="font-weight-bold text-dark">
                                        <i class="fas fa-map-marker-alt text-primary mr-1"></i>
                                        {{ optional($viaje->sucursalOrigen)->nombre ?? 'No disponible' }}
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3 mb-md-0">
                                    <small class="text-uppercase text-muted font-weight-bold d-block">Sucursal de destino</small>
                                    <div class="font-weight-bold text-dark">
                                        <i class="fas fa-flag-checkered text-success mr-1"></i>
                                        {{ optional($viaje->sucursalDestino)->nombre ?? 'No disponible' }}
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-uppercase text-muted font-weight-bold d-block">Fecha de salida</small>
                                    <div class="font-weight-bold text-dark">
                                        <i class="far fa-calendar-alt text-primary mr-1"></i>
                                        {{ $viaje->fecha_salida ? $viaje->fecha_salida->format('d/m/Y H:i') : 'Pendiente de salida' }}
                                    </div>
                                </div>
                            </div>

                            <div class="row mb-4">
                                <div class="col-sm-6 col-lg-4 mb-2">
                                    <div class="p-3 bg-white rounded h-100">
                                        <small class="text-muted text-uppercase font-weight-bold d-block">Paquetes asignados</small>
                                        <span class="h5 font-weight-bold mb-0 text-dark">
                                            {{ $viaje->detalles_viaje_count }}
                                        </span>
                                        <span class="text-muted small">encomienda(s)</span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-4 mb-2">
                                    <div class="p-3 bg-white rounded h-100">
                                        <small class="text-muted text-uppercase font-weight-bold d-block">Placa del vehículo</small>
                                        <span class="font-weight-bold text-dark">
                                            {{ $viaje->placa_vehiculo ?: 'No registrada' }}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-4 mb-2">
                                    <div class="p-3 bg-white rounded h-100">
                                        <small class="text-muted text-uppercase font-weight-bold d-block">Estado del viaje</small>
                                        <span class="font-weight-bold text-dark">{{ $viaje->estado_viaje }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="font-weight-bold text-uppercase mb-0" style="color: var(--midnight-indigo);">
                                    <i class="fas fa-boxes mr-1"></i> Detalle de encomiendas
                                </h6>
                                <span class="badge badge-secondary">
                                    {{ $viaje->detalles_viaje_count }} paquete(s)
                                </span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover bg-white mb-0">
                                    <thead>
                                        <tr>
                                            <th>Código de rastreo</th>
                                            <th>Remitente</th>
                                            <th>Tipo de envío</th>
                                            <th>Fecha de registro</th>
                                            <th class="text-right">Valor declarado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($viaje->detallesViaje as $detalle)
                                            @if($detalle->encomienda)
                                                @php
                                                    $encomienda = $detalle->encomienda;
                                                    $remitente = $encomienda->remitente;
                                                    $perfilRemitente = $remitente ? $remitente->perfil : null;
                                                @endphp
                                                <tr>
                                                    <td class="font-weight-bold text-nowrap">
                                                        <i class="fas fa-barcode text-primary mr-1"></i>
                                                        {{ $encomienda->codigo_rastreo }}
                                                    </td>
                                                    <td>
                                                        @if($perfilRemitente)
                                                            {{ trim($perfilRemitente->nombres . ' ' . $perfilRemitente->apellidos) }}
                                                        @else
                                                            {{ $remitente->correo_electronico ?? 'No disponible' }}
                                                        @endif
                                                        @if($remitente)
                                                            <small class="d-block text-muted">{{ $remitente->correo_electronico }}</small>
                                                        @endif
                                                    </td>
                                                    <td>{{ optional($encomienda->tipoEnvio)->nombre_tipo ?? 'No disponible' }}</td>
                                                    <td class="text-nowrap">
                                                        {{ optional($encomienda->fecha_ingreso)->format('d/m/Y H:i') ?? 'No disponible' }}
                                                    </td>
                                                    <td class="text-right text-nowrap">
                                                        US$ {{ number_format((float) $encomienda->valor_declarado_producto, 2) }}
                                                    </td>
                                                </tr>
                                            @endif
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-3">
                                                    Este manifiesto no tiene encomiendas registradas.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm p-5 text-center bg-white" style="border-radius: 10px;">
                        <i class="fas fa-route fa-3x text-muted mb-3"></i>
                        <h5 class="font-weight-bold text-secondary">Aún no tienes viajes asignados</h5>
                        <p class="text-muted mb-0">
                            Cuando logística cree un manifiesto y te asigne como repartidor, aparecerá en esta sección.
                        </p>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $viajes->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection
