<?php

namespace App\Http\Controllers;

use App\Models\DetalleViajeEncomienda;
use App\Models\EmpleadoSucursal;
use App\Models\Encomienda;
use App\Models\Establecimiento;
use App\Models\HistorialMovimiento;
use App\Models\IncidenciaRecepcion;
use App\Models\ManifiestoViaje;
use App\Models\UsuarioCredencial;
use App\Mail\EncomiendaEnTransitoMail;
use App\Mail\EncomiendaRecibidaMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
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
            ->whereNull('encomiendas.fecha_entrega_destinatario')
            ->whereNull('encomiendas.fecha_devolucion_iniciada')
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
                    ->whereIn('manifiesto.estado_viaje', ['Programado', 'En Curso'])
                    ->where(function ($recepcionQuery) {
                        $recepcionQuery->whereNull('detalle_viaje.estado_recepcion')
                            ->orWhereNotIn('detalle_viaje.estado_recepcion', ['Recibido', 'Recibido con daño']);
                    });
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

                if ($encomienda->fecha_devolucion_iniciada !== null) {
                    throw ValidationException::withMessages([
                        'paquetes' => "La encomienda {$encomienda->codigo_rastreo} tiene una devolución iniciada y solo puede trasladarse mediante un manifiesto de devolución.",
                    ]);
                }

                if ($encomienda->fecha_entrega_destinatario !== null) {
                    throw ValidationException::withMessages([
                        'paquetes' => "La encomienda {$encomienda->codigo_rastreo} ya fue entregada al destinatario.",
                    ]);
                }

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
                    ->where(function ($recepcionQuery) {
                        $recepcionQuery->whereNull('estado_recepcion')
                            ->orWhereNotIn('estado_recepcion', ['Recibido', 'Recibido con daño']);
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


    /**
     * Lista las encomiendas cuya devolución fue iniciada y que siguen físicamente
     * en la sucursal actual, listas para regresar a su sucursal de origen.
     */
    public function devolucionesPendientes()
    {
        $empleadoSucursal = $this->obtenerEmpleadoLogistica();
        $establecimiento = $empleadoSucursal->establecimiento;

        $devoluciones = $this->consultaDevolucionesPendientes(
            $establecimiento->id_establecimiento
        )->orderByDesc('encomiendas.fecha_devolucion_iniciada')
            ->paginate(12)
            ->withQueryString();

        return view('menu.logistica.devolucionesPendientes', compact(
            'devoluciones',
            'establecimiento'
        ));
    }

    /**
     * Muestra la selección de paquetes y el repartidor para crear un manifiesto
     * cuyo origen es la sucursal actual y cuyo destino es el origen original.
     */
    public function crearViajeDevolucion(Request $request)
    {
        $empleadoSucursal = $this->obtenerEmpleadoLogistica();
        $sucursalOrigen = $empleadoSucursal->establecimiento;

        if (!$sucursalOrigen->id_usuario) {
            abort(403, 'No fue posible identificar la empresa propietaria de tu sucursal.');
        }

        $destinosIds = $this->consultaDevolucionesPendientes(
            $sucursalOrigen->id_establecimiento
        )->distinct()->pluck('encomiendas.id_establecimiento_origen');

        $destinos = Establecimiento::where('id_usuario', $sucursalOrigen->id_usuario)
            ->whereIn('id_establecimiento', $destinosIds)
            ->orderBy('nombre')
            ->get();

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

        if (!$destinos->contains('id_establecimiento', $destinoId)) {
            $destinoId = null;
        }

        $buscar = trim($request->query('buscar', ''));
        $paquetes = $this->consultaDevolucionesPendientes(
            $sucursalOrigen->id_establecimiento
        );

        if ($destinoId) {
            $paquetes->where('encomiendas.id_establecimiento_origen', $destinoId);
        } else {
            $paquetes->whereRaw('1 = 0');
        }

        if ($buscar !== '') {
            $paquetes->where(function ($query) use ($buscar) {
                $query->where('encomiendas.codigo_rastreo', 'like', "%{$buscar}%")
                    ->orWhereHas('remitente', function ($remitenteQuery) use ($buscar) {
                        $remitenteQuery->where('correo_electronico', 'like', "%{$buscar}%");
                    });
            });
        }

        $paquetes = $paquetes->orderByDesc('encomiendas.fecha_devolucion_iniciada')->get();

        return view('menu.logistica.crearViajeDevolucion', compact(
            'sucursalOrigen',
            'destinos',
            'destinoId',
            'repartidores',
            'paquetes',
            'buscar'
        ));
    }

    /**
     * Crea el manifiesto y sus detalles de devolución en una sola transacción.
     */
    public function storeViajeDevolucion(Request $request)
    {
        $datos = $request->validate([
            'id_establecimiento_destino' => ['required', 'integer'],
            'id_usuario_repartidor' => ['required', 'integer'],
            'placa_vehiculo' => ['required', 'string', 'max:20'],
            'paquetes' => ['required', 'array', 'min:1'],
            'paquetes.*' => ['required', 'integer', 'distinct', 'min:1'],
        ], [
            'id_establecimiento_destino.required' => 'Debes seleccionar la sucursal de origen a la que regresarán los paquetes.',
            'id_usuario_repartidor.required' => 'Debes seleccionar un repartidor.',
            'placa_vehiculo.required' => 'La placa del vehículo es obligatoria.',
            'paquetes.required' => 'Debes seleccionar al menos una devolución.',
            'paquetes.min' => 'Debes seleccionar al menos una devolución.',
        ]);

        $usuario = Auth::user();
        $idsPaquetes = array_values(array_unique(array_map('intval', $datos['paquetes'])));

        $manifiesto = DB::transaction(function () use ($datos, $idsPaquetes, $usuario) {
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'paquetes' => 'No tienes una sucursal asignada para crear devoluciones.',
                ]);
            }

            $sucursalOrigen = Establecimiento::find($empleadoSucursal->id_establecimiento);

            if (!$sucursalOrigen || !$sucursalOrigen->id_usuario) {
                throw ValidationException::withMessages([
                    'paquetes' => 'No fue posible identificar tu sucursal y su empresa.',
                ]);
            }

            $sucursalDestino = Establecimiento::where(
                'id_establecimiento',
                $datos['id_establecimiento_destino']
            )
                ->where('id_usuario', $sucursalOrigen->id_usuario)
                ->where('id_establecimiento', '<>', $sucursalOrigen->id_establecimiento)
                ->first();

            if (!$sucursalDestino) {
                throw ValidationException::withMessages([
                    'id_establecimiento_destino' => 'La sucursal de retorno seleccionada no es válida.',
                ]);
            }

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
                    'id_usuario_repartidor' => 'El repartidor debe tener una cuenta activa y estar asignado a la sucursal que despacha.',
                ]);
            }

            $encomiendas = Encomienda::whereIn('id_encomienda', $idsPaquetes)
                ->orderBy('id_encomienda')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_encomienda');

            if ($encomiendas->count() !== count($idsPaquetes)) {
                throw ValidationException::withMessages([
                    'paquetes' => 'Una o más encomiendas seleccionadas ya no están disponibles.',
                ]);
            }

            foreach ($idsPaquetes as $idEncomienda) {
                $encomienda = $encomiendas->get($idEncomienda);

                if (!$encomienda->fecha_devolucion_iniciada || $encomienda->fecha_entrega_destinatario) {
                    throw ValidationException::withMessages([
                        'paquetes' => "La encomienda {$encomienda->codigo_rastreo} no tiene una devolución pendiente válida.",
                    ]);
                }

                if ((int) $encomienda->id_establecimiento_origen !== (int) $sucursalDestino->id_establecimiento) {
                    throw ValidationException::withMessages([
                        'paquetes' => "La encomienda {$encomienda->codigo_rastreo} no corresponde a la sucursal de retorno seleccionada.",
                    ]);
                }

                $ultimoMovimiento = $encomienda->historialMovimientos()
                    ->orderByDesc('fecha_hora')
                    ->orderByDesc('id_movimiento')
                    ->lockForUpdate()
                    ->first();

                if (
                    !$ultimoMovimiento
                    || $ultimoMovimiento->estado_fisico !== 'Ingresado'
                    || (int) $ultimoMovimiento->id_establecimiento_actual !== (int) $sucursalOrigen->id_establecimiento
                ) {
                    throw ValidationException::withMessages([
                        'paquetes' => "La encomienda {$encomienda->codigo_rastreo} ya no está físicamente en esta sucursal.",
                    ]);
                }

                $reservado = DetalleViajeEncomienda::where('id_encomienda', $idEncomienda)
                    ->whereHas('viaje', function ($query) {
                        $query->whereIn('estado_viaje', ['Programado', 'En Curso']);
                    })
                    ->where(function ($recepcionQuery) {
                        $recepcionQuery->whereNull('estado_recepcion')
                            ->orWhereNotIn('estado_recepcion', ['Recibido', 'Recibido con daño']);
                    })
                    ->exists();

                if ($reservado) {
                    throw ValidationException::withMessages([
                        'paquetes' => "La encomienda {$encomienda->codigo_rastreo} ya está asignada a otro viaje activo.",
                    ]);
                }
            }

            $nuevoManifiesto = ManifiestoViaje::create([
                'tipo_viaje' => 'Devolucion',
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
            ->route('logistica.viajes.index')
            ->with('success', "Manifiesto de devolución #{$manifiesto->id_viaje} creado correctamente con " . count($idsPaquetes) . ' encomienda(s).');
    }

    /**
     * Inventario independiente de encomiendas devueltas y recibidas en su sucursal
     * original, pendientes de ser entregadas al remitente.
     */
    public function inventarioDevoluciones()
    {
        $empleadoSucursal = $this->obtenerEmpleadoLogistica();
        $establecimiento = $empleadoSucursal->establecimiento;

        $devoluciones = Encomienda::query()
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
            ->join('detalle_viaje_encomiendas as detalle_devolucion', function ($join) {
                $join->on('detalle_devolucion.id_encomienda', '=', 'encomiendas.id_encomienda')
                    ->whereIn('detalle_devolucion.estado_recepcion', ['Recibido', 'Recibido con daño']);
            })
            ->join('manifiestos_viaje as manifiesto_devolucion', function ($join) {
                $join->on('manifiesto_devolucion.id_viaje', '=', 'detalle_devolucion.id_viaje')
                    ->where('manifiesto_devolucion.tipo_viaje', 'Devolucion');
            })
            ->select([
                'encomiendas.*',
                'movimiento_actual.fecha_hora as fecha_ultimo_movimiento',
                'detalle_devolucion.fecha_recepcion as fecha_recepcion_devolucion',
                'detalle_devolucion.estado_recepcion',
            ])
            ->with(['remitente.perfil', 'origen', 'destino'])
            ->where('movimiento_actual.estado_fisico', 'Devuelto a sucursal de origen')
            ->where('movimiento_actual.id_establecimiento_actual', $establecimiento->id_establecimiento)
            ->where('manifiesto_devolucion.id_establecimiento_destino', $establecimiento->id_establecimiento)
            ->whereColumn('movimiento_actual.fecha_hora', 'detalle_devolucion.fecha_recepcion')
            ->whereNotNull('encomiendas.fecha_devolucion_iniciada')
            ->whereNull('encomiendas.fecha_entrega_destinatario')
            ->distinct()
            ->orderByDesc('fecha_recepcion_devolucion')
            ->paginate(12)
            ->withQueryString();

        return view('menu.logistica.inventarioDevoluciones', compact(
            'devoluciones',
            'establecimiento'
        ));
    }

    private function consultaDevolucionesPendientes(int $idEstablecimiento)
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
                'movimiento_actual.fecha_hora as fecha_ultimo_movimiento',
            ])
            ->with(['remitente.perfil', 'origen', 'destino'])
            ->whereNotNull('encomiendas.fecha_devolucion_iniciada')
            ->whereNull('encomiendas.fecha_entrega_destinatario')
            ->where('movimiento_actual.estado_fisico', 'Ingresado')
            ->where('movimiento_actual.id_establecimiento_actual', $idEstablecimiento)
            ->whereColumn('encomiendas.id_establecimiento_origen', '<>', 'movimiento_actual.id_establecimiento_actual')
            ->whereNotExists(function ($subQuery) {
                $subQuery->selectRaw('1')
                    ->from('detalle_viaje_encomiendas as detalle_viaje')
                    ->join('manifiestos_viaje as manifiesto', 'manifiesto.id_viaje', '=', 'detalle_viaje.id_viaje')
                    ->whereColumn('detalle_viaje.id_encomienda', 'encomiendas.id_encomienda')
                    ->whereIn('manifiesto.estado_viaje', ['Programado', 'En Curso'])
                    ->where(function ($recepcionQuery) {
                        $recepcionQuery->whereNull('detalle_viaje.estado_recepcion')
                            ->orWhereNotIn('detalle_viaje.estado_recepcion', ['Recibido', 'Recibido con daño']);
                    });
            });
    }

    /**
     * Lista los manifiestos creados desde la sucursal asignada al usuario de logística.
     */
    public function viajes()
    {
        $empleadoSucursal = $this->obtenerEmpleadoLogistica();
        $establecimiento = $empleadoSucursal->establecimiento;

        $viajes = ManifiestoViaje::query()
            ->where('id_establecimiento_origen', $establecimiento->id_establecimiento)
            ->with([
                'sucursalOrigen',
                'sucursalDestino',
                'repartidor.perfil',
                'confirmadorDespacho.perfil',
                'detallesViaje.encomienda.remitente.perfil',
            ])
            ->withCount('detallesViaje')
            ->orderByDesc('id_viaje')
            ->paginate(8)
            ->withQueryString();

        return view('menu.logistica.viajes', compact('viajes', 'establecimiento'));
    }

    /**
     * Confirma la salida física de todos los paquetes de un manifiesto.
     * La actualización del manifiesto y la creación de sus movimientos son atómicas.
     */
    public function despachar(Request $request, int $id)
    {
        $datos = $request->validate([
            'fecha_dispositivo' => ['nullable', 'date'],
        ]);

        // Obtener la hora antes de abrir la transacción para no mantener bloqueos durante la petición externa.
        $fechaHoraDespacho = $this->obtenerFechaHoraDespacho(
            $datos['fecha_dispositivo'] ?? null
        );

        if (!$fechaHoraDespacho) {
            return back()
                ->withErrors([
                    'despacho' => 'No fue posible obtener una fecha y hora válida desde internet ni desde el dispositivo. Comprueba el reloj e inténtalo nuevamente.',
                ])
                ->withInput();
        }

        $usuario = Auth::user();

        $manifiesto = DB::transaction(function () use ($id, $usuario, $fechaHoraDespacho) {
            // Bloquear la asignación para trabajar con la sucursal que tiene actualmente el usuario.
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'despacho' => 'Tu usuario de logística no tiene una sucursal asignada.',
                ]);
            }

            // El manifiesto solo puede despacharse desde la sucursal de origen asignada al usuario.
            $manifiesto = ManifiestoViaje::where('id_viaje', $id)
                ->where('id_establecimiento_origen', $empleadoSucursal->id_establecimiento)
                ->lockForUpdate()
                ->first();

            if (!$manifiesto) {
                abort(404, 'El manifiesto no existe o no pertenece a tu sucursal.');
            }

            // Impedir confirmar dos veces el mismo manifiesto.
            if ($manifiesto->estado_viaje !== 'Programado') {
                throw ValidationException::withMessages([
                    'despacho' => 'Este manifiesto ya fue despachado o no se encuentra en estado Programado.',
                ]);
            }

            // Bloquear los detalles para conservar estable la lista de paquetes durante el despacho.
            $detalles = DetalleViajeEncomienda::where('id_viaje', $manifiesto->id_viaje)
                ->orderBy('id_encomienda')
                ->lockForUpdate()
                ->get();

            if ($detalles->isEmpty()) {
                throw ValidationException::withMessages([
                    'despacho' => 'No se puede despachar un manifiesto sin encomiendas.',
                ]);
            }

            $idsEncomiendas = $detalles->pluck('id_encomienda')->map(fn ($idEncomienda) => (int) $idEncomienda)->all();

            // Bloquear los paquetes y verificar que todos continúen físicamente en la sucursal de origen.
            $encomiendas = Encomienda::whereIn('id_encomienda', $idsEncomiendas)
                ->orderBy('id_encomienda')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_encomienda');

            if ($encomiendas->count() !== count($idsEncomiendas)) {
                throw ValidationException::withMessages([
                    'despacho' => 'No fue posible localizar todas las encomiendas del manifiesto. No se registró la salida.',
                ]);
            }

            foreach ($idsEncomiendas as $idEncomienda) {
                $encomienda = $encomiendas->get($idEncomienda);

                // Se obtiene el último movimiento usando la misma regla de orden que el inventario.
                $ultimoMovimiento = HistorialMovimiento::where('id_encomienda', $idEncomienda)
                    ->orderByDesc('fecha_hora')
                    ->orderByDesc('id_movimiento')
                    ->lockForUpdate()
                    ->first();

                if (
                    !$ultimoMovimiento
                    || $ultimoMovimiento->estado_fisico !== 'Ingresado'
                    || (int) $ultimoMovimiento->id_establecimiento_actual !== (int) $empleadoSucursal->id_establecimiento
                ) {
                    throw ValidationException::withMessages([
                        'despacho' => "La encomienda {$encomienda->codigo_rastreo} ya no está ingresada en esta sucursal. No se registró la salida de ningún paquete.",
                    ]);
                }
            }

            // Crear un nuevo movimiento por paquete; el historial anterior nunca se modifica.
            foreach ($idsEncomiendas as $idEncomienda) {
                HistorialMovimiento::create([
                    'id_encomienda' => $idEncomienda,
                    'estado_fisico' => 'En Tránsito',
                    'id_usuario_gestor' => $usuario->id_usuario,
                    'id_establecimiento_actual' => null,
                    'fecha_hora' => $fechaHoraDespacho->copy(),
                ]);
            }

            // Actualizar el manifiesto al final: cualquier error anterior revierte también estos movimientos.
            $manifiesto->estado_viaje = 'En Curso';
            $manifiesto->fecha_salida = $fechaHoraDespacho;
            $manifiesto->id_usuario_logistica_despacho = $usuario->id_usuario;
            $manifiesto->save();

            return $manifiesto;
        });

        // La transacción ya fue confirmada. Las notificaciones se envían fuera de ella
        // para que un fallo del servicio de correo nunca revierta el despacho.
        $manifiesto->load([
            'sucursalOrigen',
            'sucursalDestino',
            'detallesViaje.encomienda.remitente.perfil',
        ]);

        $correosEnviados = 0;
        $correosFallidos = 0;
        $fechaHoraCorreo = $manifiesto->fecha_salida
            ? $manifiesto->fecha_salida->copy()->setTimezone('America/El_Salvador')
            : $fechaHoraDespacho->copy()->setTimezone('America/El_Salvador');

        foreach ($manifiesto->detallesViaje as $detalle) {
            if ($manifiesto->tipo_viaje === 'Devolucion') {
                continue;
            }
            $encomienda = $detalle->encomienda;
            $remitente = $encomienda ? $encomienda->remitente : null;
            $correoRemitente = $remitente ? trim((string) $remitente->correo_electronico) : '';

            if (!$encomienda || !filter_var($correoRemitente, FILTER_VALIDATE_EMAIL)) {
                $correosFallidos++;
                logger()->warning('No se pudo notificar la salida de una encomienda: remitente o correo no válido.', [
                    'id_viaje' => $manifiesto->id_viaje,
                    'id_encomienda' => $detalle->id_encomienda,
                ]);
                continue;
            }

            $perfilRemitente = $remitente->perfil;
            $nombreRemitente = trim(
                ($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? '')
            );

            if ($nombreRemitente === '') {
                $nombreRemitente = 'Cliente';
            }

            try {
                Mail::to($correoRemitente)->send(new EncomiendaEnTransitoMail(
                    $nombreRemitente,
                    $encomienda->codigo_rastreo,
                    $manifiesto->sucursalOrigen->nombre,
                    $manifiesto->sucursalDestino->nombre,
                    $fechaHoraCorreo->copy()
                ));

                $correosEnviados++;
            } catch (\Throwable $errorCorreo) {
                report($errorCorreo);
                $correosFallidos++;
            }
        }

        $mensajeExito = $manifiesto->tipo_viaje === 'Devolucion'
            ? "La salida del manifiesto de devolución #{$manifiesto->id_viaje} fue confirmada. Sus {$manifiesto->detallesViaje->count()} paquete(s) ahora están En Tránsito."
            : "La salida del manifiesto #{$manifiesto->id_viaje} fue confirmada. Sus {$manifiesto->detallesViaje->count()} paquete(s) ahora están En Tránsito. Se enviaron {$correosEnviados} aviso(s) por correo.";

        $respuesta = redirect()
            ->route('logistica.viajes.index')
            ->with('success', $mensajeExito);

        if ($correosFallidos > 0) {
            $respuesta->with(
                'warning',
                "El despacho se registró correctamente, pero no fue posible enviar {$correosFallidos} aviso(s) de salida. Revisa la configuración de correo y los registros del sistema."
            );
        }

        return $respuesta;
    }



    /**
     * Muestra los manifiestos que llegaron a la sucursal del usuario de logística.
     */
    public function viajesEntrantes()
    {
        $empleadoSucursal = $this->obtenerEmpleadoLogistica();
        $establecimiento = $empleadoSucursal->establecimiento;

        $viajes = ManifiestoViaje::query()
            ->where('id_establecimiento_destino', $establecimiento->id_establecimiento)
            ->whereIn('estado_viaje', ['En Curso', 'Finalizado'])
            ->with([
                'sucursalOrigen',
                'sucursalDestino',
                'repartidor.perfil',
                'detallesViaje.encomienda',
            ])
            ->withCount('detallesViaje')
            ->orderByDesc('fecha_salida')
            ->orderByDesc('id_viaje')
            ->paginate(8)
            ->withQueryString();

        return view('menu.logistica.viajesEntrantes', compact('viajes', 'establecimiento'));
    }

    /**
     * Presenta los paquetes y las incidencias de un manifiesto entrante.
     * El manifiesto debe tener como destino la sucursal del usuario autenticado.
     */
    public function mostrarRecepcion(int $id)
    {
        $empleadoSucursal = $this->obtenerEmpleadoLogistica();
        $establecimiento = $empleadoSucursal->establecimiento;

        $viaje = ManifiestoViaje::query()
            ->where('id_viaje', $id)
            ->where('id_establecimiento_destino', $establecimiento->id_establecimiento)
            ->whereIn('estado_viaje', ['En Curso', 'Finalizado'])
            ->with([
                'sucursalOrigen',
                'sucursalDestino',
                'repartidor.perfil',
                'detallesViaje.encomienda',
                'detallesViaje.usuarioLogisticaRecepcion.perfil',
            ])
            ->firstOrFail();

        $incidencias = IncidenciaRecepcion::query()
            ->where('id_viaje', $viaje->id_viaje)
            ->with('usuarioLogistica.perfil')
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id_incidencia')
            ->get();

        $resumenConciliacion = $this->obtenerResumenConciliacion(
            $viaje,
            $establecimiento->id_establecimiento,
            $viaje->detallesViaje
        );

        return view('menu.logistica.recepcionViaje', compact(
            'viaje',
            'establecimiento',
            'incidencias',
            'resumenConciliacion'
        ));
    }

    /**
     * Recibe un paquete individual usando su código de rastreo.
     * La actualización del detalle y el nuevo movimiento son atómicos.
     */
    public function recepcionar(Request $request, int $id)
    {
        $datos = $request->validate([
            'codigo_rastreo' => ['required', 'string', 'max:50'],
            'estado_recepcion' => ['required', 'in:Recibido,Recibido con daño'],
            'observaciones_recepcion' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:estado_recepcion,Recibido con daño',
            ],
            'fecha_dispositivo' => ['nullable', 'date'],
        ], [
            'codigo_rastreo.required' => 'Ingresa el código de rastreo del paquete.',
            'estado_recepcion.in' => 'Selecciona un estado de recepción válido.',
            'observaciones_recepcion.required_if' => 'Describe el daño observado en el paquete.',
        ]);

        $fechaHoraRecepcion = $this->obtenerFechaHoraDespacho(
            $datos['fecha_dispositivo'] ?? null
        );

        if (!$fechaHoraRecepcion) {
            return back()->withErrors([
                'recepcion' => 'No fue posible obtener una fecha y hora válida desde internet ni desde el dispositivo.',
            ])->withInput();
        }

        $usuario = Auth::user();
        $codigoRastreo = trim($datos['codigo_rastreo']);

        $datosNotificacion = DB::transaction(function () use ($id, $datos, $fechaHoraRecepcion, $usuario, $codigoRastreo) {
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'codigo_rastreo' => 'Tu usuario de logística no tiene una sucursal asignada.',
                ]);
            }

            $viaje = ManifiestoViaje::where('id_viaje', $id)
                ->where('id_establecimiento_destino', $empleadoSucursal->id_establecimiento)
                ->where('estado_viaje', 'En Curso')
                ->lockForUpdate()
                ->first();

            if (!$viaje) {
                abort(404, 'El manifiesto no existe, no está en tránsito o no pertenece a tu sucursal.');
            }

            $encomienda = Encomienda::where('codigo_rastreo', $codigoRastreo)
                ->lockForUpdate()
                ->first();

            if (!$encomienda) {
                throw ValidationException::withMessages([
                    'codigo_rastreo' => 'El código ingresado no corresponde a una encomienda registrada.',
                ]);
            }

            $idSucursalEsperada = $viaje->tipo_viaje === 'Devolucion'
                ? $encomienda->id_establecimiento_origen
                : $encomienda->id_establecimiento_destino;

            if ((int) $idSucursalEsperada !== (int) $empleadoSucursal->id_establecimiento) {
                throw ValidationException::withMessages([
                    'codigo_rastreo' => $viaje->tipo_viaje === 'Devolucion'
                        ? 'La encomienda no pertenece originalmente a esta sucursal.'
                        : 'La encomienda no tiene esta sucursal como destino.',
                ]);
            }

            if ($viaje->tipo_viaje === 'Devolucion' && !$encomienda->fecha_devolucion_iniciada) {
                throw ValidationException::withMessages([
                    'codigo_rastreo' => 'La encomienda no tiene una devolución iniciada.',
                ]);
            }

            $detalle = DetalleViajeEncomienda::where('id_viaje', $viaje->id_viaje)
                ->where('id_encomienda', $encomienda->id_encomienda)
                ->lockForUpdate()
                ->first();

            if (!$detalle) {
                throw ValidationException::withMessages([
                    'codigo_rastreo' => 'Este paquete no pertenece al manifiesto seleccionado.',
                ]);
            }

            if (!in_array($detalle->estado_recepcion, [null, 'Pendiente'], true)) {
                throw ValidationException::withMessages([
                    'codigo_rastreo' => 'Este paquete ya fue recibido o ya tiene una incidencia de recepción registrada.',
                ]);
            }

            $ultimoMovimiento = HistorialMovimiento::where('id_encomienda', $encomienda->id_encomienda)
                ->orderByDesc('fecha_hora')
                ->orderByDesc('id_movimiento')
                ->lockForUpdate()
                ->first();

            if (
                !$ultimoMovimiento
                || $ultimoMovimiento->estado_fisico !== 'En Tránsito'
                || $ultimoMovimiento->id_establecimiento_actual !== null
            ) {
                throw ValidationException::withMessages([
                    'codigo_rastreo' => 'El último movimiento del paquete no indica que esté En Tránsito. No se registró la recepción.',
                ]);
            }

            DetalleViajeEncomienda::where('id_viaje', $viaje->id_viaje)
                ->where('id_encomienda', $encomienda->id_encomienda)
                ->update([
                    'estado_recepcion' => $datos['estado_recepcion'],
                    'fecha_recepcion' => $fechaHoraRecepcion,
                    'id_usuario_logistica_recepcion' => $usuario->id_usuario,
                    'observaciones_recepcion' => $datos['observaciones_recepcion'] ?? null,
                ]);

            HistorialMovimiento::create([
                'id_encomienda' => $encomienda->id_encomienda,
                'estado_fisico' => $viaje->tipo_viaje === 'Devolucion'
                    ? 'Devuelto a sucursal de origen'
                    : 'Ingresado',
                'id_usuario_gestor' => $usuario->id_usuario,
                'id_establecimiento_actual' => $empleadoSucursal->id_establecimiento,
                'fecha_hora' => $fechaHoraRecepcion->copy(),
            ]);

            // El paquete dañado sí fue recibido físicamente; se registra en destino y además se conserva la incidencia.
            if ($datos['estado_recepcion'] === 'Recibido con daño') {
                IncidenciaRecepcion::create([
                    'id_viaje' => $viaje->id_viaje,
                    'id_encomienda' => $encomienda->id_encomienda,
                    'codigo_rastreo_reportado' => $codigoRastreo,
                    'tipo_incidencia' => 'Dañado',
                    'observaciones' => $datos['observaciones_recepcion'],
                    'id_usuario_logistica_reporta' => $usuario->id_usuario,
                    'fecha_hora' => $fechaHoraRecepcion->copy(),
                ]);
            }

            // Se prepara la información del correo dentro de la transacción,
            // pero el envío se realiza únicamente después de confirmar los cambios.
            $encomienda->load('remitente.perfil');
            $viaje->load('sucursalDestino');

            return [
                'remitente' => $encomienda->remitente,
                'tipo_viaje' => $viaje->tipo_viaje,
                'codigo_rastreo' => $encomienda->codigo_rastreo,
                'sucursal_destino' => $viaje->sucursalDestino->nombre ?? 'sucursal destino',
                'fecha_recepcion' => $fechaHoraRecepcion->copy(),
                'estado_recepcion' => $datos['estado_recepcion'],
                'observaciones' => $datos['observaciones_recepcion'] ?? null,
            ];
        });

        if (($datosNotificacion['tipo_viaje'] ?? 'Normal') === 'Devolucion') {
            return redirect()
                ->route('logistica.viajes.entrantes.show', $id)
                ->with('success', "La devolución {$codigoRastreo} fue recibida en la sucursal de origen y quedó pendiente de entrega al remitente.");
        }

        $remitente = $datosNotificacion['remitente'];
        $perfilRemitente = $remitente ? $remitente->perfil : null;
        $nombreRemitente = trim(
            ($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? '')
        );
        $correoRemitente = trim((string) ($remitente->correo_electronico ?? ''));
        $falloNotificacion = false;

        if (!filter_var($correoRemitente, FILTER_VALIDATE_EMAIL)) {
            $falloNotificacion = true;
            logger()->warning('No se envió el correo de recepción porque el remitente no tiene un correo válido.', [
                'codigo_rastreo' => $codigoRastreo,
                'id_viaje' => $id,
            ]);
        } else {
            try {
                Mail::to($correoRemitente)->send(new EncomiendaRecibidaMail(
                    $nombreRemitente !== '' ? $nombreRemitente : 'Cliente',
                    $datosNotificacion['codigo_rastreo'],
                    $datosNotificacion['sucursal_destino'],
                    $datosNotificacion['fecha_recepcion'],
                    $datosNotificacion['estado_recepcion'] === 'Recibido con daño',
                    $datosNotificacion['observaciones']
                ));
            } catch (\Throwable $e) {
                $falloNotificacion = true;
                report($e);
            }
        }

        $respuesta = redirect()
            ->route('logistica.viajes.entrantes.show', $id)
            ->with('success', "El paquete {$codigoRastreo} fue registrado correctamente como {$datos['estado_recepcion']}.");

        if ($falloNotificacion) {
            $respuesta->with(
                'warning',
                'La recepción quedó registrada, pero no fue posible enviar el correo al remitente. Revisa la dirección y la configuración del correo.'
            );
        }

        return $respuesta;
    }

    /**
     * Registra faltantes o códigos que no coinciden con el manifiesto.
     * Un faltante permanece En Tránsito; un código ajeno no crea movimientos ni detalles de viaje.
     */
    public function registrarIncidencia(Request $request, int $id)
    {
        $datos = $request->validate([
            'tipo_incidencia' => ['required', 'in:Faltante,No coincide con manifiesto'],
            'codigo_rastreo_reportado' => ['required', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'fecha_dispositivo' => ['nullable', 'date'],
        ]);

        $fechaHoraIncidencia = $this->obtenerFechaHoraDespacho(
            $datos['fecha_dispositivo'] ?? null
        );

        if (!$fechaHoraIncidencia) {
            return back()->withErrors([
                'incidencia' => 'No fue posible obtener una fecha y hora válida desde internet ni desde el dispositivo.',
            ])->withInput();
        }

        $usuario = Auth::user();
        $codigoRastreo = trim($datos['codigo_rastreo_reportado']);

        DB::transaction(function () use ($id, $datos, $fechaHoraIncidencia, $usuario, $codigoRastreo) {
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'codigo_rastreo_reportado' => 'Tu usuario de logística no tiene una sucursal asignada.',
                ]);
            }

            $viaje = ManifiestoViaje::where('id_viaje', $id)
                ->where('id_establecimiento_destino', $empleadoSucursal->id_establecimiento)
                ->where('estado_viaje', 'En Curso')
                ->lockForUpdate()
                ->first();

            if (!$viaje) {
                abort(404, 'El manifiesto no existe, no está en tránsito o no pertenece a tu sucursal.');
            }

            $idEncomiendaIncidencia = null;

            if ($datos['tipo_incidencia'] === 'Faltante') {
                $encomienda = Encomienda::where('codigo_rastreo', $codigoRastreo)
                    ->lockForUpdate()
                    ->first();

                $idSucursalEsperada = $viaje->tipo_viaje === 'Devolucion'
                    ? $encomienda?->id_establecimiento_origen
                    : $encomienda?->id_establecimiento_destino;

                if (!$encomienda || (int) $idSucursalEsperada !== (int) $empleadoSucursal->id_establecimiento) {
                    throw ValidationException::withMessages([
                        'codigo_rastreo_reportado' => $viaje->tipo_viaje === 'Devolucion'
                            ? 'Para reportar un faltante debes indicar una encomienda que originalmente pertenezca a esta sucursal.'
                            : 'Para reportar un faltante debes indicar el código de un paquete cuyo destino sea esta sucursal.',
                    ]);
                }

                $detalle = DetalleViajeEncomienda::where('id_viaje', $viaje->id_viaje)
                    ->where('id_encomienda', $encomienda->id_encomienda)
                    ->lockForUpdate()
                    ->first();

                if (!$detalle) {
                    throw ValidationException::withMessages([
                        'codigo_rastreo_reportado' => 'El paquete que intentas reportar como faltante no pertenece a este manifiesto.',
                    ]);
                }

                if (!in_array($detalle->estado_recepcion, [null, 'Pendiente'], true)) {
                    throw ValidationException::withMessages([
                        'codigo_rastreo_reportado' => 'Este paquete ya fue recibido o ya tiene una incidencia registrada.',
                    ]);
                }

                $ultimoMovimiento = HistorialMovimiento::where('id_encomienda', $encomienda->id_encomienda)
                    ->orderByDesc('fecha_hora')
                    ->orderByDesc('id_movimiento')
                    ->lockForUpdate()
                    ->first();

                if (
                    !$ultimoMovimiento
                    || $ultimoMovimiento->estado_fisico !== 'En Tránsito'
                    || $ultimoMovimiento->id_establecimiento_actual !== null
                ) {
                    throw ValidationException::withMessages([
                        'codigo_rastreo_reportado' => 'El paquete no se encuentra En Tránsito; no puede reportarse como faltante en este viaje.',
                    ]);
                }

                $idEncomiendaIncidencia = $encomienda->id_encomienda;

                // El faltante no se marca como recibido: permanece en tránsito y no ingresa al inventario destino.
                DetalleViajeEncomienda::where('id_viaje', $viaje->id_viaje)
                    ->where('id_encomienda', $encomienda->id_encomienda)
                    ->update([
                        'estado_recepcion' => 'Faltante',
                        'observaciones_recepcion' => $datos['observaciones'] ?? 'Paquete reportado como faltante.',
                    ]);
            } else {
                $yaPertenece = DetalleViajeEncomienda::where('id_viaje', $viaje->id_viaje)
                    ->whereHas('encomienda', function ($query) use ($codigoRastreo) {
                        $query->where('codigo_rastreo', $codigoRastreo);
                    })
                    ->lockForUpdate()
                    ->exists();

                if ($yaPertenece) {
                    throw ValidationException::withMessages([
                        'codigo_rastreo_reportado' => 'Ese código sí pertenece al manifiesto. Registra su recepción o repórtalo como faltante.',
                    ]);
                }
            }

            $incidenciaDuplicada = IncidenciaRecepcion::where('id_viaje', $viaje->id_viaje)
                ->where('tipo_incidencia', $datos['tipo_incidencia'])
                ->where('codigo_rastreo_reportado', $codigoRastreo)
                ->exists();

            if ($incidenciaDuplicada) {
                throw ValidationException::withMessages([
                    'codigo_rastreo_reportado' => 'Esta incidencia ya fue registrada para el manifiesto.',
                ]);
            }

            IncidenciaRecepcion::create([
                'id_viaje' => $viaje->id_viaje,
                'id_encomienda' => $idEncomiendaIncidencia,
                'codigo_rastreo_reportado' => $codigoRastreo,
                'tipo_incidencia' => $datos['tipo_incidencia'],
                'observaciones' => $datos['observaciones'] ?? null,
                'id_usuario_logistica_reporta' => $usuario->id_usuario,
                'fecha_hora' => $fechaHoraIncidencia->copy(),
            ]);
        });

        return redirect()
            ->route('logistica.viajes.entrantes.show', $id)
            ->with('success', 'La incidencia fue registrada correctamente.');
    }


    /**
     * Finaliza un viaje desde la sucursal destino cuando cada paquete está recibido
     * o tiene una incidencia documentada que justifica su diferencia.
     */
    public function finalizarViaje(int $id)
    {
        $usuario = Auth::user();

        DB::transaction(function () use ($id, $usuario) {
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'conciliacion' => 'Tu usuario de logística no tiene una sucursal asignada.',
                ]);
            }

            $viaje = ManifiestoViaje::where('id_viaje', $id)
                ->where('id_establecimiento_destino', $empleadoSucursal->id_establecimiento)
                ->where('estado_viaje', 'En Curso')
                ->lockForUpdate()
                ->first();

            if (!$viaje) {
                abort(404, 'El manifiesto no existe, no está en curso o no pertenece a tu sucursal.');
            }

            $detalles = DetalleViajeEncomienda::where('id_viaje', $viaje->id_viaje)
                ->orderBy('id_encomienda')
                ->lockForUpdate()
                ->get();

            $resumen = $this->obtenerResumenConciliacion(
                $viaje,
                $empleadoSucursal->id_establecimiento,
                $detalles,
                true
            );

            if (!$resumen['puede_finalizar']) {
                throw ValidationException::withMessages([
                    'conciliacion' => $resumen['mensaje_bloqueo'],
                ]);
            }

            $viaje->estado_viaje = 'Finalizado';
            $viaje->save();
        });

        return redirect()
            ->route('logistica.viajes.entrantes.show', $id)
            ->with('success', "El manifiesto #{$id} fue finalizado. La conciliación quedó registrada correctamente.");
    }

    /**
     * Cancela un manifiesto que todavía no ha sido despachado.
     * No elimina detalles ni modifica movimientos: el estado Cancelado libera
     * las encomiendas de las consultas de reserva e inventario existentes.
     */
    public function cancelarViaje(int $id)
    {
        $usuario = Auth::user();

        $viaje = DB::transaction(function () use ($id, $usuario) {
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'cancelacion' => 'Tu usuario de logística no tiene una sucursal asignada.',
                ]);
            }

            $viaje = ManifiestoViaje::where('id_viaje', $id)
                ->where('id_establecimiento_origen', $empleadoSucursal->id_establecimiento)
                ->lockForUpdate()
                ->first();

            if (!$viaje) {
                abort(404, 'El manifiesto no existe o no pertenece a tu sucursal.');
            }

            if (
                $viaje->estado_viaje !== 'Programado'
                || $viaje->fecha_salida !== null
                || $viaje->id_usuario_logistica_despacho !== null
            ) {
                throw ValidationException::withMessages([
                    'cancelacion' => 'Solo se pueden cancelar viajes Programados que todavía no han sido despachados.',
                ]);
            }

            $viaje->estado_viaje = 'Cancelado';
            $viaje->save();

            return $viaje;
        });

        return redirect()
            ->route('logistica.viajes.index')
            ->with('success', "El manifiesto #{$viaje->id_viaje} fue cancelado. Sus paquetes quedaron liberados para una nueva asignación.");
    }

    /**
     * Calcula los totales de conciliación y verifica evidencias por paquete.
     * Los códigos que no coinciden con el manifiesto se cuentan aparte, porque
     * no forman parte de los paquetes enviados en ese manifiesto.
     */
    private function obtenerResumenConciliacion(
        ManifiestoViaje $viaje,
        int $idEstablecimientoDestino,
        $detalles = null,
        bool $bloquearMovimientos = false
    ): array {
        $detalles = $detalles ?: DetalleViajeEncomienda::where('id_viaje', $viaje->id_viaje)
            ->orderBy('id_encomienda')
            ->get();

        $incidenciasPorEncomienda = IncidenciaRecepcion::where('id_viaje', $viaje->id_viaje)
            ->whereNotNull('id_encomienda')
            ->get()
            ->groupBy('id_encomienda');

        $paquetesEnviados = $detalles->count();
        $recibidosCorrectamente = 0;
        $danados = 0;
        $faltantes = 0;
        $pendientes = 0;
        $paquetesConciliados = 0;
        $conciliacionValida = $paquetesEnviados > 0;

        foreach ($detalles as $detalle) {
            $incidenciasPaquete = $incidenciasPorEncomienda->get(
                $detalle->id_encomienda,
                collect()
            );

            $tieneIncidencia = function (string $tipo) use ($incidenciasPaquete): bool {
                return $incidenciasPaquete->contains(function ($incidencia) use ($tipo) {
                    return $incidencia->tipo_incidencia === $tipo;
                });
            };

            $consultaMovimiento = HistorialMovimiento::where('id_encomienda', $detalle->id_encomienda)
                ->orderByDesc('fecha_hora')
                ->orderByDesc('id_movimiento');

            if ($bloquearMovimientos) {
                $consultaMovimiento->lockForUpdate();
            }

            $ultimoMovimiento = $consultaMovimiento->first();

            $estadoFisicoEsperado = $viaje->tipo_viaje === 'Devolucion'
                ? 'Devuelto a sucursal de origen'
                : 'Ingresado';

            $movimientoEnDestino = $ultimoMovimiento
                && $ultimoMovimiento->estado_fisico === $estadoFisicoEsperado
                && (int) $ultimoMovimiento->id_establecimiento_actual === $idEstablecimientoDestino;

            $movimientoEnTransito = $ultimoMovimiento
                && $ultimoMovimiento->estado_fisico === 'En Tránsito'
                && $ultimoMovimiento->id_establecimiento_actual === null;

            if ($detalle->estado_recepcion === 'Recibido') {
                $recibidosCorrectamente++;

                if (
                    !$detalle->fecha_recepcion
                    || !$detalle->id_usuario_logistica_recepcion
                    || !$movimientoEnDestino
                ) {
                    $pendientes++;
                    $conciliacionValida = false;
                } else {
                    $paquetesConciliados++;
                }
            } elseif ($detalle->estado_recepcion === 'Recibido con daño') {
                $danados++;

                if (
                    !$detalle->fecha_recepcion
                    || !$detalle->id_usuario_logistica_recepcion
                    || !$movimientoEnDestino
                    || !$tieneIncidencia('Dañado')
                ) {
                    $pendientes++;
                    $conciliacionValida = false;
                } else {
                    $paquetesConciliados++;
                }
            } elseif ($detalle->estado_recepcion === 'Faltante') {
                $faltantes++;

                if (!$tieneIncidencia('Faltante') || !$movimientoEnTransito) {
                    $pendientes++;
                    $conciliacionValida = false;
                } else {
                    $paquetesConciliados++;
                }
            } else {
                $pendientes++;
                $conciliacionValida = false;
            }
        }

        $totalConciliado = $paquetesConciliados;
        $codigosNoCoincidentes = IncidenciaRecepcion::where('id_viaje', $viaje->id_viaje)
            ->where('tipo_incidencia', 'No coincide con manifiesto')
            ->count();

        $puedeFinalizar = $paquetesEnviados > 0
            && $pendientes === 0
            && $totalConciliado === $paquetesEnviados
            && $conciliacionValida;

        if ($paquetesEnviados === 0) {
            $mensajeBloqueo = 'No se puede finalizar un manifiesto sin paquetes.';
        } elseif ($pendientes > 0) {
            $mensajeBloqueo = "Hay {$pendientes} paquete(s) pendientes de recepción o con registros de conciliación incompletos.";
        } elseif (!$conciliacionValida) {
            $mensajeBloqueo = 'Hay paquetes cuya recepción o incidencia no tiene todos los registros requeridos. Revisa el historial antes de finalizar.';
        } else {
            $mensajeBloqueo = '';
        }

        return [
            'paquetes_enviados' => $paquetesEnviados,
            'recibidos_correctamente' => $recibidosCorrectamente,
            'danados' => $danados,
            'faltantes' => $faltantes,
            'total_conciliado' => $totalConciliado,
            'pendientes' => $pendientes,
            'codigos_no_coincidentes' => $codigosNoCoincidentes,
            'puede_finalizar' => $puedeFinalizar,
            'mensaje_bloqueo' => $mensajeBloqueo,
        ];
    }

    /**
     * Mantiene la misma prioridad de hora utilizada al registrar encomiendas:
     * hora de internet para El Salvador y fecha del dispositivo como respaldo.
     */
    private function obtenerFechaHoraDespacho(?string $fechaDispositivo): ?Carbon
    {
        $fechaHoraDespacho = null;

        try {
            $respuestaHora = Http::acceptJson()
                ->connectTimeout(1)
                ->timeout(2)
                ->get('https://timeapi.io/api/Time/current/zone', [
                    'timeZone' => 'America/El_Salvador',
                ]);

            $fechaHoraInternet = $respuestaHora->json('dateTime');
            $zonaHorariaInternet = $respuestaHora->json('timeZone');

            if (
                $respuestaHora->successful()
                && $zonaHorariaInternet === 'America/El_Salvador'
                && is_string($fechaHoraInternet)
                && $fechaHoraInternet !== ''
            ) {
                try {
                    $fechaHoraDespacho = Carbon::parse($fechaHoraInternet, 'America/El_Salvador');
                } catch (\Throwable $e) {
                    $fechaHoraDespacho = null;
                }
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $fechaHoraDespacho = null;
        }

        if (!$fechaHoraDespacho && is_string($fechaDispositivo) && $fechaDispositivo !== '') {
            try {
                $fechaHoraDespacho = Carbon::parse(
                    $fechaDispositivo,
                    'UTC'
                )->setTimezone('America/El_Salvador');
            } catch (\Throwable $e) {
                $fechaHoraDespacho = null;
            }
        }

        return $fechaHoraDespacho;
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
            ->whereNull('encomiendas.fecha_entrega_destinatario')
            ->whereNull('encomiendas.fecha_devolucion_iniciada')
            ->whereNotExists(function ($subQuery) {
                $subQuery->selectRaw('1')
                    ->from('detalle_viaje_encomiendas as detalle_viaje')
                    ->join('manifiestos_viaje as manifiesto', 'manifiesto.id_viaje', '=', 'detalle_viaje.id_viaje')
                    ->whereColumn('detalle_viaje.id_encomienda', 'encomiendas.id_encomienda')
                    ->whereIn('manifiesto.estado_viaje', ['Programado', 'En Curso'])
                    ->where(function ($recepcionQuery) {
                        $recepcionQuery->whereNull('detalle_viaje.estado_recepcion')
                            ->orWhereNotIn('detalle_viaje.estado_recepcion', ['Recibido', 'Recibido con daño']);
                    });
            });
    }
}
