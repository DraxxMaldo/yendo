<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardAdminController extends Controller
{
    public function index()
    {
        $ultimoMovimiento = DB::table('historial_movimientos')
            ->select('id_encomienda', DB::raw('MAX(id_movimiento) as id_movimiento'))
            ->groupBy('id_encomienda');

        $estadoActual = DB::table('encomiendas')
            ->leftJoinSub($ultimoMovimiento, 'ultimo_movimiento', function ($join) {
                $join->on('ultimo_movimiento.id_encomienda', '=', 'encomiendas.id_encomienda');
            })
            ->leftJoin('historial_movimientos as movimiento_actual', 'movimiento_actual.id_movimiento', '=', 'ultimo_movimiento.id_movimiento');

        $totalEncomiendas = DB::table('encomiendas')->count();
        $encomiendasMes = DB::table('encomiendas')
            ->whereBetween('fecha_ingreso', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $totalEntregadas = (clone $estadoActual)
            ->whereIn('movimiento_actual.estado_fisico', ['Entregado', 'Entregado al destinatario'])
            ->count();
        $totalEnTransito = (clone $estadoActual)
            ->where('movimiento_actual.estado_fisico', 'En Tránsito')
            ->count();

        $totalSucursales = DB::table('establecimientos')->count();
        $totalUsuarios = DB::table('usuarios_credenciales')->count();
        $totalRemunerado = (float) DB::table('remuneraciones_remitentes')->sum('total_remunerado');

        $estadosPaquetes = (clone $estadoActual)
            ->selectRaw("COALESCE(movimiento_actual.estado_fisico, 'Sin movimiento') as estado, COUNT(*) as total")
            ->groupBy('movimiento_actual.estado_fisico')
            ->orderByDesc('total')
            ->get();

        $desde = now()->subMonths(11)->startOfMonth();
        // SQLite es la conexión predeterminada del proyecto; se conserva compatibilidad con MySQL.
        $formatoPeriodo = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', fecha_ingreso)"
            : "DATE_FORMAT(fecha_ingreso, '%Y-%m')";

        $registrosMensuales = DB::table('encomiendas')
            ->where('fecha_ingreso', '>=', $desde)
            ->selectRaw("$formatoPeriodo as periodo, COUNT(*) as total")
            ->groupBy('periodo')
            ->orderBy('periodo')
            ->get();

        $sucursalesConMasPaquetes = DB::table('encomiendas')
            ->join('establecimientos', 'establecimientos.id_establecimiento', '=', 'encomiendas.id_establecimiento_origen')
            ->select('establecimientos.nombre as sucursal', DB::raw('COUNT(*) as total'))
            ->groupBy('establecimientos.id_establecimiento', 'establecimientos.nombre')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $remuneracionesMensuales = DB::table('remuneraciones_remitentes')
            ->where('fecha_hora', '>=', $desde)
            ->selectRaw(str_replace('fecha_ingreso', 'fecha_hora', "$formatoPeriodo") . " as periodo, SUM(total_remunerado) as total")
            ->groupBy('periodo')
            ->orderBy('periodo')
            ->get();

        $viajesPorEstado = DB::table('manifiestos_viaje')
            ->select('estado_viaje as estado', DB::raw('COUNT(*) as total'))
            ->groupBy('estado_viaje')
            ->orderByDesc('total')
            ->get();

        return view('admin.dashboard', compact(
            'totalEncomiendas',
            'encomiendasMes',
            'totalEntregadas',
            'totalEnTransito',
            'totalSucursales',
            'totalUsuarios',
            'totalRemunerado',
            'estadosPaquetes',
            'registrosMensuales',
            'sucursalesConMasPaquetes',
            'remuneracionesMensuales',
            'viajesPorEstado'
        ));
    }

    public function exportarEncomiendas()
    {
        return $this->csv('encomiendas_yendo.csv', [
            'ID encomienda', 'Código de rastreo', 'Correo remitente', 'Sucursal origen',
            'Sucursal destino', 'Valor declarado', 'Fecha de ingreso', 'Estado actual',
        ], function ($salida) {
            $ultimoMovimiento = DB::table('historial_movimientos')
                ->select('id_encomienda', DB::raw('MAX(id_movimiento) as id_movimiento'))
                ->groupBy('id_encomienda');

            DB::table('encomiendas')
                ->leftJoin('usuarios_credenciales as remitente', 'remitente.id_usuario', '=', 'encomiendas.id_usuario_remitente')
                ->leftJoin('establecimientos as origen', 'origen.id_establecimiento', '=', 'encomiendas.id_establecimiento_origen')
                ->leftJoin('establecimientos as destino', 'destino.id_establecimiento', '=', 'encomiendas.id_establecimiento_destino')
                ->leftJoinSub($ultimoMovimiento, 'ultimo_movimiento', function ($join) {
                    $join->on('ultimo_movimiento.id_encomienda', '=', 'encomiendas.id_encomienda');
                })
                ->leftJoin('historial_movimientos as movimiento_actual', 'movimiento_actual.id_movimiento', '=', 'ultimo_movimiento.id_movimiento')
                ->select([
                    'encomiendas.id_encomienda',
                    'encomiendas.codigo_rastreo',
                    'remitente.correo_electronico',
                    'origen.nombre as sucursal_origen',
                    'destino.nombre as sucursal_destino',
                    'encomiendas.valor_declarado_producto',
                    'encomiendas.fecha_ingreso',
                    'movimiento_actual.estado_fisico',
                ])
                ->orderBy('encomiendas.id_encomienda')
                ->cursor()
                ->each(function ($fila) use ($salida) {
                    $this->filaCsv($salida, [
                        $fila->id_encomienda,
                        $fila->codigo_rastreo,
                        $fila->correo_electronico,
                        $fila->sucursal_origen,
                        $fila->sucursal_destino,
                        $fila->valor_declarado_producto,
                        $fila->fecha_ingreso,
                        $fila->estado_fisico ?? 'Sin movimiento',
                    ]);
                });
        });
    }

    public function exportarMovimientos()
    {
        return $this->csv('historial_movimientos_yendo.csv', [
            'ID movimiento', 'Código de rastreo', 'Estado', 'Usuario gestor',
            'Sucursal actual', 'Fecha y hora',
        ], function ($salida) {
            DB::table('historial_movimientos')
                ->join('encomiendas', 'encomiendas.id_encomienda', '=', 'historial_movimientos.id_encomienda')
                ->leftJoin('usuarios_credenciales as gestor', 'gestor.id_usuario', '=', 'historial_movimientos.id_usuario_gestor')
                ->leftJoin('establecimientos', 'establecimientos.id_establecimiento', '=', 'historial_movimientos.id_establecimiento_actual')
                ->select([
                    'historial_movimientos.id_movimiento',
                    'encomiendas.codigo_rastreo',
                    'historial_movimientos.estado_fisico',
                    'gestor.correo_electronico',
                    'establecimientos.nombre as sucursal',
                    'historial_movimientos.fecha_hora',
                ])
                ->orderBy('historial_movimientos.id_movimiento')
                ->cursor()
                ->each(function ($fila) use ($salida) {
                    $this->filaCsv($salida, [
                        $fila->id_movimiento,
                        $fila->codigo_rastreo,
                        $fila->estado_fisico,
                        $fila->correo_electronico,
                        $fila->sucursal,
                        $fila->fecha_hora,
                    ]);
                });
        });
    }

    public function exportarRemuneraciones()
    {
        return $this->csv('remuneraciones_remitentes_yendo.csv', [
            'ID remuneración', 'Código de recibo', 'Correo remitente', 'Correo cajero',
            'Sucursal', 'Fecha y hora', 'Cantidad de encomiendas', 'Total remunerado', 'Medio de pago', 'Estado correo',
        ], function ($salida) {
            DB::table('remuneraciones_remitentes')
                ->leftJoin('usuarios_credenciales as remitente', 'remitente.id_usuario', '=', 'remuneraciones_remitentes.id_usuario_remitente')
                ->leftJoin('usuarios_credenciales as cajero', 'cajero.id_usuario', '=', 'remuneraciones_remitentes.id_usuario_cajero')
                ->leftJoin('establecimientos', 'establecimientos.id_establecimiento', '=', 'remuneraciones_remitentes.id_establecimiento')
                ->select([
                    'remuneraciones_remitentes.id_remuneracion',
                    'remuneraciones_remitentes.codigo_recibo',
                    'remitente.correo_electronico as correo_remitente',
                    'cajero.correo_electronico as correo_cajero',
                    'establecimientos.nombre as sucursal',
                    'remuneraciones_remitentes.fecha_hora',
                    'remuneraciones_remitentes.cantidad_encomiendas',
                    'remuneraciones_remitentes.total_remunerado',
                    'remuneraciones_remitentes.medio_pago',
                    'remuneraciones_remitentes.estado_correo',
                ])
                ->orderBy('remuneraciones_remitentes.id_remuneracion')
                ->cursor()
                ->each(function ($fila) use ($salida) {
                    $this->filaCsv($salida, [
                        $fila->id_remuneracion,
                        $fila->codigo_recibo,
                        $fila->correo_remitente,
                        $fila->correo_cajero,
                        $fila->sucursal,
                        $fila->fecha_hora,
                        $fila->cantidad_encomiendas,
                        $fila->total_remunerado,
                        $fila->medio_pago,
                        $fila->estado_correo,
                    ]);
                });
        });
    }

    public function exportarViajes()
    {
        return $this->csv('viajes_yendo.csv', [
            'ID viaje', 'Tipo de viaje', 'Sucursal origen', 'Sucursal destino',
            'Correo repartidor', 'Correo creador logística', 'Placa vehículo',
            'Fecha salida', 'Estado del viaje', 'Cantidad de encomiendas',
        ], function ($salida) {
            $cantidadEncomiendas = DB::table('detalle_viaje_encomiendas')
                ->select('id_viaje', DB::raw('COUNT(*) as total'))
                ->groupBy('id_viaje');

            DB::table('manifiestos_viaje')
                ->leftJoin('establecimientos as origen', 'origen.id_establecimiento', '=', 'manifiestos_viaje.id_establecimiento_origen')
                ->leftJoin('establecimientos as destino', 'destino.id_establecimiento', '=', 'manifiestos_viaje.id_establecimiento_destino')
                ->leftJoin('usuarios_credenciales as repartidor', 'repartidor.id_usuario', '=', 'manifiestos_viaje.id_usuario_repartidor')
                ->leftJoin('usuarios_credenciales as creador', 'creador.id_usuario', '=', 'manifiestos_viaje.id_usuario_logistica_creador')
                ->leftJoinSub($cantidadEncomiendas, 'detalle_conteo', function ($join) {
                    $join->on('detalle_conteo.id_viaje', '=', 'manifiestos_viaje.id_viaje');
                })
                ->select([
                    'manifiestos_viaje.id_viaje',
                    'manifiestos_viaje.tipo_viaje',
                    'origen.nombre as sucursal_origen',
                    'destino.nombre as sucursal_destino',
                    'repartidor.correo_electronico as correo_repartidor',
                    'creador.correo_electronico as correo_creador',
                    'manifiestos_viaje.placa_vehiculo',
                    'manifiestos_viaje.fecha_salida',
                    'manifiestos_viaje.estado_viaje',
                    'detalle_conteo.total as cantidad_encomiendas',
                ])
                ->orderBy('manifiestos_viaje.id_viaje')
                ->cursor()
                ->each(function ($fila) use ($salida) {
                    $this->filaCsv($salida, [
                        $fila->id_viaje,
                        $fila->tipo_viaje,
                        $fila->sucursal_origen,
                        $fila->sucursal_destino,
                        $fila->correo_repartidor,
                        $fila->correo_creador,
                        $fila->placa_vehiculo,
                        $fila->fecha_salida,
                        $fila->estado_viaje,
                        $fila->cantidad_encomiendas ?? 0,
                    ]);
                });
        });
    }

    public function exportarDetalleViajes()
    {
        return $this->csv('detalle_viaje_encomiendas_yendo.csv', [
            'ID viaje', 'Código de rastreo', 'Resultado de entrega',
            'Estado de recepción', 'Fecha de recepción', 'Correo usuario receptor', 'Observaciones de recepción',
        ], function ($salida) {
            DB::table('detalle_viaje_encomiendas')
                ->join('encomiendas', 'encomiendas.id_encomienda', '=', 'detalle_viaje_encomiendas.id_encomienda')
                ->leftJoin('usuarios_credenciales as receptor', 'receptor.id_usuario', '=', 'detalle_viaje_encomiendas.id_usuario_logistica_recepcion')
                ->select([
                    'detalle_viaje_encomiendas.id_viaje',
                    'encomiendas.codigo_rastreo',
                    'detalle_viaje_encomiendas.resultado_entrega',
                    'detalle_viaje_encomiendas.estado_recepcion',
                    'detalle_viaje_encomiendas.fecha_recepcion',
                    'receptor.correo_electronico',
                    'detalle_viaje_encomiendas.observaciones_recepcion',
                ])
                ->orderBy('detalle_viaje_encomiendas.id_viaje')
                ->orderBy('detalle_viaje_encomiendas.id_encomienda')
                ->cursor()
                ->each(function ($fila) use ($salida) {
                    $this->filaCsv($salida, [
                        $fila->id_viaje,
                        $fila->codigo_rastreo,
                        $fila->resultado_entrega,
                        $fila->estado_recepcion,
                        $fila->fecha_recepcion,
                        $fila->correo_electronico,
                        $fila->observaciones_recepcion,
                    ]);
                });
        });
    }

    public function exportarUsuarios()
    {
        return $this->csv('usuarios_yendo.csv', [
            'ID usuario', 'Correo electrónico', 'Rol', 'Cuenta activa',
        ], function ($salida) {
            DB::table('usuarios_credenciales')
                ->leftJoin('roles', 'roles.id_rol', '=', 'usuarios_credenciales.id_rol')
                ->select([
                    'usuarios_credenciales.id_usuario',
                    'usuarios_credenciales.correo_electronico',
                    'roles.nombre_rol',
                    'usuarios_credenciales.estado_cuenta',
                ])
                ->orderBy('usuarios_credenciales.id_usuario')
                ->cursor()
                ->each(function ($fila) use ($salida) {
                    $this->filaCsv($salida, [
                        $fila->id_usuario,
                        $fila->correo_electronico,
                        $fila->nombre_rol,
                        $fila->estado_cuenta ? 'Sí' : 'No',
                    ]);
                });
        });
    }

    public function exportarSucursales()
    {
        return $this->csv('sucursales_yendo.csv', [
            'ID sucursal', 'Nombre', 'Dirección', 'ID usuario propietario',
        ], function ($salida) {
            DB::table('establecimientos')
                ->select('id_establecimiento', 'nombre', 'direccion_exacta', 'id_usuario')
                ->orderBy('id_establecimiento')
                ->cursor()
                ->each(function ($fila) use ($salida) {
                    $this->filaCsv($salida, [
                        $fila->id_establecimiento,
                        $fila->nombre,
                        $fila->direccion_exacta,
                        $fila->id_usuario,
                    ]);
                });
        });
    }

    private function csv(string $nombre, array $encabezados, callable $generarFilas)
    {
        return response()->streamDownload(function () use ($encabezados, $generarFilas) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            $this->filaCsv($salida, $encabezados);
            $generarFilas($salida);
            fclose($salida);
        }, $nombre, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function filaCsv($salida, array $valores): void
    {
        $valores = array_map(function ($valor) {
            if (is_string($valor) && preg_match('/^[=+\\-@\\t\\r]/', $valor)) {
                return "'" . $valor;
            }

            return $valor;
        }, $valores);

        fputcsv($salida, $valores, ',', '"', '\\');
    }
}
