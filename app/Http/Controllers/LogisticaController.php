<?php

namespace App\Http\Controllers;

use App\Models\DetalleViajeEncomienda;
use App\Models\EmpleadoSucursal;
use App\Models\Encomienda;
use App\Models\Establecimiento;
use App\Models\ManifiestoViaje;
use App\Models\UsuarioCredencial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

    public function create(Request $request)
    {
        $empleadoSucursal = $this->obtenerEmpleadoLogistica();
        $sucursalOrigen = $empleadoSucursal->establecimiento;

        if (!$sucursalOrigen->id_usuario) {
            abort(403, 'No fue posible identificar la empresa propietaria de tu sucursal.');
        }

        // Solo se ofrecen sucursales de la misma empresa y distintas al origen.
        $destinos = Establecimiento::where('id_usuario', $sucursalOrigen->id_usuario)
            ->where('id_establecimiento', '<>', $sucursalOrigen->id_establecimiento)
            ->orderBy('nombre')
            ->get();

        // Solo repartidores activos que estén asignados a la sucursal de origen.
        $repartidores = UsuarioCredencial::where('id_rol', 6)
            ->where('estado_cuenta', true)
            ->whereHas('empleadoSucursal', function ($query) use ($sucursalOrigen) {
                $query->where('id_establecimiento', $sucursalOrigen->id_establecimiento);
            })
            ->with('perfil')
            ->orderBy('correo_electronico')
            ->get();

        $destinoId = is_numeric($request->query('destino'))
            ? (int) $request->query('destino')
            : null;

        $destinoSeleccionado = $destinos->firstWhere('id_establecimiento', $destinoId);

        // Si el destino no pertenece a la empresa del usuario, no se muestran paquetes.
        if (!$destinoSeleccionado) {
            $destinoId = null;
            $seleccionados = [];
        } else {
            $seleccionados = collect((array) $request->query('seleccionados', []))
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => $id > 0)
                ->unique()
                ->values()
                ->all();
        }

        $buscar = trim($request->query('buscar', ''));

        $consultaPaquetes = $this->consultaPaquetesDisponibles(
            $sucursalOrigen->id_establecimiento
        );

        if ($destinoId) {
            $consultaPaquetes->where('encomiendas.id_establecimiento_destino', $destinoId);
        } else {
            $consultaPaquetes->whereRaw('1 = 0');
        }

        if ($buscar !== '') {
            $consultaPaquetes->where(function ($query) use ($buscar) {
                $query->where('encomiendas.codigo_rastreo', 'like', "%{$buscar}%")
                    ->orWhereHas('remitente', function ($remitenteQuery) use ($buscar) {
                        $remitenteQuery->where('correo_electronico', 'like', "%{$buscar}%");
                    });
            });
        }

        $paquetes = $consultaPaquetes
            ->orderByDesc('movimiento_actual.fecha_hora')
            ->orderByDesc('encomiendas.fecha_ingreso')
            ->paginate(12)
            ->withQueryString();

        // Reconsultar los seleccionados para mostrar un resumen con información actual.
        $paquetesSeleccionados = collect();

        if ($destinoId && !empty($seleccionados)) {
            $paquetesSeleccionados = $this->consultaPaquetesDisponibles(
                $sucursalOrigen->id_establecimiento
            )
                ->where('encomiendas.id_establecimiento_destino', $destinoId)
                ->whereIn('encomiendas.id_encomienda', $seleccionados)
                ->get();
        }

        return view('menu.logistica.crearViaje', compact(
            'sucursalOrigen',
            'destinos',
            'destinoSeleccionado',
            'destinoId',
            'repartidores',
            'paquetes',
            'seleccionados',
            'paquetesSeleccionados',
            'buscar'
        ));
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'id_establecimiento_destino' => ['required', 'integer'],
            'id_usuario_repartidor' => ['required', 'integer'],
            'placa_vehiculo' => ['required', 'string', 'max:20'],
            'paquetes' => ['required', 'array', 'min:1'],
            'paquetes.*' => ['required', 'integer', 'distinct', 'min:1'],
        ], [
            'id_establecimiento_destino.required' => 'Debes seleccionar una sucursal de destino.',
            'id_usuario_repartidor.required' => 'Debes seleccionar un repartidor.',
            'placa_vehiculo.required' => 'La placa del vehículo es obligatoria.',
            'paquetes.required' => 'Debes seleccionar al menos un paquete.',
            'paquetes.min' => 'Debes seleccionar al menos un paquete.',
            'paquetes.*.distinct' => 'No puedes seleccionar el mismo paquete más de una vez.',
        ]);

        $usuario = Auth::user();
        $idsPaquetes = array_values(array_unique(array_map('intval', $datos['paquetes'])));

        // El manifiesto y todos sus detalles se crean en una sola transacción.
        $manifiesto = DB::transaction(function () use ($datos, $idsPaquetes, $usuario) {
            // Bloquear la asignación del usuario de logística mientras se prepara el viaje.
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'paquetes' => 'No tienes una sucursal asignada para crear viajes.',
                ]);
            }

            $sucursalOrigen = Establecimiento::find($empleadoSucursal->id_establecimiento);

            if (!$sucursalOrigen || !$sucursalOrigen->id_usuario) {
                throw ValidationException::withMessages([
                    'paquetes' => 'No fue posible identificar la sucursal de origen y su empresa.',
                ]);
            }

            // El destino debe pertenecer a la misma empresa y no puede ser la sucursal de origen.
            $sucursalDestino = Establecimiento::where(
                'id_establecimiento',
                $datos['id_establecimiento_destino']
            )
                ->where('id_usuario', $sucursalOrigen->id_usuario)
                ->where('id_establecimiento', '<>', $sucursalOrigen->id_establecimiento)
                ->first();

            if (!$sucursalDestino) {
                throw ValidationException::withMessages([
                    'id_establecimiento_destino' => 'La sucursal de destino no pertenece a tu empresa o no es válida.',
                ]);
            }

            // Revalidar rol, estado y sucursal del repartidor en el servidor.
            $repartidor = UsuarioCredencial::where('id_usuario', $datos['id_usuario_repartidor'])
                ->where('id_rol', 6)
                ->where('estado_cuenta', true)
                ->lockForUpdate()
                ->first();

            $asignacionRepartidor = EmpleadoSucursal::where(
                'id_usuario',
                $datos['id_usuario_repartidor']
            )
                ->where('id_establecimiento', $sucursalOrigen->id_establecimiento)
                ->lockForUpdate()
                ->first();

            if (!$repartidor || !$asignacionRepartidor) {
                throw ValidationException::withMessages([
                    'id_usuario_repartidor' => 'El repartidor debe tener una cuenta activa y estar asignado a tu sucursal.',
                ]);
            }

            // Bloquear las encomiendas para evitar que dos solicitudes las asignen simultáneamente.
            $encomiendas = Encomienda::whereIn('id_encomienda', $idsPaquetes)
                ->orderBy('id_encomienda')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_encomienda');

            if ($encomiendas->count() !== count($idsPaquetes)) {
                throw ValidationException::withMessages([
                    'paquetes' => 'Uno o más paquetes seleccionados ya no existen.',
                ]);
            }

            foreach ($idsPaquetes as $idEncomienda) {
                $encomienda = $encomiendas->get($idEncomienda);

                if ((int) $encomienda->id_establecimiento_destino !== (int) $sucursalDestino->id_establecimiento) {
                    throw ValidationException::withMessages([
                        'paquetes' => "El paquete {$encomienda->codigo_rastreo} no tiene asignada la sucursal de destino seleccionada.",
                    ]);
                }

                // Comprobar que el último movimiento aún indique disponibilidad en el origen.
                $ultimoMovimiento = $encomienda->historialMovimientos()
                    ->orderByDesc('fecha_hora')
                    ->orderByDesc('id_movimiento')
                    ->first();

                if (
                    !$ultimoMovimiento
                    || $ultimoMovimiento->estado_fisico !== 'Ingresado'
                    || (int) $ultimoMovimiento->id_establecimiento_actual !== (int) $sucursalOrigen->id_establecimiento
                ) {
                    throw ValidationException::withMessages([
                        'paquetes' => "El paquete {$encomienda->codigo_rastreo} ya no está disponible en tu sucursal.",
                    ]);
                }

                // Comprobar nuevamente que no esté reservado en otro viaje activo.
                $reservado = DetalleViajeEncomienda::where('id_encomienda', $idEncomienda)
                    ->whereHas('viaje', function ($query) {
                        $query->whereIn('estado_viaje', ['Programado', 'En Curso']);
                    })
                    ->exists();

                if ($reservado) {
                    throw ValidationException::withMessages([
                        'paquetes' => "El paquete {$encomienda->codigo_rastreo} ya está asignado a un viaje activo.",
                    ]);
                }
            }

            $nuevoManifiesto = ManifiestoViaje::create([
                'id_usuario_repartidor' => $repartidor->id_usuario,
                'id_establecimiento_origen' => $sucursalOrigen->id_establecimiento,
                'id_establecimiento_destino' => $sucursalDestino->id_establecimiento,
                'id_usuario_logistica_creador' => $usuario->id_usuario,
                'placa_vehiculo' => $datos['placa_vehiculo'],
                'fecha_salida' => null,
                'estado_viaje' => 'Programado',
            ]);

            foreach ($idsPaquetes as $idEncomienda) {
                DetalleViajeEncomienda::create([
                    'id_viaje' => $nuevoManifiesto->id_viaje,
                    'id_encomienda' => $idEncomienda,
                    // Este campo continúa reservado para la entrega al destinatario final.
                    'resultado_entrega' => 'Pendiente',
                    'estado_recepcion' => 'Pendiente',
                    'fecha_recepcion' => null,
                    'id_usuario_logistica_recepcion' => null,
                    'observaciones_recepcion' => null,
                ]);
            }

            return $nuevoManifiesto;
        });

        return redirect()
            ->route('logistica.inventario')
            ->with('success', "Manifiesto #{$manifiesto->id_viaje} creado correctamente con " . count($idsPaquetes) . ' paquete(s).');
    }

    private function obtenerEmpleadoLogistica(): EmpleadoSucursal
    {
        $empleadoSucursal = EmpleadoSucursal::with('establecimiento')
            ->where('id_usuario', Auth::id())
            ->first();

        if (!$empleadoSucursal || !$empleadoSucursal->establecimiento) {
            abort(403, 'Tu usuario de logística no tiene una sucursal asignada. Contacta al administrador.');
        }

        return $empleadoSucursal;
    }

    private function consultaPaquetesDisponibles(int $idEstablecimiento)
    {
        return Encomienda::query()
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
            ->with(['remitente.perfil', 'origen', 'destino'])
            ->where('movimiento_actual.estado_fisico', 'Ingresado')
            ->where('movimiento_actual.id_establecimiento_actual', $idEstablecimiento)
            ->whereNotExists(function ($subQuery) {
                $subQuery->selectRaw('1')
                    ->from('detalle_viaje_encomiendas as detalle_viaje')
                    ->join('manifiestos_viaje as manifiesto', 'manifiesto.id_viaje', '=', 'detalle_viaje.id_viaje')
                    ->whereColumn('detalle_viaje.id_encomienda', 'encomiendas.id_encomienda')
                    ->whereIn('manifiesto.estado_viaje', ['Programado', 'En Curso']);
            });
    }
}
