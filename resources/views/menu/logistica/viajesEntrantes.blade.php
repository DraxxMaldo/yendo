@extends('layouts.layout')

@section('titulo', 'Viajes entrantes | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}">
@endpush

@section('contenido')
    @include('layouts.toast')

    <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4">
            <div>
                <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                    <i class="fas fa-truck-loading mr-2" style="color: var(--accent-primary);"></i>
                    Viajes entrantes
                </h2>
                <p class="text-muted mb-0">
                    Manifiestos en tránsito con destino a <strong>{{ $establecimiento->nombre }}</strong>.
                </p>
            </div>
            <a href="{{ route('logistica.inventario') }}" class="btn btn-outline-secondary font-weight-bold rounded-pill px-4 mt-3 mt-lg-0">
                <i class="fas fa-warehouse mr-1"></i> Volver al inventario
            </a>
        </div>

        <div class="row">
            @forelse($viajes as $viaje)
                @php
                    $detalles = $viaje->detallesViaje;
                    $pendientes = $detalles->filter(function ($detalle) {
                        return in_array($detalle->estado_recepcion, [null, 'Pendiente'], true);
                    })->count();
                    $recibidos = $detalles->filter(function ($detalle) {
                        return in_array($detalle->estado_recepcion, ['Recibido', 'Recibido con daño'], true);
                    })->count();
                    $faltantes = $detalles->where('estado_recepcion', 'Faltante')->count();
                @endphp

                <div class="col-12 col-xl-6 mb-4">
                    <div class="card border-0 shadow-sm h-100"
                         style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                        <div class="card-header d-flex justify-content-between align-items-center"
                             style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                            <div>
                                <small class="text-uppercase font-weight-bold" style="opacity: .8;">{{ $viaje->tipo_viaje === 'Devolucion' ? 'Manifiesto de devolución entrante' : 'Manifiesto normal entrante' }}</small>
                                <h5 class="font-weight-bold mb-0">Viaje #{{ $viaje->id_viaje }}</h5>
                            </div>
                            @if($viaje->estado_viaje === 'Finalizado')
                                <span class="badge badge-success px-3 py-2">Finalizado</span>
                            @else
                                <span class="badge badge-info px-3 py-2">En Curso</span>
                            @endif
                        </div>

                        <div class="card-body d-flex flex-column">
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Origen</small>
                                    <strong>{{ optional($viaje->sucursalOrigen)->nombre ?? 'N/D' }}</strong>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Destino</small>
                                    <strong>{{ optional($viaje->sucursalDestino)->nombre ?? 'N/D' }}</strong>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Fecha de salida</small>
                                    <strong>{{ optional($viaje->fecha_salida)->format('d/m/Y H:i:s') ?? 'N/D' }}</strong>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Repartidor</small>
                                    <strong>
                                        @if($viaje->repartidor && $viaje->repartidor->perfil)
                                            {{ trim($viaje->repartidor->perfil->nombres . ' ' . $viaje->repartidor->perfil->apellidos) }}
                                        @else
                                            {{ optional($viaje->repartidor)->correo_electronico ?? 'N/D' }}
                                        @endif
                                    </strong>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap mb-3">
                                <span class="badge badge-secondary mr-2 mb-2">{{ $viaje->detalles_viaje_count }} paquetes</span>
                                <span class="badge badge-warning text-dark mr-2 mb-2">{{ $pendientes }} pendientes</span>
                                <span class="badge badge-success mr-2 mb-2">{{ $recibidos }} recibidos</span>
                                @if($faltantes > 0)
                                    <span class="badge badge-danger mr-2 mb-2">{{ $faltantes }} faltantes</span>
                                @endif
                            </div>

                            <div class="mt-auto">
                                <a href="{{ route('logistica.viajes.entrantes.show', $viaje->id_viaje) }}"
                                   class="btn btn-block text-white font-weight-bold"
                                   style="background-color: var(--midnight-indigo);">
                                    @if($viaje->estado_viaje === 'Finalizado')
                                        <i class="fas fa-clipboard-list mr-2"></i> Consultar conciliación
                                    @else
                                        <i class="fas fa-clipboard-check mr-2"></i> Abrir recepción de paquetes
                                    @endif
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm bg-white text-center p-5" style="border-radius: 10px;">
                        <i class="fas fa-truck-loading fa-3x text-muted mb-3"></i>
                        <h5 class="font-weight-bold text-secondary">No hay viajes entrantes</h5>
                        <p class="text-muted mb-0">
                            Cuando un manifiesto salga de otra sucursal con destino a {{ $establecimiento->nombre }},
                            aparecerá aquí para registrar su recepción.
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
