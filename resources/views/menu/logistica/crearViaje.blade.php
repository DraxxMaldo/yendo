@extends('layouts.layout')

@section('titulo', 'Preparar Viaje | Yendo')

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
                    <i class="fas fa-route mr-2" style="color: var(--accent-primary);"></i>
                    Preparar nuevo viaje
                </h2>
                <p class="text-muted mb-0">
                    Selecciona paquetes de <strong>{{ $sucursalOrigen->nombre }}</strong> para trasladarlos a otra sucursal.
                </p>
            </div>
            <a href="{{ route('logistica.inventario') }}" class="btn btn-outline-secondary fw-bold rounded-pill px-4 mt-3 mt-md-0">
                <i class="fas fa-arrow-left mr-1"></i> Volver al inventario
            </a>
        </div>

        @if($destinos->isEmpty())
            <div class="alert alert-warning">
                Tu empresa no tiene otra sucursal disponible para recibir paquetes.
            </div>
        @else
            <!-- Paso 1: definir destino y filtrar paquetes -->
            <div class="card border-0 shadow-sm p-4 mb-4"
                 style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                <h5 class="font-weight-bold mb-3" style="color: var(--midnight-indigo);">
                    <span class="badge badge-primary mr-2">1</span> Seleccionar sucursal de destino
                </h5>

                <form action="{{ route('logistica.viajes.create') }}" method="GET">
                    <div class="form-row align-items-end">
                        <div class="col-md-6 mb-3">
                            <label class="small font-weight-bold text-uppercase">Sucursal de origen</label>
                            <input type="text" class="form-control bg-light" value="{{ $sucursalOrigen->nombre }}" disabled>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="destino" class="small font-weight-bold text-uppercase">Sucursal de destino</label>
                            <select name="destino" id="destino" class="form-control" required>
                                <option value="">Seleccione una sucursal...</option>
                                @foreach($destinos as $destino)
                                    <option value="{{ $destino->id_establecimiento }}"
                                        {{ (string) $destinoId === (string) $destino->id_establecimiento ? 'selected' : '' }}>
                                        {{ $destino->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8 mb-3">
                            <label for="buscar" class="small font-weight-bold text-uppercase">Buscar paquetes</label>
                            <input type="text" name="buscar" id="buscar" class="form-control"
                                   value="{{ $buscar }}" placeholder="Código de rastreo o correo del remitente">
                        </div>
                        <div class="col-md-4 mb-3">
                            <button type="submit" class="btn btn-block fw-bold text-white"
                                    style="background-color: var(--midnight-indigo);">
                                <i class="fas fa-search mr-1"></i> Ver paquetes disponibles
                            </button>
                        </div>
                    </div>
                    <small class="text-muted">
                        Solo se mostrarán paquetes cuyo destino registrado coincida con la sucursal seleccionada.
                        Al cambiar de destino o búsqueda se reiniciará la selección anterior.
                    </small>
                </form>
            </div>

            @if($destinoSeleccionado)
                <!-- Paso 2: seleccionar paquetes; la selección se conserva al actualizar y cambiar de página -->
                <div class="card border-0 shadow-sm p-4 mb-4"
                     style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3">
                        <div>
                            <h5 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                                <span class="badge badge-primary mr-2">2</span> Seleccionar paquetes
                            </h5>
                            <p class="small text-muted mb-0">
                                Destino del viaje: <strong>{{ $destinoSeleccionado->nombre }}</strong>
                            </p>
                        </div>
                        <span class="badge badge-info px-3 py-2 mt-2 mt-md-0">
                            {{ count($seleccionados) }} seleccionado(s)
                        </span>
                    </div>

                    @php
                        $idsEnPagina = $paquetes->getCollection()
                            ->pluck('id_encomienda')
                            ->map(fn ($id) => (int) $id)
                            ->all();
                    @endphp

                    <form action="{{ route('logistica.viajes.create') }}" method="GET">
                        <input type="hidden" name="destino" value="{{ $destinoId }}">
                        <input type="hidden" name="buscar" value="{{ $buscar }}">

                        @foreach($seleccionados as $idSeleccionado)
                            @if(!in_array((int) $idSeleccionado, $idsEnPagina, true))
                                <input type="hidden" name="seleccionados[]" value="{{ $idSeleccionado }}">
                            @endif
                        @endforeach

                        <div class="table-responsive bg-white rounded border border-dark">
                            <table class="table table-hover mb-0">
                                <thead class="thead-dark" style="background-color: var(--midnight-indigo);">
                                    <tr>
                                        <th class="text-center">Seleccionar</th>
                                        <th>Código de rastreo</th>
                                        <th>Remitente</th>
                                        <th>Origen</th>
                                        <th>Destino</th>
                                        <th>Fecha de ingreso</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($paquetes as $paquete)
                                        <tr>
                                            <td class="text-center align-middle">
                                                <input type="checkbox"
                                                       name="seleccionados[]"
                                                       value="{{ $paquete->id_encomienda }}"
                                                       aria-label="Seleccionar {{ $paquete->codigo_rastreo }}"
                                                       {{ in_array((int) $paquete->id_encomienda, $seleccionados, true) ? 'checked' : '' }}>
                                            </td>
                                            <td class="align-middle font-weight-bold">{{ $paquete->codigo_rastreo }}</td>
                                            <td class="align-middle">{{ optional($paquete->remitente)->correo_electronico ?? 'N/D' }}</td>
                                            <td class="align-middle">{{ optional($paquete->origen)->nombre ?? 'N/D' }}</td>
                                            <td class="align-middle">{{ optional($paquete->destino)->nombre ?? 'N/D' }}</td>
                                            <td class="align-middle">
                                                {{ optional($paquete->fecha_ingreso)->format('d/m/Y H:i') ?? 'N/D' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                No hay paquetes disponibles para este destino con los criterios indicados.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mt-3">
                            <small class="text-muted mb-2 mb-md-0">
                                Si necesitas seleccionar paquetes de varias páginas, actualiza la selección antes de avanzar.
                            </small>
                            <button type="submit" class="btn btn-outline-primary fw-bold px-4">
                                <i class="fas fa-check mr-1"></i> Actualizar selección
                            </button>
                        </div>
                    </form>

                    <div class="d-flex justify-content-center mt-3">
                        {{ $paquetes->links('pagination::bootstrap-4') }}
                    </div>
                </div>

                <!-- Paso 3: resumen y confirmación -->
                <div class="card border-0 shadow-sm p-4 mb-4"
                     style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                    <h5 class="font-weight-bold mb-3" style="color: var(--midnight-indigo);">
                        <span class="badge badge-primary mr-2">3</span> Revisar y confirmar manifiesto
                    </h5>

                    @if(count($seleccionados) === 0)
                        <div class="alert alert-info mb-0">
                            Selecciona uno o más paquetes y presiona «Actualizar selección» para preparar el manifiesto.
                        </div>
                    @elseif($paquetesSeleccionados->count() !== count($seleccionados))
                        <div class="alert alert-warning mb-0">
                            Uno o más paquetes seleccionados ya no están disponibles o dejaron de coincidir con el destino.
                            Actualiza la selección antes de continuar.
                        </div>
                    @else
                        <div class="row mb-3">
                            <div class="col-md-4 mb-3">
                                <label class="small text-uppercase font-weight-bold text-muted">Origen</label>
                                <div class="form-control bg-light">{{ $sucursalOrigen->nombre }}</div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-uppercase font-weight-bold text-muted">Destino</label>
                                <div class="form-control bg-light">{{ $destinoSeleccionado->nombre }}</div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="small text-uppercase font-weight-bold text-muted">Paquetes seleccionados</label>
                                <div class="form-control bg-light font-weight-bold">{{ $paquetesSeleccionados->count() }}</div>
                            </div>
                        </div>

                        <div class="table-responsive bg-white rounded border mb-4">
                            <table class="table table-sm mb-0">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Código de rastreo</th>
                                        <th>Remitente</th>
                                        <th>Destino</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($paquetesSeleccionados as $paquete)
                                        <tr>
                                            <td class="font-weight-bold">{{ $paquete->codigo_rastreo }}</td>
                                            <td>{{ optional($paquete->remitente)->correo_electronico ?? 'N/D' }}</td>
                                            <td>{{ optional($paquete->destino)->nombre ?? 'N/D' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <form action="{{ route('logistica.viajes.store') }}" method="POST">
                            @csrf
                            <input type="hidden" name="id_establecimiento_destino" value="{{ $destinoId }}">
                            @foreach($seleccionados as $idSeleccionado)
                                <input type="hidden" name="paquetes[]" value="{{ $idSeleccionado }}">
                            @endforeach

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="id_usuario_repartidor" class="small text-uppercase font-weight-bold">
                                        Repartidor responsable
                                    </label>
                                    <select name="id_usuario_repartidor" id="id_usuario_repartidor"
                                            class="form-control @error('id_usuario_repartidor') is-invalid @enderror" required>
                                        <option value="">Seleccione un repartidor...</option>
                                        @foreach($repartidores as $repartidor)
                                            <option value="{{ $repartidor->id_usuario }}"
                                                {{ old('id_usuario_repartidor') == $repartidor->id_usuario ? 'selected' : '' }}>
                                                {{ trim(($repartidor->perfil->nombres ?? '') . ' ' . ($repartidor->perfil->apellidos ?? '')) ?: $repartidor->correo_electronico }}
                                                — {{ $repartidor->correo_electronico }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_usuario_repartidor')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                    @if($repartidores->isEmpty())
                                        <small class="text-danger d-block mt-1">
                                            No hay repartidores activos asignados a esta sucursal.
                                        </small>
                                    @endif
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="placa_vehiculo" class="small text-uppercase font-weight-bold">
                                        Placa del vehículo
                                    </label>
                                    <input type="text" name="placa_vehiculo" id="placa_vehiculo"
                                           maxlength="20"
                                           class="form-control @error('placa_vehiculo') is-invalid @enderror"
                                           value="{{ old('placa_vehiculo') }}"
                                           placeholder="Ej. P123-456" required>
                                    @error('placa_vehiculo')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            @error('paquetes')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror
                            @error('id_establecimiento_destino')
                                <div class="alert alert-danger">{{ $message }}</div>
                            @enderror

                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn fw-bold rounded-pill px-4 py-2 text-white shadow-sm"
                                        style="background-color: var(--midnight-indigo);"
                                        {{ $repartidores->isEmpty() ? 'disabled' : '' }}>
                                    <i class="fas fa-file-signature mr-1"></i> Confirmar y crear manifiesto
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        @endif
    </div>
@endsection
