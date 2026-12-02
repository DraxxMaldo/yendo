<?php

namespace App\Http\Controllers;

use App\Models\EmpleadoSucursal;
use App\Models\Encomienda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogisticaController extends Controller
{
    public function index(Request $request)
    {
        $usuario = Auth::user();

        // La sucursal del inventario se obtiene exclusivamente del personal autenticado.
        $empleadoSucursal = EmpleadoSucursal::with('establecimiento')
            ->where('id_usuario', $usuario->id_usuario)
            ->first();

        if (!$empleadoSucursal || !$empleadoSucursal->establecimiento) {
            abort(403, 'Tu usuario de logística no tiene una sucursal asignada. Contacta al administrador.');
        }

        $establecimiento = $empleadoSucursal->establecimiento;
        $buscar = trim($request->input('buscar', ''));

        // Seleccionar el movimiento más reciente por fecha; el ID desempata fechas iguales.
        $encomiendas = Encomienda::query()
            ->join('historial_movimientos as movimiento_actual', function ($join) {
                $join->on('movimiento_actual.id_encomienda', '=', 'encomiendas.id_encomienda')
                    ->whereRaw("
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
            ->select([
                'encomiendas.*',
                'movimiento_actual.estado_fisico as estado_actual',
                'movimiento_actual.fecha_hora as fecha_ultimo_movimiento',
            ])
            ->with([
                'remitente.perfil',
                'origen',
                'destino',
                'tipoEnvio',
            ])
            // Solo paquetes cuyo último movimiento indica que están ingresados en esta sucursal.
            ->where('movimiento_actual.estado_fisico', 'Ingresado')
            ->where('movimiento_actual.id_establecimiento_actual', $establecimiento->id_establecimiento)
            // Excluir paquetes reservados en viajes que todavía no han finalizado.
            ->whereNotExists(function ($subQuery) {
                $subQuery->selectRaw('1')
                    ->from('detalle_viaje_encomiendas as detalle_viaje')
                    ->join(
                        'manifiestos_viaje as manifiesto',
                        'manifiesto.id_viaje',
                        '=',
                        'detalle_viaje.id_viaje'
                    )
                    ->whereColumn(
                        'detalle_viaje.id_encomienda',
                        'encomiendas.id_encomienda'
                    )
                    ->whereIn('manifiesto.estado_viaje', ['Programado', 'En Curso']);
            });

        if ($buscar !== '') {
            $encomiendas->where(function ($subQuery) use ($buscar) {
                $subQuery->where('encomiendas.codigo_rastreo', 'like', "%{$buscar}%")
                    ->orWhereHas('remitente', function ($remitenteQuery) use ($buscar) {
                        $remitenteQuery->where('correo_electronico', 'like', "%{$buscar}%");
                    });
            });
        }

        $encomiendas = $encomiendas
            ->orderByDesc('movimiento_actual.fecha_hora')
            ->orderByDesc('encomiendas.fecha_ingreso')
            ->paginate(9)
            ->withQueryString();

        return view('menu.logistica.inventario', compact(
            'encomiendas',
            'establecimiento',
            'buscar'
        ));
    }
}
