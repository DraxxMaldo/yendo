<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DashboardAfiliadoController extends Controller
{
    private const ESTADOS = [
        'Ingresado',
        'En Tránsito',
        'Entregado',
        'Entregado al destinatario',
        'No Retirado',
        'Devuelto a sucursal de origen',
        'Devuelto al remitente',
        'Remunerado',
    ];

    private function establecimientosPropios()
    {
        return DB::table('establecimientos')
            ->where('id_usuario', Auth::id())
            ->orderBy('nombre');
    }

    private function filtros(Request $request, array $ids): array
    {
        $datos = $request->validate([
            'id_establecimiento' => ['nullable', 'integer', Rule::in($ids)],
            'estado' => ['nullable', 'string', Rule::in(self::ESTADOS)],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date', 'after_or_equal:fecha_desde'],
            'buscar' => ['nullable', 'string', 'max:80'],
            'tipo_incidencia' => ['nullable', 'in:Faltante,Dañado,No coincide con manifiesto'],
        ]);

        return [
            'id_establecimiento' => $datos['id_establecimiento'] ?? '',
            'estado' => $datos['estado'] ?? '',
            'fecha_desde' => $datos['fecha_desde'] ?? '',
            'fecha_hasta' => $datos['fecha_hasta'] ?? '',
            'buscar' => trim($datos['buscar'] ?? ''),
            'tipo_incidencia' => $datos['tipo_incidencia'] ?? '',
        ];
    }

    /**
     * Una encomienda pertenece al ámbito de consulta del afiliado cuando
     * su sucursal de origen o destino es propiedad de la cuenta autenticada.
     */
    private function consultaEncomiendas(array $idsEstablecimientos, array $filtros)
    {
        $consulta = DB::table('encomiendas')
            ->leftJoin('historial_movimientos as movimiento_actual', function ($join) {
                $join->on('movimiento_actual.id_movimiento', '=', DB::raw("(
                    SELECT movimiento_ultimo.id_movimiento
                    FROM historial_movimientos AS movimiento_ultimo
                    WHERE movimiento_ultimo.id_encomienda = encomiendas.id_encomienda
                    ORDER BY movimiento_ultimo.fecha_hora DESC, movimiento_ultimo.id_movimiento DESC
                    LIMIT 1
                )"));
            })
            ->leftJoin('usuarios_credenciales as remitente', 'remitente.id_usuario', '=', 'encomiendas.id_usuario_remitente')
            ->where(function ($query) use ($idsEstablecimientos) {
                $query->whereIn('encomiendas.id_establecimiento_origen', $idsEstablecimientos)
                    ->orWhereIn('encomiendas.id_establecimiento_destino', $idsEstablecimientos);
            });

        if ($filtros['id_establecimiento'] !== '') {
            $id = (int) $filtros['id_establecimiento'];
            $consulta->where(function ($query) use ($id) {
                $query->where('encomiendas.id_establecimiento_origen', $id)
                    ->orWhere('encomiendas.id_establecimiento_destino', $id);
            });
        }

        if ($filtros['estado'] !== '') {
            $consulta->where('movimiento_actual.estado_fisico', $filtros['estado']);
        }

        if ($filtros['fecha_desde'] !== '') {
            $consulta->whereDate('encomiendas.fecha_ingreso', '>=', $filtros['fecha_desde']);
        }

        if ($filtros['fecha_hasta'] !== '') {
            $consulta->whereDate('encomiendas.fecha_ingreso', '<=', $filtros['fecha_hasta']);
        }

        if ($filtros['buscar'] !== '') {
            $buscar = $filtros['buscar'];
            $consulta->where(function ($query) use ($buscar) {
                $query->where('encomiendas.codigo_rastreo', 'like', "%{$buscar}%")
                    ->orWhere('remitente.correo_electronico', 'like', "%{$buscar}%");
            });
        }

        return $consulta;
    }

    private function consultaIncidencias(array $idsEstablecimientos, array $filtros)
    {
        $consulta = DB::table('incidencias_recepcion')
            ->join('manifiestos_viaje', 'manifiestos_viaje.id_viaje', '=', 'incidencias_recepcion.id_viaje')
            ->leftJoin('encomiendas', 'encomiendas.id_encomienda', '=', 'incidencias_recepcion.id_encomienda')
            ->leftJoin('usuarios_credenciales as remitente', 'remitente.id_usuario', '=', 'encomiendas.id_usuario_remitente')
            ->leftJoin('establecimientos as origen', 'origen.id_establecimiento', '=', 'manifiestos_viaje.id_establecimiento_origen')
            ->leftJoin('establecimientos as destino', 'destino.id_establecimiento', '=', 'manifiestos_viaje.id_establecimiento_destino')
            ->leftJoin('usuarios_credenciales as reporta', 'reporta.id_usuario', '=', 'incidencias_recepcion.id_usuario_logistica_reporta')
            ->where(function ($query) use ($idsEstablecimientos) {
                $query->whereIn('manifiestos_viaje.id_establecimiento_origen', $idsEstablecimientos)
                    ->orWhereIn('manifiestos_viaje.id_establecimiento_destino', $idsEstablecimientos);
            });

        if ($filtros['id_establecimiento'] !== '') {
            $id = (int) $filtros['id_establecimiento'];
            $consulta->where(function ($query) use ($id) {
                $query->where('manifiestos_viaje.id_establecimiento_origen', $id)
                    ->orWhere('manifiestos_viaje.id_establecimiento_destino', $id);
            });
        }

        if ($filtros['fecha_desde'] !== '') {
            $consulta->whereDate('incidencias_recepcion.fecha_hora', '>=', $filtros['fecha_desde']);
        }

        if ($filtros['fecha_hasta'] !== '') {
            $consulta->whereDate('incidencias_recepcion.fecha_hora', '<=', $filtros['fecha_hasta']);
        }

        if ($filtros['buscar'] !== '') {
            $buscar = $filtros['buscar'];
            $consulta->where(function ($query) use ($buscar) {
                $query->where('incidencias_recepcion.codigo_rastreo_reportado', 'like', "%{$buscar}%")
                    ->orWhere('encomiendas.codigo_rastreo', 'like', "%{$buscar}%")
                    ->orWhere('remitente.correo_electronico', 'like', "%{$buscar}%");
            });
        }

        if ($filtros['tipo_incidencia'] !== '') {
            $consulta->where('incidencias_recepcion.tipo_incidencia', $filtros['tipo_incidencia']);
        }

        return $consulta;
    }

    private function consultaViajes(array $idsEstablecimientos, array $filtros)
    {
        $consulta = DB::table('manifiestos_viaje')
            ->where(function ($query) use ($idsEstablecimientos) {
                $query->whereIn('id_establecimiento_origen', $idsEstablecimientos)
                    ->orWhereIn('id_establecimiento_destino', $idsEstablecimientos);
            });

        if ($filtros['id_establecimiento'] !== '') {
            $id = (int) $filtros['id_establecimiento'];
            $consulta->where(function ($query) use ($id) {
                $query->where('id_establecimiento_origen', $id)
                    ->orWhere('id_establecimiento_destino', $id);
            });
        }

        if ($filtros['fecha_desde'] !== '') {
            $consulta->whereDate('fecha_salida', '>=', $filtros['fecha_desde']);
        }

        if ($filtros['fecha_hasta'] !== '') {
            $consulta->whereDate('fecha_salida', '<=', $filtros['fecha_hasta']);
        }

        return $consulta;
    }

    public function index(Request $request)
    {
        $establecimientos = $this->establecimientosPropios()->get();
        $ids = $establecimientos->pluck('id_establecimiento')->map(fn ($id) => (int) $id)->all();
        $filtros = $this->filtros($request, $ids);

        $paquetes = $this->consultaEncomiendas($ids, $filtros);
        $totalEncomiendas = (clone $paquetes)->count('encomiendas.id_encomienda');
        $estados = (clone $paquetes)
            ->selectRaw("COALESCE(movimiento_actual.estado_fisico, 'Sin movimiento') as estado, COUNT(DISTINCT encomiendas.id_encomienda) as total")
            ->groupBy('movimiento_actual.estado_fisico')
            ->orderByDesc('total')
            ->get();

        $conteos = $estados->pluck('total', 'estado');
        $totalEntregadas = (int) ($conteos['Entregado'] ?? 0) + (int) ($conteos['Entregado al destinatario'] ?? 0);
        $totalEnTransito = (int) ($conteos['En Tránsito'] ?? 0);
        $totalIngresadas = (int) ($conteos['Ingresado'] ?? 0);
        $totalDevueltas = (int) ($conteos['Devuelto a sucursal de origen'] ?? 0)
            + (int) ($conteos['Devuelto al remitente'] ?? 0)
            + (int) ($conteos['No Retirado'] ?? 0);

        $incidenciasQuery = $this->consultaIncidencias($ids, $filtros);
        $totalIncidencias = (clone $incidenciasQuery)->count('incidencias_recepcion.id_incidencia');
        $incidenciasPorTipo = (clone $incidenciasQuery)
            ->select('incidencias_recepcion.tipo_incidencia as tipo', DB::raw('COUNT(*) as total'))
            ->groupBy('incidencias_recepcion.tipo_incidencia')
            ->orderByDesc('total')
            ->get();

        $viajesQuery = $this->consultaViajes($ids, $filtros);
        $viajesPorEstado = (clone $viajesQuery)
            ->select('estado_viaje as estado', DB::raw('COUNT(*) as total'))
            ->groupBy('estado_viaje')
            ->orderByDesc('total')
            ->get();

        $desdeGrafico = $filtros['fecha_desde'] !== ''
            ? $filtros['fecha_desde']
            : now()->subMonths(11)->startOfMonth()->toDateString();
        $driver = DB::connection()->getDriverName();
        $periodoIngreso = $driver === 'sqlite'
            ? "strftime('%Y-%m', encomiendas.fecha_ingreso)"
            : "DATE_FORMAT(encomiendas.fecha_ingreso, '%Y-%m')";

        $registrosMensuales = (clone $paquetes)
            ->whereDate('encomiendas.fecha_ingreso', '>=', $desdeGrafico)
            ->selectRaw("$periodoIngreso as periodo, COUNT(DISTINCT encomiendas.id_encomienda) as total")
            ->groupBy('periodo')
            ->orderBy('periodo')
            ->get();

        $actividadEstablecimientos = [];
        foreach ($establecimientos as $establecimiento) {
            $total = (clone $paquetes)
                ->where(function ($query) use ($establecimiento) {
                    $query->where('encomiendas.id_establecimiento_origen', $establecimiento->id_establecimiento)
                        ->orWhere('encomiendas.id_establecimiento_destino', $establecimiento->id_establecimiento);
                })
                ->distinct()
                ->count('encomiendas.id_encomienda');

            $actividadEstablecimientos[] = [
                'sucursal' => $establecimiento->nombre,
                'total' => $total,
            ];
        }

        $movimientosRecientes = DB::table('historial_movimientos')
            ->join('encomiendas', 'encomiendas.id_encomienda', '=', 'historial_movimientos.id_encomienda')
            ->leftJoin('usuarios_credenciales as gestor', 'gestor.id_usuario', '=', 'historial_movimientos.id_usuario_gestor')
            ->leftJoin('establecimientos', 'establecimientos.id_establecimiento', '=', 'historial_movimientos.id_establecimiento_actual')
            ->whereIn('encomiendas.id_encomienda', (clone $paquetes)->select('encomiendas.id_encomienda'))
            ->select([
                'encomiendas.codigo_rastreo',
                'historial_movimientos.estado_fisico',
                'historial_movimientos.fecha_hora',
                'gestor.correo_electronico as gestor',
                'establecimientos.nombre as sucursal',
            ])
            ->orderByDesc('historial_movimientos.fecha_hora')
            ->orderByDesc('historial_movimientos.id_movimiento')
            ->limit(10)
            ->get();

        $incidenciasRecientes = (clone $incidenciasQuery)
            ->select([
                'incidencias_recepcion.id_incidencia',
                'incidencias_recepcion.codigo_rastreo_reportado',
                'incidencias_recepcion.tipo_incidencia',
                'incidencias_recepcion.observaciones',
                'incidencias_recepcion.fecha_hora',
                'manifiestos_viaje.id_viaje',
                'origen.nombre as sucursal_origen',
                'destino.nombre as sucursal_destino',
                'reporta.correo_electronico as reportado_por',
            ])
            ->orderByDesc('incidencias_recepcion.fecha_hora')
            ->limit(8)
            ->get();

        $totalViajes = (clone $viajesQuery)->count('manifiestos_viaje.id_viaje');
        $totalEstablecimientos = $establecimientos->count();

        $totalRemunerado = DB::table('remuneraciones_remitentes')
            ->join('establecimientos', 'establecimientos.id_establecimiento', '=', 'remuneraciones_remitentes.id_establecimiento')
            ->where('establecimientos.id_usuario', Auth::id())
            ->when($filtros['id_establecimiento'] !== '', fn ($query) => $query->where('remuneraciones_remitentes.id_establecimiento', $filtros['id_establecimiento']))
            ->when($filtros['fecha_desde'] !== '', fn ($query) => $query->whereDate('remuneraciones_remitentes.fecha_hora', '>=', $filtros['fecha_desde']))
            ->when($filtros['fecha_hasta'] !== '', fn ($query) => $query->whereDate('remuneraciones_remitentes.fecha_hora', '<=', $filtros['fecha_hasta']))
            ->sum('remuneraciones_remitentes.total_remunerado');

        return view('afiliado.dashboard', compact(
            'establecimientos',
            'filtros',
            'totalEncomiendas',
            'totalEntregadas',
            'totalEnTransito',
            'totalIngresadas',
            'totalDevueltas',
            'totalIncidencias',
            'totalViajes',
            'totalEstablecimientos',
            'totalRemunerado',
            'estados',
            'incidenciasPorTipo',
            'viajesPorEstado',
            'registrosMensuales',
            'actividadEstablecimientos',
            'movimientosRecientes',
            'incidenciasRecientes'
        ));
    }

    public function exportarEncomiendas(Request $request)
    {
        [$ids, $filtros] = $this->obtenerFiltrosExportacion($request);
        return $this->csv('encomiendas_empresa.csv', [
            'ID encomienda', 'Código de rastreo', 'Correo remitente', 'Sucursal origen',
            'Sucursal destino', 'Fecha de ingreso', 'Estado actual',
        ], function ($salida) use ($ids, $filtros) {
            $this->consultaEncomiendas($ids, $filtros)
                ->leftJoin('establecimientos as origen', 'origen.id_establecimiento', '=', 'encomiendas.id_establecimiento_origen')
                ->leftJoin('establecimientos as destino', 'destino.id_establecimiento', '=', 'encomiendas.id_establecimiento_destino')
                ->select([
                    'encomiendas.id_encomienda',
                    'encomiendas.codigo_rastreo',
                    'remitente.correo_electronico',
                    'origen.nombre as sucursal_origen',
                    'destino.nombre as sucursal_destino',
                    'encomiendas.fecha_ingreso',
                    'movimiento_actual.estado_fisico',
                ])
                ->orderBy('encomiendas.id_encomienda')
                ->cursor()
                ->each(function ($fila) use ($salida) {
                    $this->filaCsv($salida, [
                        $fila->id_encomienda, $fila->codigo_rastreo, $fila->correo_electronico,
                        $fila->sucursal_origen, $fila->sucursal_destino, $fila->fecha_ingreso,
                        $fila->estado_fisico ?? 'Sin movimiento',
                    ]);
                });
        });
    }

    public function exportarMovimientos(Request $request)
    {
        [$ids, $filtros] = $this->obtenerFiltrosExportacion($request);
        return $this->csv('movimientos_empresa.csv', [
            'Código de rastreo', 'Estado', 'Gestor', 'Sucursal actual', 'Fecha y hora',
        ], function ($salida) use ($ids, $filtros) {
            $paquetes = $this->consultaEncomiendas($ids, $filtros)->select('encomiendas.id_encomienda');
            DB::table('historial_movimientos')
                ->join('encomiendas', 'encomiendas.id_encomienda', '=', 'historial_movimientos.id_encomienda')
                ->leftJoin('usuarios_credenciales as gestor', 'gestor.id_usuario', '=', 'historial_movimientos.id_usuario_gestor')
                ->leftJoin('establecimientos', 'establecimientos.id_establecimiento', '=', 'historial_movimientos.id_establecimiento_actual')
                ->whereIn('encomiendas.id_encomienda', $paquetes)
                ->select([
                    'encomiendas.codigo_rastreo',
                    'historial_movimientos.estado_fisico',
                    'gestor.correo_electronico as gestor',
                    'establecimientos.nombre as sucursal',
                    'historial_movimientos.fecha_hora',
                ])
                ->orderBy('historial_movimientos.fecha_hora')
                ->cursor()
                ->each(fn ($fila) => $this->filaCsv($salida, [
                    $fila->codigo_rastreo, $fila->estado_fisico, $fila->gestor,
                    $fila->sucursal, $fila->fecha_hora,
                ]));
        });
    }

    public function exportarIncidencias(Request $request)
    {
        [$ids, $filtros] = $this->obtenerFiltrosExportacion($request);
        return $this->csv('incidencias_empresa.csv', [
            'ID incidencia', 'ID viaje', 'Código reportado', 'Tipo', 'Observaciones',
            'Sucursal origen', 'Sucursal destino', 'Reportado por', 'Fecha y hora',
        ], function ($salida) use ($ids, $filtros) {
            $this->consultaIncidencias($ids, $filtros)
                ->select([
                    'incidencias_recepcion.id_incidencia',
                    'manifiestos_viaje.id_viaje',
                    'incidencias_recepcion.codigo_rastreo_reportado',
                    'incidencias_recepcion.tipo_incidencia',
                    'incidencias_recepcion.observaciones',
                    'origen.nombre as sucursal_origen',
                    'destino.nombre as sucursal_destino',
                    'reporta.correo_electronico as reportado_por',
                    'incidencias_recepcion.fecha_hora',
                ])
                ->orderBy('incidencias_recepcion.fecha_hora')
                ->cursor()
                ->each(fn ($fila) => $this->filaCsv($salida, [
                    $fila->id_incidencia, $fila->id_viaje, $fila->codigo_rastreo_reportado,
                    $fila->tipo_incidencia, $fila->observaciones, $fila->sucursal_origen,
                    $fila->sucursal_destino, $fila->reportado_por, $fila->fecha_hora,
                ]));
        });
    }

    public function exportarDetalleViajes(Request $request)
    {
        [$ids, $filtros] = $this->obtenerFiltrosExportacion($request);
        return $this->csv('detalle_viajes_empresa.csv', [
            'ID viaje', 'Código de rastreo', 'Resultado de entrega',
            'Estado de recepción', 'Fecha de recepción', 'Correo de logística receptor',
            'Observaciones de recepción', 'Sucursal origen', 'Sucursal destino',
        ], function ($salida) use ($ids, $filtros) {
            $viajes = $this->consultaViajes($ids, $filtros)->select('manifiestos_viaje.id_viaje');
            DB::table('detalle_viaje_encomiendas')
                ->join('manifiestos_viaje', 'manifiestos_viaje.id_viaje', '=', 'detalle_viaje_encomiendas.id_viaje')
                ->join('encomiendas', 'encomiendas.id_encomienda', '=', 'detalle_viaje_encomiendas.id_encomienda')
                ->leftJoin('usuarios_credenciales as receptor', 'receptor.id_usuario', '=', 'detalle_viaje_encomiendas.id_usuario_logistica_recepcion')
                ->leftJoin('establecimientos as origen', 'origen.id_establecimiento', '=', 'manifiestos_viaje.id_establecimiento_origen')
                ->leftJoin('establecimientos as destino', 'destino.id_establecimiento', '=', 'manifiestos_viaje.id_establecimiento_destino')
                ->whereIn('manifiestos_viaje.id_viaje', $viajes)
                ->when($filtros['buscar'] !== '', function ($query) use ($filtros) {
                    $query->where('encomiendas.codigo_rastreo', 'like', '%' . $filtros['buscar'] . '%');
                })
                ->select([
                    'manifiestos_viaje.id_viaje',
                    'encomiendas.codigo_rastreo',
                    'detalle_viaje_encomiendas.resultado_entrega',
                    'detalle_viaje_encomiendas.estado_recepcion',
                    'detalle_viaje_encomiendas.fecha_recepcion',
                    'receptor.correo_electronico as correo_receptor',
                    'detalle_viaje_encomiendas.observaciones_recepcion',
                    'origen.nombre as sucursal_origen',
                    'destino.nombre as sucursal_destino',
                ])
                ->orderBy('manifiestos_viaje.id_viaje')
                ->orderBy('encomiendas.codigo_rastreo')
                ->cursor()
                ->each(fn ($fila) => $this->filaCsv($salida, [
                    $fila->id_viaje, $fila->codigo_rastreo, $fila->resultado_entrega,
                    $fila->estado_recepcion, $fila->fecha_recepcion, $fila->correo_receptor,
                    $fila->observaciones_recepcion, $fila->sucursal_origen, $fila->sucursal_destino,
                ]));
        });
    }

    public function exportarEstablecimientos()
    {
        return $this->csv('establecimientos_empresa.csv', [
            'ID establecimiento', 'Nombre', 'Dirección',
        ], function ($salida) {
            $this->establecimientosPropios()
                ->select('id_establecimiento', 'nombre', 'direccion_exacta')
                ->orderBy('id_establecimiento')
                ->cursor()
                ->each(fn ($fila) => $this->filaCsv($salida, [
                    $fila->id_establecimiento, $fila->nombre, $fila->direccion_exacta,
                ]));
        });
    }

    public function exportarViajes(Request $request)
    {
        [$ids, $filtros] = $this->obtenerFiltrosExportacion($request);
        return $this->csv('viajes_empresa.csv', [
            'ID viaje', 'Tipo de viaje', 'Sucursal origen', 'Sucursal destino',
            'Estado', 'Fecha de salida', 'Cantidad de encomiendas',
        ], function ($salida) use ($ids, $filtros) {
            $conteo = DB::table('detalle_viaje_encomiendas')
                ->select('id_viaje', DB::raw('COUNT(*) as total'))
                ->groupBy('id_viaje');

            $this->consultaViajes($ids, $filtros)
                ->leftJoin('establecimientos as origen', 'origen.id_establecimiento', '=', 'manifiestos_viaje.id_establecimiento_origen')
                ->leftJoin('establecimientos as destino', 'destino.id_establecimiento', '=', 'manifiestos_viaje.id_establecimiento_destino')
                ->leftJoinSub($conteo, 'detalle_conteo', fn ($join) => $join->on('detalle_conteo.id_viaje', '=', 'manifiestos_viaje.id_viaje'))
                ->select([
                    'manifiestos_viaje.id_viaje',
                    'manifiestos_viaje.tipo_viaje',
                    'origen.nombre as sucursal_origen',
                    'destino.nombre as sucursal_destino',
                    'manifiestos_viaje.estado_viaje',
                    'manifiestos_viaje.fecha_salida',
                    'detalle_conteo.total as cantidad_encomiendas',
                ])
                ->orderBy('manifiestos_viaje.id_viaje')
                ->cursor()
                ->each(fn ($fila) => $this->filaCsv($salida, [
                    $fila->id_viaje, $fila->tipo_viaje, $fila->sucursal_origen,
                    $fila->sucursal_destino, $fila->estado_viaje, $fila->fecha_salida,
                    $fila->cantidad_encomiendas ?? 0,
                ]));
        });
    }

    private function obtenerFiltrosExportacion(Request $request): array
    {
        $ids = $this->establecimientosPropios()->pluck('id_establecimiento')->map(fn ($id) => (int) $id)->all();
        return [$ids, $this->filtros($request, $ids)];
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
