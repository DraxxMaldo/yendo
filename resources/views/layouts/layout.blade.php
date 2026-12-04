<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('titulo', 'Yendo - Sistema de Encomiendas')</title>

    {{-- Font Awesome (iconografía de AdminLTE) --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    {{-- AdminLTE CSS vía CDN --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    {{-- Hoja de estilo propia del proyecto, SIEMPRE después del framework para poder sobrescribirlo --}}
    <link rel="stylesheet" href="{{ asset('css/layout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/barra-superior.css') }}">
    <link rel="stylesheet" href="{{ asset('css/menu-lateral.css') }}">

    @stack('estilos')
</head>

<body class="hold-transition sidebar-mini layout-fixed {{ request()->routeIs("home") ? "yendo-public-home" : "" }}">
<div class="wrapper">

    {{-- 1. BARRA SUPERIOR --}}
    {{-- Conserva .main-header .navbar .navbar-expand (AdminLTE las necesita). Estilos en public/css/barra-superior.css --}}
    <nav class="main-header navbar navbar-expand" id="main-header" aria-label="Barra superior">

        @php
            $usuarioActual = Auth::user();
            $nombreEmpresaUsuario = null;
            $nombreEstablecimientoUsuario = null;

            if ($usuarioActual) {
                if ((int) $usuarioActual->id_rol === 2) {
                    // El afiliado obtiene el nombre comercial de su propio perfil.
                    $nombreEmpresaUsuario = $usuarioActual->perfil?->nombre_negocio;
                } else {
                    // El personal obtiene la empresa y el establecimiento desde su asignación.
                    $nombreEmpresaUsuario = $usuarioActual->empleadoSucursal?->establecimiento?->creador?->perfil?->nombre_negocio;
                    $nombreEstablecimientoUsuario = $usuarioActual->empleadoSucursal?->establecimiento?->nombre;
                }
            }

            $nombreEmpresaUsuario = is_string($nombreEmpresaUsuario)
                ? trim($nombreEmpresaUsuario)
                : null;

            $nombreEstablecimientoUsuario = is_string($nombreEstablecimientoUsuario)
                ? trim($nombreEstablecimientoUsuario)
                : null;
        @endphp

        {{-- Izquierda: botón del sidebar --}}
        <ul class="navbar-nav" id="topbar-left-nav">
            <li class="nav-item" id="sidebar-toggle-item">
                <a class="nav-link" id="sidebar-toggle-btn" data-widget="pushmenu" href="#" role="button"
                   aria-label="Mostrar u ocultar menú lateral" title="Menú">
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </a>
            </li>
        </ul>

        {{-- Empresa del usuario autenticado (solo si pertenece a una empresa) --}}
        @if($nombreEmpresaUsuario)
            <ul class="navbar-nav" id="topbar-company-nav">
                <li class="nav-item" id="topbar-company-item">
                    <div class="topbar-company-card" role="status"
                         title="Empresa: {{ $nombreEmpresaUsuario }}">
                        <span class="topbar-company-icon" aria-hidden="true">
                            <i class="fas fa-building"></i>
                        </span>
                        <span class="topbar-company-text">
                            <small>Empresa</small>
                            <strong>{{ $nombreEmpresaUsuario }}</strong>
                        </span>
                    </div>
                </li>
            </ul>
        @endif

        {{-- Establecimiento asignado al personal de la empresa --}}
        @if($nombreEstablecimientoUsuario)
            <ul class="navbar-nav" id="topbar-establishment-nav">
                <li class="nav-item" id="topbar-establishment-item">
                    <div class="topbar-establishment-card" role="status"
                         title="Establecimiento asignado: {{ $nombreEstablecimientoUsuario }}">
                        <span class="topbar-establishment-icon" aria-hidden="true">
                            <i class="fas fa-store"></i>
                        </span>
                        <span class="topbar-establishment-text">
                            <small>Establecimiento</small>
                            <strong>{{ $nombreEstablecimientoUsuario }}</strong>
                        </span>
                    </div>
                </li>
            </ul>
        @endif

        {{-- Derecha: acceso de usuario --}}
        <ul class="navbar-nav ml-auto" id="topbar-right-nav">
            @auth
                <li class="nav-item dropdown" id="user-dropdown-item">
                    <a class="nav-link dropdown-toggle" id="user-dropdown-toggle"
                       data-toggle="dropdown" href="#" role="button"
                       aria-haspopup="true" aria-expanded="false" aria-label="Menú de usuario">
                        <span id="user-avatar-box" aria-hidden="true">
                            <i class="fas fa-user-circle"></i>
                        </span>
                        <span id="user-text-block">
                            <span id="user-name-label">{{ Auth::user()->perfil->nombres ?? 'Usuario' }}</span>
                            <small id="user-role-label">{{ Auth::user()->rol->nombre_rol ?? 'Usuario' }}</small>
                        </span>
                        <i class="fas fa-chevron-down" id="user-dropdown-chevron" aria-hidden="true"></i>
                    </a>

                    <div class="dropdown-menu dropdown-menu-right" id="user-dropdown-menu">
                        <div id="user-menu-header">
                            <span id="user-menu-avatar" aria-hidden="true">
                                <i class="fas fa-user-circle"></i>
                            </span>
                            <div id="user-menu-text">
                                <span id="user-menu-name">{{ Auth::user()->perfil->nombres ?? 'Usuario' }}</span>
                                <small id="user-menu-role">{{ Auth::user()->rol->nombre_rol ?? 'Usuario' }}</small>
                            </div>
                        </div>

                        <a href="{{ route('perfil.index') }}" class="dropdown-item user-menu-item" id="user-menu-profile-link">
                            <i class="fas fa-id-badge" aria-hidden="true"></i>
                            <span>Perfil</span>
                        </a>

                        <form action="{{ route('logout') }}" method="POST" id="user-menu-logout-form">
                            @csrf
                            <button type="submit" class="dropdown-item user-menu-item" id="user-menu-logout-btn">
                                <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                                <span>Cerrar Sesión</span>
                            </button>
                        </form>
                    </div>
                </li>
            @else
                <li class="nav-item">
                    <a href="{{ route('login') }}" class="nav-link home-topbar-link">Iniciar sesión</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('registro') }}" class="nav-link home-topbar-register">Crear cuenta</a>
                </li>
            @endauth
        </ul>
    </nav>

    {{-- 2. MENÚ LATERAL --}}
    {{-- Conserva .main-sidebar y las clases AdminLTE (nav-pills nav-sidebar, data-widget="treeview").
         Se quitó "elevation-4" porque AdminLTE lo fuerza con !important. Estilos en public/css/menu-lateral.css --}}
    <aside class="main-sidebar" id="main-sidebar" aria-label="Menú lateral">

        {{-- Marca --}}
        <a href="{{ route('home') }}" class="brand-link text-decoration-none" id="sidebar-brand-link" aria-label="Ir al inicio de Yendo Logística">
            <img src="{{ asset('img/logodos.png') }}" alt="Logo Yendo Logística" class="img-fluid" id="sidebar-brand-logo">
        </a>

        <div class="sidebar" id="sidebar-scroll">
            <nav id="sidebar-nav" aria-label="Navegación principal">
                <ul class="nav nav-pills nav-sidebar flex-column" id="sidebar-menu" data-widget="treeview" role="menu" data-accordion="false">

                    <li class="nav-header" id="sidebar-nav-header">Navegación</li>

                    {{-- Destinos (vista pública de sucursales) --}}
                    <li class="nav-item" id="sidebar-item-destinos">
                        <a href="{{ route('destinos') }}" id="sidebar-link-destinos" title="Destinos"
                           class="nav-link {{ request()->routeIs('destinos') ? 'active' : '' }}"
                           aria-current="{{ request()->routeIs('destinos') ? 'page' : 'false' }}">
                            <i class="nav-icon fas fa-map-marked-alt" id="sidebar-icon-destinos" aria-hidden="true"></i>
                            <p id="sidebar-label-destinos">Destinos</p>
                        </a>
                    </li>

                    {{-- Menú Mis encomiendas (Visible únicamente para clientes Básicos) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 3)
                        <li class="nav-item" id="sidebar-item-mis-encomiendas">
                            <a href="{{ route('cliente.encomiendas.index') }}" id="sidebar-link-mis-encomiendas" title="Mis encomiendas"
                               class="nav-link {{ request()->routeIs('cliente.encomiendas.*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('cliente.encomiendas.*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-box-open" id="sidebar-icon-mis-encomiendas" aria-hidden="true"></i>
                                <p id="sidebar-label-mis-encomiendas">Mis encomiendas</p>
                            </a>
                        </li>
                    @endif


                    @if(Auth::check() && Auth::user()->id_rol == 1)
                    {{-- Dashboard --}}
                    <li class="nav-item" id="sidebar-item-dashboard">
                        <a href="{{ route('admin.dashboard') }}" id="sidebar-link-dashboard" title="Dashboard"
                           class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
                           aria-current="{{ request()->routeIs('admin.dashboard') ? 'page' : 'false' }}">
                            <i class="nav-icon fas fa-tachometer-alt" id="sidebar-icon-dashboard" aria-hidden="true"></i>
                            <p id="sidebar-label-dashboard">Dashboard</p>
                        </a>
                    </li>
                    @endif

                    @if(Auth::check() && Auth::user()->id_rol == 2)
                    {{-- Dashboard consolidado exclusivo para afiliados --}}
                    <li class="nav-item" id="sidebar-item-dashboard-afiliado">
                        <a href="{{ route('afiliado.dashboard') }}" id="sidebar-link-dashboard-afiliado" title="Dashboard de mi empresa"
                           class="nav-link {{ request()->routeIs('afiliado.dashboard*') ? 'active' : '' }}"
                           aria-current="{{ request()->routeIs('afiliado.dashboard*') ? 'page' : 'false' }}">
                            <i class="nav-icon fas fa-chart-pie" id="sidebar-icon-dashboard-afiliado" aria-hidden="true"></i>
                            <p id="sidebar-label-dashboard-afiliado">Dashboard</p>
                        </a>
                    </li>
                    @endif

                    @if(Auth::check() && Auth::user()->id_rol == 1)
                    {{-- Usuarios (se mantiene activo también en create/edit/show) --}}
                    <li class="nav-item" id="sidebar-item-usuarios">
                        <a href="{{ route('usuarios.index') }}" id="sidebar-link-usuarios" title="Usuarios"
                           class="nav-link {{ request()->routeIs('usuarios.*') ? 'active' : '' }}"
                           aria-current="{{ request()->routeIs('usuarios.*') ? 'page' : 'false' }}">
                            <i class="nav-icon fas fa-user" id="sidebar-icon-usuarios" aria-hidden="true"></i>
                            <p id="sidebar-label-usuarios">Usuarios</p>
                        </a>
                    </li>
                    @endif

                    @if(Auth::check() && Auth::user()->id_rol == 1)
                    {{-- Auditoría --}}
                    <li class="nav-item" id="sidebar-item-auditoria">
                        <a href="{{ route('bitacora') }}" id="sidebar-link-auditoria" title="Auditoría"
                           class="nav-link {{ request()->routeIs('bitacora') ? 'active' : '' }}"
                           aria-current="{{ request()->routeIs('bitacora') ? 'page' : 'false' }}">
                            <i class="nav-icon fas fa-shield-alt" id="sidebar-icon-auditoria" aria-hidden="true"></i>
                            <p id="sidebar-label-auditoria">Auditoría</p>
                        </a>
                    </li>
                    @endif

                    @if(Auth::check() && in_array(Auth::user()->id_rol, [1, 2]))                    {{-- Establecimientos (activo también en create/edit/show) --}}
                    <li class="nav-item" id="sidebar-item-establecimientos">
                        <a href="{{ route('establecimientos.index') }}" id="sidebar-link-establecimientos" title="Establecimientos"
                           class="nav-link {{ request()->routeIs('establecimientos.*') ? 'active' : '' }}"
                           aria-current="{{ request()->routeIs('establecimientos.*') ? 'page' : 'false' }}">
                            <i class="nav-icon fas fa-building" id="sidebar-icon-establecimientos" aria-hidden="true"></i>
                            <p id="sidebar-label-establecimientos">Establecimientos</p>
                        </a>
                    </li>
                    @endif

                    @if(Auth::check() && Auth::user()->id_rol == 1)
                        <li class="nav-item" id="sidebar-item-solicitudes">
                            <a href="{{ route('admin.solicitudes_afiliacion') }}" id="sidebar-link-solicitudes" title="Solicitudes de Afiliación"
                               class="nav-link {{ request()->routeIs('admin.solicitudes_afiliacion') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('admin.solicitudes_afiliacion') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-user-check" id="sidebar-icon-solicitudes" aria-hidden="true"></i>
                                <p id="sidebar-label-solicitudes">Solicitudes Afiliación</p>
                            </a>
                        </li>
                    @endif

                    {{-- Gestión de Empleados (Visible para y Afiliado ID 2) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 2)
                        <li class="nav-item" id="sidebar-item-empleados">
                            <a href="{{ route('empleados.index') }}" id="sidebar-link-empleados" title="Gestionar Empleados"
                               class="nav-link {{ request()->routeIs('empleados.*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('empleados.*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-user-tie" id="sidebar-icon-empleados" aria-hidden="true"></i>
                                <p id="sidebar-label-empleados">Gestion Empleados</p>
                            </a>
                        </li>
                    @endif

                    {{-- Menú Registrar Encomienda (Visible para rol Cajero) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 4)
                        <li class="nav-item" id="sidebar-item-encomiendas">
                            <a href="{{ route('encomiendas.create') }}" id="sidebar-link-encomiendas" title="Registrar Encomienda"
                               class="nav-link {{ request()->routeIs('encomiendas.*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('encomiendas.*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-boxes" id="sidebar-icon-encomiendas" aria-hidden="true"></i>
                                <p id="sidebar-label-encomiendas">Registrar Encomienda</p>
                            </a>
                        </li>
                    @endif

                    {{-- Menú Catálogo de Precios (Visible para usuarios afiliados / rol 2 o admin) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 2)
                        <li class="nav-item" id="sidebar-item-catalogo-precios">
                            <a href="{{ route('catalogo.precios.index') }}" id="sidebar-link-catalogo-precios" title="Catálogo de Precios"
                               class="nav-link {{ request()->routeIs('catalogo.precios.*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('catalogo.precios.*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-tags" id="sidebar-icon-catalogo-precios" aria-hidden="true"></i>
                                <p id="sidebar-label-catalogo-precios">Catálogo de Precios</p>
                            </a>
                        </li>
                    @endif


                    {{-- Menú Entregas pendientes (Visible para cajeros) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 4)
                        <li class="nav-item" id="sidebar-item-entregas">
                            <a href="{{ route('entregas.index') }}" id="sidebar-link-entregas" title="Entregas pendientes"
                               class="nav-link {{ request()->routeIs('entregas.*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('entregas.*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-box-open" id="sidebar-icon-entregas" aria-hidden="true"></i>
                                <p id="sidebar-label-entregas">Entregas pendientes</p>
                            </a>
                        </li>
                    @endif

                    {{-- Menú para entregar devoluciones al remitente --}}
                    @if(Auth::check() && Auth::user()->id_rol == 4)
                        <li class="nav-item" id="sidebar-item-devoluciones-remitente">
                            <a href="{{ route('devoluciones.remitente.index') }}" id="sidebar-link-devoluciones-remitente" title="Devoluciones recibidas"
                               class="nav-link {{ request()->routeIs('devoluciones.remitente.*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('devoluciones.remitente.*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-undo-alt" id="sidebar-icon-devoluciones-remitente" aria-hidden="true"></i>
                                <p id="sidebar-label-devoluciones-remitente">Devoluciones recibidas</p>
                            </a>
                        </li>
                    @endif

                    {{-- Menú Auditoría de Paquetes (Visible para cajeros --}}
                    @if(Auth::check() && Auth::user()->id_rol == 4)
                        <li class="nav-item" id="sidebar-item-auditoria-paquetes">
                            <a href="{{ route('auditoria.paquetes') }}" id="sidebar-link-auditoria-paquetes" title="Auditoría de Paquetes"
                               class="nav-link {{ request()->routeIs('auditoria.paquetes*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('auditoria.paquetes*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-clipboard-list" id="sidebar-icon-auditoria-paquetes" aria-hidden="true"></i>
                                <p id="sidebar-label-auditoria-paquetes">Paquetes Registrados</p>
                            </a>
                        </li>
                    @endif


                    {{-- Menú Remuneraciones (Visible para cajeros) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 4)
                        <li class="nav-item" id="sidebar-item-remuneraciones">
                            <a href="{{ route('remuneraciones.index') }}" id="sidebar-link-remuneraciones" title="Remuneraciones"
                               class="nav-link {{ request()->routeIs('remuneraciones.*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('remuneraciones.*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-hand-holding-usd" id="sidebar-icon-remuneraciones" aria-hidden="true"></i>
                                <p id="sidebar-label-remuneraciones">Remuneraciones</p>
                            </a>
                        </li>
                    @endif

                    {{-- Menú Inventario de Paquetes (Visible para rol Logística) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 5)
                        <li class="nav-item" id="sidebar-item-inventario-logistica">
                            <a href="{{ route('logistica.inventario') }}" id="sidebar-link-inventario-logistica" title="Inventario de Paquetes"
                               class="nav-link {{ request()->routeIs('logistica.inventario') || request()->routeIs('logistica.viajes.index', 'logistica.viajes.create') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('logistica.inventario') || request()->routeIs('logistica.viajes.index', 'logistica.viajes.create') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-warehouse" id="sidebar-icon-inventario-logistica" aria-hidden="true"></i>
                                <p id="sidebar-label-inventario-logistica">Inventario de Paquetes</p>
                            </a>
                        </li>
                    @endif

                    {{-- Devoluciones pendientes de traslado --}}
                    @if(Auth::check() && Auth::user()->id_rol == 5)
                        <li class="nav-item" id="sidebar-item-devoluciones-traslado">
                            <a href="{{ route('logistica.devoluciones.pendientes') }}" id="sidebar-link-devoluciones-traslado" title="Devoluciones pendientes de traslado"
                               class="nav-link {{ request()->routeIs('logistica.devoluciones.pendientes', 'logistica.devoluciones.viaje.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-undo-alt" aria-hidden="true"></i>
                                <p>Devoluciones por trasladar</p>
                            </a>
                        </li>
                        <li class="nav-item" id="sidebar-item-devoluciones-inventario">
                            <a href="{{ route('logistica.devoluciones.inventario') }}" id="sidebar-link-devoluciones-inventario" title="Devoluciones recibidas"
                               class="nav-link {{ request()->routeIs('logistica.devoluciones.inventario') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-box-open" aria-hidden="true"></i>
                                <p>Devoluciones recibidas</p>
                            </a>
                        </li>
                    @endif

                    {{-- Menú de viajes entrantes (Visible para rol Logística) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 5)
                        <li class="nav-item" id="sidebar-item-viajes-entrantes">
                            <a href="{{ route('logistica.viajes.entrantes') }}" id="sidebar-link-viajes-entrantes" title="Viajes entrantes"
                               class="nav-link {{ request()->routeIs('logistica.viajes.entrantes*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('logistica.viajes.entrantes*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-truck-loading" id="sidebar-icon-viajes-entrantes" aria-hidden="true"></i>
                                <p id="sidebar-label-viajes-entrantes">Viajes entrantes</p>
                            </a>
                        </li>
                    @endif

                    {{-- Menú de viajes asignados (Visible para rol Repartidor) --}}
                    @if(Auth::check() && Auth::user()->id_rol == 6)
                        <li class="nav-item" id="sidebar-item-viajes-repartidor">
                            <a href="{{ route('repartidor.viajes') }}" id="sidebar-link-viajes-repartidor" title="Mis viajes asignados"
                               class="nav-link {{ request()->routeIs('repartidor.*') ? 'active' : '' }}"
                               aria-current="{{ request()->routeIs('repartidor.*') ? 'page' : 'false' }}">
                                <i class="nav-icon fas fa-route" id="sidebar-icon-viajes-repartidor" aria-hidden="true"></i>
                                <p id="sidebar-label-viajes-repartidor">Mis viajes asignados</p>
                            </a>
                        </li>
                    @endif
                </ul>
            </nav>
        </div>
    </aside>

    {{-- 3. CONTENIDO CENTRAL --}}
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0" style="color: var(--midnight-indigo);">@yield('titulo', 'Panel')</h1>
                    </div>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                @yield('contenido')
            </div>
        </section>
    </div>



</div>

{{-- TOASTS --}}
@include('layouts.toast')

{{-- SCRIPTS --}}
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="{{ asset('js/toast.js') }}"></script>

@stack('scripts')
</body>
