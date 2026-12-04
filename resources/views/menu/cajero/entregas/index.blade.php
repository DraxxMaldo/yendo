@extends('layouts.layout')

@section('titulo', 'Entregas pendientes | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}">
    <link rel="stylesheet" href="{{ asset('css/paquetes-registrados.css') }}">
@endpush

@section('contenido')
    @include('layouts.toast')

    <div class="container-fluid py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
            <div>
                <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);">
                    <i class="fas fa-box-open mr-2" style="color: var(--accent-primary);"></i>
                    Entregas pendientes de retiro
                </h2>
                <p class="text-muted mb-0">
                    Encomiendas recibidas físicamente en <strong>{{ $establecimiento->nombre }}</strong>.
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
            <form action="{{ route('entregas.index') }}" method="GET">
                <div class="row align-items-end">
                    <div class="col-md-8 mb-3 mb-md-0">
                        <label class="font-weight-bold small text-uppercase text-secondary">
                            Buscar por código de rastreo
                        </label>
                        <input type="text"
                               name="buscar"
                               class="form-control"
                               placeholder="Ej. YND-ABC123"
                               value="{{ $buscar }}">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn text-white font-weight-bold px-4 mr-2"
                                style="background-color: var(--midnight-indigo);">
                            <i class="fas fa-search mr-1"></i> Buscar
                        </button>
                        @if($buscar !== '')
                            <a href="{{ route('entregas.index') }}" class="btn btn-outline-secondary font-weight-bold">
                                Limpiar
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <span class="text-muted small text-uppercase font-weight-bold d-block">Pendientes de retiro</span>
                    <h3 class="font-weight-bold mb-0" style="color: var(--midnight-indigo);">
                        {{ $encomiendas->total() }}
                        <small class="text-muted font-weight-normal">encomienda(s)</small>
                    </h3>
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
                        <th>Origen</th>
                        <th>Fecha de recepción</th>
                        <th>Días en sucursal</th>
                        <th>Contraentrega</th>
                        <th class="text-nowrap">Cobro al destinatario</th>
                        <th class="text-center">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($encomiendas as $encomienda)
                        @php
                            $desglose = $encomienda->desglose_financiero_entrega;
                            $montoCobrar = $desglose['monto_cobrar'] ?? null;
                            $perfilRemitente = optional($encomienda->remitente)->perfil;
                            $nombreRemitente = trim(
                                ($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? '')
                            );
                        @endphp
                        <tr>
                            <td class="font-weight-bold text-nowrap">{{ $encomienda->codigo_rastreo }}</td>
                            <td>
                                {{ $nombreRemitente !== '' ? $nombreRemitente : (optional($encomienda->remitente)->correo_electronico ?? 'N/D') }}
                                <small class="d-block text-muted">
                                    {{ optional($encomienda->remitente)->correo_electronico ?? 'Sin correo' }}
                                </small>
                            </td>
                            <td>{{ optional($encomienda->origen)->nombre ?? 'N/D' }}</td>
                            <td class="text-nowrap">
                                {{ $encomienda->fecha_recepcion_destino
                                    ? \Carbon\Carbon::parse($encomienda->fecha_recepcion_destino)->format('d/m/Y H:i')
                                    : 'N/D' }}
                            </td>
                            <td class="text-center">
                                <span class="badge badge-secondary">{{ $encomienda->dias_en_sucursal }} día(s)</span>
                            </td>
                            <td>
                                @if($encomienda->es_pago_contraentrega)
                                    <span class="badge badge-warning text-dark">Sí</span>
                                @else
                                    <span class="badge badge-success">No</span>
                                @endif
                            </td>
                            <td class="font-weight-bold text-nowrap">
                                @if($montoCobrar !== null)
                                    US$ {{ number_format($montoCobrar, 2) }}
                                @else
                                    <span class="text-danger">No disponible</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary font-weight-bold"
                                        data-toggle="modal"
                                        data-target="#entregaModal{{ $encomienda->id_encomienda }}">
                                    <i class="fas fa-eye mr-1"></i> Revisar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                <h5 class="font-weight-bold text-secondary">No hay encomiendas pendientes de retiro</h5>
                                <p class="text-muted mb-0">
                                    @if($buscar !== '')
                                        No encontramos ese código entre las encomiendas de {{ $establecimiento->nombre }}.
                                    @else
                                        Cuando una encomienda sea recibida en esta sucursal aparecerá aquí.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Los modales se mantienen fuera de la tabla para conservar una estructura HTML válida. --}}
        @foreach($encomiendas as $encomienda)
            @php
                $desglose = $encomienda->desglose_financiero_entrega;
                $montoCobrar = $desglose['monto_cobrar'] ?? null;
                $perfilRemitente = optional($encomienda->remitente)->perfil;
                $nombreRemitente = trim(
                    ($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? '')
                );
            @endphp

            <div class="modal fade"
                 id="entregaModal{{ $encomienda->id_encomienda }}"
                 tabindex="-1"
                 role="dialog"
                 aria-labelledby="entregaModalTitulo{{ $encomienda->id_encomienda }}"
                 aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
                    <div class="modal-content"
                         style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo); border-radius: 10px;">
                        <div class="modal-header"
                             style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                            <div>
                                <h5 class="modal-title font-weight-bold mb-1"
                                    id="entregaModalTitulo{{ $encomienda->id_encomienda }}">
                                    Confirmar entrega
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
                                    <h6 class="font-weight-bold text-uppercase text-secondary">Remitente</h6>
                                    <p class="mb-1">
                                        <strong>Nombre:</strong>
                                        {{ $nombreRemitente !== '' ? $nombreRemitente : 'No disponible' }}
                                    </p>
                                    <p class="mb-1">
                                        <strong>Correo:</strong>
                                        {{ optional($encomienda->remitente)->correo_electronico ?? 'N/D' }}
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6 class="font-weight-bold text-uppercase text-secondary">Datos de la encomienda</h6>
                                    <p class="mb-1"><strong>Registro:</strong> {{ optional($encomienda->fecha_ingreso)->format('d/m/Y H:i') ?? 'N/D' }}</p>
                                    <p class="mb-1">
                                        <strong>Recepción en destino:</strong>
                                        {{ $encomienda->fecha_recepcion_destino
                                            ? \Carbon\Carbon::parse($encomienda->fecha_recepcion_destino)->format('d/m/Y H:i')
                                            : 'N/D' }}
                                    </p>
                                    <p class="mb-1"><strong>Origen:</strong> {{ optional($encomienda->origen)->nombre ?? 'N/D' }}</p>
                                    <p class="mb-1"><strong>Destino:</strong> {{ optional($encomienda->destino)->nombre ?? 'N/D' }}</p>
                                    <p class="mb-1"><strong>Días en sucursal:</strong> {{ $encomienda->dias_en_sucursal }}</p>
                                </div>
                                <div class="col-12"><hr></div>
                                <div class="col-md-6 mb-3">
                                    <h6 class="font-weight-bold text-uppercase text-secondary">Información del envío</h6>
                                    <p class="mb-1"><strong>Tipo:</strong> {{ optional($encomienda->tipoEnvio)->nombre_tipo ?? 'N/D' }}</p>
                                    <p class="mb-1"><strong>Valor declarado:</strong> US$ {{ number_format((float) $encomienda->valor_declarado_producto, 2) }}</p>
                                    <p class="mb-1">
                                        <strong>Pago contraentrega:</strong>
                                        {{ $encomienda->es_pago_contraentrega ? 'Sí' : 'No' }}
                                    </p>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <h6 class="font-weight-bold text-uppercase text-secondary">Destinatario</h6>
                                    <p class="text-muted mb-0">
                                        El nombre del destinatario no está almacenado actualmente en la encomienda. El retiro se localiza mediante el código de rastreo.
                                    </p>
                                </div>
                                <div class="col-12"><hr></div>
                                <div class="col-12">
                                    <div class="p-3 bg-white border rounded">
                                        <h6 class="font-weight-bold text-uppercase text-secondary mb-3">Desglose del cobro al destinatario</h6>
                                        @if($desglose)
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Tarifa de destino</span>
                                                <strong>US$ {{ number_format($desglose['tarifa_destinatario'], 2) }}</strong>
                                            </div>
                                            @if($encomienda->es_pago_contraentrega)
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span>Valor del producto contraentrega</span>
                                                    <strong>US$ {{ number_format($desglose['valor_contraentrega'], 2) }}</strong>
                                                </div>
                                            @endif
                                            <hr>
                                            <div class="d-flex justify-content-between align-items-center mb-3">
                                                <strong>Total que debe entregar el destinatario</strong>
                                                <h3 class="font-weight-bold text-success mb-0">US$ {{ number_format($montoCobrar, 2) }}</h3>
                                            </div>
                                            <div class="small text-muted border-top pt-2">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span>Tarifa inicial pagada por el remitente</span>
                                                    <strong>US$ {{ number_format($desglose['tarifa_remitente'], 2) }}</strong>
                                                </div>
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span>Comisión que corresponde a esta sucursal</span>
                                                    <strong>US$ {{ number_format($desglose['comision_sucursal'], 2) }}</strong>
                                                </div>
                                                <div class="d-flex justify-content-between">
                                                    <span>Base de futura remuneración del remitente</span>
                                                    <strong>US$ {{ number_format($desglose['remuneracion_remitente'], 2) }}</strong>
                                                </div>
                                                <small class="d-block mt-2">Estado de remuneración: pendiente de pago. Este módulo solo prepara el importe; no realiza pagos al remitente.</small>
                                            </div>
                                        @else
                                            <p class="text-danger mb-0">
                                                No existe una transacción inicial para esta encomienda. No se puede confirmar la entrega hasta revisar su registro.
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer d-block">
                            @if($montoCobrar !== null)
                                <form action="{{ route('entregas.confirmar', $encomienda->id_encomienda) }}"
                                      method="POST"
                                      onsubmit="this.fecha_dispositivo.value = new Date().toISOString(); return confirm('¿Confirmas que recibiste el importe mostrado y deseas registrar la entrega de esta encomienda?');">
                                    @csrf
                                    <input type="hidden" name="fecha_dispositivo" value="">
                                    <div class="custom-control custom-checkbox mb-3">
                                        <input type="checkbox"
                                               class="custom-control-input"
                                               id="confirmacionPago{{ $encomienda->id_encomienda }}"
                                               name="confirmacion_pago"
                                               value="1"
                                               required>
                                        <label class="custom-control-label font-weight-bold"
                                               for="confirmacionPago{{ $encomienda->id_encomienda }}">
                                            Confirmo que recibí del destinatario el importe indicado.
                                        </label>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" class="btn font-weight-bold text-white"
                                                style="background-color: var(--midnight-indigo);">
                                            <i class="fas fa-check mr-1"></i> Confirmar pago y entrega
                                        </button>
                                    </div>
                                </form>
                            @else
                                <button type="button" class="btn btn-secondary" disabled>
                                    Entrega no disponible
                                </button>
                            @endif

                            <hr>
                            <form action="{{ route('entregas.devolucion.iniciar', $encomienda->id_encomienda) }}"
                                  method="POST"
                                  onsubmit="this.fecha_dispositivo.value = new Date().toISOString(); return confirm('¿Confirmas que deseas iniciar la devolución? Después de confirmar, ya no podrá entregarse al destinatario.');">
                                @csrf
                                <input type="hidden" name="fecha_dispositivo" value="">
                                <input type="hidden" name="confirmacion_devolucion" value="1">
                                <div class="d-flex justify-content-between align-items-center flex-wrap">
                                    <p class="text-muted small mb-2 mb-md-0">
                                        La encomienda permanecerá físicamente en {{ $establecimiento->nombre }} hasta que logística la asigne a un viaje.
                                    </p>
                                    <button type="submit" class="btn btn-outline-danger font-weight-bold">
                                        <i class="fas fa-undo-alt mr-1"></i> Iniciar devolución
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="d-flex justify-content-center mt-4">
            {{ $encomiendas->links('pagination::bootstrap-4') }}
        </div>

        @if($devolucionesIniciadas->isNotEmpty())
            <div class="card border-0 shadow-sm mt-5">
                <div class="card-header bg-light">
                    <h5 class="font-weight-bold mb-0 text-danger">
                        <i class="fas fa-undo-alt mr-2"></i>Devoluciones iniciadas — pendientes de traslado
                    </h5>
                    <small class="text-muted">
                        Estas encomiendas siguen físicamente en {{ $establecimiento->nombre }}, pero ya no pueden entregarse al destinatario.
                    </small>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Código de rastreo</th>
                                <th>Sucursal de origen</th>
                                <th>Días en sucursal</th>
                                <th>Devolución iniciada</th>
                                <th>Empleado responsable</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($devolucionesIniciadas as $devolucion)
                                @php
                                    $perfilEmpleadoDevolucion = optional($devolucion->usuarioInicioDevolucion)->perfil;
                                    $nombreEmpleadoDevolucion = trim(
                                        ($perfilEmpleadoDevolucion->nombres ?? '') . ' ' . ($perfilEmpleadoDevolucion->apellidos ?? '')
                                    );
                                @endphp
                                <tr>
                                    <td class="font-weight-bold">{{ $devolucion->codigo_rastreo }}</td>
                                    <td>{{ optional($devolucion->origen)->nombre ?? 'N/D' }}</td>
                                    <td>{{ $devolucion->dias_en_sucursal }} día(s)</td>
                                    <td>{{ optional($devolucion->fecha_devolucion_iniciada)->format('d/m/Y H:i') ?? 'N/D' }}</td>
                                    <td>{{ $nombreEmpleadoDevolucion !== '' ? $nombreEmpleadoDevolucion : 'No disponible' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
