@extends('layouts.layout')
@section('titulo', 'Devoluciones pendientes de traslado | Yendo')
@section('contenido')
<div class="container-fluid py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div>
            <h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);"><i class="fas fa-undo-alt mr-2"></i>Devoluciones pendientes de traslado</h2>
            <p class="text-muted mb-0">Encomiendas con devolución iniciada que siguen físicamente en <strong>{{ $establecimiento->nombre }}</strong>.</p>
        </div>
        <a href="{{ route('logistica.devoluciones.viaje.create') }}" class="btn text-white font-weight-bold rounded-pill px-4 mt-3 mt-md-0" style="background-color: var(--midnight-indigo);"><i class="fas fa-truck mr-1"></i>Preparar manifiesto de devolución</a>
    </div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body d-flex justify-content-between align-items-center flex-wrap">
        <div><small class="text-muted text-uppercase font-weight-bold">Paquetes listos para regresar</small><h3 class="font-weight-bold mb-0">{{ $devoluciones->total() }}</h3></div>
        <a href="{{ route('logistica.devoluciones.inventario') }}" class="btn btn-outline-secondary font-weight-bold"><i class="fas fa-box-open mr-1"></i>Devoluciones recibidas</a>
    </div></div>
    <div class="table-responsive bg-white rounded shadow-sm"><table class="table table-hover mb-0">
        <thead style="background-color: var(--midnight-indigo); color: white;"><tr><th>Código</th><th>Remitente</th><th>Sucursal de origen</th><th>Devolución iniciada</th><th>Días en sucursal</th></tr></thead>
        <tbody>
        @forelse($devoluciones as $encomienda)
            <tr>
                <td class="font-weight-bold">{{ $encomienda->codigo_rastreo }}</td>
                <td>{{ optional($encomienda->remitente)->correo_electronico ?? 'N/D' }}</td>
                <td>{{ optional($encomienda->origen)->nombre ?? 'N/D' }}</td>
                <td>{{ optional($encomienda->fecha_devolucion_iniciada)->format('d/m/Y H:i') ?? 'N/D' }}</td>
                <td>{{ $encomienda->fecha_devolucion_iniciada ? (int) \Carbon\Carbon::parse($encomienda->fecha_devolucion_iniciada)->startOfDay()->diffInDays(\Carbon\Carbon::now('America/El_Salvador')->startOfDay()) : 0 }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-5">No hay devoluciones pendientes de traslado en esta sucursal.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="d-flex justify-content-center mt-3">{{ $devoluciones->links('pagination::bootstrap-4') }}</div>
</div>
@endsection
