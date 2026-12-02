@extends('layouts.layout')

@section('titulo', 'Catálogo de Precios | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/toast.css') }}">
    <link rel="stylesheet" href="{{ asset('css/catalogo-precios.css') }}">
@endpush

@section('contenido')
    @include('layouts.toast')

    <div class="container-fluid py-4">
        <div class="row">

            {{-- COLUMNA IZQUIERDA: Formulario para Agregar Nuevo Precio --}}
            <div class="col-md-4 mb-4">
                <div class="card border-0 shadow-lg p-4" style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                    <h4 class="fw-bold mb-3" style="color: var(--midnight-indigo);">
                        <i class="fas fa-tags mr-2" style="color: var(--accent-primary);"></i> Nuevo Precio
                    </h4>
                    <p class="text-muted small mb-4">Define los costos estándar de tus prendas, cajas o servicios para tus sucursales.</p>

                    <form action="{{ route('catalogo.precios.store') }}" method="POST">
                        @csrf

                        <div class="form-group mb-3">
                            <label class="fw-bold small text-uppercase">Nombre de la Prenda / Servicio</label>
                            <input type="text" name="nombre_prenda" class="form-control @error('nombre_prenda') is-invalid @enderror" value="{{ old('nombre_prenda') }}" placeholder="Ej. Caja Mediana, Pantalón, etc." required>
                            @error('nombre_prenda') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        <div class="form-group mb-4">
                            <label class="fw-bold small text-uppercase">Precio Estándar ($)</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white">$</span>
                                </div>
                                <input type="number" step="0.01" min="0" name="precio" class="form-control @error('precio') is-invalid @enderror" value="{{ old('precio', '0.00') }}" required>
                            </div>
                            @error('precio') <small class="text-danger">{{ $message }}</small> @enderror
                        </div>

                        <button type="submit" class="btn w-100 fw-bold rounded-pill py-2 shadow-sm" style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                            <i class="fas fa-plus-circle mr-1"></i> Guardar en el Catálogo
                        </button>
                    </form>
                </div>
            </div>

            {{-- COLUMNA DERECHA: Tabla con los Precios Registrados --}}
            <div class="col-md-8">
                <div class="card border-0 shadow-lg p-4" style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo) !important; border-radius: 10px;">
                    <h4 class="fw-bold mb-3" style="color: var(--midnight-indigo);">
                        <i class="fas fa-list-alt mr-2" style="color: var(--accent-primary);"></i> Catálogo e Historial de Precios
                    </h4>
                    <p class="text-muted small mb-4">Las versiones anteriores se conservan para respetar el precio de las encomiendas ya registradas.</p>

                    <form action="{{ route('catalogo.precios.index') }}" method="GET" class="row align-items-end mb-3">
                        <div class="col-md-5 col-lg-4 mb-2">
                            <label for="filtro-estado-precio" class="fw-bold small text-uppercase">Filtrar por estado</label>
                            <select name="estado" id="filtro-estado-precio" class="form-control">
                                <option value="todos" {{ $estadoFiltro === 'todos' ? 'selected' : '' }}>Todos los precios</option>
                                <option value="activos" {{ $estadoFiltro === 'activos' ? 'selected' : '' }}>Activos</option>
                                <option value="inactivos" {{ $estadoFiltro === 'inactivos' ? 'selected' : '' }}>Inactivos / Históricos</option>
                            </select>
                        </div>
                        <div class="col-auto mb-2">
                            <button type="submit" class="btn fw-bold text-white" style="background-color: var(--midnight-indigo);">
                                <i class="fas fa-filter mr-1"></i> Filtrar
                            </button>
                            @if($estadoFiltro !== 'todos')
                                <a href="{{ route('catalogo.precios.index') }}" class="btn btn-outline-secondary">
                                    Limpiar
                                </a>
                            @endif
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                            <tr>
                                <th class="py-3">#</th>
                                <th class="py-3">Prenda / Servicio</th>
                                <th class="py-3">Precio Estándar</th>
                                <th class="py-3 text-center">Estado</th>
                                <th class="py-3 text-center">Acciones</th>
                            </tr>
                            </thead>
                            <tbody>
                            @forelse($precios as $index => $item)
                                <tr>
                                    <td class="fw-bold">{{ $index + 1 }}</td>
                                    <td>{{ $item->nombre_prenda }}</td>
                                    <td class="fw-bold text-success">${{ number_format($item->precio, 2) }}</td>
                                    <td class="text-center">
                                        @if($item->estado)
                                            <span class="badge badge-success px-3 py-2">Activo</span>
                                        @else
                                            <span class="badge badge-secondary px-3 py-2">Histórico</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($item->estado)
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary"
                                                    data-toggle="modal"
                                                    data-target="#editarPrecioModal{{ $item->id_precio }}">
                                                <i class="fas fa-edit mr-1"></i> Editar
                                            </button>
                                        @else
                                            <span class="text-muted small">Versión conservada</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        @if($estadoFiltro === 'activos')
                                            No tienes precios activos en tu catálogo.
                                        @elseif($estadoFiltro === 'inactivos')
                                            No tienes precios históricos o inactivos.
                                        @else
                                            Aún no has registrado ningún precio en tu catálogo.
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

        {{-- Formularios de edición: cada cambio crea una nueva versión del precio. --}}
        @foreach($precios->where('estado', true) as $item)
            @php
                $mostrarModalConErrores = $errors->any()
                    && (string) old('_precio_edicion_id') === (string) $item->id_precio;
            @endphp

            <div class="modal fade" id="editarPrecioModal{{ $item->id_precio }}" tabindex="-1"
                 role="dialog" aria-labelledby="editarPrecioTitulo{{ $item->id_precio }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content" style="background-color: var(--vanilla-cream); border: 2px solid var(--midnight-indigo); border-radius: 10px;">
                        <div class="modal-header" style="background-color: var(--midnight-indigo); color: var(--vanilla-cream);">
                            <h5 class="modal-title fw-bold" id="editarPrecioTitulo{{ $item->id_precio }}">
                                <i class="fas fa-edit mr-2"></i> Editar tarifa
                            </h5>
                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>

                        <form action="{{ route('catalogo.precios.update', $item->id_precio) }}" method="POST">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_precio_edicion_id" value="{{ $item->id_precio }}">

                            <div class="modal-body">
                                <div class="form-group mb-3">
                                    <label class="fw-bold small text-uppercase">Nombre de la Prenda / Servicio</label>
                                    <input type="text" name="nombre_prenda"
                                           class="form-control @if($mostrarModalConErrores && $errors->has('nombre_prenda')) is-invalid @endif"
                                           value="{{ $mostrarModalConErrores ? old('nombre_prenda', $item->nombre_prenda) : $item->nombre_prenda }}"
                                           maxlength="100" required>
                                    @if($mostrarModalConErrores)
                                        @error('nombre_prenda') <small class="text-danger">{{ $message }}</small> @enderror
                                    @endif
                                </div>

                                <div class="form-group mb-2">
                                    <label class="fw-bold small text-uppercase">Precio Estándar ($)</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text bg-white">$</span>
                                        </div>
                                        <input type="number" step="0.01" min="0" name="precio"
                                               class="form-control @if($mostrarModalConErrores && $errors->has('precio')) is-invalid @endif"
                                               value="{{ $mostrarModalConErrores ? old('precio', $item->precio) : number_format($item->precio, 2, '.', '') }}"
                                               required>
                                    </div>
                                    @if($mostrarModalConErrores)
                                        @error('precio') <small class="text-danger">{{ $message }}</small> @enderror
                                    @endif
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Cancelar</button>
                                <button type="submit" class="btn fw-bold text-white" style="background-color: var(--midnight-indigo);">
                                    <i class="fas fa-save mr-1"></i> Guardar nueva versión
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @if($mostrarModalConErrores)
                @push('scripts')
                    <script>
                        $(function () {
                            $('#editarPrecioModal{{ $item->id_precio }}').modal('show');
                        });
                    </script>
                @endpush
            @endif
        @endforeach

    </div>
@endsection
