@extends('layouts.layout')
@section('titulo', 'Devoluciones recibidas | Yendo')
@section('contenido')
<div class="container-fluid py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
        <div><h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);"><i class="fas fa-box-open mr-2"></i>Devoluciones recibidas</h2>
            <p class="text-muted mb-0">Encomiendas que regresaron a <strong>{{ $establecimiento->nombre }}</strong> y esperan ser retiradas por su remitente.</p></div>
        <a href="{{ route('logistica.devoluciones.pendientes') }}" class="btn btn-outline-secondary font-weight-bold mt-3 mt-md-0"><i class="fas fa-undo-alt mr-1"></i>Devoluciones por trasladar</a>
    </div>
    <div class="card border-0 shadow-sm mb-4"><div class="card-body"><small class="text-muted text-uppercase font-weight-bold">Pendientes de entregar al remitente</small><h3 class="font-weight-bold mb-0">{{ $devoluciones->total() }}</h3></div></div>
    <div class="table-responsive bg-white rounded shadow-sm"><table class="table table-hover mb-0">
        <thead style="background-color: var(--midnight-indigo); color: white;"><tr><th>Código de rastreo</th><th>Remitente</th><th>Sucursal original</th><th>Recibido en esta sucursal</th><th>Estado de recepción</th></tr></thead><tbody>
        @forelse($devoluciones as $encomienda)
            <tr><td class="font-weight-bold">{{ $encomienda->codigo_rastreo }}</td><td>{{ optional($encomienda->remitente)->correo_electronico ?? 'N/D' }}</td>
                <td>{{ optional($encomienda->origen)->nombre ?? 'N/D' }}</td><td>{{ $encomienda->fecha_recepcion_devolucion ? \\Carbon\\Carbon::parse($encomienda->fecha_recepcion_devolucion)->format('d/m/Y H:i') : 'N/D' }}</td>
                <td><span class="badge {{ $encomienda->estado_recepcion === 'Recibido con daño' ? 'badge-warning' : 'badge-success' }}">{{ $encomienda->estado_recepcion }}</span></td></tr>
        @empty<tr><td colspan="5" class="text-center text-muted py-5">Todavía no hay devoluciones recibidas pendientes de entregar al remitente.</td></tr>@endforelse
        </tbody></table></div>
    <div class="d-flex justify-content-center mt-3">{{ $devoluciones->links('pagination::bootstrap-4') }}</div>
</div>
@endsection
