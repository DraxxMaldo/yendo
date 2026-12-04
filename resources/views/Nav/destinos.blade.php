@extends('layouts.layout')

@section('titulo', 'Nuestros Destinos | Yendo')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/destinos.css') }}">
@endpush

@section('contenido')
<div class="destinos-page">
    <section class="destinos-hero">
        <div class="destinos-hero-icon"><i class="fas fa-map-marked-alt"></i></div>
        <div>
            <span class="destinos-eyebrow">RED DE SUCURSALES YENDO</span>
            <h2>Encuentra tu próximo destino</h2>
            <p>Conoce los establecimientos que forman parte de nuestra red. Explora sus ubicaciones, identifica el negocio al que pertenecen y encuentra la sucursal que necesitas.</p>
        </div>
        <div class="destinos-hero-count">
            <strong>{{ $destinos->total() }}</strong>
            <span>establecimientos</span>
        </div>
    </section>

    <section class="destinos-filter-panel" aria-label="Filtros de establecimientos">
        <div class="destinos-filter-heading">
            <div>
                <span class="destinos-eyebrow">BUSCA A TU MANERA</span>
                <h3><i class="fas fa-sliders-h"></i> Filtrar establecimientos</h3>
            </div>
            <a href="{{ route('destinos') }}" class="destinos-clear-link"><i class="fas fa-undo"></i> Limpiar filtros</a>
        </div>

        <form method="GET" action="{{ route('destinos') }}" class="destinos-filter-form">
            <div class="destinos-filter-field destinos-filter-search">
                <label for="destinos-buscar">Nombre de sucursal o negocio</label>
                <div class="destinos-input-wrap">
                    <i class="fas fa-search"></i>
                    <input id="destinos-buscar" type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Ej. Centro, Yendo Express...">
                </div>
            </div>

            <div class="destinos-filter-field">
                <label for="destinos-negocio">Negocio</label>
                <select id="destinos-negocio" name="negocio">
                    <option value="">Todos los negocios</option>
                    @foreach($negocios as $negocio)
                        <option value="{{ $negocio }}" {{ request('negocio') === $negocio ? 'selected' : '' }}>{{ $negocio }}</option>
                    @endforeach
                </select>
            </div>

            <div class="destinos-filter-field">
                <label for="destinos-departamento">Departamento</label>
                <select id="destinos-departamento" name="departamento">
                    <option value="">Todos los departamentos</option>
                    @foreach($departamentos as $departamento)
                        <option value="{{ $departamento->id_departamento }}" {{ (string) request('departamento') === (string) $departamento->id_departamento ? 'selected' : '' }}>{{ $departamento->nombre_departamento }}</option>
                    @endforeach
                </select>
            </div>

            <div class="destinos-filter-field">
                <label for="destinos-distrito">Distrito</label>
                <select id="destinos-distrito" name="distrito">
                    <option value="">Todos los distritos</option>
                    @foreach($distritos as $distrito)
                        <option value="{{ $distrito->id_distrito }}" {{ (string) request('distrito') === (string) $distrito->id_distrito ? 'selected' : '' }}>{{ $distrito->nombre_distrito }}{{ $distrito->municipio ? ' · ' . $distrito->municipio->nombre_municipio : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div class="destinos-filter-field">
                <label for="destinos-zona">Zona</label>
                <select id="destinos-zona" name="zona">
                    <option value="">Todas las zonas</option>
                    @foreach($zonas as $zona)
                        <option value="{{ $zona->id_zona }}" {{ (string) request('zona') === (string) $zona->id_zona ? 'selected' : '' }}>{{ $zona->nombre_zona }}</option>
                    @endforeach
                </select>
            </div>

            <div class="destinos-filter-actions">
                <button type="submit" class="destinos-button"><i class="fas fa-filter"></i> Aplicar filtros</button>
            </div>
        </form>
    </section>

    <div class="destinos-results-heading">
        <div>
            <span class="destinos-eyebrow">PUNTOS DE ATENCIÓN</span>
            <h3>Establecimientos disponibles</h3>
        </div>
        <span class="destinos-results-count">Mostrando {{ $destinos->firstItem() ?? 0 }}–{{ $destinos->lastItem() ?? 0 }} de {{ $destinos->total() }}</span>
    </div>

    <section class="destinos-grid">
        @forelse($destinos as $destino)
            @php
                $urlImagenDestino = $destino->imagen && Storage::disk('public')->exists($destino->imagen)
                    ? asset('storage/' . $destino->imagen)
                    : 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8311a?auto=format&fit=crop&w=900&q=80';
                $perfilNegocio = $destino->creador ? $destino->creador->perfil : null;
                $departamentoDestino = $destino->distrito && $destino->distrito->municipio
                    ? $destino->distrito->municipio->departamento
                    : null;
                $municipioDestino = $destino->distrito ? $destino->distrito->municipio : null;
                $zonaDestino = $departamentoDestino ? $departamentoDestino->zona : null;
            @endphp

            <article class="destinos-card">
                <div class="destinos-card-image">
                    <img src="{{ $urlImagenDestino }}" alt="Fotografía de {{ $destino->nombre }}" loading="lazy">
                    <span class="destinos-card-tag"><i class="fas fa-map-pin"></i> Sucursal Yendo</span>
                </div>

                <div class="destinos-card-body">
                    <span class="destinos-card-business"><i class="fas fa-store"></i> {{ $perfilNegocio && $perfilNegocio->nombre_negocio ? $perfilNegocio->nombre_negocio : 'Negocio afiliado' }}</span>
                    <h4>{{ $destino->nombre }}</h4>

                    <div class="destinos-card-location">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>
                            @if($destino->distrito)
                                {{ $destino->distrito->nombre_distrito }}
                            @endif
                            @if($municipioDestino)
                                {{ $destino->distrito ? ', ' : '' }}{{ $municipioDestino->nombre_municipio }}
                            @endif
                            @if($departamentoDestino)
                                {{ ($destino->distrito || $municipioDestino) ? ', ' : '' }}{{ $departamentoDestino->nombre_departamento }}
                            @endif
                            @if(!$destino->distrito)
                                Ubicación no especificada
                            @endif
                        </span>
                    </div>

                    @if($zonaDestino)
                        <div class="destinos-card-zone"><i class="fas fa-compass"></i> {{ $zonaDestino->nombre_zona }}</div>
                    @endif

                    @if($destino->direccion_exacta)
                        <p class="destinos-card-address"><strong>Dirección:</strong> {{ $destino->direccion_exacta }}</p>
                    @endif
                </div>
            </article>
        @empty
            <div class="destinos-empty">
                <i class="fas fa-search"></i>
                <h4>No encontramos establecimientos</h4>
                <p>No hay sucursales que coincidan con los filtros seleccionados. Prueba con otros criterios o limpia los filtros.</p>
                <a href="{{ route('destinos') }}" class="destinos-button"><i class="fas fa-undo"></i> Ver todos los destinos</a>
            </div>
        @endforelse
    </section>

    @if($destinos->hasPages())
        <nav class="destinos-pagination" aria-label="Paginación de establecimientos">
            {{ $destinos->links() }}
        </nav>
    @endif

    <div class="destinos-footer-action">
        <a href="{{ route('home') }}"><i class="fas fa-arrow-left"></i> Volver al inicio</a>
    </div>
</div>
@endsection
