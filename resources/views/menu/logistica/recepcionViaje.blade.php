@extends('layouts.layout')

@section('titulo', 'Recepción del viaje #' . $viaje->id_viaje . ' | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}">
@endpush

@section('contenido')
    @include('layouts.toast')

    @php
        $totalPaquetes = $resumenConciliacion['paquetes_enviados'];
        $recibidos = $resumenConciliacion['recibidos_correctamente'];
        $danados = $resumenConciliacion['danados'];
        $faltantes = $resumenConciliacion['faltantes'];
        $pendientes = $resumenConciliacion['pendientes'];
    @endphp

    <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                    <i class="fas fa-clipboard-check mr-2" style="color: var(--accent-primary);"></i>
                    {{ $viaje->tipo_viaje === 'Devolucion' ? 'Recepción de devolución' : 'Recepción del viaje' }} #{{ $viaje->id_viaje }}
                </h2>
                <p class="text-muted mb-0">
                    Llegada desde <strong>{{ optional($viaje->sucursalOrigen)->nombre ?? 'N/D' }}</strong>
                    a <strong>{{ $establecimiento->nombre }}</strong>.
                    @if($viaje->estado_viaje === 'Finalizado')
                        <span class="badge badge-success ml-2">Viaje finalizado</span>
                    @endif
                </p>
            </div>
            <a href="{{ route('logistica.viajes.entrantes') }}" class="btn btn-outline-secondary font-weight-bold rounded-pill px-4 mt-3 mt-md-0">
                <i class="fas fa-arrow-left mr-1"></i> Volver a viajes entrantes
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger">
                <strong>No se pudo completar la operación:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card border-0 shadow-sm mb-4"
             style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Sucursal de origen</small>
                        <strong>{{ optional($viaje->sucursalOrigen)->nombre ?? 'N/D' }}</strong>
                    </div>
                    <div class="col-md-3 mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Sucursal de destino</small>
                        <strong>{{ optional($viaje->sucursalDestino)->nombre ?? 'N/D' }}</strong>
                    </div>
                    <div class="col-md-3 mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Repartidor</small>
                        <strong>
                            @if($viaje->repartidor && $viaje->repartidor->perfil)
                                {{ trim($viaje->repartidor->perfil->nombres . ' ' . $viaje->repartidor->perfil->apellidos) }}
                            @else
                                {{ optional($viaje->repartidor)->correo_electronico ?? 'N/D' }}
                            @endif
                        </strong>
                    </div>
                    <div class="col-md-3 mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Fecha de salida</small>
                        <strong>{{ optional($viaje->fecha_salida)->format('d/m/Y H:i:s') ?? 'N/D' }}</strong>
                    </div>
                </div>
                <div class="d-flex flex-wrap">
                    <span class="badge badge-secondary mr-2 mb-2">{{ $totalPaquetes }} paquetes</span>
                    <span class="badge badge-warning text-dark mr-2 mb-2">{{ $pendientes }} pendientes</span>
                    <span class="badge badge-success mr-2 mb-2">{{ $recibidos }} recibidos</span>
                    <span class="badge badge-danger mr-2 mb-2">{{ $faltantes }} faltantes</span>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header font-weight-bold" style="background-color: #f2f4f7;">
                <i class="fas fa-balance-scale mr-2"></i> Conciliación del manifiesto
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-sm-6 col-lg mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Paquetes enviados</small>
                        <h4 class="font-weight-bold mb-0">{{ $resumenConciliacion['paquetes_enviados'] }}</h4>
                    </div>
                    <div class="col-sm-6 col-lg mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Recibidos</small>
                        <h4 class="font-weight-bold text-success mb-0">{{ $resumenConciliacion['recibidos_correctamente'] }}</h4>
                    </div>
                    <div class="col-sm-6 col-lg mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Dañados</small>
                        <h4 class="font-weight-bold text-warning mb-0">{{ $resumenConciliacion['danados'] }}</h4>
                    </div>
                    <div class="col-sm-6 col-lg mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Faltantes</small>
                        <h4 class="font-weight-bold text-danger mb-0">{{ $resumenConciliacion['faltantes'] }}</h4>
                    </div>
                    <div class="col-sm-6 col-lg mb-3">
                        <small class="text-muted text-uppercase font-weight-bold d-block">Pendientes</small>
                        <h4 class="font-weight-bold {{ $pendientes > 0 ? 'text-danger' : 'text-success' }} mb-0">{{ $pendientes }}</h4>
                    </div>
                </div>
                <div class="border-top pt-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div>
                        <strong>Total conciliado:</strong>
                        <span class="font-weight-bold">{{ $resumenConciliacion['total_conciliado'] }} / {{ $resumenConciliacion['paquetes_enviados'] }}</span>
                        <small class="text-muted d-block">
                            Códigos que no coinciden con el manifiesto: {{ $resumenConciliacion['codigos_no_coincidentes'] }} (se registran aparte y no suman a los paquetes enviados).
                        </small>
                    </div>
                    @if($viaje->estado_viaje === 'Finalizado')
                        <span class="badge badge-success px-3 py-2 mt-2 mt-md-0">Conciliación finalizada</span>
                    @elseif($resumenConciliacion['puede_finalizar'])
                        <form action="{{ route('logistica.viajes.entrantes.finalizar', $viaje->id_viaje) }}"
                              method="POST"
                              class="mt-3 mt-md-0"
                              onsubmit="return confirm('¿Finalizar el manifiesto #{{ $viaje->id_viaje }}? Esta acción cerrará la conciliación del viaje.');">
                            @csrf
                            <button type="submit" class="btn btn-success font-weight-bold px-4">
                                <i class="fas fa-check-double mr-1"></i> Finalizar viaje
                            </button>
                        </form>
                    @else
                        <div class="text-danger small mt-3 mt-md-0">
                            <i class="fas fa-lock mr-1"></i>
                            {{ $resumenConciliacion['mensaje_bloqueo'] }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if($viaje->estado_viaje === 'En Curso')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header text-white font-weight-bold" style="background-color: var(--midnight-indigo);">
                <i class="fas fa-barcode mr-2"></i> Registrar recepción individual
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Escanea o escribe el código de rastreo. Solo se aceptan paquetes que pertenezcan a este manifiesto
                    y cuyo último movimiento indique que están En Tránsito.
                </p>
                <form action="{{ route('logistica.viajes.entrantes.recepcionar', $viaje->id_viaje) }}"
                      method="POST"
                      onsubmit="this.fecha_dispositivo.value = new Date().toISOString(); return confirm('¿Registrar la recepción de este paquete en la sucursal destino?');">
                    @csrf
                    <input type="hidden" name="fecha_dispositivo" value="">
                    <div class="form-row align-items-end">
                        <div class="col-lg-5 mb-3">
                            <label for="codigo_rastreo" class="font-weight-bold">Código de rastreo</label>
                            <input type="text" id="codigo_rastreo" name="codigo_rastreo"
                                   class="form-control" maxlength="50" required autofocus autocomplete="off"
                                   value="{{ old('codigo_rastreo') }}" placeholder="Escanea el código del paquete">
                        </div>
                        <div class="col-lg-3 mb-3">
                            <label for="estado_recepcion" class="font-weight-bold">Estado físico al recibir</label>
                            <select id="estado_recepcion" name="estado_recepcion" class="form-control" required>
                                <option value="Recibido" {{ old('estado_recepcion', 'Recibido') === 'Recibido' ? 'selected' : '' }}>Recibido sin daño</option>
                                <option value="Recibido con daño" {{ old('estado_recepcion') === 'Recibido con daño' ? 'selected' : '' }}>Recibido con daño</option>
                            </select>
                        </div>
                        <div class="col-lg-4 mb-3">
                            <label for="observaciones_recepcion" class="font-weight-bold">Observaciones del daño</label>
                            <input type="text" id="observaciones_recepcion" name="observaciones_recepcion"
                                   class="form-control" maxlength="2000" value="{{ old('observaciones_recepcion') }}"
                                   placeholder="Describe el daño si corresponde">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-success font-weight-bold px-4">
                                <i class="fas fa-check-circle mr-1"></i> Registrar paquete recibido
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header font-weight-bold" style="background-color: #f2f4f7;">
                <i class="fas fa-exclamation-triangle mr-2 text-warning"></i> Registrar incidencia
            </div>
            <div class="card-body">
                <p class="text-muted">
                    Usa esta sección para reportar un paquete faltante o un código que no corresponde al manifiesto.
                    Los códigos no coincidentes se guardan como incidencia y no modifican el inventario.
                </p>
                <form action="{{ route('logistica.viajes.entrantes.incidencias', $viaje->id_viaje) }}"
                      method="POST"
                      onsubmit="this.fecha_dispositivo.value = new Date().toISOString(); return confirm('¿Registrar esta incidencia en el manifiesto?');">
                    @csrf
                    <input type="hidden" name="fecha_dispositivo" value="">
                    <div class="form-row align-items-end">
                        <div class="col-md-3 mb-3">
                            <label for="tipo_incidencia" class="font-weight-bold">Tipo de incidencia</label>
                            <select id="tipo_incidencia" name="tipo_incidencia" class="form-control" required>
                                <option value="Faltante" {{ old('tipo_incidencia') === 'Faltante' ? 'selected' : '' }}>Paquete faltante</option>
                                <option value="No coincide con manifiesto" {{ old('tipo_incidencia') === 'No coincide con manifiesto' ? 'selected' : '' }}>Código no coincide</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="codigo_rastreo_reportado" class="font-weight-bold">Código reportado</label>
                            <input type="text" id="codigo_rastreo_reportado" name="codigo_rastreo_reportado"
                                   class="form-control" maxlength="50" required autocomplete="off"
                                   value="{{ old('codigo_rastreo_reportado') }}" placeholder="Código del paquete">
                        </div>
                        <div class="col-md-5 mb-3">
                            <label for="observaciones" class="font-weight-bold">Observaciones</label>
                            <input type="text" id="observaciones" name="observaciones" class="form-control"
                                   maxlength="2000" value="{{ old('observaciones') }}" placeholder="Detalle de la incidencia">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-warning font-weight-bold px-4">
                                <i class="fas fa-flag mr-1"></i> Guardar incidencia
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        @endif

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header font-weight-bold" style="background-color: #f2f4f7;">
                <i class="fas fa-boxes mr-2"></i> Paquetes incluidos en el manifiesto
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Código de rastreo</th>
                                <th>Estado de recepción</th>
                                <th>Fecha de recepción</th>
                                <th>Recibido por</th>
                                <th>Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($viaje->detallesViaje as $detalle)
                                <tr>
                                    <td class="font-weight-bold text-nowrap">
                                        {{ optional($detalle->encomienda)->codigo_rastreo ?? 'N/D' }}
                                    </td>
                                    <td>
                                        @if(in_array($detalle->estado_recepcion, ['Recibido', 'Recibido con daño'], true))
                                            <span class="badge {{ $detalle->estado_recepcion === 'Recibido con daño' ? 'badge-warning text-dark' : 'badge-success' }}">
                                                {{ $detalle->estado_recepcion }}
                                            </span>
                                        @elseif($detalle->estado_recepcion === 'Faltante')
                                            <span class="badge badge-danger">Faltante</span>
                                        @else
                                            <span class="badge badge-secondary">Pendiente</span>
                                        @endif
                                    </td>
                                    <td>{{ optional($detalle->fecha_recepcion)->format('d/m/Y H:i:s') ?? '—' }}</td>
                                    <td>
                                        @if($detalle->usuarioLogisticaRecepcion)
                                            {{ $detalle->usuarioLogisticaRecepcion->perfil->nombres ?? $detalle->usuarioLogisticaRecepcion->correo_electronico }}
                                            @if($detalle->usuarioLogisticaRecepcion->perfil)
                                                {{ $detalle->usuarioLogisticaRecepcion->perfil->apellidos }}
                                            @endif
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $detalle->observaciones_recepcion ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">El manifiesto no contiene paquetes.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header font-weight-bold" style="background-color: #f2f4f7;">
                <i class="fas fa-clipboard-list mr-2"></i> Historial de incidencias
                <span class="badge badge-secondary ml-1">{{ $incidencias->count() }}</span>
            </div>
            <div class="card-body">
                @if($incidencias->isEmpty())
                    <p class="text-muted mb-0">Este manifiesto todavía no tiene incidencias registradas.</p>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Tipo</th>
                                    <th>Código reportado</th>
                                    <th>Observaciones</th>
                                    <th>Registrado por</th>
                                    <th>Fecha y hora</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($incidencias as $incidencia)
                                    <tr>
                                        <td>
                                            <span class="badge {{ $incidencia->tipo_incidencia === 'Dañado' ? 'badge-warning text-dark' : 'badge-danger' }}">
                                                {{ $incidencia->tipo_incidencia }}
                                            </span>
                                        </td>
                                        <td class="font-weight-bold">{{ $incidencia->codigo_rastreo_reportado }}</td>
                                        <td>{{ $incidencia->observaciones ?? '—' }}</td>
                                        <td>
                                            @if($incidencia->usuarioLogistica)
                                                {{ $incidencia->usuarioLogistica->perfil->nombres ?? $incidencia->usuarioLogistica->correo_electronico }}
                                                @if($incidencia->usuarioLogistica->perfil)
                                                    {{ $incidencia->usuarioLogistica->perfil->apellidos }}
                                                @endif
                                            @else
                                                N/D
                                            @endif
                                        </td>
                                        <td>{{ optional($incidencia->fecha_hora)->format('d/m/Y H:i:s') ?? 'N/D' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
