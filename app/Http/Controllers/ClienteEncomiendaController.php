<?php

namespace App\Http\Controllers;

use App\Models\Encomienda;
use App\Models\HistorialMovimiento;
use App\Models\IncidenciaRecepcion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClienteEncomiendaController extends Controller
{
    /**
     * Muestra únicamente las encomiendas registradas a nombre del cliente autenticado.
     */
    public function index(Request $request)
    {
        $estadosDisponibles = [
            'Ingresado',
            'En Tránsito',
            'Entregado',
            'Entregado al destinatario',
            'No Retirado',
            'Devuelto a sucursal de origen',
            'Devuelto al remitente',
            'Remunerado',
        ];

        $datos = $request->validate([
            'buscar' => ['nullable', 'string', 'max:50'],
            'estado' => ['nullable', 'string', Rule::in($estadosDisponibles)],
        ]);

        $buscar = trim($datos['buscar'] ?? '');
        $estado = $datos['estado'] ?? '';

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
            ->when($estado !== '', function ($query) use ($estado) {
                $query->where('movimiento_actual.estado_fisico', $estado);
            })
            ->orderByDesc('encomiendas.fecha_ingreso')
            ->orderByDesc('encomiendas.id_encomienda')
            ->paginate(9)
            ->withQueryString();

        return view('menu.cliente.misEncomiendas', compact(
            'encomiendas',
            'buscar',
            'estado',
            'estadosDisponibles'
        ));
    }

    /**
     * Muestra el recorrido de una encomienda sin permitir consultar paquetes de otros clientes.
     */
    public function show(int $id)
    {
        // La búsqueda se limita al remitente autenticado; un paquete ajeno responde como no encontrado.
        $encomienda = Encomienda::query()
            ->where('id_encomienda', $id)
            ->where('id_usuario_remitente', Auth::id())
            ->with(['origen', 'destino'])
            ->firstOrFail();

        // Los movimientos se leen en orden cronológico y se desempatan por su identificador.
        $movimientos = HistorialMovimiento::query()
            ->where('id_encomienda', $encomienda->id_encomienda)
            ->with(['establecimiento', 'gestor.perfil'])
            ->orderBy('fecha_hora')
            ->orderBy('id_movimiento')
            ->get();

        // Solo se consultan incidencias vinculadas a esta encomienda.
        // "No coincide con manifiesto" queda excluida porque no pertenece a un paquete concreto.
        $incidencias = IncidenciaRecepcion::query()
            ->where('id_encomienda', $encomienda->id_encomienda)
            ->whereIn('tipo_incidencia', ['Dañado', 'Faltante'])
            ->orderBy('fecha_hora')
            ->orderBy('id_incidencia')
            ->get();

        $nombreSucursalOrigen = optional($encomienda->origen)->nombre ?? 'la sucursal de origen';
        $nombreSucursalDestino = optional($encomienda->destino)->nombre ?? 'la sucursal de destino';
        $eventos = collect();

        foreach ($movimientos as $movimiento) {
            $idSucursalActual = $movimiento->id_establecimiento_actual !== null
                ? (int) $movimiento->id_establecimiento_actual
                : null;
            $nombreSucursalActual = optional($movimiento->establecimiento)->nombre;
            $claveEvento = 'actualizacion';
            $tituloEvento = 'Actualización de tu paquete';
            $descripcionEvento = 'Se registró una actualización en el recorrido de tu encomienda.';
            $tipoEvento = 'info';

            if ($movimiento->estado_fisico === 'Ingresado') {
                if (
                    $idSucursalActual !== null
                    && $idSucursalActual === (int) $encomienda->id_establecimiento_origen
                ) {
                    $claveEvento = 'origen';
                    $tituloEvento = 'Encomienda recibida';
                    $descripcionEvento = 'Recibimos tu paquete en la sucursal ' . ($nombreSucursalActual ?? $nombreSucursalOrigen) . '.';
                    $tipoEvento = 'success';
                } elseif (
                    $idSucursalActual !== null
                    && $encomienda->id_establecimiento_destino !== null
                    && $idSucursalActual === (int) $encomienda->id_establecimiento_destino
                ) {
                    $incidenciaDanio = $incidencias->first(function ($incidencia) use ($movimiento) {
                        return $incidencia->tipo_incidencia === 'Dañado'
                            && $incidencia->fecha_hora
                            && $movimiento->fecha_hora
                            && $incidencia->fecha_hora->format('Y-m-d H:i:s')
                                === $movimiento->fecha_hora->format('Y-m-d H:i:s');
                    });

                    if ($incidenciaDanio) {
                        $claveEvento = 'destino_danado';
                        $tituloEvento = 'Recibido en destino con una incidencia';
                        $descripcionEvento = 'Tu paquete llegó a ' . ($nombreSucursalActual ?? $nombreSucursalDestino)
                            . ' y fue registrado con una incidencia durante la recepción.';
                        $tipoEvento = 'warning';
                    } else {
                        $claveEvento = 'destino';
                        $tituloEvento = 'Recibido en sucursal destino';
                        $descripcionEvento = 'Tu paquete fue recibido en la sucursal '
                            . ($nombreSucursalActual ?? $nombreSucursalDestino) . '.';
                        $tipoEvento = 'success';
                    }
                } else {
                    $claveEvento = 'sucursal';
                    $tituloEvento = 'Paquete ingresado en sucursal';
                    $descripcionEvento = 'Tu paquete fue registrado en '
                        . ($nombreSucursalActual ?? 'una sucursal') . '.';
                    $tipoEvento = 'info';
                }
            } elseif ($movimiento->estado_fisico === 'Devuelto a sucursal de origen') {
                $claveEvento = 'devuelto_origen';
                $tituloEvento = 'Devuelto a sucursal de origen';
                $descripcionEvento = 'Tu encomienda regresó a la sucursal ' . ($nombreSucursalActual ?? $nombreSucursalOrigen)
                    . ' y está pendiente de ser retirada por ti.';
                $tipoEvento = 'success';
            } elseif ($movimiento->estado_fisico === 'Devuelto al remitente') {
                $claveEvento = 'devuelto_remitente';
                $tituloEvento = 'Devuelto al remitente';
                $perfilGestor = optional($movimiento->gestor)->perfil;
                $nombreEmpleado = trim(($perfilGestor->nombres ?? '') . ' ' . ($perfilGestor->apellidos ?? ''));
                $descripcionEvento = 'Tu encomienda fue entregada al remitente en '
                    . ($nombreSucursalActual ?? $nombreSucursalOrigen)
                    . ($nombreEmpleado !== '' ? ' por ' . $nombreEmpleado . '.' : ' por el personal de la sucursal.');
                $tipoEvento = 'success';
            } elseif ($movimiento->estado_fisico === 'En Tránsito') {
                $claveEvento = 'transito';
                $tituloEvento = 'Tu paquete está en camino';
                $esMovimientoDevolucion = $encomienda->fecha_devolucion_iniciada
                    && $movimiento->fecha_hora
                    && $movimiento->fecha_hora->greaterThanOrEqualTo($encomienda->fecha_devolucion_iniciada);
                $sucursalSalida = $esMovimientoDevolucion
                    ? $nombreSucursalDestino
                    : $nombreSucursalOrigen;
                $sucursalLlegada = $esMovimientoDevolucion
                    ? $nombreSucursalOrigen
                    : $nombreSucursalDestino;
                $descripcionEvento = 'Tu paquete salió de ' . $sucursalSalida
                    . ' y se dirige a ' . $sucursalLlegada . '.';
                $tipoEvento = 'info';
            } elseif ($movimiento->estado_fisico === 'Remunerado') {
                $claveEvento = 'remunerado';
                $tituloEvento = 'Remuneración entregada al remitente';
                $perfilGestor = optional($movimiento->gestor)->perfil;
                $nombreEmpleado = trim(
                    ($perfilGestor->nombres ?? '') . ' ' . ($perfilGestor->apellidos ?? '')
                );
                $descripcionEvento = 'La remuneración correspondiente a esta encomienda ya fue entregada en efectivo al remitente en '
                    . ($nombreSucursalActual ?? $nombreSucursalOrigen)
                    . ($nombreEmpleado !== '' ? ' por ' . $nombreEmpleado . '.' : ' por el personal de la sucursal.')
                    . ' El proceso de tu paquete ha finalizado.';
                $tipoEvento = 'success';
            } elseif ($movimiento->estado_fisico === 'Entregado al destinatario') {
                $claveEvento = 'entregado_destinatario';
                $tituloEvento = 'Entregado al destinatario';
                $perfilGestor = optional($movimiento->gestor)->perfil;
                $nombreEmpleado = trim(
                    ($perfilGestor->nombres ?? '') . ' ' . ($perfilGestor->apellidos ?? '')
                );
                $sucursalEntrega = $nombreSucursalActual ?? $nombreSucursalDestino;
                $descripcionEvento = 'Tu encomienda fue entregada en ' . $sucursalEntrega
                    . ($nombreEmpleado !== '' ? ' por ' . $nombreEmpleado . '.' : ' por el personal de la sucursal.');
                $tipoEvento = 'success';
            } elseif ($movimiento->estado_fisico === 'Entregado') {
                // Compatibilidad con movimientos históricos que usaban el estado anterior.
                $claveEvento = 'entregado';
                $tituloEvento = 'Encomienda entregada';
                $descripcionEvento = 'El sistema registró la entrega de tu paquete.';
                $tipoEvento = 'success';
            } elseif ($movimiento->estado_fisico === 'No Retirado') {
                $claveEvento = 'no_retirado';
                $tituloEvento = 'Paquete no retirado';
                $descripcionEvento = 'Se registró que el paquete no fue retirado.';
                $tipoEvento = 'warning';
            }

            $eventos->push([
                'id' => (int) $movimiento->id_movimiento,
                'orden' => 0,
                'clave' => $claveEvento,
                'fecha' => $movimiento->fecha_hora,
                'titulo' => $tituloEvento,
                'descripcion' => $descripcionEvento,
                'tipo' => $tipoEvento,
            ]);
        }

        // Un faltante se registra en incidencias_recepcion, no en historial_movimientos.
        // Se incorpora como evento solo cuando la incidencia está vinculada a esta encomienda.
        foreach ($incidencias as $incidencia) {
            if ($incidencia->tipo_incidencia !== 'Faltante') {
                continue;
            }

            $eventos->push([
                'id' => (int) $incidencia->id_incidencia,
                'orden' => 1,
                'clave' => 'faltante',
                'fecha' => $incidencia->fecha_hora,
                'titulo' => 'Paquete reportado como faltante',
                'descripcion' => 'En la sucursal de destino se reportó que el paquete no fue localizado. La recepción permanece pendiente de confirmación.',
                'tipo' => 'warning',
            ]);
        }

        // Se combinan movimientos e incidencias conservando una secuencia cronológica estable.
        $eventos = $eventos->sort(function ($a, $b) {
            $comparacionFecha = $a['fecha']->getTimestamp() <=> $b['fecha']->getTimestamp();

            if ($comparacionFecha !== 0) {
                return $comparacionFecha;
            }

            $comparacionOrden = $a['orden'] <=> $b['orden'];

            if ($comparacionOrden !== 0) {
                return $comparacionOrden;
            }

            return $a['id'] <=> $b['id'];
        })->values();

        $ultimoEventoReal = $eventos->last();
        $estadoActual = match ($ultimoEventoReal['clave'] ?? null) {
            'origen' => 'En sucursal de origen',
            'transito' => 'En camino',
            'destino' => 'Recibido en sucursal destino',
            'destino_danado' => 'Recibido en destino con una incidencia',
            'devuelto_origen' => 'Devuelto a sucursal de origen',
            'devuelto_remitente' => 'Devuelto al remitente',
            'faltante' => 'Faltante reportado',
            'entregado_destinatario' => 'Entregado al destinatario',
            'remunerado' => 'Remunerado',
            'entregado' => 'Entregado',
            'no_retirado' => 'No retirado',
            'sucursal' => 'En sucursal',
            default => 'Sin movimientos registrados',
        };

        $totalEventosReales = $eventos->count();

        $eventos = $eventos->map(function ($evento, $indice) use ($totalEventosReales) {
            $evento['estado'] = $indice === $totalEventosReales - 1
                ? 'Estado actual'
                : 'Completado';

            return $evento;
        })->values();

        // Mientras el paquete siga en tránsito o tenga un faltante reportado,
        // se muestra la recepción en destino como el siguiente paso pendiente.
        if (
            $ultimoEventoReal
            && in_array($ultimoEventoReal['clave'], ['transito', 'faltante'], true)
            && ($encomienda->fecha_devolucion_iniciada ? $encomienda->origen : $encomienda->destino)
        ) {
            $esDevolucionEnTransito = (bool) $encomienda->fecha_devolucion_iniciada;
            $eventos->push([
                'id' => null,
                'orden' => 2,
                'clave' => 'pendiente',
                'fecha' => null,
                'titulo' => $esDevolucionEnTransito
                    ? 'Recepción en sucursal de origen'
                    : 'Recepción en sucursal destino',
                'descripcion' => $ultimoEventoReal['clave'] === 'faltante'
                    ? 'La sucursal que debe recibir la devolución aún no ha confirmado la recepción del paquete.'
                    : ($esDevolucionEnTransito
                        ? 'Te avisaremos cuando tu paquete regrese a ' . $nombreSucursalOrigen . '.'
                        : 'Te avisaremos cuando tu paquete sea recibido en ' . $nombreSucursalDestino . '.'),
                'tipo' => 'pending',
                'estado' => 'Pendiente',
            ]);
        }

        return view('menu.cliente.seguimientoEncomienda', compact(
            'encomienda',
            'eventos',
            'estadoActual'
        ));
    }

}
