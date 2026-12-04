<?php

namespace App\Http\Controllers;

use App\Models\DetalleViajeEncomienda;
use App\Models\EmpleadoSucursal;
use App\Models\Encomienda;
use App\Models\HistorialMovimiento;
use App\Models\TransaccionPaquete;
use App\Mail\EncomiendaEntregadaMail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class EntregaEncomiendaController extends Controller
{
    /**
     * Muestra únicamente las encomiendas pendientes de retiro en la sucursal
     * asignada al cajero autenticado.
     */
    public function index(Request $request)
    {
        $datos = $request->validate([
            'buscar' => ['nullable', 'string', 'max:50'],
        ]);

        $empleadoSucursal = EmpleadoSucursal::with('establecimiento')
            ->where('id_usuario', Auth::id())
            ->first();

        if (!$empleadoSucursal || !$empleadoSucursal->establecimiento) {
            abort(403, 'Tu usuario de caja no tiene una sucursal asignada. Contacta al administrador.');
        }

        $establecimiento = $empleadoSucursal->establecimiento;
        $buscar = trim($datos['buscar'] ?? '');

        // La encomienda debe tener como último movimiento una recepción física
        // en la misma sucursal que tiene asignada el cajero.
        $consultaBase = Encomienda::query()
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
                'movimiento_actual.fecha_hora as fecha_recepcion_destino',
            ])
            ->with([
                'remitente.perfil',
                'origen',
                'destino',
                'tipoEnvio',
                'transaccionesPaquete',
            ])
            ->where('encomiendas.id_establecimiento_destino', $establecimiento->id_establecimiento)
            ->whereNull('encomiendas.fecha_entrega_destinatario')
            ->where('movimiento_actual.estado_fisico', 'Ingresado')
            ->where('movimiento_actual.id_establecimiento_actual', $establecimiento->id_establecimiento)
            // No ofrecer una encomienda que esté reservada para otro viaje activo.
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

        if ($buscar !== '') {
            $consultaBase->where('encomiendas.codigo_rastreo', 'like', "%{$buscar}%");
        }

        // Las pendientes de retiro no incluyen las que ya tienen una devolución iniciada.
        $encomiendas = (clone $consultaBase)
            ->whereNull('encomiendas.fecha_devolucion_iniciada')
            ->orderByDesc('movimiento_actual.fecha_hora')
            ->orderByDesc('encomiendas.fecha_ingreso')
            ->paginate(10)
            ->withQueryString();

        // Se muestran por separado las devoluciones iniciadas que todavía esperan traslado.
        $devolucionesIniciadas = (clone $consultaBase)
            ->whereNotNull('encomiendas.fecha_devolucion_iniciada')
            ->with('usuarioInicioDevolucion.perfil')
            ->orderByDesc('encomiendas.fecha_devolucion_iniciada')
            ->get();

        $hoy = Carbon::now('America/El_Salvador')->startOfDay();

        foreach ($encomiendas as $encomienda) {
            $encomienda->setAttribute(
                'dias_en_sucursal',
                max(0, (int) Carbon::parse($encomienda->fecha_recepcion_destino)
                    ->startOfDay()->diffInDays($hoy))
            );
        }

        foreach ($devolucionesIniciadas as $devolucion) {
            $devolucion->setAttribute(
                'dias_en_sucursal',
                max(0, (int) Carbon::parse($devolucion->fecha_recepcion_destino)
                    ->startOfDay()->diffInDays($hoy))
            );
        }

        // Preparar el desglose que verá caja. En encomiendas antiguas se conserva
        // el importe histórico y se deriva la tarifa solo para mostrar el cobro esperado.
        foreach ($encomiendas as $encomienda) {
            $transaccionInicial = $encomienda->transaccionesPaquete
                ->firstWhere('tipo_transaccion', 'Cobro remitente')
                ?: $encomienda->transaccionesPaquete->first();

            if (!$transaccionInicial) {
                $encomienda->setAttribute('desglose_financiero_entrega', null);
                continue;
            }

            $esRegistroConDesglose = $transaccionInicial->tipo_transaccion === 'Cobro remitente';
            $valorContraentrega = $encomienda->es_pago_contraentrega
                ? ($esRegistroConDesglose && $transaccionInicial->valor_contraentrega !== null
                    ? (float) $transaccionInicial->valor_contraentrega
                    : (float) $encomienda->valor_declarado_producto)
                : 0.0;

            $tarifaRemitente = $esRegistroConDesglose && $transaccionInicial->tarifa_remitente !== null
                ? (float) $transaccionInicial->tarifa_remitente
                : max(0, (float) $transaccionInicial->monto - $valorContraentrega);

            $tarifaDestinatario = $esRegistroConDesglose && $transaccionInicial->tarifa_destinatario !== null
                ? (float) $transaccionInicial->tarifa_destinatario
                : $tarifaRemitente;

            $encomienda->setAttribute('desglose_financiero_entrega', [
                'tarifa_remitente' => $tarifaRemitente,
                'tarifa_destinatario' => $tarifaDestinatario,
                'valor_contraentrega' => $valorContraentrega,
                'monto_cobrar' => $tarifaDestinatario + $valorContraentrega,
                'comision_sucursal' => $tarifaDestinatario,
                'remuneracion_remitente' => $encomienda->es_pago_contraentrega
                    ? $valorContraentrega + $tarifaRemitente
                    : $tarifaRemitente,
            ]);
        }

        return view('menu.cajero.entregas.index', compact(
            'encomiendas',
            'devolucionesIniciadas',
            'establecimiento',
            'buscar'
        ));
    }

    /**
     * Inicia manualmente la devolución de una encomienda pendiente de retiro.
     * La encomienda permanece en la sucursal y no se agrega un movimiento público.
     */
    public function iniciarDevolucion(Request $request, int $id)
    {
        $datos = $request->validate([
            'confirmacion_devolucion' => ['required', 'accepted'],
            'fecha_dispositivo' => ['nullable', 'date'],
        ], [
            'confirmacion_devolucion.accepted' => 'Debes confirmar que deseas iniciar la devolución.',
        ]);

        $fechaHoraInicio = $this->obtenerFechaHoraEntrega(
            $datos['fecha_dispositivo'] ?? null
        );

        if (!$fechaHoraInicio) {
            return back()
                ->withErrors([
                    'devolucion' => 'No fue posible obtener una fecha y hora válida desde internet ni desde el dispositivo. Comprueba el reloj e inténtalo nuevamente.',
                ])
                ->withInput();
        }

        DB::transaction(function () use ($id, $fechaHoraInicio) {
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', Auth::id())
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'devolucion' => 'Tu usuario no tiene una sucursal asignada.',
                ]);
            }

            $encomienda = Encomienda::where('id_encomienda', $id)
                ->where('id_establecimiento_destino', $empleadoSucursal->id_establecimiento)
                ->lockForUpdate()
                ->first();

            if (!$encomienda) {
                abort(404, 'La encomienda no existe o no pertenece a tu sucursal.');
            }

            if ($encomienda->fecha_entrega_destinatario !== null) {
                throw ValidationException::withMessages([
                    'devolucion' => 'Esta encomienda ya fue entregada al destinatario y no puede devolverse por este flujo.',
                ]);
            }

            if ($encomienda->fecha_devolucion_iniciada !== null) {
                throw ValidationException::withMessages([
                    'devolucion' => 'La devolución de esta encomienda ya fue iniciada.',
                ]);
            }

            $ultimoMovimiento = HistorialMovimiento::where('id_encomienda', $encomienda->id_encomienda)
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
                    'devolucion' => 'La encomienda ya no se encuentra físicamente disponible en tu sucursal.',
                ]);
            }

            $reservadoEnViaje = DetalleViajeEncomienda::where('id_encomienda', $encomienda->id_encomienda)
                ->whereHas('viaje', function ($query) {
                    $query->whereIn('estado_viaje', ['Programado', 'En Curso']);
                })
                ->where(function ($recepcionQuery) {
                    $recepcionQuery->whereNull('detalle_viaje_encomiendas.estado_recepcion')
                        ->orWhereNotIn('detalle_viaje_encomiendas.estado_recepcion', ['Recibido', 'Recibido con daño']);
                })
                ->exists();

            if ($reservadoEnViaje) {
                throw ValidationException::withMessages([
                    'devolucion' => 'La encomienda está reservada en un viaje activo y no puede iniciar una devolución desde esta pantalla.',
                ]);
            }

            $encomienda->fecha_devolucion_iniciada = $fechaHoraInicio;
            $encomienda->id_usuario_devolucion_iniciada = Auth::id();
            $encomienda->save();
        });

        return redirect()
            ->route('entregas.index')
            ->with('success', 'La devolución fue iniciada. La encomienda permanece en esta sucursal y ya no puede entregarse al destinatario.');
    }

    /**
     * Confirma el cobro al destinatario y la entrega física en una sola
     * transacción, dejando registrada la base de remuneración futura.
     */
    public function confirmar(Request $request, int $id)
    {
        $datos = $request->validate([
            'confirmacion_pago' => ['required', 'accepted'],
            'fecha_dispositivo' => ['nullable', 'date'],
        ], [
            'confirmacion_pago.accepted' => 'Debes confirmar que recibiste el importe indicado antes de entregar la encomienda.',
        ]);

        $fechaHoraEntrega = $this->obtenerFechaHoraEntrega(
            $datos['fecha_dispositivo'] ?? null
        );

        if (!$fechaHoraEntrega) {
            return back()
                ->withErrors([
                    'entrega' => 'No fue posible obtener una fecha y hora válida desde internet ni desde el dispositivo. Comprueba el reloj e inténtalo nuevamente.',
                ])
                ->withInput();
        }

        $usuario = Auth::user();

        $datosNotificacion = DB::transaction(function () use ($id, $usuario, $fechaHoraEntrega) {
            // Bloquear la asignación para determinar de forma segura la sucursal del cajero.
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$empleadoSucursal) {
                throw ValidationException::withMessages([
                    'entrega' => 'Tu usuario de caja no tiene una sucursal asignada.',
                ]);
            }

            // Solo se permite operar sobre encomiendas cuyo destino sea esta sucursal.
            $encomienda = Encomienda::where('id_encomienda', $id)
                ->where('id_establecimiento_destino', $empleadoSucursal->id_establecimiento)
                ->lockForUpdate()
                ->first();

            if (!$encomienda) {
                abort(404, 'La encomienda no existe o no pertenece a tu sucursal.');
            }

            if ($encomienda->fecha_entrega_destinatario !== null) {
                throw ValidationException::withMessages([
                    'entrega' => 'Esta encomienda ya fue entregada al destinatario.',
                ]);
            }

            if ($encomienda->fecha_devolucion_iniciada !== null) {
                throw ValidationException::withMessages([
                    'entrega' => 'Esta encomienda tiene una devolución iniciada y ya no puede entregarse al destinatario.',
                ]);
            }

            // Comprobar nuevamente el último movimiento dentro de la transacción.
            $ultimoMovimiento = HistorialMovimiento::where('id_encomienda', $encomienda->id_encomienda)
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
                    'entrega' => 'La encomienda no se encuentra disponible físicamente en tu sucursal.',
                ]);
            }

            // Evitar entregar un paquete que ya esté reservado para otro viaje activo.
            $reservadoEnViaje = DetalleViajeEncomienda::where('id_encomienda', $encomienda->id_encomienda)
                ->whereHas('viaje', function ($query) {
                    $query->whereIn('estado_viaje', ['Programado', 'En Curso']);
                })
                ->where(function ($recepcionQuery) {
                    $recepcionQuery->whereNull('estado_recepcion')
                        ->orWhereNotIn('estado_recepcion', ['Recibido', 'Recibido con daño']);
                })
                ->exists();

            if ($reservadoEnViaje) {
                throw ValidationException::withMessages([
                    'entrega' => 'La encomienda está reservada en un viaje activo y no puede entregarse todavía.',
                ]);
            }

            // Buscar primero el registro de la tarifa inicial con el nuevo formato.
            // Si es una encomienda histórica, se conserva su transacción original sin modificarla.
            $transaccionInicial = TransaccionPaquete::where('id_encomienda', $encomienda->id_encomienda)
                ->where('tipo_transaccion', 'Cobro remitente')
                ->lockForUpdate()
                ->first();

            $esRegistroConDesglose = $transaccionInicial !== null;

            if (!$transaccionInicial) {
                $transaccionInicial = TransaccionPaquete::where('id_encomienda', $encomienda->id_encomienda)
                    ->orderBy('id_transaccion')
                    ->lockForUpdate()
                    ->first();
            }

            if (!$transaccionInicial) {
                throw ValidationException::withMessages([
                    'entrega' => 'No se encontró el importe inicial de esta encomienda. No se puede confirmar la entrega hasta revisar su registro.',
                ]);
            }

            // Impedir un segundo cobro de destino incluso si se reintenta la petición.
            $cobroDestinoExistente = TransaccionPaquete::where('id_encomienda', $encomienda->id_encomienda)
                ->where('tipo_transaccion', 'Cobro destinatario')
                ->lockForUpdate()
                ->exists();

            if ($cobroDestinoExistente) {
                throw ValidationException::withMessages([
                    'entrega' => 'Ya existe un cobro registrado al destinatario para esta encomienda. No se realizará otro cobro.',
                ]);
            }

            $valorContraentrega = $encomienda->es_pago_contraentrega
                ? ($esRegistroConDesglose && $transaccionInicial->valor_contraentrega !== null
                    ? (float) $transaccionInicial->valor_contraentrega
                    : (float) $encomienda->valor_declarado_producto)
                : 0.0;

            $tarifaRemitente = $esRegistroConDesglose && $transaccionInicial->tarifa_remitente !== null
                ? (float) $transaccionInicial->tarifa_remitente
                : max(0, (float) $transaccionInicial->monto - $valorContraentrega);

            $tarifaDestinatario = $esRegistroConDesglose && $transaccionInicial->tarifa_destinatario !== null
                ? (float) $transaccionInicial->tarifa_destinatario
                : $tarifaRemitente;

            $montoCobradoDestinatario = $tarifaDestinatario + $valorContraentrega;
            $remuneracionRemitente = $encomienda->es_pago_contraentrega
                ? $valorContraentrega + $tarifaRemitente
                : $tarifaRemitente;

            $conceptoDestino = DB::table('conceptos_financieros')
                ->where('nombre_concepto', 'Cobro al destinatario')
                ->where('tipo_movimiento', 'Ingreso')
                ->first();

            $idConceptoDestino = $conceptoDestino
                ? $conceptoDestino->id_concepto
                : DB::table('conceptos_financieros')->insertGetId([
                    'nombre_concepto' => 'Cobro al destinatario',
                    'tipo_movimiento' => 'Ingreso',
                ]);

            // Registrar en una transacción independiente lo recibido en la sucursal destino.
            // La remuneración y comisión quedan preparadas como datos; no se pagan aquí.
            TransaccionPaquete::create([
                'id_encomienda' => $encomienda->id_encomienda,
                'id_concepto' => $idConceptoDestino,
                'monto' => $montoCobradoDestinatario,
                'fecha_transaccion' => $fechaHoraEntrega,
                'id_usuario_cajero' => $usuario->id_usuario,
                'tipo_transaccion' => 'Cobro destinatario',
                'tarifa_remitente' => $tarifaRemitente,
                'tarifa_destinatario' => $tarifaDestinatario,
                'valor_contraentrega' => $valorContraentrega,
                'remuneracion_remitente' => $remuneracionRemitente,
                'estado_remuneracion' => 'Pendiente',
                'comision_sucursal' => $tarifaDestinatario,
                'id_establecimiento' => $empleadoSucursal->id_establecimiento,
            ]);

            $encomienda->fecha_entrega_destinatario = $fechaHoraEntrega;
            $encomienda->id_usuario_entrega_destinatario = $usuario->id_usuario;
            $encomienda->save();

            // El historial es append-only: se agrega el evento final sin modificar
            // los movimientos anteriores. La sucursal actual es donde se entrega.
            HistorialMovimiento::create([
                'id_encomienda' => $encomienda->id_encomienda,
                'estado_fisico' => 'Entregado al destinatario',
                'id_usuario_gestor' => $usuario->id_usuario,
                'id_establecimiento_actual' => $empleadoSucursal->id_establecimiento,
                'fecha_hora' => $fechaHoraEntrega->copy(),
            ]);

            // Preparar datos del correo dentro de la transacción; el envío ocurre
            // después del commit para que un fallo de correo nunca revierta la entrega.
            $encomienda->load(['remitente.perfil', 'destino']);
            $perfilRemitente = $encomienda->remitente->perfil ?? null;

            return [
                'correo_remitente' => $encomienda->remitente->correo_electronico ?? null,
                'nombre_remitente' => trim(
                    ($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? '')
                ),
                'codigo_rastreo' => $encomienda->codigo_rastreo,
                'nombre_sucursal_destino' => $encomienda->destino->nombre ?? 'sucursal destino',
                'fecha_entrega' => $fechaHoraEntrega->copy(),
            ];
        });

        $falloNotificacion = false;
        $correoRemitente = trim((string) ($datosNotificacion['correo_remitente'] ?? ''));

        if (!filter_var($correoRemitente, FILTER_VALIDATE_EMAIL)) {
            $falloNotificacion = true;
            logger()->warning('No se envió el correo de entrega porque el remitente no tiene un correo válido.', [
                'codigo_rastreo' => $datosNotificacion['codigo_rastreo'],
            ]);
        } else {
            try {
                Mail::to($correoRemitente)->send(new EncomiendaEntregadaMail(
                    $datosNotificacion['nombre_remitente'] !== ''
                        ? $datosNotificacion['nombre_remitente']
                        : 'Cliente',
                    $datosNotificacion['codigo_rastreo'],
                    $datosNotificacion['nombre_sucursal_destino'],
                    $datosNotificacion['fecha_entrega']
                ));
            } catch (\Throwable $e) {
                $falloNotificacion = true;
                report($e);
            }
        }

        $respuesta = redirect()
            ->route('entregas.index')
            ->with('success', 'La entrega fue confirmada correctamente. El movimiento quedó registrado en el seguimiento.');

        if ($falloNotificacion) {
            $respuesta->with(
                'warning',
                'La entrega quedó registrada, pero no fue posible enviar el correo al remitente. Revisa la dirección y la configuración del correo.'
            );
        }

        return $respuesta;
    }

    /**
     * Mantiene la regla de Yendo: hora de internet de El Salvador primero y
     * hora enviada por el dispositivo como respaldo.
     */
    private function obtenerFechaHoraEntrega(?string $fechaDispositivo): ?Carbon
    {
        $fechaHoraEntrega = null;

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
                    $fechaHoraEntrega = Carbon::parse($fechaHoraInternet, 'America/El_Salvador');
                } catch (\Throwable $e) {
                    $fechaHoraEntrega = null;
                }
            }
        } catch (\Throwable $e) {
            $fechaHoraEntrega = null;
        }

        if (!$fechaHoraEntrega && is_string($fechaDispositivo) && $fechaDispositivo !== '') {
            try {
                $fechaHoraEntrega = Carbon::parse(
                    $fechaDispositivo,
                    'UTC'
                )->setTimezone('America/El_Salvador');
            } catch (\Throwable $e) {
                $fechaHoraEntrega = null;
            }
        }

        return $fechaHoraEntrega;
    }
}
