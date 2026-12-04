@extends('layouts.layout')

@section('titulo', 'Seguimiento de encomienda | Yendo')

@section('contenido')
    <div class="container-fluid py-4">
        <div class="mb-3">
            <a href="{{ route('cliente.encomiendas.index') }}"
               class="btn btn-outline-secondary font-weight-bold">
                <i class="fas fa-arrow-left mr-1"></i> Volver a Mis encomiendas
            </a>
        </div>

        <div class="mb-4">
            <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                <i class="fas fa-route mr-2" style="color: var(--accent-primary);"></i>
                Seguimiento del paquete
            </h2>
            <p class="text-muted mb-0">
                Aquí puedes consultar las actualizaciones registradas durante el recorrido de tu encomienda.
            </p>
        </div>

        <div class="card border-0 shadow-sm mb-4"
             style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center"
                 style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                <strong class="mb-1">
                    <i class="fas fa-barcode mr-1"></i>
                    {{ $encomienda->codigo_rastreo }}
                </strong>
                <span class="badge badge-light px-3 py-2">
                    {{ $estadoActual }}
                </span>
            </div>

            <div class="card-body">
                <div class="row">
                    <div class="col-12 col-md-4 mb-3 mb-md-0">
                        <small class="text-uppercase text-muted font-weight-bold d-block">Fecha de registro</small>
                        <span class="font-weight-bold text-dark">
                            {{ optional($encomienda->fecha_ingreso)->format('d/m/Y h:i A') ?? 'No disponible' }}
                        </span>
                    </div>
                    <div class="col-12 col-md-4 mb-3 mb-md-0">
                        <small class="text-uppercase text-muted font-weight-bold d-block">Sucursal de origen</small>
                        <span class="font-weight-bold text-dark">
                            {{ optional($encomienda->origen)->nombre ?? 'No disponible' }}
                        </span>
                    </div>
                    <div class="col-12 col-md-4">
                        <small class="text-uppercase text-muted font-weight-bold d-block">Sucursal de destino</small>
                        <span class="font-weight-bold text-dark">
                            {{ optional($encomienda->destino)->nombre ?? 'Sin destino asignado' }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <h5 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                Recorrido de tu encomienda
            </h5>
            <p class="text-muted mb-0">Las actualizaciones aparecen desde la más antigua hasta la más reciente.</p>
        </div>

        @if($eventos->isEmpty())
            <div class="card border-0 shadow-sm p-5 text-center bg-white" style="border-radius: 10px;">
                <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                <h5 class="font-weight-bold text-secondary">Aún no hay movimientos registrados</h5>
                <p class="text-muted mb-0">
                    El seguimiento aparecerá aquí cuando se registre la primera actualización de tu paquete.
                </p>
            </div>
        @else
            <div class="ml-2 ml-md-3 pl-4" style="border-left: 3px solid rgba(40, 43, 74, 0.22);">
                @foreach($eventos as $evento)
                    @php
                        $colorPunto = 'var(--midnight-indigo)';

                        if ($evento['tipo'] === 'success') {
                            $colorPunto = '#198754';
                        } elseif ($evento['tipo'] === 'warning') {
                            $colorPunto = '#d39e00';
                        } elseif ($evento['tipo'] === 'pending') {
                            $colorPunto = '#9aa0a6';
                        }
                    @endphp

                    <div class="position-relative mb-4">
                        <span aria-hidden="true"
                              style="position: absolute; left: -34px; top: 14px; width: 17px; height: 17px; border-radius: 50%; background-color: {{ $colorPunto }}; border: 3px solid var(--vanilla-cream); box-shadow: 0 0 0 2px {{ $colorPunto }};">
                        </span>

                        <div class="card border-0 shadow-sm"
                             style="border-radius: 10px; {{ $evento['estado'] === 'Estado actual' ? 'border-left: 4px solid var(--midnight-indigo) !important;' : '' }} {{ $evento['estado'] === 'Pendiente' ? 'opacity: 0.78;' : '' }}">
                            <div class="card-body">
                                <div class="d-flex flex-wrap justify-content-between align-items-start mb-2">
                                    <h6 class="font-weight-bold mb-2" style="color: var(--midnight-indigo);">
                                        {{ $evento['titulo'] }}
                                    </h6>

                                    @if($evento['estado'] === 'Estado actual')
                                        <span class="badge badge-primary px-2 py-2">Estado actual</span>
                                    @elseif($evento['estado'] === 'Completado')
                                        <span class="badge badge-success px-2 py-2">Completado</span>
                                    @else
                                        <span class="badge badge-secondary px-2 py-2">Pendiente</span>
                                    @endif
                                </div>

                                <p class="text-dark mb-2">{{ $evento['descripcion'] }}</p>

                                @if($evento['fecha'])
                                    <small class="text-muted">
                                        <i class="far fa-clock mr-1"></i>
                                        {{ $evento['fecha']->format('d/m/Y · h:i A') }}
                                    </small>
                                @else
                                    <small class="text-muted">
                                        <i class="far fa-clock mr-1"></i>
                                        Próxima actualización
                                    </small>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
