@extends('layouts.layout')
@section('titulo', 'Dashboard administrativo')
@push('estilos')
<style>
.admin-dashboard{--ink:#202b45;--muted:#718096;--line:#e9edf4;color:var(--ink)}
.dashboard-intro{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;margin-bottom:1.35rem}
.dashboard-kicker{color:var(--muted);font-size:.76rem;font-weight:700;letter-spacing:.11em;text-transform:uppercase}
.dashboard-heading{margin:.25rem 0 .35rem;font-size:1.65rem;font-weight:800;letter-spacing:-.035em;color:var(--ink)}
.dashboard-subtitle{margin:0;color:var(--muted);font-size:.92rem}
.dashboard-live{display:inline-flex;align-items:center;gap:.45rem;padding:.48rem .75rem;border:1px solid #dcefe7;border-radius:999px;background:#f2fbf6;color:#277653;font-size:.78rem;font-weight:700}
.metric-card,.chart-card{height:100%;border:1px solid var(--line);border-radius:16px;background:#fff;box-shadow:0 5px 22px rgba(27,42,74,.045)}
.metric-card{position:relative;min-height:142px;overflow:hidden}
.metric-card .card-body{padding:1.15rem 1.2rem}
.metric-label{color:var(--muted);font-size:.79rem;font-weight:700}
.metric-value{margin:.55rem 0 .2rem;color:var(--ink);font-size:1.8rem;font-weight:800;letter-spacing:-.04em;line-height:1.1}
.metric-note{color:#8a94a6;font-size:.75rem}
.metric-icon{position:absolute;top:1rem;right:1rem;display:grid;width:42px;height:42px;place-items:center;border-radius:13px;font-size:1.05rem}
.metric-blue .metric-icon{color:#3867d6;background:#edf3ff}.metric-green .metric-icon{color:#23956a;background:#eaf8f1}.metric-violet .metric-icon{color:#7956c8;background:#f3efff}.metric-amber .metric-icon{color:#c48322;background:#fff6e7}
.chart-card .card-header{display:flex;justify-content:space-between;align-items:flex-start;padding:1.15rem 1.25rem .25rem;border:0;background:transparent}
.chart-title{margin:0;color:#26334f;font-size:.98rem;font-weight:800}
.chart-description{margin:.25rem 0 0;color:#8792a5;font-size:.77rem}
.chart-card .card-body{padding:1rem 1.25rem 1.25rem}
.chart-canvas-wrap{position:relative;height:285px}.chart-canvas-wrap.compact{height:260px}
.section-heading{display:flex;justify-content:space-between;align-items:center;margin:1.6rem 0 .85rem}
.section-heading h2{margin:0;color:#26334f;font-size:1.05rem;font-weight:800}.section-heading p{margin:.2rem 0 0;color:#8792a5;font-size:.78rem}
.export-card{height:100%;border:1px solid var(--line);border-radius:14px;background:#fff;transition:transform .18s ease,box-shadow .18s ease}
.export-card:hover{transform:translateY(-2px);box-shadow:0 9px 24px rgba(27,42,74,.08)}
.export-card .card-body{display:flex;align-items:center;gap:.8rem;padding:1rem}
.export-icon{display:grid;flex:0 0 42px;width:42px;height:42px;place-items:center;border-radius:12px;color:#25835d;background:#eaf8f1}
.export-name{margin:0;color:#26334f;font-size:.86rem;font-weight:800}.export-detail{margin:.2rem 0 0;color:#8792a5;font-size:.73rem}
.export-link{margin-left:auto;color:#25835d;font-size:.8rem;font-weight:800;white-space:nowrap}
.dashboard-footnote{margin:1rem 0 1.5rem;color:#8a94a6;font-size:.75rem}
@media(max-width:767.98px){.dashboard-intro{align-items:flex-start;flex-direction:column}.dashboard-heading{font-size:1.4rem}.chart-canvas-wrap{height:250px}}
</style>
@endpush
@section('contenido')
<div class="admin-dashboard">
    <div class="dashboard-intro">
        <div><div class="dashboard-kicker">Centro de control · Yendo</div><h2 class="dashboard-heading">Resumen general de operaciones</h2><p class="dashboard-subtitle">Indicadores construidos con los registros actuales del sistema.</p></div>
        <span class="dashboard-live"><i class="fas fa-circle"></i> Datos actualizados al cargar</span>
    </div>
    <div class="row">
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="metric-card metric-blue"><div class="card-body"><span class="metric-label">Encomiendas registradas</span><div class="metric-value">{{ number_format($totalEncomiendas) }}</div><div class="metric-note">{{ number_format($encomiendasMes) }} registradas este mes</div><span class="metric-icon"><i class="fas fa-box"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="metric-card metric-green"><div class="card-body"><span class="metric-label">Encomiendas entregadas</span><div class="metric-value">{{ number_format($totalEntregadas) }}</div><div class="metric-note">Según el último movimiento registrado</div><span class="metric-icon"><i class="fas fa-check-circle"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="metric-card metric-violet"><div class="card-body"><span class="metric-label">En tránsito</span><div class="metric-value">{{ number_format($totalEnTransito) }}</div><div class="metric-note">Último estado: En Tránsito</div><span class="metric-icon"><i class="fas fa-truck"></i></span></div></div></div>
        <div class="col-12 col-sm-6 col-xl-3 mb-3"><div class="metric-card metric-amber"><div class="card-body"><span class="metric-label">Total remunerado</span><div class="metric-value">${{ number_format($totalRemunerado, 2) }}</div><div class="metric-note">Acumulado de lotes de remuneración</div><span class="metric-icon"><i class="fas fa-hand-holding-usd"></i></span></div></div></div>
    </div>
    <div class="row">
        <div class="col-12 col-lg-8 mb-3"><div class="chart-card"><div class="card-header"><div><h3 class="chart-title">Encomiendas registradas por mes</h3><p class="chart-description">Evolución de los últimos 12 meses disponibles</p></div></div><div class="card-body"><div class="chart-canvas-wrap"><canvas id="chartEncomiendas"></canvas></div></div></div></div>
        <div class="col-12 col-lg-4 mb-3"><div class="chart-card"><div class="card-header"><div><h3 class="chart-title">Estado actual de paquetes</h3><p class="chart-description">Último movimiento de cada encomienda</p></div></div><div class="card-body"><div class="chart-canvas-wrap compact"><canvas id="chartEstados"></canvas></div></div></div></div>
    </div>
    <div class="row">
        <div class="col-12 col-lg-6 mb-3"><div class="chart-card"><div class="card-header"><div><h3 class="chart-title">Sucursales con mayor volumen</h3><p class="chart-description">Encomiendas agrupadas por sucursal de origen</p></div></div><div class="card-body"><div class="chart-canvas-wrap"><canvas id="chartSucursales"></canvas></div></div></div></div>
        <div class="col-12 col-lg-6 mb-3"><div class="chart-card"><div class="card-header"><div><h3 class="chart-title">Remuneraciones por mes</h3><p class="chart-description">Monto en dólares entregado a remitentes · últimos 12 meses</p></div></div><div class="card-body"><div class="chart-canvas-wrap"><canvas id="chartRemuneraciones"></canvas></div></div></div></div>
    </div>
    <div class="row">
        <div class="col-12 col-lg-5 mb-3"><div class="chart-card"><div class="card-header"><div><h3 class="chart-title">Estado de los viajes</h3><p class="chart-description">Distribución de manifiestos registrados</p></div></div><div class="card-body"><div class="chart-canvas-wrap compact"><canvas id="chartViajes"></canvas></div></div></div></div>
        <div class="col-12 col-lg-7 mb-3"><div class="row h-100">
            <div class="col-6 mb-3"><div class="metric-card metric-blue h-100"><div class="card-body"><span class="metric-label">Sucursales registradas</span><div class="metric-value">{{ number_format($totalSucursales) }}</div><div class="metric-note">Establecimientos en el sistema</div><span class="metric-icon"><i class="fas fa-building"></i></span></div></div></div>
            <div class="col-6 mb-3"><div class="metric-card metric-violet h-100"><div class="card-body"><span class="metric-label">Usuarios registrados</span><div class="metric-value">{{ number_format($totalUsuarios) }}</div><div class="metric-note">Todas las cuentas del sistema</div><span class="metric-icon"><i class="fas fa-users"></i></span></div></div></div>
            <div class="col-12"><div class="chart-card h-100"><div class="card-header"><div><h3 class="chart-title">Datos listos para BI</h3><p class="chart-description">Descarga conjuntos de datos para Power BI u otra herramienta.</p></div></div><div class="card-body pt-2"><p class="text-muted small mb-0">Exportaciones de registros detallados, no imágenes de gráficos ni reportes PDF.</p></div></div></div>
        </div></div>
    </div>
    <div class="section-heading"><div><h2>Exportar datos para análisis</h2><p>Archivos CSV generados directamente desde la base de datos.</p></div></div>
    <div class="row">
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="export-card"><div class="card-body"><span class="export-icon"><i class="fas fa-boxes"></i></span><div><p class="export-name">Encomiendas</p><p class="export-detail">Paquetes y estado actual</p></div><a class="export-link" href="{{ route('admin.dashboard.csv.encomiendas') }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="export-card"><div class="card-body"><span class="export-icon"><i class="fas fa-route"></i></span><div><p class="export-name">Movimientos</p><p class="export-detail">Historial completo</p></div><a class="export-link" href="{{ route('admin.dashboard.csv.movimientos') }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="export-card"><div class="card-body"><span class="export-icon"><i class="fas fa-money-bill-wave"></i></span><div><p class="export-name">Remuneraciones</p><p class="export-detail">Lotes y montos pagados</p></div><a class="export-link" href="{{ route('admin.dashboard.csv.remuneraciones') }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="export-card"><div class="card-body"><span class="export-icon"><i class="fas fa-truck"></i></span><div><p class="export-name">Viajes</p><p class="export-detail">Manifiestos y paquetes</p></div><a class="export-link" href="{{ route('admin.dashboard.csv.viajes') }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="export-card"><div class="card-body"><span class="export-icon"><i class="fas fa-warehouse"></i></span><div><p class="export-name">Sucursales</p><p class="export-detail">Catálogo de establecimientos</p></div><a class="export-link" href="{{ route('admin.dashboard.csv.sucursales') }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="export-card"><div class="card-body"><span class="export-icon"><i class="fas fa-list-alt"></i></span><div><p class="export-name">Detalle de viajes</p><p class="export-detail">Recepción por encomienda</p></div><a class="export-link" href="{{ route('admin.dashboard.csv.detalle_viajes') }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
        <div class="col-12 col-md-6 col-xl-3 mb-3"><div class="export-card"><div class="card-body"><span class="export-icon"><i class="fas fa-users"></i></span><div><p class="export-name">Usuarios</p><p class="export-detail">Correo, rol y estado de cuenta</p></div><a class="export-link" href="{{ route('admin.dashboard.csv.usuarios') }}"><i class="fas fa-download"></i> CSV</a></div></div></div>
    </div>
    <p class="dashboard-footnote"><i class="fas fa-info-circle"></i> Los indicadores se recalculan al abrir o actualizar esta página. No se utilizan cifras de ejemplo ni datos precargados.</p>
</div>
@endsection
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    const palette = ['#4263eb','#20a779','#8b5cf6','#f59e0b','#e05d76','#0ea5a4','#64748b','#d97706'];
    const base = {responsive:true,maintainAspectRatio:false,plugins:{legend:{labels:{usePointStyle:true,boxWidth:8,padding:16,color:'#718096',font:{size:11}}},tooltip:{backgroundColor:'#202b45',padding:11,cornerRadius:8}}};
    const create = (id,config) => { const el=document.getElementById(id); if(el) new Chart(el,config); };
    const registrations = @json($registrosMensuales);
    create('chartEncomiendas',{type:'line',data:{labels:registrations.map(x=>x.periodo),datasets:[{label:'Encomiendas',data:registrations.map(x=>Number(x.total)),borderColor:'#4263eb',backgroundColor:'rgba(66,99,235,.12)',fill:true,tension:.35,borderWidth:3,pointRadius:3}]},options:{...base,plugins:{...base.plugins,legend:{display:false}},scales:{x:{grid:{display:false},ticks:{color:'#8792a5'}},y:{beginAtZero:true,grid:{color:'#edf0f5'},ticks:{precision:0,color:'#8792a5'}}}}});
    const statuses = @json($estadosPaquetes);
    create('chartEstados',{type:'doughnut',data:{labels:statuses.map(x=>x.estado),datasets:[{data:statuses.map(x=>Number(x.total)),backgroundColor:palette,borderWidth:0,hoverOffset:5}]},options:{...base,cutout:'68%',plugins:{...base.plugins,legend:{position:'bottom'}}}});
    const branches = @json($sucursalesConMasPaquetes);
    create('chartSucursales',{type:'bar',data:{labels:branches.map(x=>x.sucursal),datasets:[{label:'Encomiendas',data:branches.map(x=>Number(x.total)),backgroundColor:'#5b7cfa',borderRadius:7,maxBarThickness:34}]},options:{...base,indexAxis:'y',plugins:{...base.plugins,legend:{display:false}},scales:{x:{beginAtZero:true,grid:{color:'#edf0f5'},ticks:{precision:0,color:'#8792a5'}},y:{grid:{display:false},ticks:{color:'#718096'}}}}});
    const payments = @json($remuneracionesMensuales);
    create('chartRemuneraciones',{type:'line',data:{labels:payments.map(x=>x.periodo),datasets:[{label:'Monto remunerado ($)',data:payments.map(x=>Number(x.total)),borderColor:'#20a779',backgroundColor:'rgba(32,167,121,.12)',fill:true,tension:.35,borderWidth:3,pointRadius:3}]},options:{...base,plugins:{...base.plugins,legend:{display:false},tooltip:{...base.plugins.tooltip,callbacks:{label:c=>'$'+Number(c.raw).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2})}}},scales:{x:{grid:{display:false},ticks:{color:'#8792a5'}},y:{beginAtZero:true,grid:{color:'#edf0f5'},ticks:{color:'#8792a5',callback:v=>'$'+v}}}}});
    const trips = @json($viajesPorEstado);
    create('chartViajes',{type:'doughnut',data:{labels:trips.map(x=>x.estado),datasets:[{data:trips.map(x=>Number(x.total)),backgroundColor:palette,borderWidth:0,hoverOffset:5}]},options:{...base,cutout:'65%',plugins:{...base.plugins,legend:{position:'bottom'}}}});
});
</script>
@endpush
