@extends('layouts.layout')
@section('titulo', 'Preparar manifiesto de devolución | Yendo')
@section('contenido')
<div class="container-fluid py-4">
    <div class="mb-4"><h2 class="font-weight-bold mb-1" style="color: var(--midnight-indigo);"><i class="fas fa-truck-loading mr-2"></i>Preparar manifiesto de devolución</h2>
        <p class="text-muted mb-0">Selecciona las encomiendas que regresarán desde <strong>{{ $sucursalOrigen->nombre }}</strong> a su sucursal de origen.</p></div>
    @if($errors->any())<div class="alert alert-danger"><strong>No se pudo preparar el manifiesto:</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($destinos->isEmpty())
        <div class="alert alert-info">No hay devoluciones pendientes para trasladar desde esta sucursal.</div>
    @else
        <div class="card border-0 shadow-sm mb-4"><div class="card-body">
            <form method="GET" action="{{ route('logistica.devoluciones.viaje.create') }}"><div class="form-row align-items-end">
                <div class="col-md-5 mb-3"><label class="font-weight-bold">Sucursal que recibirá las devoluciones</label>
                    <select name="destino" class="form-control" required><option value="">Selecciona sucursal de origen...</option>
                    @foreach($destinos as $destino)<option value="{{ $destino->id_establecimiento }}" {{ (string) $destinoId === (string) $destino->id_establecimiento ? 'selected' : '' }}>{{ $destino->nombre }}</option>@endforeach
                    </select></div>
                <div class="col-md-5 mb-3"><label class="font-weight-bold">Buscar por código o correo</label><input type="text" name="buscar" class="form-control" value="{{ $buscar }}" placeholder="Código de rastreo o correo del remitente"></div>
                <div class="col-md-2 mb-3"><button class="btn btn-primary btn-block font-weight-bold" type="submit"><i class="fas fa-search mr-1"></i>Buscar</button></div>
            </div></form>
        </div></div>
        @if($destinoId)
            <form method="POST" action="{{ route('logistica.devoluciones.viaje.store') }}" onsubmit="return confirm('¿Crear el manifiesto de devolución con las encomiendas seleccionadas?');">
                @csrf<input type="hidden" name="id_establecimiento_destino" value="{{ $destinoId }}">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header font-weight-bold" style="background-color: var(--midnight-indigo); color: white;">Devoluciones para {{ optional($destinos->firstWhere('id_establecimiento', $destinoId))->nombre }}</div>
                    <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0">
                        <thead class="thead-light"><tr><th>Seleccionar</th><th>Código</th><th>Remitente</th><th>Origen original</th><th>Devolución iniciada</th></tr></thead><tbody>
                        @forelse($paquetes as $paquete)
                            <tr><td><input type="checkbox" name="paquetes[]" value="{{ $paquete->id_encomienda }}" {{ in_array((string) $paquete->id_encomienda, old('paquetes', [])) ? 'checked' : '' }}></td>
                                <td class="font-weight-bold">{{ $paquete->codigo_rastreo }}</td><td>{{ optional($paquete->remitente)->correo_electronico ?? 'N/D' }}</td>
                                <td>{{ optional($paquete->origen)->nombre ?? 'N/D' }}</td><td>{{ optional($paquete->fecha_devolucion_iniciada)->format('d/m/Y H:i') ?? 'N/D' }}</td></tr>
                        @empty<tr><td colspan="5" class="text-center text-muted py-4">No hay devoluciones pendientes para la sucursal seleccionada.</td></tr>@endforelse
                        </tbody></table></div></div>
                </div>
                <div class="card border-0 shadow-sm mb-4"><div class="card-body"><h5 class="font-weight-bold mb-3" style="color: var(--midnight-indigo);">Datos del traslado</h5><div class="form-row">
                    <div class="col-md-6 mb-3"><label class="font-weight-bold">Repartidor de {{ $sucursalOrigen->nombre }}</label><select name="id_usuario_repartidor" class="form-control" required><option value="">Selecciona un repartidor...</option>
                        @foreach($repartidores as $repartidor)<option value="{{ $repartidor->id_usuario }}" {{ old('id_usuario_repartidor') == $repartidor->id_usuario ? 'selected' : '' }}>{{ trim(($repartidor->perfil->nombres ?? '') . ' ' . ($repartidor->perfil->apellidos ?? '')) ?: $repartidor->correo_electronico }}</option>@endforeach
                    </select></div>
                    <div class="col-md-6 mb-3"><label class="font-weight-bold">Placa del vehículo</label><input type="text" name="placa_vehiculo" class="form-control" maxlength="20" value="{{ old('placa_vehiculo') }}" required></div>
                </div>
                <button type="submit" class="btn btn-success font-weight-bold px-4" {{ $paquetes->isEmpty() || $repartidores->isEmpty() ? 'disabled' : '' }}><i class="fas fa-clipboard-check mr-1"></i>Crear manifiesto de devolución</button>
                @if($repartidores->isEmpty())<small class="text-danger d-block mt-2">No hay repartidores activos asignados a esta sucursal.</small>@endif
                </div></div>
            </form>
        @else<div class="alert alert-info">Selecciona la sucursal original para consultar sus devoluciones.</div>@endif
    @endif
    <a href="{{ route('logistica.devoluciones.pendientes') }}" class="btn btn-outline-secondary font-weight-bold"><i class="fas fa-arrow-left mr-1"></i>Volver a devoluciones pendientes</a>
</div>
@endsection
