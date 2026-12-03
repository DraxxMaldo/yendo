@extends('layouts.layout')

@section('titulo', 'Inventario de mi Sucursal | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}">
    <link rel="stylesheet" href="{{ asset('css/paquetes-registrados.css') }}">
@endpush

@section('contenido')
    @include('layouts.toast')

    <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <h2 class="fw-bold" style="color: var(--midnight-indigo);">
                    <i class="fas fa-warehouse mr-2" style="color: var(--accent-primary);"></i>
                    Inventario de mi Sucursal
                </h2>
                <p class="text-muted mb-0">
                    Paquetes disponibles físicamente en <strong>{{ $establecimiento->nombre }}</strong>.
                </p>
            </div>
            <div class="d-flex flex-column flex-sm-row mt-3 mt-md-0">
                <a href="{{ route('logistica.viajes.entrantes') }}"
                   class="btn btn-outline-secondary fw-bold rounded-pill px-4 py-2 mr-sm-2 mb-2 mb-sm-0">
                    <i class="fas fa-truck-loading mr-2"></i> Viajes entrantes
                </a>
                <a href="{{ route('logistica.viajes.index') }}"
                   class="btn btn-outline-primary fw-bold rounded-pill px-4 py-2 mr-sm-2 mb-2 mb-sm-0">
                    <i class="fas fa-clipboard-list mr-2"></i> Ver viajes
                </a>
                <a href="{{ route('logistica.viajes.create') }}"
                   class="btn fw-bold rounded-pill px-4 py-2 shadow-sm"
                   style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                    <i class="fas fa-route mr-2"></i> Preparar viaje
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4 p-4"
             style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
            <form action="{{ route('logistica.inventario') }}" method="GET">
                <div class="row align-items-end">
                    <div class="col-md-8 mb-3 mb-md-0">
                        <label class="fw-bold small text-uppercase text-secondary">
                            Buscar por código de rastreo o correo del remitente
                        </label>
                        <input type="text" name="buscar" class="form-control"
                               placeholder="Ej. YND-ABC123 o correo@ejemplo.com"
                               value="{{ $buscar }}">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn px-4 fw-bold mr-2 text-white shadow-sm"
                                style="background-color: var(--midnight-indigo);">
                            <i class="fas fa-search mr-1"></i> Buscar
                        </button>
                        @if($buscar !== '')
                            <a href="{{ route('logistica.inventario') }}" class="btn btn-outline-secondary fw-bold px-3">
                                <i class="fas fa-times mr-1"></i> Limpiar
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card border-0 shadow-sm p-3 bg-white d-flex flex-row justify-content-between align-items-center"
                     style="border-left: 5px solid var(--midnight-indigo) !important; border-radius: 8px;">
                    <div class="d-flex align-items-center">
                        <div class="p-3 rounded mr-3 text-white" style="background-color: var(--midnight-indigo);">
                            <i class="fas fa-boxes fa-2x"></i>
                        </div>
                        <div>
                            <span class="text-muted small text-uppercase fw-bold d-block">
                                Paquetes disponibles en {{ $establecimiento->nombre }}
                            </span>
                            <h3 class="fw-bold text-dark mb-0">
                                {{ $encomiendas->total() }}
                                <span class="fs-6 text-muted font-weight-normal">paquete(s)</span>
                            </h3>
                        </div>
                    </div>
                    <div class="text-right pr-3">
                        <span class="text-muted small text-uppercase fw-bold d-block">Estado del inventario</span>
                        <span class="badge badge-success">Según últimos movimientos</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            @forelse($encomiendas as $encomienda)
                <div class="col-md-6 col-xl-4 mb-4">
                    <div class="card border-0 shadow-sm h-100"
                         style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="badge badge-primary px-3 py-2 fw-bold"
                                          style="background-color: var(--midnight-indigo); font-size: 0.85rem;">
                                        <i class="fas fa-barcode mr-1"></i> {{ $encomienda->codigo_rastreo }}
                                    </span>
                                    <span class="badge badge-success">Disponible</span>
                                </div>

                                <ul class="list-unstyled small text-secondary mb-3 mt-3">
                                    <li class="mb-2">
                                        <i class="fas fa-map-marker-alt mr-1 text-primary"></i>
                                        <strong>Origen:</strong> {{ optional($encomienda->origen)->nombre ?? 'N/D' }}
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-flag-checkered mr-1 text-primary"></i>
                                        <strong>Destino:</strong> {{ optional($encomienda->destino)->nombre ?? 'Sin destino asignado' }}
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-envelope mr-1 text-primary"></i>
                                        <strong>Remitente:</strong> {{ optional($encomienda->remitente)->correo_electronico ?? 'N/D' }}
                                    </li>
                                    <li class="mb-2">
                                        <i class="far fa-calendar-alt mr-1 text-primary"></i>
                                        <strong>Fecha de ingreso:</strong>
                                        {{ optional($encomienda->fecha_ingreso)->format('d/m/Y H:i:s') ?? 'N/D' }}
                                    </li>
                                    <li class="mb-2">
                                        <i class="fas fa-info-circle mr-1 text-primary"></i>
                                        <strong>Estado actual:</strong> {{ $encomienda->estado_actual }}
                                    </li>
                                </ul>
                            </div>

                            <div class="border-top pt-2 mt-2 d-flex justify-content-between align-items-center text-muted"
                                 style="font-size: 0.75rem;">
                                <span>
                                    <i class="far fa-clock mr-1"></i>
                                    Último movimiento:
                                    {{ \Carbon\Carbon::parse($encomienda->fecha_ultimo_movimiento)->format('d/m/Y H:i:s') }}
                                </span>
                                <span class="badge badge-secondary">#{{ $encomienda->id_encomienda }}</span>
                            </div>

                            <div class="mt-3">
                                <button type="button" class="btn btn-outline-primary btn-sm btn-block fw-bold"
                                        data-toggle="modal"
                                        data-target="#detalleInventarioModal{{ $encomienda->id_encomienda }}">
                                    <i class="fas fa-eye mr-1"></i> Ver detalles del paquete
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="detalleInventarioModal{{ $encomienda->id_encomienda }}"
                         tabindex="-1" role="dialog"
                         aria-labelledby="detalleInventarioTitulo{{ $encomienda->id_encomienda }}" aria-hidden="true">
                        <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                            <div class="modal-content"
                                 style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo); border-radius: 10px;">
                                <div class="modal-header"
                                     style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                                    <div>
                                        <h5 class="modal-title fw-bold mb-1"
                                            id="detalleInventarioTitulo{{ $encomienda->id_encomienda }}">
                                            <i class="fas fa-box-open mr-2"></i> Detalles del paquete
                                        </h5>
                                        <small>{{ $encomienda->codigo_rastreo }}</small>
                                    </div>
                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>

                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <h6 class="font-weight-bold text-uppercase text-secondary">Información del remitente</h6>
                                            <p class="mb-1">
                                                <strong>Nombre:</strong>
                                                @if($encomienda->remitente && $encomienda->remitente->perfil)
                                                    {{ trim($encomienda->remitente->perfil->nombres . ' ' . $encomienda->remitente->perfil->apellidos) }}
                                                @else
                                                    N/D
                                                @endif
                                            </p>
                                            <p class="mb-1">
                                                <strong>Correo:</strong>
                                                {{ optional($encomienda->remitente)->correo_electronico ?? 'N/D' }}
                                            </p>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <h6 class="font-weight-bold text-uppercase text-secondary">Identificación</h6>
                                            <p class="mb-1"><strong>ID:</strong> {{ $encomienda->id_encomienda }}</p>
                                            <p class="mb-1"><strong>Código:</strong> {{ $encomienda->codigo_rastreo }}</p>
                                            <p class="mb-1">
                                                <strong>Fecha de ingreso:</strong>
                                                {{ optional($encomienda->fecha_ingreso)->format('d/m/Y H:i:s') ?? 'N/D' }}
                                            </p>
                                        </div>

                                        <div class="col-12"><hr></div>

                                        <div class="col-md-6 mb-3">
                                            <h6 class="font-weight-bold text-uppercase text-secondary">Ruta</h6>
                                            <p class="mb-1">
                                                <strong>Sucursal de origen:</strong> {{ optional($encomienda->origen)->nombre ?? 'N/D' }}
                                            </p>
                                            <p class="mb-1">
                                                <strong>Sucursal de destino:</strong> {{ optional($encomienda->destino)->nombre ?? 'Sin destino asignado' }}
                                            </p>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <h6 class="font-weight-bold text-uppercase text-secondary">Estado actual</h6>
                                            <p class="mb-1">
                                                <strong>Estado:</strong>
                                                <span class="badge badge-success">{{ $encomienda->estado_actual }}</span>
                                            </p>
                                            <p class="mb-1">
                                                <strong>Sucursal actual:</strong> {{ $establecimiento->nombre }}
                                            </p>
                                            <p class="mb-1">
                                                <strong>Último movimiento:</strong>
                                                {{ \Carbon\Carbon::parse($encomienda->fecha_ultimo_movimiento)->format('d/m/Y H:i:s') }}
                                            </p>
                                        </div>

                                        <div class="col-12"><hr></div>

                                        <div class="col-md-6 mb-3">
                                            <h6 class="font-weight-bold text-uppercase text-secondary">Servicio</h6>
                                            <p class="mb-1">
                                                <strong>Tipo de envío:</strong> {{ optional($encomienda->tipoEnvio)->nombre_tipo ?? 'N/D' }}
                                            </p>
                                        </div>

                                        <div class="col-md-6 mb-3">
                                            <h6 class="font-weight-bold text-uppercase text-secondary">Información del paquete</h6>
                                            <p class="mb-1">
                                                <strong>Valor declarado:</strong>
                                                US$ {{ number_format($encomienda->valor_declarado_producto, 2) }}
                                            </p>
                                            <p class="mb-1">
                                                <strong>Pago contraentrega:</strong>
                                                @if($encomienda->es_pago_contraentrega)
                                                    <span class="badge badge-warning text-dark">Sí</span>
                                                @else
                                                    <span class="badge badge-success">No (Pagado)</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cerrar</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm p-5 text-center bg-white" style="border-radius: 10px;">
                        <i class="fas fa-warehouse fa-3x text-muted mb-3"></i>
                        <h5 class="fw-bold text-secondary">No hay paquetes disponibles</h5>
                        <p class="text-muted small mb-0">
                            @if($buscar !== '')
                                No se encontraron paquetes que coincidan con tu búsqueda en esta sucursal.
                            @else
                                No hay encomiendas disponibles en {{ $establecimiento->nombre }}.
                            @endif
                        </p>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $encomiendas->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection
