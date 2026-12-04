<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegistroController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\EstablecimientoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MunicipioController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\DestinoController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SolicitudAfiliacionController;
use App\Http\Controllers\EmpleadoSucursalController;
use App\Http\Controllers\EncomiendaController;
use App\Http\Controllers\CatalogoPrecioController;
use App\Http\Controllers\AuditoriaCajaController;
use App\Http\Controllers\LogisticaController;
use App\Http\Controllers\RepartidorController;
use App\Http\Controllers\ClienteEncomiendaController;
use App\Http\Controllers\EntregaEncomiendaController;
use App\Http\Controllers\DevolucionRemitenteController;
use App\Http\Controllers\RemuneracionRemitenteController;
use App\Http\Controllers\DashboardAdminController;
use App\Http\Controllers\DashboardAfiliadoController;


// Definición de roles del sistema tal como lo maneja tu equipo
$roles = ["admin", "Afiliado", "Basico", "Cajero", "Logistica", "Repartidor"];

// ==========================================
// 1. RUTAS PÚBLICAS (Accesibles para todos)
// ==========================================
Route::get('/', [HomeController::class, 'index'])->name('home');

// Registro de usuarios paso a paso
Route::post('/registro/enviar-codigo', [RegistroController::class, 'enviarCodigo'])->name('registro.enviar_codigo');
Route::post('/registro/verificar-codigo', [RegistroController::class, 'verificarCodigo'])->name('registro.verificar_codigo');
Route::post('/registro/finalizar', [RegistroController::class, 'finalizarRegistro'])->name('registro.finalizar');
Route::get('/registro', function () { return view('auth.registro'); })->name('registro');

// Autenticación
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Recuperación de contraseña
Route::get('/recuperar-contrasena', function () { return view('Auth.recuperar-contrasenha'); })->name('password.request');
Route::post('/recuperar-contrasena', [AuthController::class, 'enviarNuevaContrasena'])->name('password.email');

// Ruta pública para ver los destinos
Route::get('/destinos', [DestinoController::class, 'index'])->name('destinos');


// ==========================================
// 2. RUTAS PARA CUALQUIER USUARIO AUTENTICADO
// ==========================================
Route::middleware(['auth'])->group(function () {
    Route::prefix('perfil')->name('perfil.')->group(function () {
        Route::get('/', [PerfilController::class, 'index'])->name('index');
        Route::post('/actualizar-foto', [PerfilController::class, 'actualizarFoto'])->name('actualizar_foto');
        Route::put('/actualizar-informacion', [PerfilController::class, 'actualizarInformacion'])->name('actualizar_informacion');
    });

    // Rutas para el cambio de contraseña seguro en formato SPA por pasos
    Route::middleware(['auth'])->prefix('perfil/seguridad')->name('perfil.seguridad.')->group(function () {
        Route::get('/cambiar-password', [PerfilController::class, 'vistaCambiarPassword'])->name('index');
        Route::post('/enviar-codigo', [PerfilController::class, 'enviarCodigoPassword'])->name('enviar_codigo');
        Route::post('/verificar-codigo', [PerfilController::class, 'verificarCodigoPassword'])->name('verificar_codigo');
        Route::post('/actualizar-final', [PerfilController::class, 'actualizarPasswordFinal'])->name('actualizar_final');
    });

    // Ruta para que el usuario básico envíe su solicitud
    Route::post('/perfil/solicitar-afiliacion', [SolicitudAfiliacionController::class, 'store'])->name('perfil.solicitar_afiliacion');
});


// ==========================================
// 3. RUTAS EXCLUSIVAS PARA ADMINISTRADORES ($roles[0])
// ==========================================
Route::middleware(['auth', "rol:{$roles[0]}"])->group(function () {

    // Dashboard y exportaciones de datos, exclusivos para Admin.
    Route::get('/admin/dashboard', [DashboardAdminController::class, 'index'])->name('admin.dashboard');
    Route::prefix('/admin/dashboard/exportar')->name('admin.dashboard.csv.')->group(function () {
        Route::get('/encomiendas', [DashboardAdminController::class, 'exportarEncomiendas'])->name('encomiendas');
        Route::get('/movimientos', [DashboardAdminController::class, 'exportarMovimientos'])->name('movimientos');
        Route::get('/remuneraciones', [DashboardAdminController::class, 'exportarRemuneraciones'])->name('remuneraciones');
        Route::get('/viajes', [DashboardAdminController::class, 'exportarViajes'])->name('viajes');
        Route::get('/sucursales', [DashboardAdminController::class, 'exportarSucursales'])->name('sucursales');
        Route::get('/detalle-viajes', [DashboardAdminController::class, 'exportarDetalleViajes'])->name('detalle_viajes');
        Route::get('/usuarios', [DashboardAdminController::class, 'exportarUsuarios'])->name('usuarios');
    });

    // --- Módulo de Usuarios ---
    Route::prefix('usuarios')->name('usuarios.')->group(function () {
        Route::get('/', [UsuarioController::class, 'index'])->name('index');
        Route::post('/insertar', [UsuarioController::class, 'insertarUsuario'])->name('insertar');
        Route::put('/{id}', [UsuarioController::class, 'actualizar'])->name('actualizar');
        Route::patch('/{id}/desactivar', [UsuarioController::class, 'desactivar'])->name('desactivar');
        Route::patch('/{id}/activar', [UsuarioController::class, 'activar'])->name('activar');
    });

    // --- Módulo de Auditoría / Bitácora ---
    Route::get('/bitacora', [BitacoraController::class, 'index'])->name('bitacora');



    Route::post('/departamentos', [DepartamentoController::class, 'store'])->name('departamentos.store');
    Route::post('/municipios', [MunicipioController::class, 'store'])->name('municipios.store');



    Route::get('/admin/solicitudes-afiliacion', [SolicitudAfiliacionController::class, 'indexAdmin'])->name('admin.solicitudes_afiliacion');
    Route::post('/admin/solicitudes-afiliacion/{id}/estado', [SolicitudAfiliacionController::class, 'cambiarEstado'])->name('admin.solicitudes.estado');

});


// ==========================================
// 4. RUTAS EXCLUSIVAS PARA AFILIADOS ($roles[1])
// ==========================================
Route::middleware(['auth', "rol:{$roles[1]}"])->group(function () {

    // Dashboard consolidado y exportaciones, exclusivos para el afiliado propietario.
    Route::get('/afiliado/dashboard', [DashboardAfiliadoController::class, 'index'])->name('afiliado.dashboard');
    Route::prefix('/afiliado/dashboard/exportar')->name('afiliado.dashboard.csv.')->group(function () {
        Route::get('/encomiendas', [DashboardAfiliadoController::class, 'exportarEncomiendas'])->name('encomiendas');
        Route::get('/movimientos', [DashboardAfiliadoController::class, 'exportarMovimientos'])->name('movimientos');
        Route::get('/incidencias', [DashboardAfiliadoController::class, 'exportarIncidencias'])->name('incidencias');
        Route::get('/viajes', [DashboardAfiliadoController::class, 'exportarViajes'])->name('viajes');
        Route::get('/establecimientos', [DashboardAfiliadoController::class, 'exportarEstablecimientos'])->name('establecimientos');
        Route::get('/detalle-viajes', [DashboardAfiliadoController::class, 'exportarDetalleViajes'])->name('detalle_viajes');
    });

    Route::middleware(['auth'])->group(function () {
        Route::get('/empleados-sucursal', [EmpleadoSucursalController::class, 'index'])->name('empleados.index');
        Route::get('/empleados-sucursal', [EmpleadoSucursalController::class, 'index'])->name('empleados.index');
        Route::post('/empleados-sucursal', [EmpleadoSucursalController::class, 'store'])->name('empleados.store');
        Route::put('/empleados-sucursal/{id}', [EmpleadoSucursalController::class, 'update'])->name('empleados.update');

        //Gestionar su catalogo
        Route::get('/catalogo-precios', [CatalogoPrecioController::class, 'index'])->name('catalogo.precios.index');
        Route::post('/catalogo-precios', [CatalogoPrecioController::class, 'store'])->name('catalogo.precios.store');
        Route::put('/catalogo-precios/{id}', [CatalogoPrecioController::class, 'update'])->name('catalogo.precios.update');



    });
});

// ==========================================
// 5. RUTAS PARA ADMINISTRADORES Y AFILIADOS ($roles[0] y $roles[1])
// ==========================================
Route::middleware(['auth', "rol:{$roles[0]},{$roles[1]}"])->group(function () {
    // --- Módulo de Establecimientos, Departamentos y Municipios ---
    Route::prefix('establecimientos')->name('establecimientos.')->group(function () {
        Route::get('/', [EstablecimientoController::class, 'index'])->name('index');
        Route::put('/{id}', [EstablecimientoController::class, 'update'])->name('update');
        Route::get('/exportar/excel', [EstablecimientoController::class, 'exportarExcel'])->name('excel');
        Route::get('/exportar/pdf', [EstablecimientoController::class, 'exportarPdf'])->name('pdf');
    });

    Route::post('/establecimientos', [EstablecimientoController::class, 'store'])->name('establecimientos.store');

});



// ==========================================
// 6. RUTAS PARA ROLES CAJERO
// ==========================================
Route::middleware(['auth', "rol:Cajero"])->group(function () {
    Route::get('/encomiendas/registrar', [EncomiendaController::class, 'create'])->name('encomiendas.create');
    Route::post('/encomiendas/registrar', [EncomiendaController::class, 'store'])->name('encomiendas.store');
    Route::get('/auditoria/paquetes', [AuditoriaCajaController::class, 'index'])->name('auditoria.paquetes');
    Route::get('/entregas', [EntregaEncomiendaController::class, 'index'])->name('entregas.index');
    Route::post('/entregas/{id}/confirmar', [EntregaEncomiendaController::class, 'confirmar'])
        ->whereNumber('id')
        ->name('entregas.confirmar');
    Route::post('/entregas/{id}/iniciar-devolucion', [EntregaEncomiendaController::class, 'iniciarDevolucion'])
        ->whereNumber('id')
        ->name('entregas.devolucion.iniciar');
    Route::get('/devoluciones-remitente', [DevolucionRemitenteController::class, 'index'])->name('devoluciones.remitente.index');
    Route::post('/devoluciones-remitente/{id}/enviar-codigo', [DevolucionRemitenteController::class, 'enviarCodigo'])
        ->whereNumber('id')
        ->name('devoluciones.remitente.enviar_codigo');
    Route::post('/devoluciones-remitente/{id}/confirmar', [DevolucionRemitenteController::class, 'confirmar'])
        ->whereNumber('id')
        ->name('devoluciones.remitente.confirmar');

    // Consulta y selección de encomiendas pendientes de remuneración.
    Route::get('/remuneraciones', [RemuneracionRemitenteController::class, 'index'])->name('remuneraciones.index');
    Route::get('/remuneraciones/buscar', [RemuneracionRemitenteController::class, 'buscar'])->name('remuneraciones.buscar');
    Route::post('/remuneraciones/validar-seleccion', [RemuneracionRemitenteController::class, 'validarSeleccion'])
        ->name('remuneraciones.validar_seleccion');

    Route::post('/remuneraciones/enviar-codigo', [RemuneracionRemitenteController::class, 'enviarCodigo'])
        ->name('remuneraciones.enviar_codigo');
    Route::post('/remuneraciones/verificar-codigo', [RemuneracionRemitenteController::class, 'verificarCodigo'])
        ->name('remuneraciones.verificar_codigo');
    Route::post('/remuneraciones/confirmar', [RemuneracionRemitenteController::class, 'confirmar'])
        ->name('remuneraciones.confirmar');
    Route::get('/remuneraciones/historial', [RemuneracionRemitenteController::class, 'historial'])
        ->name('remuneraciones.historial');
    Route::get('/remuneraciones/historial/{id}/detalle', [RemuneracionRemitenteController::class, 'detalleHistorial'])
        ->whereNumber('id')
        ->name('remuneraciones.historial.detalle');
    Route::get('/remuneraciones/{id}/pdf', [RemuneracionRemitenteController::class, 'descargarPdf'])
        ->whereNumber('id')
        ->name('remuneraciones.pdf');
    Route::post('/remuneraciones/{id}/reenviar-correo', [RemuneracionRemitenteController::class, 'reenviarCorreo'])
        ->whereNumber('id')
        ->name('remuneraciones.reenviar_correo');
});

// ==========================================
// 7. RUTAS PARA ROL LOGÍSTICA
// ==========================================
Route::middleware(['auth', "rol:Logistica"])->group(function () {
    Route::get('/logistica/inventario', [LogisticaController::class, 'index'])->name('logistica.inventario');
    Route::get('/logistica/devoluciones-pendientes', [LogisticaController::class, 'devolucionesPendientes'])->name('logistica.devoluciones.pendientes');
    Route::get('/logistica/devoluciones/crear-viaje', [LogisticaController::class, 'crearViajeDevolucion'])->name('logistica.devoluciones.viaje.create');
    Route::post('/logistica/devoluciones/crear-viaje', [LogisticaController::class, 'storeViajeDevolucion'])->name('logistica.devoluciones.viaje.store');
    Route::get('/logistica/devoluciones-inventario', [LogisticaController::class, 'inventarioDevoluciones'])->name('logistica.devoluciones.inventario');
    Route::get('/logistica/viajes', [LogisticaController::class, 'viajes'])->name('logistica.viajes.index');
    Route::get('/logistica/viajes/crear', [LogisticaController::class, 'create'])->name('logistica.viajes.create');
    Route::post('/logistica/viajes', [LogisticaController::class, 'store'])->name('logistica.viajes.store');
    Route::post('/logistica/viajes/{id}/despachar', [LogisticaController::class, 'despachar'])->name('logistica.viajes.despachar');
    Route::post('/logistica/viajes/{id}/cancelar', [LogisticaController::class, 'cancelarViaje'])->name('logistica.viajes.cancelar');
    Route::get('/logistica/viajes-entrantes', [LogisticaController::class, 'viajesEntrantes'])->name('logistica.viajes.entrantes');
    Route::get('/logistica/viajes-entrantes/{id}', [LogisticaController::class, 'mostrarRecepcion'])->name('logistica.viajes.entrantes.show');
    Route::post('/logistica/viajes-entrantes/{id}/recepcionar', [LogisticaController::class, 'recepcionar'])->name('logistica.viajes.entrantes.recepcionar');
    Route::post('/logistica/viajes-entrantes/{id}/finalizar', [LogisticaController::class, 'finalizarViaje'])->name('logistica.viajes.entrantes.finalizar');
    Route::post('/logistica/viajes-entrantes/{id}/incidencias', [LogisticaController::class, 'registrarIncidencia'])->name('logistica.viajes.entrantes.incidencias');
});

// ==========================================
// 8. RUTAS PARA ROL REPARTIDOR
// ==========================================
Route::middleware(['auth', "rol:Repartidor"])->group(function () {
    Route::get('/repartidor/viajes', [RepartidorController::class, 'index'])->name('repartidor.viajes');
});

// ==========================================
// 9. RUTAS PARA CLIENTES (ROL BÁSICO)
// ==========================================
Route::middleware(['auth', "rol:{$roles[2]}"])->group(function () {
    Route::get('/cliente/mis-encomiendas', [ClienteEncomiendaController::class, 'index'])
        ->name('cliente.encomiendas.index');
    Route::get('/cliente/mis-encomiendas/{id}', [ClienteEncomiendaController::class, 'show'])
        ->whereNumber('id')
        ->name('cliente.encomiendas.show');
});
