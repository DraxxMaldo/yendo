@extends('layouts.layout')

@section('titulo', 'Mis encomiendas | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}">
    <link rel="stylesheet" href="{{ asset('css/paquetes-registrados.css') }}">
@endpush

@section('contenido')
    <div class="container-fluid py-4">
        <div class="mb-4">
            <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                <i class="fas fa-box-open mr-2" style="color: var(--accent-primary);"></i>
                Mis encomiendas
            </h2>
            <p class="text-muted mb-0">
                Consulta los paquetes que has enviado y revisa su estado más reciente.
            </p>
        </div>

        {{-- Búsqueda por código de rastreo --}}
        <div class="card border-0 shadow-sm mb-4"
             style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
            <div class="card-body">
                <form action="{{ route('cliente.encomiendas.index') }}" method="GET">
                    <div class="form-row align-items-end">
                        <div class="col-md-5 mb-2">
                            <label for="buscar-encomienda" class="font-weight-bold small text-uppercase">
                                Buscar por código de rastreo
                            </label>
                            <input
                                type="text"
                                id="buscar-encomienda"
                                name="buscar"
                                class="form-control"
                                value="{{ $buscar }}"
                                maxlength="50"
                                placeholder="Ejemplo: YND-ABC123"
                            >
                        </div>
                        <div class="col-md-4 mb-2">
                            <label for="filtrar-estado" class="font-weight-bold small text-uppercase">
                                Filtrar por estado
                            </label>
                            <select id="filtrar-estado" name="estado" class="form-control">
                                <option value="">Todos los estados</option>
                                <option value="Ingresado" {{ $estado === 'Ingresado' ? 'selected' : '' }}>En sucursal / recibido</option>
                                <option value="En Tránsito" {{ $estado === 'En Tránsito' ? 'selected' : '' }}>En camino</option>
                                <option value="Entregado al destinatario" {{ $estado === 'Entregado al destinatario' ? 'selected' : '' }}>Entregado al destinatario</option>
                                <option value="Entregado" {{ $estado === 'Entregado' ? 'selected' : '' }}>Entregado (registro anterior)</option>
                                <option value="Devuelto a sucursal de origen" {{ $estado === 'Devuelto a sucursal de origen' ? 'selected' : '' }}>Devuelto a sucursal de origen</option>
                                <option value="Devuelto al remitente" {{ $estado === 'Devuelto al remitente' ? 'selected' : '' }}>Devuelto al remitente</option>
                                <option value="No Retirado" {{ $estado === 'No Retirado' ? 'selected' : '' }}>No retirado</option>
                                <option value="Remunerado" {{ $estado === 'Remunerado' ? 'selected' : '' }}>Remunerado</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2 d-flex">
                            <button type="submit" class="btn text-white font-weight-bold mr-2 flex-fill"
                                    style="background-color: var(--midnight-indigo);">
                                <i class="fas fa-filter mr-1"></i> Aplicar
                            </button>
                            @if($buscar !== '' || $estado !== '')
                                <a href="{{ route('cliente.encomiendas.index') }}"
                                   class="btn btn-outline-secondary font-weight-bold">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </div>
                    @error('buscar')
                        <small class="text-danger d-block mt-2">{{ $message }}</small>
                    @enderror
                    @error('estado')
                        <small class="text-danger d-block mt-2">{{ $message }}</small>
                    @enderror
                </form>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <h6 class="font-weight-bold text-uppercase mb-1" style="color: var(--midnight-indigo);">
                Tus paquetes
            </h6>
            <span class="badge badge-secondary px-3 py-2">
                {{ $encomiendas->total() }} encomienda(s)
            </span>
        </div>

        <div class="row">
            @forelse($encomiendas as $encomienda)
                @php
                    $nombreSucursalOrigen = optional($encomienda->origen)->nombre ?? 'No disponible';
                    $nombreSucursalDestino = optional($encomienda->destino)->nombre ?? 'Sin destino asignado';
                    $idSucursalActual = $encomienda->id_sucursal_actual !== null
                        ? (int) $encomienda->id_sucursal_actual
                        : null;

                    $estadoEtiqueta = 'Pendiente de actualización';
                    $claseEstado = 'badge-secondary';
                    $ubicacionActual = 'Todavía no hay movimientos disponibles.';

                    if ($encomienda->estado_actual === 'En Tránsito') {
                        $estadoEtiqueta = 'En camino';
                        $claseEstado = 'badge-info';
                        $ubicacionActual = 'En camino desde ' . $nombreSucursalOrigen
                            . ' hacia ' . $nombreSucursalDestino . '.';
                    } elseif ($encomienda->estado_actual === 'Devuelto a sucursal de origen') {
                        $estadoEtiqueta = 'Devuelto a sucursal de origen';
                        $claseEstado = 'badge-warning text-dark';
                        $ubicacionActual = 'Tu paquete regresó a la sucursal de origen y espera ser retirado.';
                    } elseif ($encomienda->estado_actual === 'Devuelto al remitente') {
                        $estadoEtiqueta = 'Devuelto al remitente';
                        $claseEstado = 'badge-success';
                        $ubicacionActual = 'Tu encomienda fue recuperada por el remitente en la sucursal de origen.';
                    } elseif ($encomienda->estado_actual === 'Ingresado') {
                        if (
                            $idSucursalActual !== null
                            && $idSucursalActual === (int) $encomienda->id_establecimiento_origen
                        ) {
                            $estadoEtiqueta = 'En sucursal de origen';
                            $claseEstado = 'badge-primary';
                            $ubicacionActual = 'Actualmente en ' . $encomienda->nombre_sucursal_actual . '.';
                        } elseif (
                            $idSucursalActual !== null
                            && $encomienda->id_establecimiento_destino !== null
                            && $idSucursalActual === (int) $encomienda->id_establecimiento_destino
                        ) {
                            $estadoEtiqueta = 'Recibido en destino';
                            $claseEstado = 'badge-success';
                            $ubicacionActual = 'Tu paquete fue recibido en ' . $encomienda->nombre_sucursal_actual . '.';
                        } elseif ($encomienda->nombre_sucursal_actual) {
                            $estadoEtiqueta = 'En sucursal';
                            $claseEstado = 'badge-info';
                            $ubicacionActual = 'Actualmente en ' . $encomienda->nombre_sucursal_actual . '.';
                        } else {
                            $estadoEtiqueta = 'Ubicación pendiente';
                            $claseEstado = 'badge-warning text-dark';
                            $ubicacionActual = 'El movimiento no tiene una sucursal identificada.';
                        }
                    } elseif ($encomienda->estado_actual === 'Remunerado') {
                        $estadoEtiqueta = 'Remunerado';
                        $claseEstado = 'badge-success';
                        $ubicacionActual = 'El proceso de tu encomienda finalizó. La remuneración correspondiente ya fue entregada al remitente.';
                    } elseif (in_array($encomienda->estado_actual, ['Entregado al destinatario', 'Entregado'], true)) {
                        $estadoEtiqueta = 'Entregado al destinatario';
                        $claseEstado = 'badge-success';
                        $ubicacionActual = 'Tu encomienda ya fue entregada al destinatario en ' . $nombreSucursalDestino . '.';
                    } elseif ($encomienda->estado_actual === 'No Retirado') {
                        $estadoEtiqueta = 'No retirado';
                        $claseEstado = 'badge-warning text-dark';
                        $ubicacionActual = 'El último movimiento registrado indica que no fue retirado.';
                    }

                    $fechaUltimaActualizacion = $encomienda->fecha_ultima_actualizacion
                        ? \Carbon\Carbon::parse($encomienda->fecha_ultima_actualizacion)->format('d/m/Y h:i A')
                        : 'Sin movimientos registrados';
                @endphp

                <div class="col-12 col-md-6 col-xl-4 mb-4">
                    <div class="card border-0 shadow-sm h-100"
                         style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-center"
                             style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                            <strong class="mb-1">
                                <i class="fas fa-barcode mr-1"></i>
                                {{ $encomienda->codigo_rastreo }}
                            </strong>
                            <span class="badge {{ $claseEstado }} px-2 py-2">
                                {{ $estadoEtiqueta }}
                            </span>
                        </div>

                        <div class="card-body">
                            <div class="mb-3">
                                <small class="text-uppercase text-muted font-weight-bold d-block">
                                    Fecha de registro
                                </small>
                                <span class="font-weight-bold text-dark">
                                    {{ optional($encomienda->fecha_ingreso)->format('d/m/Y h:i A') ?? 'No disponible' }}
                                </span>
                            </div>

                            <div class="row mb-3">
                                <div class="col-6">
                                    <small class="text-uppercase text-muted font-weight-bold d-block">
                                        Sucursal de origen
                                    </small>
                                    <span class="text-dark">
                                        <i class="fas fa-map-marker-alt text-primary mr-1"></i>
                                        {{ $nombreSucursalOrigen }}
                                    </span>
                                </div>
                                <div class="col-6">
                                    <small class="text-uppercase text-muted font-weight-bold d-block">
                                        Sucursal de destino
                                    </small>
                                    <span class="text-dark">
                                        <i class="fas fa-flag-checkered text-success mr-1"></i>
                                        {{ $nombreSucursalDestino }}
                                    </span>
                                </div>
                            </div>

                            <div class="rounded p-3 mb-3" style="background-color: rgba(40, 43, 74, 0.06);">
                                <small class="text-uppercase text-muted font-weight-bold d-block mb-1">
                                    Ubicación / situación actual
                                </small>
                                <span class="text-dark">{{ $ubicacionActual }}</span>
                            </div>

                            <div class="border-top pt-3">
                                <small class="text-uppercase text-muted font-weight-bold d-block">
                                    Última actualización
                                </small>
                                <span class="text-dark">
                                    <i class="far fa-clock text-primary mr-1"></i>
                                    {{ $fechaUltimaActualizacion }}
                                </span>
                            </div>

                            <div class="mt-3">
                                <a href="{{ route('cliente.encomiendas.show', $encomienda->id_encomienda) }}"
                                   class="btn btn-outline-primary btn-block font-weight-bold">
                                    <i class="fas fa-route mr-1"></i> Ver seguimiento
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card border-0 shadow-sm p-5 text-center bg-white" style="border-radius: 10px;">
                        <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                        @if($buscar !== '' || $estado !== '')
                            <h5 class="font-weight-bold text-secondary">No encontramos encomiendas con esos criterios</h5>
                            <p class="text-muted mb-0">
                                No hay paquetes que coincidan con la búsqueda y el estado seleccionados.
                            </p>
                        @else
                            <h5 class="font-weight-bold text-secondary">Todavía no tienes encomiendas</h5>
                            <p class="text-muted mb-0">
                                Cuando registres un paquete con tu cuenta como remitente, aparecerá en este apartado.
                            </p>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $encomiendas->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection
