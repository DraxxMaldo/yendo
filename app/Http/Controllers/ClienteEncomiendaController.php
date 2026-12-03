<?php

namespace App\\Http\\Controllers;

use App\\Models\\Encomienda;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Auth;

class ClienteEncomiendaController extends Controller
{
    /**
     * Muestra únicamente las encomiendas registradas a nombre del cliente autenticado.
     */
    public function index(Request $request)
    {
        $datos = $request->validate([
            'buscar' => ['nullable', 'string', 'max:50'],
        ]);

        $buscar = trim($datos['buscar'] ?? '');

        // Obtener el último movimiento de cada encomienda con la misma prioridad
        // de fecha e identificador utilizada por el módulo de logística.
        $encomiendas = Encomienda::query()
            ->leftJoin('historial_movimientos as movimiento_actual', function ($join) {
                $join->on(
                    'movimiento_actual.id_encomienda',
                    '=',
                    'encomiendas.id_encomienda'
                )->whereRaw("
                    movimiento_actual.id_movimiento = (
                        SELECT movimiento_ultimo.id_movimiento
                        FROM historial_movimientos AS movimiento_ultimo
                        WHERE movimiento_ultimo.id_encomienda = encomiendas.id_encomienda
                        ORDER BY movimiento_ultimo.fecha_hora DESC,
                                 movimiento_ultimo.id_movimiento DESC
                        LIMIT 1
                    )
                ");
            })
            ->leftJoin(
                'establecimientos as sucursal_actual',
                'sucursal_actual.id_establecimiento',
                '=',
                'movimiento_actual.id_establecimiento_actual'
            )
            ->select('encomiendas.*')
            ->addSelect([
                'movimiento_actual.estado_fisico as estado_actual',
                'movimiento_actual.fecha_hora as fecha_ultima_actualizacion',
                'movimiento_actual.id_establecimiento_actual as id_sucursal_actual',
                'sucursal_actual.nombre as nombre_sucursal_actual',
            ])
            // La cuenta autenticada solo puede consultar sus propias encomiendas.
            ->where('encomiendas.id_usuario_remitente', Auth::id())
            ->with(['origen', 'destino'])
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where(
                    'encomiendas.codigo_rastreo',
                    'like',
                    "%{$buscar}%"
                );
            })
            ->orderByDesc('encomiendas.fecha_ingreso')
            ->orderByDesc('encomiendas.id_encomienda')
            ->paginate(9)
            ->withQueryString();

        return view('menu.cliente.misEncomiendas', compact(
            'encomiendas',
            'buscar'
        ));
    }
}
