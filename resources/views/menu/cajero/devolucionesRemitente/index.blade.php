@extends('layouts.layout')

@section('titulo', 'Devoluciones pendientes de entregar | Yendo')

@section('contenido')
    @include('layouts.toast')

    <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                    <i class="fas fa-undo-alt mr-2"></i>Devoluciones pendientes de entregar
                </h2>
                <p class="text-muted mb-0">
                    Encomiendas que regresaron a <strong>{{ $establecimiento->nombre }}</strong> y esperan ser recuperadas por su remitente.
                </p>
            </div>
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

        <div class="card border-0 shadow-sm p-4 mb-4"
             style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
            <form action="{{ route('devoluciones.remitente.index') }}" method="GET">
                <div class="row align-items-end">
                    <div class="col-md-8 mb-3 mb-md-0">
                        <label class="font-weight-bold small text-uppercase text-secondary">Buscar por código de rastreo</label>
                        <input type="text" name="buscar" class="form-control"
                               placeholder="Ej. YND-ABC123" value="{{ $buscar }}">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn text-white font-weight-bold px-4 mr-2"
                                style="background-color: var(--midnight-indigo);">
                            <i class="fas fa-search mr-1"></i>Buscar
                        </button>
                        @if($buscar !== '')
                            <a href="{{ route('devoluciones.remitente.index') }}" class="btn btn-outline-secondary font-weight-bold">Limpiar</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <span class="text-muted small text-uppercase font-weight-bold d-block">Pendientes de recuperar</span>
                    <h3 class="font-weight-bold mb-0" style="color: var(--midnight-indigo);">{{ $devoluciones->total() }} encomienda(s)</h3>
                </div>
                <span class="badge badge-info px-3 py-2">Sucursal: {{ $establecimiento->nombre }}</span>
            </div>
        </div>

        <div class="table-responsive bg-white shadow-sm rounded">
            <table class="table table-hover table-striped mb-0">
                <thead style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                    <tr>
                        <th>Código de rastreo</th>
                        <th>Remitente</th>
                        <th>Sucursal original</th>
                        <th>Fecha de recepción</th>
                        <th>Recepción</th>
                        <th class="text-center">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($devoluciones as $devolucion)
                        @php
                            $perfilRemitente = optional($devolucion->remitente)->perfil;
                            $nombreRemitente = trim(($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? ''));
                            $modalId = 'modal-devolucion-remitente-' . $devolucion->id_encomienda;
                            $codigoEnviado = (int) session('codigo_devolucion_remitente_enviado') === (int) $devolucion->id_encomienda;
                        @endphp
                        <tr>
                            <td class="font-weight-bold text-nowrap">{{ $devolucion->codigo_rastreo }}</td>
                            <td>
                                {{ $nombreRemitente !== '' ? $nombreRemitente : 'Remitente' }}
                                <small class="d-block text-muted">{{ $devolucion->correo_remitente_mascara }}</small>
                            </td>
                            <td>{{ optional($devolucion->origen)->nombre ?? 'N/D' }}</td>
                            <td class="text-nowrap">{{ optional($devolucion->fecha_recepcion_devolucion)->format('d/m/Y H:i') ?? \Carbon\Carbon::parse($devolucion->fecha_recepcion_devolucion)->format('d/m/Y H:i') }}</td>
                            <td>
                                <span class="badge {{ $devolucion->estado_recepcion === 'Recibido con daño' ? 'badge-warning' : 'badge-success' }}">
                                    {{ $devolucion->estado_recepcion }}
                                </span>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold"
                                        data-toggle="modal" data-target="#{{ $modalId }}">
                                    <i class="fas fa-search mr-1"></i>Revisar
                                </button>
                            </td>
                        </tr>

                        <div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-labelledby="{{ $modalId }}-title" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title font-weight-bold" id="{{ $modalId }}-title">Entrega al remitente</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                                    </div>
                                    <div class="modal-body">
                                        <dl class="row mb-3">
                                            <dt class="col-sm-5">Código de rastreo</dt>
                                            <dd class="col-sm-7 font-weight-bold">{{ $devolucion->codigo_rastreo }}</dd>
                                            <dt class="col-sm-5">Remitente</dt>
                                            <dd class="col-sm-7">{{ $nombreRemitente !== '' ? $nombreRemitente : 'No disponible' }}</dd>
                                            <dt class="col-sm-5">Correo registrado</dt>
                                            <dd class="col-sm-7">{{ $devolucion->correo_remitente_mascara }}</dd>
                                            <dt class="col-sm-5">Sucursal</dt>
                                            <dd class="col-sm-7">{{ $establecimiento->nombre }}</dd>
                                            <dt class="col-sm-5">Recibida</dt>
                                            <dd class="col-sm-7">{{ \Carbon\Carbon::parse($devolucion->fecha_recepcion_devolucion)->format('d/m/Y H:i') }}</dd>
                                        </dl>

                                        <div class="alert alert-info">
                                            Para entregar esta encomienda, el remitente debe proporcionar el código de un solo uso enviado a su correo registrado. El código vence en 10 minutos.
                                        </div>

                                        @if($codigoEnviado)
                                            <form action="{{ route('devoluciones.remitente.confirmar', $devolucion->id_encomienda) }}"
                                                  method="POST"
                                                  onsubmit="this.fecha_dispositivo.value = new Date().toISOString(); return confirm('¿Confirmas que verificaste el código y entregaste físicamente esta encomienda al remitente?');">
                                                @csrf
                                                <label for="codigo-{{ $devolucion->id_encomienda }}" class="font-weight-bold">Código recibido por el remitente</label>
                                                <input id="codigo-{{ $devolucion->id_encomienda }}" type="text" name="codigo"
                                                       class="form-control" inputmode="numeric" pattern="[0-9]{6}"
                                                       maxlength="6" minlength="6" required value="{{ old('codigo') }}"
                                                       placeholder="Ingresa los 6 dígitos">
                                                <input type="hidden" name="fecha_dispositivo" value="">
                                                <button type="submit" class="btn btn-success btn-block font-weight-bold mt-3">
                                                    <i class="fas fa-check mr-1"></i>Confirmar entrega al remitente
                                                </button>
                                            </form>
                                            <form action="{{ route('devoluciones.remitente.enviar_codigo', $devolucion->id_encomienda) }}" method="POST" class="mt-2">
                                                @csrf
                                                <button type="submit" class="btn btn-link btn-sm">Enviar un nuevo código</button>
                                            </form>
                                        @else
                                            <form action="{{ route('devoluciones.remitente.enviar_codigo', $devolucion->id_encomienda) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-block font-weight-bold">
                                                    <i class="fas fa-envelope mr-1"></i>Enviar código al correo registrado
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                No hay devoluciones recibidas pendientes de entregar al remitente en esta sucursal.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $devoluciones->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection

@push('scripts')
    @if(session('codigo_devolucion_remitente_enviado'))
        <script>
            $(function () {
                $('#modal-devolucion-remitente-{{ session('codigo_devolucion_remitente_enviado') }}').modal('show');
            });
        </script>
    @endif
@endpush
