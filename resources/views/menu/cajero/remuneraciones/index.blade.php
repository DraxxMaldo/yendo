@extends('layouts.layout')

@section('titulo', 'Remuneraciones | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}">
    <style>
        .remuneraciones-page { color: #263238; }
        .remuneraciones-stat { border: 0; border-radius: 12px; box-shadow: 0 3px 14px rgba(20, 30, 50, .07); }
        .remuneraciones-stat .stat-number { font-size: 2rem; line-height: 1.1; font-weight: 800; color: #252b48; }
        .remuneraciones-panel { border: 0; border-radius: 12px; box-shadow: 0 3px 14px rgba(20, 30, 50, .07); }
        .remuneraciones-panel .card-header { background: #fff; border-bottom: 1px solid #edf0f4; border-radius: 12px 12px 0 0; }
        .remuneraciones-code { font-weight: 700; color: #252b48; letter-spacing: .2px; }
        .remuneraciones-total { font-size: 2rem; font-weight: 800; color: #252b48; }
        .remuneraciones-selected-item { border: 1px solid #e8ebf0; border-radius: 9px; padding: 10px 12px; margin-bottom: 8px; }
        .remuneraciones-muted { color: #6c757d; }
        .remuneraciones-modal-section { border: 1px solid #edf0f4; border-radius: 9px; padding: 14px; height: 100%; }
        .remuneraciones-modal-section h6 { color: #515a6b; font-size: .78rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
        .remuneraciones-history-item { border-left: 2px solid #d8deea; padding: 0 0 16px 14px; margin-left: 5px; position: relative; }
        .remuneraciones-history-item:before { content: ''; position: absolute; left: -6px; top: 3px; width: 10px; height: 10px; border-radius: 50%; background: #536080; }
        .remuneraciones-history-item:last-child { border-left-color: transparent; padding-bottom: 0; }
        #remuneraciones-alerta { display: none; }
    </style>
@endpush

@section('contenido')
    @include('layouts.toast')

    <div class="container-fluid py-3 remuneraciones-page">
        <div class="d-flex justify-content-between align-items-start flex-wrap mb-4">
            <div>
                <h1 class="h3 font-weight-bold mb-1">Remuneraciones</h1>
                <p class="text-muted mb-0">Consulta y reúne las encomiendas pendientes de pago a sus remitentes.</p>
                <small class="text-muted"><i class="fas fa-map-marker-alt mr-1"></i>{{ $establecimiento->nombre ?? 'Sucursal asignada' }}</small>
            <a href="{{ route('remuneraciones.historial') }}" class="btn btn-outline-secondary mt-3 mt-md-0">
                <i class="fas fa-history mr-1"></i> Historial de remuneraciones
            </a>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-6 mb-3 mb-md-0">
                <div class="card remuneraciones-stat h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase small font-weight-bold mb-2">Pendientes en esta sucursal</div>
                            <div class="stat-number">{{ $pendientes }}</div>
                            <small class="text-muted">Encomiendas que cumplen las condiciones</small>
                        </div>
                        <i class="fas fa-boxes fa-2x text-muted"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card remuneraciones-stat h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted text-uppercase small font-weight-bold mb-2">Seleccionadas</div>
                            <div class="stat-number" id="cantidad-seleccionadas">0</div>
                            <small class="text-muted">Encomiendas del mismo remitente</small>
                        </div>
                        <i class="fas fa-clipboard-check fa-2x text-muted"></i>
                    </div>
                </div>
            </div>
        </div>

        <div id="remuneraciones-alerta" class="alert mb-3" role="alert"></div>

        <div class="card remuneraciones-panel mb-4">
            <div class="card-header py-3">
                <h5 class="font-weight-bold mb-0"><i class="fas fa-search mr-2"></i>Buscar encomienda</h5>
            </div>
            <div class="card-body">
                <form id="form-buscar-encomienda" class="row align-items-end">
                    <div class="col-lg-8 mb-3 mb-lg-0">
                        <label for="codigo-encomienda" class="font-weight-bold">Código de rastreo</label>
                        <input type="text" id="codigo-encomienda" class="form-control form-control-lg"
                               placeholder="Ej. YND-ABC123" maxlength="50" autocomplete="off" required>
                        <small class="form-text text-muted">Este es el medio principal para localizar rápidamente una encomienda.</small>
                    </div>
                    <div class="col-lg-4">
                        <button type="submit" id="btn-buscar-encomienda" class="btn btn-lg btn-block text-white"
                                style="background:#252b48;">
                            <i class="fas fa-search mr-1"></i> Buscar y revisar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-8 mb-4">
                <div class="card remuneraciones-panel h-100">
                    <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="font-weight-bold mb-0">Encomiendas disponibles</h5>
                        <span class="small text-muted">Solo pendientes de remuneración</span>
                    </div>
                    <div class="card-body border-bottom">
                        <form method="GET" action="{{ route('remuneraciones.index') }}" class="form-row align-items-end">
                            <div class="col-md-6 mb-2">
                                <label for="filtro-codigo" class="small font-weight-bold">Código de rastreo</label>
                                <input id="filtro-codigo" name="buscar" value="{{ $buscar }}" class="form-control"
                                       placeholder="Filtrar por código">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label for="filtro-remitente" class="small font-weight-bold">Remitente</label>
                                <input id="filtro-remitente" name="remitente" value="{{ $remitente }}" class="form-control"
                                       placeholder="Nombre o correo">
                            </div>
                            <div class="col-md-2 mb-2">
                                <button type="submit" class="btn btn-outline-secondary btn-block">
                                    <i class="fas fa-filter mr-1"></i> Filtrar
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th>Código</th>
                                    <th>Remitente</th>
                                    <th>Remuneración</th>
                                    <th>Estado</th>
                                    <th class="text-right">Detalle</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($encomiendas as $encomienda)
                                    @php
                                        $perfil = optional($encomienda->remitente)->perfil;
                                        $nombre = trim(($perfil->nombres ?? '') . ' ' . ($perfil->apellidos ?? ''));
                                    @endphp
                                    <tr>
                                        <td class="remuneraciones-code">{{ $encomienda->codigo_rastreo }}</td>
                                        <td>
                                            <div>{{ $nombre !== '' ? $nombre : 'No disponible' }}</div>
                                            <small class="text-muted">{{ optional($encomienda->remitente)->correo_electronico ?? '' }}</small>
                                        </td>
                                        <td class="font-weight-bold">US$ {{ number_format((float) $encomienda->monto_remuneracion, 2) }}</td>
                                        <td><span class="badge badge-warning">Pendiente</span></td>
                                        <td class="text-right">
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-ver-detalle"
                                                    data-codigo="{{ $encomienda->codigo_rastreo }}">
                                                <i class="fas fa-eye mr-1"></i> Revisar
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                            No hay encomiendas pendientes que cumplan las condiciones en esta sucursal.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($encomiendas->hasPages())
                        <div class="card-footer bg-white d-flex justify-content-center">
                            {{ $encomiendas->links('pagination::bootstrap-4') }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-xl-4 mb-4">
                <div class="card remuneraciones-panel">
                    <div class="card-header py-3">
                        <h5 class="font-weight-bold mb-0"><i class="fas fa-list-check mr-2"></i>Selección del remitente</h5>
                    </div>
                    <div class="card-body">
                        <div id="seleccion-vacia" class="text-center text-muted py-4">
                            <i class="fas fa-box-open fa-2x mb-2 d-block"></i>
                            Aún no has agregado encomiendas.
                        </div>
                        <div id="lista-seleccionadas"></div>
                        <div id="resumen-seleccion" class="border-top pt-3 mt-3" style="display:none;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="font-weight-bold">Total seleccionado</span>
                                <span class="remuneraciones-total" id="total-seleccionado">US$ 0.00</span>
                            </div>
                            <small class="text-muted d-block mb-3" id="remitente-seleccionado"></small>
                            <button type="button" id="btn-continuar-remuneracion" class="btn btn-block text-white font-weight-bold"
                                    style="background:#252b48;">
                                Continuar con la remuneración <i class="fas fa-arrow-right ml-1"></i>
                            </button>
                            <small class="text-muted d-block mt-2">
                                Primero se verifica la identidad del remitente y después el cajero confirma la entrega física del efectivo.
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-detalle-remuneracion" tabindex="-1" role="dialog" aria-labelledby="modal-detalle-titulo" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content" style="border:0;border-radius:12px;overflow:hidden;">
                <div class="modal-header text-white" style="background:#252b48;">
                    <div>
                        <h5 class="modal-title font-weight-bold mb-1" id="modal-detalle-titulo">Información de la encomienda</h5>
                        <small id="modal-detalle-codigo"></small>
                    </div>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="remuneraciones-modal-section">
                                <h6>Información del remitente</h6>
                                <p class="mb-1"><strong>Nombre:</strong> <span id="detalle-remitente-nombre"></span></p>
                                <p class="mb-1"><strong>Correo:</strong> <span id="detalle-remitente-correo"></span></p>
                                <p class="mb-0"><strong>Identificador:</strong> <span id="detalle-remitente-id"></span></p>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="remuneraciones-modal-section">
                                <h6>Información de la encomienda</h6>
                                <p class="mb-1"><strong>Fecha de registro:</strong> <span id="detalle-fecha-registro"></span></p>
                                <p class="mb-1"><strong>Origen:</strong> <span id="detalle-origen"></span></p>
                                <p class="mb-1"><strong>Destino:</strong> <span id="detalle-destino"></span></p>
                                <p class="mb-1"><strong>Tipo de envío:</strong> <span id="detalle-tipo-envio"></span></p>
                                <p class="mb-1"><strong>Valor declarado:</strong> US$ <span id="detalle-valor-declarado"></span></p>
                                <p class="mb-0"><strong>Pago contraentrega:</strong> <span id="detalle-contraentrega"></span></p>
                            </div>
                        </div>
                        <div class="col-12 mb-3">
                            <div class="remuneraciones-modal-section">
                                <h6>Información financiera</h6>
                                <div class="row">
                                    <div class="col-md-4 mb-2"><strong>Tarifa inicial:</strong><br>US$ <span id="detalle-tarifa-inicial"></span></div>
                                    <div class="col-md-4 mb-2"><strong>Valor contraentrega:</strong><br>US$ <span id="detalle-valor-contraentrega"></span></div>
                                    <div class="col-md-4 mb-2"><strong>Remuneración almacenada:</strong><br><strong class="text-success">US$ <span id="detalle-remuneracion"></span></strong></div>
                                </div>
                                <div><strong>Estado:</strong> <span class="badge badge-warning" id="detalle-estado-remuneracion"></span></div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="remuneraciones-modal-section">
                                <h6>Historial completo de movimientos</h6>
                                <div id="detalle-historial" class="mt-3"></div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cerrar</button>
                    <button type="button" id="btn-agregar-seleccion" class="btn text-white font-weight-bold" style="background:#252b48;">
                        <i class="fas fa-plus mr-1"></i> Agregar a selección
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal-verificacion-remuneracion" tabindex="-1" role="dialog" aria-labelledby="modal-verificacion-titulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content" style="border:0;border-radius:12px;overflow:hidden;">
                <div class="modal-header text-white" style="background:#252b48;">
                    <div>
                        <h5 class="modal-title font-weight-bold mb-1" id="modal-verificacion-titulo">Verificación de identidad</h5>
                        <small>Autorización del remitente</small>
                    </div>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted">Enviamos un código al correo registrado del propietario de estas encomiendas. El código no se mostrará en esta pantalla.</p>
                    <div class="border rounded p-3 mb-3">
                        <div class="small text-muted">Destinatario de la verificación</div>
                        <div class="font-weight-bold" id="verificacion-remitente"></div>
                        <div class="small text-muted" id="verificacion-correo"></div>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Cantidad de encomiendas</span>
                            <strong id="verificacion-cantidad"></strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Importe total</span>
                            <strong class="h4 mb-0" id="verificacion-total"></strong>
                        </div>
                    </div>
                    <form id="form-verificar-remuneracion">
                        <label for="codigo-verificacion-remuneracion" class="font-weight-bold">Código de verificación</label>
                        <input type="text" id="codigo-verificacion-remuneracion" class="form-control form-control-lg text-center"
                               inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}"
                               placeholder="_ _ _ _ _ _" required>
                        <small class="form-text text-muted">Ingresa los seis dígitos recibidos por correo. Tiene una vigencia de 10 minutos.</small>
                        <div id="verificacion-remuneracion-mensaje" class="alert mt-3 mb-0" style="display:none;" role="alert"></div>
                        <button type="submit" id="btn-verificar-remuneracion" class="btn btn-block text-white font-weight-bold mt-3" style="background:#252b48;">
                            Verificar identidad
                        </button>
                    </form>
                    <button type="button" id="btn-reenviar-codigo-remuneracion" class="btn btn-link btn-block mt-2">
                        Enviar otro código
                    </button>
                    <div id="verificacion-remuneracion-confirmada" class="border rounded p-3 mt-3" style="display:none;">
                        <div class="alert alert-success mb-3">
                            <i class="fas fa-check-circle mr-1"></i>
                            Identidad verificada correctamente. Aún debes confirmar la entrega del efectivo.
                        </div>
                        <h6 class="font-weight-bold">Resumen final de la operación</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Remitente</span><strong id="confirmacion-remitente-final"></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Encomiendas</span><strong id="confirmacion-cantidad-final"></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Total a entregar</span><strong class="h5 mb-0" id="confirmacion-total-final"></strong>
                        </div>
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" class="custom-control-input" id="confirmacion-entrega-efectivo">
                            <label class="custom-control-label" for="confirmacion-entrega-efectivo">
                                Confirmo que entregué físicamente al remitente el importe indicado en efectivo.
                            </label>
                        </div>
                        <button type="button" id="btn-confirmar-remuneracion" class="btn btn-success btn-block font-weight-bold">
                            <i class="fas fa-money-bill-wave mr-1"></i> Confirmar entrega de efectivo
                        </button>
                        <small class="text-muted d-block mt-2">Esta acción registrará el pago y no podrá repetirse para las mismas encomiendas.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
$(function () {
    const buscarUrl = @json(route('remuneraciones.buscar'));
    const enviarCodigoUrl = @json(route('remuneraciones.enviar_codigo'));
    const verificarCodigoUrl = @json(route('remuneraciones.verificar_codigo'));
    const confirmarUrl = @json(route('remuneraciones.confirmar'));
    const storageKey = 'yendo_remuneraciones_sucursal_{{ $establecimiento->id_establecimiento }}_cajero_{{ Auth::id() }}';
    const csrf = $('meta[name="csrf-token"]').attr('content');
    let encomiendaActual = null;
    let seleccionadas = [];

    try {
        seleccionadas = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
        if (!Array.isArray(seleccionadas)) seleccionadas = [];
    } catch (e) {
        seleccionadas = [];
    }

    function mostrarAlerta(mensaje, tipo) {
        $('#remuneraciones-alerta')
            .removeClass('alert-success alert-danger alert-warning alert-info')
            .addClass('alert-' + (tipo || 'info'))
            .text(mensaje)
            .stop(true, true)
            .show();
    }

    function ocultarAlerta() {
        $('#remuneraciones-alerta').hide().text('');
    }

    function guardarSeleccion() {
        try { sessionStorage.setItem(storageKey, JSON.stringify(seleccionadas)); } catch (e) {}
    }

    function formatoMoneda(valor) {
        return 'US$ ' + Number(valor || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function actualizarSeleccion() {
        $('#cantidad-seleccionadas').text(seleccionadas.length);
        $('#lista-seleccionadas').empty();

        if (seleccionadas.length === 0) {
            $('#seleccion-vacia').show();
            $('#resumen-seleccion').hide();
            guardarSeleccion();
            return;
        }

        $('#seleccion-vacia').hide();
        $('#resumen-seleccion').show();

        let centavos = 0;
        seleccionadas.forEach(function (item) {
            centavos += Math.round(Number(item.monto) * 100);
            const fila = $('<div class="remuneraciones-selected-item d-flex justify-content-between align-items-center"></div>');
            const datos = $('<div></div>');
            $('<div class="font-weight-bold"></div>').text(item.codigo).appendTo(datos);
            $('<small class="text-muted"></small>').text(item.remitente).appendTo(datos);
            $('<div class="small font-weight-bold"></div>').text(formatoMoneda(item.monto)).appendTo(datos);
            const quitar = $('<button type="button" class="btn btn-sm btn-outline-danger" aria-label="Retirar de selección"><i class="fas fa-times"></i></button>');
            quitar.on('click', function () {
                seleccionadas = seleccionadas.filter(function (actual) { return Number(actual.id) !== Number(item.id); });
                actualizarSeleccion();
            });
            fila.append(datos, quitar);
            $('#lista-seleccionadas').append(fila);
        });

        $('#total-seleccionado').text(formatoMoneda(centavos / 100));
        $('#remitente-seleccionado').text(seleccionadas[0].remitente + ' · ' + seleccionadas.length + ' encomienda(s)');
        guardarSeleccion();
    }

    function establecerTexto(id, valor) {
        $('#' + id).text(valor === null || valor === undefined || valor === '' ? 'No disponible' : valor);
    }

    function cargarDetalle(codigo) {
        ocultarAlerta();
        $('#btn-buscar-encomienda').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Consultando...');
        $.ajax({
            url: buscarUrl,
            method: 'GET',
            data: {codigo: codigo},
            headers: {'Accept': 'application/json'}
        }).done(function (data) {
            encomiendaActual = data;
            establecerTexto('modal-detalle-codigo', data.codigo);
            establecerTexto('detalle-remitente-nombre', data.remitente.nombre);
            establecerTexto('detalle-remitente-correo', data.remitente.correo);
            establecerTexto('detalle-remitente-id', data.remitente.id);
            establecerTexto('detalle-fecha-registro', data.encomienda.fecha_registro);
            establecerTexto('detalle-origen', data.encomienda.origen);
            establecerTexto('detalle-destino', data.encomienda.destino);
            establecerTexto('detalle-tipo-envio', data.encomienda.tipo_envio);
            establecerTexto('detalle-valor-declarado', data.encomienda.valor_declarado);
            establecerTexto('detalle-contraentrega', data.encomienda.contraentrega);
            establecerTexto('detalle-tarifa-inicial', data.finanzas.tarifa_inicial);
            establecerTexto('detalle-valor-contraentrega', data.finanzas.valor_contraentrega);
            establecerTexto('detalle-remuneracion', data.finanzas.remuneracion);
            establecerTexto('detalle-estado-remuneracion', data.finanzas.estado);

            const historial = $('#detalle-historial').empty();
            if (!data.historial || data.historial.length === 0) {
                $('<p class="text-muted mb-0"></p>').text('No hay movimientos registrados.').appendTo(historial);
            } else {
                data.historial.forEach(function (movimiento) {
                    const evento = $('<div class="remuneraciones-history-item"></div>');
                    $('<div class="font-weight-bold"></div>').text(movimiento.estado).appendTo(evento);
                    $('<div class="small text-muted"></div>').text(movimiento.fecha + ' · ' + movimiento.sucursal).appendTo(evento);
                    $('<div class="small"></div>').text('Responsable: ' + movimiento.responsable).appendTo(evento);
                    historial.append(evento);
                });
            }

            const yaSeleccionada = seleccionadas.some(function (item) { return Number(item.id) === Number(data.id); });
            $('#btn-agregar-seleccion').prop('disabled', yaSeleccionada)
                .html(yaSeleccionada ? '<i class="fas fa-check mr-1"></i> Ya está seleccionada' : '<i class="fas fa-plus mr-1"></i> Agregar a selección');
            $('#modal-detalle-remuneracion').modal('show');
        }).fail(function (xhr) {
            const mensaje = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'No fue posible consultar la encomienda. Inténtalo nuevamente.';
            mostrarAlerta(mensaje, 'warning');
        }).always(function () {
            $('#btn-buscar-encomienda').prop('disabled', false).html('<i class="fas fa-search mr-1"></i> Buscar y revisar');
        });
    }

    $('#form-buscar-encomienda').on('submit', function (event) {
        event.preventDefault();
        const codigo = $('#codigo-encomienda').val().trim();
        if (codigo !== '') cargarDetalle(codigo);
    });

    $(document).on('click', '.btn-ver-detalle', function () {
        cargarDetalle($(this).data('codigo'));
    });

    $('#btn-agregar-seleccion').on('click', function () {
        if (!encomiendaActual) return;

        if (seleccionadas.some(function (item) { return Number(item.id) === Number(encomiendaActual.id); })) {
            mostrarAlerta('Esta encomienda ya está en la selección.', 'warning');
            return;
        }

        if (seleccionadas.length > 0 && Number(seleccionadas[0].remitente_id) !== Number(encomiendaActual.remitente.id)) {
            mostrarAlerta('No puedes mezclar encomiendas de remitentes diferentes. Retira la selección actual para comenzar otra.', 'warning');
            return;
        }

        seleccionadas.push({
            id: encomiendaActual.id,
            codigo: encomiendaActual.codigo,
            remitente_id: encomiendaActual.remitente.id,
            remitente: encomiendaActual.remitente.nombre,
            monto: encomiendaActual.finanzas.remuneracion
        });
        actualizarSeleccion();
        $('#modal-detalle-remuneracion').modal('hide');
        $('#codigo-encomienda').val('').trigger('focus');
        mostrarAlerta('La encomienda fue agregada a la selección.', 'success');
    });

    function mostrarMensajeVerificacion(mensaje, tipo) {
        $('#verificacion-remuneracion-mensaje')
            .removeClass('alert-success alert-danger alert-warning alert-info')
            .addClass('alert-' + (tipo || 'info'))
            .text(mensaje)
            .show();
    }

    function enviarCodigoRemuneracion(boton) {
        if (seleccionadas.length === 0) {
            mostrarAlerta('Agrega al menos una encomienda antes de continuar.', 'warning');
            return;
        }

        boton.prop('disabled', true).text('Enviando código...');
        $.ajax({
            url: enviarCodigoUrl,
            method: 'POST',
            headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            data: {encomiendas: seleccionadas.map(function (item) { return item.id; })}
        }).done(function (data) {
            $('#verificacion-remitente').text(data.remitente);
            $('#verificacion-correo').text(data.correo);
            $('#verificacion-cantidad').text(data.cantidad + ' paquete(s)');
            $('#verificacion-total').text(formatoMoneda(data.total));
            $('#codigo-verificacion-remuneracion').val('').prop('disabled', false);
            $('#btn-verificar-remuneracion').prop('disabled', false).show();
            $('#verificacion-remuneracion-confirmada').hide();
            $('#verificacion-remuneracion-mensaje').hide().text('');
            $('#modal-verificacion-remuneracion').modal('show');
            mostrarAlerta(data.message, 'success');
        }).fail(function (xhr) {
            const mensaje = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'No fue posible enviar el código. Comprueba el correo registrado e inténtalo nuevamente.';
            mostrarAlerta(mensaje, 'danger');
        }).always(function () {
            boton.prop('disabled', false).html('Continuar con la remuneración <i class="fas fa-arrow-right ml-1"></i>');
        });
    }

    $('#btn-continuar-remuneracion').on('click', function () {
        enviarCodigoRemuneracion($(this));
    });

    $('#btn-reenviar-codigo-remuneracion').on('click', function () {
        enviarCodigoRemuneracion($(this));
    });

    $('#form-verificar-remuneracion').on('submit', function (event) {
        event.preventDefault();
        const codigo = $('#codigo-verificacion-remuneracion').val().trim();
        if (!/^[0-9]{6}$/.test(codigo)) {
            mostrarMensajeVerificacion('Ingresa los seis dígitos del código.', 'warning');
            return;
        }

        const boton = $('#btn-verificar-remuneracion');
        boton.prop('disabled', true).text('Verificando...');
        $.ajax({
            url: verificarCodigoUrl,
            method: 'POST',
            headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            data: {
                codigo: codigo,
                encomiendas: seleccionadas.map(function (item) { return item.id; })
            }
        }).done(function (data) {
            mostrarMensajeVerificacion(data.message, 'success');
            $('#codigo-verificacion-remuneracion').prop('disabled', true);
            $('#btn-verificar-remuneracion').hide();
            $('#btn-reenviar-codigo-remuneracion').hide();
            $('#confirmacion-remitente-final').text($('#verificacion-remitente').text());
            $('#confirmacion-cantidad-final').text(data.cantidad + ' paquete(s)');
            $('#confirmacion-total-final').text(formatoMoneda(data.total));
            $('#confirmacion-entrega-efectivo').prop('checked', false);
            $('#verificacion-remuneracion-confirmada').show();
        }).fail(function (xhr) {
            const mensaje = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'No fue posible verificar el código. Inténtalo nuevamente.';
            mostrarMensajeVerificacion(mensaje, 'danger');
        }).always(function () {
            if ($('#btn-verificar-remuneracion').is(':visible')) {
                boton.prop('disabled', false).text('Verificar identidad');
            }
        });
    });

    $('#btn-confirmar-remuneracion').on('click', function () {
        if (!$('#confirmacion-entrega-efectivo').is(':checked')) {
            mostrarMensajeVerificacion('Marca la confirmación únicamente después de haber entregado físicamente el efectivo.', 'warning');
            return;
        }

        const boton = $(this);
        boton.prop('disabled', true).text('Registrando remuneración...');
        $.ajax({
            url: confirmarUrl,
            method: 'POST',
            headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
            data: {
                encomiendas: seleccionadas.map(function (item) { return item.id; }),
                confirmacion_entrega: 1
            }
        }).done(function (data) {
            seleccionadas = [];
            guardarSeleccion();
            mostrarAlerta(data.message + ' ' + data.correo_message + ' Recibo: ' + data.codigo_recibo, 'success');
            window.location.href = data.historial_url + '?buscar=' + encodeURIComponent(data.codigo_recibo);
        }).fail(function (xhr) {
            const mensaje = xhr.responseJSON && xhr.responseJSON.message
                ? xhr.responseJSON.message
                : 'No fue posible registrar la remuneración. No vuelvas a entregar el efectivo hasta comprobar el estado de la operación.';
            mostrarMensajeVerificacion(mensaje, 'danger');
            boton.prop('disabled', false).html('<i class="fas fa-money-bill-wave mr-1"></i> Confirmar entrega de efectivo');
        });
    });

    actualizarSeleccion();
});
</script>
@endpush
