@extends('layouts.layout')

@section('titulo', 'Yendo | Encomiendas con seguimiento')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">
@endpush

@section('contenido')
<main class="yendo-home" id="yendo-home">
    <section class="home-hero" aria-labelledby="home-hero-title">
        <div class="home-hero-pattern" aria-hidden="true"></div>
        <div class="home-hero-content">
            <span class="home-eyebrow"><i class="fas fa-route mr-2"></i>Conectamos personas, sucursales y destinos</span>
            <h1 id="home-hero-title">Tus encomiendas, en buenas manos y siempre en movimiento.</h1>
            <p class="home-hero-description">En Yendo hacemos que enviar y recibir paquetes sea una experiencia más clara y organizada. Acompañamos cada encomienda desde su recepción hasta su llegada a la sucursal de destino, para que las personas y las empresas tengan mayor tranquilidad en cada envío.</p>
            <div class="home-hero-actions">
                <a href="{{ route('destinos') }}" class="home-button home-button-primary"><i class="fas fa-map-marked-alt"></i> Conoce nuestros destinos</a>
                @guest
                    <a href="{{ route('registro') }}" class="home-button home-button-light">Crear mi cuenta <i class="fas fa-arrow-right"></i></a>
                @else
                    <a href="{{ route('perfil.index') }}" class="home-button home-button-light">Mi cuenta <i class="fas fa-arrow-right"></i></a>
                @endguest
            </div>
            <div class="home-hero-trust">
                <span><i class="fas fa-check-circle"></i> Información organizada</span>
                <span><i class="fas fa-check-circle"></i> Seguimiento del recorrido</span>
                <span><i class="fas fa-check-circle"></i> Atención en sucursales</span>
            </div>
        </div>
        <div class="home-hero-visual" aria-hidden="true">
            <div class="home-route-card">
                <div class="home-route-card-top">
                    <span class="home-route-icon"><i class="fas fa-box-open"></i></span>
                    <span class="home-route-status">EN MOVIMIENTO</span>
                </div>
                <div class="home-route-code">YENDO · TU ENVÍO</div>
                <div class="home-route-line">
                    <div class="home-route-stop"><span class="home-route-dot home-route-dot-origin"></span><div><small>ORIGEN</small><strong>Tu sucursal</strong></div></div>
                    <div class="home-route-dash"><span></span><span></span><span></span><span></span></div>
                    <div class="home-route-stop"><span class="home-route-dot home-route-dot-destination"></span><div><small>DESTINO</small><strong>Su destino</strong></div></div>
                </div>
                <div class="home-route-card-footer"><i class="fas fa-shield-alt"></i> Cada etapa cuenta. Cada envío importa.</div>
            </div>
            <div class="home-visual-stamp"><i class="fas fa-location-arrow"></i><span>EN CAMINO</span></div>
        </div>
        <div class="home-hero-bottom" aria-hidden="true"></div>
    </section>

    <section class="home-section home-benefits" aria-labelledby="home-benefits-title">
        <div class="home-section-heading">
            <span class="home-section-kicker">Una mejor forma de gestionar tus envíos</span>
            <h2 id="home-benefits-title">Más claridad en cada paso. Más confianza en cada entrega.</h2>
            <p>Todo el recorrido de una encomienda importa. Por eso reunimos la gestión de sucursales, el traslado de paquetes y el seguimiento en una experiencia conectada.</p>
        </div>
        <div class="home-benefit-grid">
            <article class="home-benefit-card"><span class="home-benefit-icon home-icon-coral"><i class="fas fa-map-signs"></i></span><h3>Seguimiento del recorrido</h3><p>Consulta las actualizaciones de una encomienda y conoce las etapas que ha recorrido entre sucursales.</p></article>
            <article class="home-benefit-card"><span class="home-benefit-icon home-icon-sage"><i class="fas fa-store"></i></span><h3>Sucursales conectadas</h3><p>Las empresas pueden organizar sus establecimientos y coordinar el movimiento de paquetes entre ellos.</p></article>
            <article class="home-benefit-card"><span class="home-benefit-icon home-icon-gold"><i class="fas fa-clipboard-check"></i></span><h3>Procesos más ordenados</h3><p>Desde el registro hasta la recepción, cada etapa cuenta con información que ayuda al equipo a trabajar con claridad.</p></article>
            <article class="home-benefit-card"><span class="home-benefit-icon home-icon-indigo"><i class="fas fa-users"></i></span><h3>Personas trabajando en equipo</h3><p>Cada integrante conoce sus responsabilidades y contribuye a que los envíos sigan su camino.</p></article>
        </div>
    </section>

    <section class="home-process" aria-labelledby="home-process-title">
        <div class="home-process-inner">
            <div class="home-section-heading home-section-heading-light">
                <span class="home-section-kicker">De principio a destino</span>
                <h2 id="home-process-title">Así acompañamos cada encomienda</h2>
                <p>Un recorrido organizado para que el envío avance con información en cada etapa.</p>
            </div>
            <div class="home-process-grid">
                <article class="home-process-step"><span class="home-process-number">01</span><span class="home-process-icon"><i class="fas fa-box"></i></span><h3>Recepción</h3><p>El personal registra la encomienda y deja constancia de su ingreso en la sucursal.</p></article>
                <article class="home-process-step"><span class="home-process-number">02</span><span class="home-process-icon"><i class="fas fa-truck"></i></span><h3>Traslado</h3><p>El equipo de logística organiza el viaje y asigna los paquetes al repartidor responsable.</p></article>
                <article class="home-process-step"><span class="home-process-number">03</span><span class="home-process-icon"><i class="fas fa-warehouse"></i></span><h3>Recepción en destino</h3><p>La sucursal que recibe confirma los paquetes y registra cualquier novedad que necesite atención.</p></article>
                <article class="home-process-step"><span class="home-process-number">04</span><span class="home-process-icon"><i class="fas fa-handshake"></i></span><h3>Entrega y seguimiento</h3><p>El destinatario puede retirar su encomienda y el remitente consultar las actualizaciones de su recorrido.</p></article>
            </div>
        </div>
    </section>

    <section class="home-section home-roles" aria-labelledby="home-roles-title">
        <div class="home-section-heading">
            <span class="home-section-kicker">Un equipo, diferentes responsabilidades</span>
            <h2 id="home-roles-title">Cada persona tiene un papel importante</h2>
            <p>Yendo reúne a clientes y equipos de trabajo para que la gestión de encomiendas sea más sencilla de coordinar.</p>
        </div>
        <div class="home-roles-grid">
            <article class="home-role-card home-role-featured"><div class="home-role-topline"><span>PARA EMPRESAS</span><i class="fas fa-building"></i></div><h3>Afiliado</h3><p>Administra su empresa desde un solo lugar: organiza sus establecimientos, gestiona al personal, mantiene sus tarifas y consulta un resumen general de la operación.</p><span class="home-role-note">Control general de la empresa</span></article>
            <article class="home-role-card"><div class="home-role-topline"><span>PARA REMITENTES</span><i class="fas fa-user"></i></div><h3>Cliente</h3><p>Consulta sus encomiendas, revisa el estado de cada una y conoce su recorrido mediante el historial de actualizaciones.</p><span class="home-role-note">Información de sus envíos</span></article>
            <article class="home-role-card"><div class="home-role-topline"><span>ATENCIÓN EN SUCURSAL</span><i class="fas fa-cash-register"></i></div><h3>Cajero</h3><p>Atiende a los remitentes, registra nuevas encomiendas, gestiona entregas y realiza las remuneraciones correspondientes en ventanilla.</p><span class="home-role-note">Registro y atención</span></article>
            <article class="home-role-card"><div class="home-role-topline"><span>COORDINACIÓN</span><i class="fas fa-clipboard-list"></i></div><h3>Logística</h3><p>Organiza los paquetes disponibles, prepara los viajes entre sucursales y confirma la recepción de los envíos que llegan a su establecimiento.</p><span class="home-role-note">Organización de traslados</span></article>
            <article class="home-role-card"><div class="home-role-topline"><span>EN RUTA</span><i class="fas fa-truck"></i></div><h3>Repartidor</h3><p>Consulta los viajes que tiene asignados y se encarga de trasladar las encomiendas entre la sucursal de origen y la de destino.</p><span class="home-role-note">Traslado de encomiendas</span></article>
        </div>
    </section>

    <section class="home-final-cta" aria-labelledby="home-final-title">
        <div class="home-final-icon"><i class="fas fa-paper-plane"></i></div>
        <div class="home-final-copy"><span class="home-section-kicker">Tu próximo envío comienza aquí</span><h2 id="home-final-title">Haz que cada encomienda llegue más lejos.</h2><p>Conoce nuestras sucursales y descubre una forma más organizada de enviar, recibir y dar seguimiento a tus paquetes.</p></div>
        <div class="home-final-actions">
            <a href="{{ route('destinos') }}" class="home-button home-button-primary">Ver destinos <i class="fas fa-arrow-right"></i></a>
            @guest <a href="{{ route('registro') }}" class="home-text-link">Crear una cuenta</a> @endguest
        </div>
    </section>

    <footer class="home-footer">
        <a href="{{ route('home') }}" class="home-footer-brand"><img src="{{ asset('img/logodos.png') }}" alt="Yendo"></a>
        <p>Yendo · Conectando sucursales y personas, encomienda a encomienda.</p>
        <a href="{{ route('destinos') }}">Conoce nuestros destinos</a>
    </footer>
</main>
@endsection
