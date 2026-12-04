@extends('layouts.layout')

@section('titulo', 'Viajes de mi Sucursal | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}">
@endpush

@section('contenido')
    @include('layouts.toast')

    <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4">
            <div>
                <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                    <i class="fas fa-route mr-2" style="color: var(--accent-primary);"></i>
                    Viajes de mi Sucursal
                </h2>
                <p class="text-muted mb-0">
                    Manifiestos con origen en <strong>{{ $establecimiento->nombre }}</strong>.
                    Desde aquí puedes confirmar la salida física de los paquetes.
                </p>
            </div>
            <div class="d-flex flex-column flex-sm-row mt-3 mt-lg-0">
                <a href="{{ route('logistica.inventario') }}" class="btn btn-outline-secondary font-weight-bold rounded-pill px-3 mr-sm-2 mb-2 mb-sm-0">
                    <i class="fas fa-warehouse mr-1"></i> Inventario
                </a>
                <a href="{{ route('logistica.viajes.create') }}" class="btn text-white font-weight-bold rounded-pill px-3"
                   style="background-color: var(--midnight-indigo);">
                    <i class="fas fa-plus mr-1"></i> Preparar viaje
                </a>
            </div>
        </div>

        @if($errors->has('despacho'))
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle mr-1"></i>
                {{ $errors->first('despacho') }}
            </div>
        @endif

        <div class="row">
            @forelse($viajes as $viaje)
                <div class="col-12 mb-4">
                    <div class="card border-0 shadow-sm"
                         style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                        <div class="card-header d-flex flex-column flex-md-row justify-content-between align-items-md-center"
                             style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                            <div>
                                <small class="text-uppercase font-weight-bold" style="opacity: .8;">{{ $viaje->tipo_viaje === 'Devolucion' ? 'Manifiesto de devolución' : 'Manifiesto normal' }}</small>
                                <h5 class="font-weight-bold mb-0">
                                    <i class="fas fa-clipboard-list mr-2"></i> Viaje #{{ $viaje->id_viaje }}
                                </h5>
                            </div>
                            <div class="mt-2 mt-md-0">
                                @if($viaje->estado_viaje === 'Programado')
                                    <span class="badge badge-warning text-dark px-3 py-2">Programado · Pendiente de salida</span>
                                @elseif($viaje->estado_viaje === 'En Curso')
                                    <span class="badge badge-info px-3 py-2">En Curso · En tránsito</span>
                                @elseif($viaje->estado_viaje === 'Cancelado')
                                    <span class="badge badge-danger px-3 py-2">Cancelado · Paquetes liberados</span>
                                @else
                                    <span class="badge badge-success px-3 py-2">{{ $viaje->estado_viaje }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-4 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Sucursal de origen</small>
                                    <strong class="text-dark">
                                        <i class="fas fa-map-marker-alt text-primary mr-1"></i>
                                        {{ optional($viaje->sucursalOrigen)->nombre ?? 'No disponible' }}
                                    </strong>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Sucursal de destino</small>
                                    <strong class="text-dark">
                                        <i class="fas fa-flag-checkered text-success mr-1"></i>
                                        {{ optional($viaje->sucursalDestino)->nombre ?? 'No disponible' }}
                                    </strong>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Fecha de salida</small>
                                    <strong class="text-dark">
                                        <i class="far fa-calendar-alt text-primary mr-1"></i>
                                        {{ $viaje->fecha_salida ? $viaje->fecha_salida->format('d/m/Y H:i:s') : 'Pendiente de salida' }}
                                    </strong>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Repartidor asignado</small>
                                    <strong class="text-dark">
                                        {{ $viaje->repartidor->perfil->nombres ?? $viaje->repartidor->correo_electronico ?? 'No disponible' }}
                                        @if($viaje->repartidor && $viaje->repartidor->perfil)
                                            {{ $viaje->repartidor->perfil->apellidos }}
                                        @endif
                                    </strong>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Placa del vehículo</small>
                                    <strong class="text-dark">{{ $viaje->placa_vehiculo }}</strong>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <small class="text-muted text-uppercase font-weight-bold d-block">Paquetes asignados</small>
                                    <strong class="text-dark">{{ $viaje->detalles_viaje_count }}</strong>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="font-weight-bold text-uppercase mb-0" style="color: var(--midnight-indigo);">
                                    <i class="fas fa-boxes mr-1"></i> Paquetes del manifiesto
                                </h6>
                                <span class="badge badge-secondary">{{ $viaje->detalles_viaje_count }} paquete(s)</span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover bg-white mb-3">
                                    <thead>
                                        <tr>
                                            <th>Código de rastreo</th>
                                            <th>Remitente</th>
                                            <th>Estado del paquete</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($viaje->detallesViaje as $detalle)
                                            <tr>
                                                <td class="font-weight-bold text-nowrap">
                                                    {{ $detalle->encomienda->codigo_rastreo ?? 'Encomienda no disponible' }}
                                                </td>
                                                <td>
                                                    @if($detalle->encomienda && $detalle->encomienda->remitente)
                                                        {{ $detalle->encomienda->remitente->correo_electronico }}
                                                    @else
                                                        No disponible
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($viaje->estado_viaje === 'Programado')
                                                        <span class="badge badge-warning text-dark">Pendiente de despacho</span>
                                                    @elseif($viaje->estado_viaje === 'En Curso')
                                                        <span class="badge badge-info">En Tránsito</span>
                                                    @elseif($viaje->estado_viaje === 'Cancelado')
                                                        <span class="badge badge-danger">Viaje cancelado</span>
                                                    @else
                                                        <span class="badge badge-success">Viaje finalizado</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="3" class="text-center text-muted py-3">
                                                    Este manifiesto no tiene paquetes asociados.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            @if($viaje->estado_viaje === 'Programado')
                                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">
                                    <form action="{{ route('logistica.viajes.despachar', $viaje->id_viaje) }}"
                                          method="POST"
                                          class="mb-2 mb-lg-0"
                                          onsubmit="this.fecha_dispositivo.value = new Date().toISOString(); return confirm('¿Confirmas que todos los paquetes de este manifiesto abandonaron físicamente la sucursal? Esta acción registrará los movimientos de salida.');">
                                        @csrf
                                        <input type="hidden" name="fecha_dispositivo" value="">
                                        <small class="text-muted d-block mb-2">
                                            Al confirmar, todos los paquetes pasarán a estado <strong>En Tránsito</strong>.
                                        </small>
                                        <button type="submit" class="btn btn-success font-weight-bold px-4">
                                            <i class="fas fa-truck-moving mr-2"></i> Confirmar salida del viaje
                                        </button>
                                    </form>

                                    <form action="{{ route('logistica.viajes.cancelar', $viaje->id_viaje) }}"
                                          method="POST"
                                          onsubmit="return confirm('¿Cancelar el manifiesto #{{ $viaje->id_viaje }}? Sus paquetes quedarán liberados para una nueva asignación.');">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-danger font-weight-bold px-4">
                                            <i class="fas fa-ban mr-2"></i> Cancelar viaje
                                        </button>
                                    </form>
                                </div>
                            @elseif($viaje->estado_viaje === 'En Curso')
                                <div class="border-top pt-3">
                                    <small class="text-muted">
                                        @if($viaje->confirmadorDespacho)
                                            <i class="fas fa-user-check mr-1"></i>
                                            Despacho confirmado por:
                                            <strong>
                                                {{ $viaje->confirmadorDespacho->perfil->nombres ?? $viaje->confirmadorDespacho->correo_electronico }}
                                                @if($viaje->confirmadorDespacho->perfil)
                                                    {{ $viaje->confirmadorDespacho->perfil->apellidos }}
                                                @endif
                                            </strong>
                                        @endif
                                    </small>
                                </div>
                            @elseif($viaje->estado_viaje === 'Cancelado')
                                <div class="border-top pt-3 text-danger small">
                                    <i class="fas fa-ban mr-1"></i> Este viaje fue cancelado antes de su despacho. Sus paquetes pueden asignarse nuevamente.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm bg-white text-center p-5" style="border-radius: 10px;">
                        <i class="fas fa-route fa-3x text-muted mb-3"></i>
                        <h5 class="font-weight-bold text-secondary">Todavía no hay viajes en esta sucursal</h5>
                        <p class="text-muted mb-3">
                            Cuando prepares un manifiesto, aparecerá aquí para que puedas confirmar su salida.
                        </p>
                        <a href="{{ route('logistica.viajes.create') }}"
                           class="btn text-white font-weight-bold rounded-pill px-4 mx-auto"
                           style="background-color: var(--midnight-indigo);">
                            <i class="fas fa-plus mr-1"></i> Preparar primer viaje
                        </a>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $viajes->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection
