@extends('layouts.layout')
@section('titulo', 'Dashboard de mi empresa')
@push('estilos')
<style>
.affiliate-dashboard{--ink:#202b45;--muted:#718096;--line:#e9edf4;color:var(--ink)}
.affiliate-intro{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin-bottom:1.25rem}
.affiliate-kicker{color:var(--muted);font-size:.75rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
.affiliate-heading{margin:.25rem 0 .35rem;color:var(--ink);font-size:1.65rem;font-weight:800;letter-spacing:-.04em}
.affiliate-subtitle{margin:0;color:var(--muted);font-size:.9rem}
.affiliate-scope{display:inline-flex;align-items:center;gap:.5rem;padding:.55rem .8rem;border:1px solid #dcefe7;border-radius:999px;background:#f2fbf6;color:#277653;font-size:.78rem;font-weight:700;white-space:nowrap}
.affiliate-filter{margin-bottom:1.2rem;border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 5px 22px rgba(27,42,74,.04)}
.affiliate-filter .card-body{padding:1.15rem}
.affiliate-filter label{margin-bottom:.35rem;color:#58657c;font-size:.76rem;font-weight:700}
.affiliate-filter .form-control{height:40px;border-color:#e3e8f0;border-radius:9px;color:#34415b;font-size:.84rem}
.affiliate-filter .form-control:focus{border-color:#9aafea;box-shadow:0 0 0 .15rem rgba(66,99,235,.08)}
.affiliate-filter-title{margin-bottom:.85rem;color:#26334f;font-size:.9rem;font-weight:800}
.affiliate-metric{position:relative;height:100%;min-height:132px;overflow:hidden;border:1px solid var(--line);border-radius:15px;background:#fff;box-shadow:0 5px 22px rgba(27,42,74,.04)}
.affiliate-metric .card-body{padding:1.05rem 1.15rem}
.affiliate-metric-label{color:var(--muted);font-size:.77rem;font-weight:700}
.affiliate-metric-value{margin:.5rem 0 .15rem;color:var(--ink);font-size:1.8rem;font-weight:800;letter-spacing:-.04em;line-height:1.1}
.affiliate-metric-note{color:#8a94a6;font-size:.73rem}
.affiliate-metric-icon{position:absolute;top:1rem;right:1rem;display:grid;width:40px;height:40px;place-items:center;border-radius:12px}
.metric-blue .affiliate-metric-icon{color:#3867d6;background:#edf3ff}.metric-green .affiliate-metric-icon{color:#23956a;background:#eaf8f1}.metric-violet .affiliate-metric-icon{color:#7956c8;background:#f3efff}.metric-amber .affiliate-metric-icon{color:#c48322;background:#fff6e7}.metric-red .affiliate-metric-icon{color:#cf5266;background:#fff0f2}
.affiliate-chart{height:100%;border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 5px 22px rgba(27,42,74,.04)}
.affiliate-chart .card-header{padding:1.1rem 1.2rem .2rem;border:0;background:transparent}
.affiliate-chart .card-body{padding:1rem 1.2rem 1.2rem}
.affiliate-chart-title{margin:0;color:#26334f;font-size:.94rem;font-weight:800}
.affiliate-chart-description{margin:.25rem 0 0;color:#8792a5;font-size:.75rem}
.affiliate-chart-wrap{position:relative;height:265px}
.affiliate-section{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin:1.5rem 0 .8rem}
.affiliate-section h3{margin:0;color:#26334f;font-size:1rem;font-weight:800}
.affiliate-section p{margin:.2rem 0 0;color:#8792a5;font-size:.76rem}
.affiliate-table-card{height:100%;border:1px solid var(--line);border-radius:15px;background:#fff;box-shadow:0 5px 22px rgba(27,42,74,.04)}
.affiliate-table-card .card-header{padding:1rem 1.1rem;border-bottom:1px solid #f0f2f6;background:transparent}
.affiliate-table-card .card-body{padding:0}
.affiliate-table-card .table{margin:0;font-size:.79rem}
.affiliate-table-card .table thead th{border-top:0;border-bottom:1px solid #edf0f5;color:#8290a5;font-size:.7rem;font-weight:800;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}
.affiliate-table-card .table td{vertical-align:middle;color:#536078}
.affiliate-table-card .table td strong{color:#2c3954}
.affiliate-empty{padding:2rem 1rem;text-align:center;color:#8994a7;font-size:.82rem}
.affiliate-export{height:100%;border:1px solid var(--line);border-radius:13px;background:#fff;transition:transform .18s ease,box-shadow .18s ease}
.affiliate-export:hover{transform:translateY(-2px);box-shadow:0 9px 24px rgba(27,42,74,.07)}
.affiliate-export .card-body{display:flex;align-items:center;gap:.75rem;padding:.95rem}
.affiliate-export-icon{display:grid;flex:0 0 40px;width:40px;height:40px;place-items:center;border-radius:11px;background:#eaf8f1;color:#25835d}
.affiliate-export-name{margin:0;color:#26334f;font-size:.82rem;font-weight:800}
.affiliate-export-note{margin:.18rem 0 0;color:#8792a5;font-size:.7rem}
.affiliate-export a{margin-left:auto;color:#25835d;font-size:.78rem;font-weight:800;white-space:nowrap}
.affiliate-footnote{margin:1rem 0 1.4rem;color:#8994a7;font-size:.74rem}
@media(max-width:767.98px){.affiliate-intro{align-items:flex-start;flex-direction:column}.affiliate-heading{font-size:1.4rem}.affiliate-chart-wrap{height:235px}.affiliate-scope{white-space:normal}}
</style>
@endpush
@section('contenido')
<div class="affiliate-dashboard">
    <div class="affiliate-intro">
        <div>
            <div class="affiliate-kicker">Panel de empresa · Yendo</div>
            <h2 class="affiliate-heading">Resumen de operaciones</h2>
            <p class="affiliate-subtitle">Consolidado de encomiendas y gestiones de todos tus establecimientos.</p>
        </div>
        <span class="affiliate-scope"><i class="fas fa-shield-alt"></i> Información de tus establecimientos</span>
    </div>

    <div class="card affiliate-filter">
        <div class="card-body">
            <div class="affiliate-filter-title"><i class="fas fa-sliders-h mr-1"></i> Filtrar información</div>
            <form method="GET" action="{{ route('afiliado.dashboard') }}">
                <div class="form-row">
                    <div class="form-group col-12 col-md-4">
                        <label for="id_establecimiento">Establecimiento</label>
                        <select class="form-control" id="id_establecimiento" name="id_establecimiento">
                            <option value="">Todos mis establecimientos</option>
                            @foreach($establecimientos as $establecimiento)
                                <option value="{{ $establecimiento->id_establecimiento }}" {{ (string)$filtros['id_establecimiento'] === (string)$establecimiento->id_establecimiento ? 'selected' : '' }}>{{ $establecimiento->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-4">
                        <label for="estado">Estado actual de la encomienda</label>
                        <select class="form-control" id="estado" name="estado">
                            <option value="">Todos los estados</option>
                            @foreach(['Ingresado','En Tránsito','Entregado','Entregado al destinatario','No Retirado','Devuelto a sucursal de origen','Devuelto al remitente','Remunerado'] as $estado)
                                <option value="{{ $estado }}" {{ $filtros['estado'] === $estado ? 'selected' : '' }}>{{ $estado }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-4">
                        <label for="buscar">Código de rastreo o correo del remitente</label>
                        <input class="form-control" id="buscar" name="buscar" type="text" maxlength="80" value="{{ $filtros['buscar'] }}" placeholder="Ej. YND-ABC123">
                    </div>
                    <div class="form-group col-6 col-md-3">
                        <label for="fecha_desde">Desde</label>
                        <input class="form-control" id="fecha_desde" name="fecha_desde" type="date" value="{{ $filtros['fecha_desde'] }}">
                    </div>
                    <div class="form-group col-6 col-md-3">
                        <label for="fecha_hasta">Hasta</label>
                        <input class="form-control" id="fecha_hasta" name="fecha_hasta" type="date" value="{{ $filtros['fecha_hasta'] }}">
                    </div>
                    <div class="form-group col-12 col-md-3">
                        <label for="tipo_incidencia">Tipo de incidencia</label>
                        <select class="form-control" id="tipo_incidencia" name="tipo_incidencia">
                            <option value="">Todas las incidencias</option>
                            @foreach(['Faltante','Dañado','No coincide con manifiesto'] as $tipo)
                                <option value="{{ $tipo }}" {{ $filtros['tipo_incidencia'] === $tipo ? 'selected' : '' }}>{{ $tipo }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-12 col-md-3 d-flex align-items-end">
                        <button class="btn btn-primary btn-sm mr-2 px-3" type="submit"><i class="fas fa-filter mr-1"></i> Aplicar</button>
                        <a class="btn btn-outline-secondary btn-sm px-3" href="{{ route('afiliado.dashboard') }}">Limpiar</a>
                    </div>
                </div>
            </form>
            @if($errors->any())
                <div class="alert alert-warning py-2 mb-0 small">{{ $errors->first() }}</div>
            @endif
        </div>
    </div>

    @if($establecimientos->isEmpty())
        <div class="alert alert-info"><i class="fas fa-info-circle mr-1"></i> Tu empresa todavía no tiene establecimientos registrados. Cuando registres uno, aquí aparecerán sus indicadores y operaciones.</div>
    @endif

    <div class="row">
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-blue"><div class="card-body"><span class="affiliate-metric-label">Encomiendas relacionadas</span><div class="affiliate-metric-value">{{ number_format($totalEncomiendas) }}</div><div class="affiliate-metric-note">Origen o destino en tus establecimientos</div><span class="affiliate-metric-icon"><i class="fas fa-boxes"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-green"><div class="card-body"><span class="affiliate-metric-label">Entregadas</span><div class="affiliate-metric-value">{{ number_format($totalEntregadas) }}</div><div class="affiliate-metric-note">Según el último movimiento</div><span class="affiliate-metric-icon"><i class="fas fa-check-circle"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-violet"><div class="card-body"><span class="affiliate-metric-label">En tránsito</span><div class="affiliate-metric-value">{{ number_format($totalEnTransito) }}</div><div class="affiliate-metric-note">Paquetes en recorrido entre sucursales</div><span class="affiliate-metric-icon"><i class="fas fa-truck"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-amber"><div class="card-body"><span class="affiliate-metric-label">Ingresadas</span><div class="affiliate-metric-value">{{ number_format($totalIngresadas) }}</div><div class="affiliate-metric-note">Último estado: Ingresado</div><span class="affiliate-metric-icon"><i class="fas fa-inbox"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-red"><div class="card-body"><span class="affiliate-metric-label">Incidencias</span><div class="affiliate-metric-value">{{ number_format($totalIncidencias) }}</div><div class="affiliate-metric-note">Reportadas en viajes relacionados</div><span class="affiliate-metric-icon"><i class="fas fa-exclamation-triangle"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-amber"><div class="card-body"><span class="affiliate-metric-label">Devoluciones / no retiradas</span><div class="affiliate-metric-value">{{ number_format($totalDevueltas) }}</div><div class="affiliate-metric-note">Según el último movimiento</div><span class="affiliate-metric-icon"><i class="fas fa-undo-alt"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-blue"><div class="card-body"><span class="affiliate-metric-label">Viajes relacionados</span><div class="affiliate-metric-value">{{ number_format($totalViajes) }}</div><div class="affiliate-metric-note">Manifiestos de tus establecimientos</div><span class="affiliate-metric-icon"><i class="fas fa-route"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-violet"><div class="card-body"><span class="affiliate-metric-label">Establecimientos</span><div class="affiliate-metric-value">{{ number_format($totalEstablecimientos) }}</div><div class="affiliate-metric-note">Sucursales pertenecientes a tu empresa</div><span class="affiliate-metric-icon"><i class="fas fa-building"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="affiliate-metric metric-green"><div class="card-body"><span class="affiliate-metric-label">Remunerado a remitentes</span><div class="affiliate-metric-value">${{ number_format((float)$totalRemunerado, 2) }}</div><div class="affiliate-metric-note">Acumulado de tus sucursales</div><span class="affiliate-metric-icon"><i class="fas fa-hand-holding-usd"></i></span></div></div></div>
    </div>

    <div class="row">
        <div class="col-12 col-lg-8 mb-3"><div class="affiliate-chart"><div class="card-header"><h3 class="affiliate-chart-title">Encomiendas registradas por mes</h3><p class="affiliate-chart-description">Evolución de paquetes relacionados con tu empresa</p></div><div class="card-body"><div class="affiliate-chart-wrap"><canvas id="affiliateChartMonthly"></canvas></div></div></div></div>
        <div class="col-12 col-lg-4 mb-3"><div class="affiliate-chart"><div class="card-header"><h3 class="affiliate-chart-title">Estado actual de encomiendas</h3><p class="affiliate-chart-description">Distribución según su último movimiento</p></div><div class="card-body"><div class="affiliate-chart-wrap"><canvas id="affiliateChartStates"></canvas></div></div></div></div>
        <div class="col-12 col-lg-7 mb-3"><div class="affiliate-chart"><div class="card-header"><h3 class="affiliate-chart-title">Actividad por establecimiento</h3><p class="affiliate-chart-description">Paquetes cuyo origen o destino es cada sucursal propia</p></div><div class="card-body"><div class="affiliate-chart-wrap"><canvas id="affiliateChartBranches"></canvas></div></div></div></div>
        <div class="col-12 col-lg-5 mb-3"><div class="affiliate-chart"><div class="card-header"><h3 class="affiliate-chart-title">Incidencias registradas</h3><p class="affiliate-chart-description">Tipos de incidencias en los viajes de tu empresa</p></div><div class="card-body"><div class="affiliate-chart-wrap"><canvas id="affiliateChartIncidents"></canvas></div></div></div></div>
        <div class="col-12 col-lg-6 mb-3"><div class="affiliate-chart"><div class="card-header"><h3 class="affiliate-chart-title">Estado de los viajes</h3><p class="affiliate-chart-description">Manifiestos que involucran tus establecimientos</p></div><div class="card-body"><div class="affiliate-chart-wrap"><canvas id="affiliateChartTrips"></canvas></div></div></div></div>
    </div>

    <div class="affiliate-section"><div><h3>Historial reciente de movimientos</h3><p>Últimas gestiones realizadas sobre las encomiendas de tu empresa.</p></div></div>
    <div class="affiliate-table-card mb-3">
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Código</th><th>Movimiento</th><th>Sucursal actual</th><th>Gestionado por</th><th>Fecha y hora</th></tr></thead>
                <tbody>
                @forelse($movimientosRecientes as $movimiento)
                    <tr><td><strong>{{ $movimiento->codigo_rastreo }}</strong></td><td>{{ $movimiento->estado_fisico }}</td><td>{{ $movimiento->sucursal ?? 'En tránsito / sin sucursal' }}</td><td>{{ $movimiento->gestor ?? 'No disponible' }}</td><td>{{ $movimiento->fecha_hora }}</td></tr>
                @empty
                    <tr><td colspan="5"><div class="affiliate-empty">No hay movimientos para los filtros seleccionados.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="affiliate-section"><div><h3>Incidencias de recepción</h3><p>Faltantes, paquetes dañados y códigos que no coinciden con el manifiesto.</p></div></div>
    <div class="affiliate-table-card mb-3">
        <div class="card-body table-responsive">
            <table class="table table-hover">
                <thead><tr><th>Código reportado</th><th>Tipo</th><th>Viaje</th><th>Trayecto</th><th>Reportado por</th><th>Fecha</th></tr></thead>
                <tbody>
                @forelse($incidenciasRecientes as $incidencia)
                    <tr>
                        <td><strong>{{ $incidencia->codigo_rastreo_reportado }}</strong></td>
                        <td><span class="badge badge-warning">{{ $incidencia->tipo_incidencia }}</span></td>
                        <td>#{{ $incidencia->id_viaje }}</td>
                        <td>{{ $incidencia->sucursal_origen }} <i class="fas fa-arrow-right text-muted mx-1"></i> {{ $incidencia->sucursal_destino }}</td>
                        <td>{{ $incidencia->reportado_por ?? 'No disponible' }}</td>
                        <td>{{ $incidencia->fecha_hora }}</td>
                    </tr>
                    @if($incidencia->observaciones)
                        <tr><td colspan="6" class="pt-0 text-muted small"><i class="far fa-comment-alt mr-1"></i>{{ $incidencia->observaciones }}</td></tr>
                    @endif
                @empty
                    <tr><td colspan="6"><div class="affiliate-empty">No hay incidencias para los filtros seleccionados.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="affiliate-section"><div><h3>Exportar datos para análisis</h3><p>Descarga archivos CSV para Power BI u otra herramienta; cada conjunto respeta los filtros que le corresponden.</p></div></div>
    <div class="row">
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="affiliate-export"><div class="card-body"><span class="affiliate-export-icon"><i class="fas fa-boxes"></i></span><div><p class="affiliate-export-name">Encomiendas</p><p class="affiliate-export-note">Datos y estado actual</p></div><a href="{{ route('afiliado.dashboard.csv.encomiendas', request()->query()) }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="affiliate-export"><div class="card-body"><span class="affiliate-export-icon"><i class="fas fa-history"></i></span><div><p class="affiliate-export-name">Movimientos</p><p class="affiliate-export-note">Historial completo filtrado</p></div><a href="{{ route('afiliado.dashboard.csv.movimientos', request()->query()) }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="affiliate-export"><div class="card-body"><span class="affiliate-export-icon"><i class="fas fa-exclamation-triangle"></i></span><div><p class="affiliate-export-name">Incidencias</p><p class="affiliate-export-note">Reportes de recepción</p></div><a href="{{ route('afiliado.dashboard.csv.incidencias', request()->query()) }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="affiliate-export"><div class="card-body"><span class="affiliate-export-icon"><i class="fas fa-route"></i></span><div><p class="affiliate-export-name">Viajes</p><p class="affiliate-export-note">Manifiestos y conteo de paquetes</p></div><a href="{{ route('afiliado.dashboard.csv.viajes', request()->query()) }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="affiliate-export"><div class="card-body"><span class="affiliate-export-icon"><i class="fas fa-building"></i></span><div><p class="affiliate-export-name">Establecimientos</p><p class="affiliate-export-note">Sucursales de tu empresa</p></div><a href="{{ route('afiliado.dashboard.csv.establecimientos') }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="affiliate-export"><div class="card-body"><span class="affiliate-export-icon"><i class="fas fa-clipboard-list"></i></span><div><p class="affiliate-export-name">Detalle de viajes</p><p class="affiliate-export-note">Recepción de cada paquete</p></div><a href="{{ route('afiliado.dashboard.csv.detalle_viajes', request()->query()) }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
    </div>
    <p class="affiliate-footnote"><i class="fas fa-info-circle"></i> Los indicadores y gráficos se calculan al cargar la página. El alcance incluye encomiendas con origen o destino en al menos uno de tus establecimientos.</p>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    const palette = ['#4263eb','#20a779','#8b5cf6','#f59e0b','#e05d76','#0ea5a4','#64748b'];
    const common = {responsive:true,maintainAspectRatio:false,plugins:{legend:{labels:{usePointStyle:true,boxWidth:8,padding:15,color:'#718096',font:{size:11}}},tooltip:{backgroundColor:'#202b45',padding:10,cornerRadius:8}}};
    const draw = (id,config) => { const canvas=document.getElementById(id); if(canvas) new Chart(canvas,config); };
    const monthly = @json($registrosMensuales);
    draw('affiliateChartMonthly',{type:'line',data:{labels:monthly.map(x=>x.periodo),datasets:[{label:'Encomiendas',data:monthly.map(x=>Number(x.total)),borderColor:'#4263eb',backgroundColor:'rgba(66,99,235,.12)',fill:true,tension:.35,borderWidth:3,pointRadius:3}]},options:{...common,plugins:{...common.plugins,legend:{display:false}},scales:{x:{grid:{display:false},ticks:{color:'#8792a5'}},y:{beginAtZero:true,grid:{color:'#edf0f5'},ticks:{precision:0,color:'#8792a5'}}}}});
    const states = @json($estados);
    draw('affiliateChartStates',{type:'doughnut',data:{labels:states.map(x=>x.estado),datasets:[{data:states.map(x=>Number(x.total)),backgroundColor:palette,borderWidth:0,hoverOffset:5}]},options:{...common,cutout:'66%',plugins:{...common.plugins,legend:{position:'bottom'}}}});
    const branches = @json($actividadEstablecimientos);
    draw('affiliateChartBranches',{type:'bar',data:{labels:branches.map(x=>x.sucursal),datasets:[{label:'Encomiendas relacionadas',data:branches.map(x=>Number(x.total)),backgroundColor:'#5b7cfa',borderRadius:7,maxBarThickness:34}]},options:{...common,indexAxis:'y',plugins:{...common.plugins,legend:{display:false}},scales:{x:{beginAtZero:true,grid:{color:'#edf0f5'},ticks:{precision:0,color:'#8792a5'}},y:{grid:{display:false},ticks:{color:'#718096'}}}}});
    const incidents = @json($incidenciasPorTipo);
    draw('affiliateChartIncidents',{type:'doughnut',data:{labels:incidents.map(x=>x.tipo),datasets:[{data:incidents.map(x=>Number(x.total)),backgroundColor:palette,borderWidth:0,hoverOffset:5}]},options:{...common,cutout:'64%',plugins:{...common.plugins,legend:{position:'bottom'}}}});
    const trips = @json($viajesPorEstado);
    draw('affiliateChartTrips',{type:'doughnut',data:{labels:trips.map(x=>x.estado),datasets:[{data:trips.map(x=>Number(x.total)),backgroundColor:palette,borderWidth:0,hoverOffset:5}]},options:{...common,cutout:'64%',plugins:{...common.plugins,legend:{position:'bottom'}}}});
});
</script>
@endpush
