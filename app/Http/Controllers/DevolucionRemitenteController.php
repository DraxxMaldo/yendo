<?php

namespace App\Http\Controllers;

use App\Mail\CodigoDevolucionRemitenteMail;
use App\Models\EmpleadoSucursal;
use App\Models\Encomienda;
use App\Models\HistorialMovimiento;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class DevolucionRemitenteController extends Controller
{
    /**
     * Lista únicamente las devoluciones recibidas en la sucursal del cajero.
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
            abort(403, 'Tu usuario de caja no tiene una sucursal asignada.');
        }

        $establecimiento = $empleadoSucursal->establecimiento;
        $buscar = trim($datos['buscar'] ?? '');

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
                'movimiento_actual.fecha_hora as fecha_recepcion_devolucion',
                'detalle_devolucion.estado_recepcion',
            ])
            ->with(['remitente.perfil', 'origen'])
            ->where('movimiento_actual.estado_fisico', 'Devuelto a sucursal de origen')
            ->where('movimiento_actual.id_establecimiento_actual', $establecimiento->id_establecimiento)
            ->where('manifiesto_devolucion.id_establecimiento_destino', $establecimiento->id_establecimiento)
            ->whereColumn('movimiento_actual.fecha_hora', 'detalle_devolucion.fecha_recepcion')
            ->whereNotNull('encomiendas.fecha_devolucion_iniciada')
            ->whereNull('encomiendas.fecha_entrega_remitente')
            ->whereNull('encomiendas.fecha_entrega_destinatario')
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where('encomiendas.codigo_rastreo', 'like', "%{$buscar}%");
            })
            ->distinct()
            ->orderByDesc('fecha_recepcion_devolucion')
            ->paginate(10)
            ->withQueryString();

        foreach ($devoluciones as $devolucion) {
            $correo = (string) optional($devolucion->remitente)->correo_electronico;
            $devolucion->setAttribute('correo_remitente_mascara', $this->enmascararCorreo($correo));
        }

        return view('menu.cajero.devolucionesRemitente.index', compact(
            'devoluciones',
            'establecimiento',
            'buscar'
        ));
    }

    /**
     * Envía un código temporal exclusivamente al correo registrado del remitente.
     */
    public function enviarCodigo(int $id)
    {
        $empleadoSucursal = EmpleadoSucursal::where('id_usuario', Auth::id())->first();

        if (!$empleadoSucursal) {
            abort(403, 'Tu usuario de caja no tiene una sucursal asignada.');
        }

        $encomienda = $this->buscarDevolucionPendiente($id, (int) $empleadoSucursal->id_establecimiento);
        $correo = strtolower(trim((string) optional($encomienda->remitente)->correo_electronico));

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors([
                'verificacion' => 'El remitente no tiene un correo electrónico válido registrado. No se puede verificar su identidad.',
            ]);
        }

        $clave = $this->claveVerificacion($encomienda, (int) Auth::id());
        $limiteEnvios = 'devolucion-remitente:envios:' . $clave . ':' . request()->ip();

        if (RateLimiter::tooManyAttempts($limiteEnvios, 3)) {
            return back()->withErrors([
                'verificacion' => 'Se solicitaron demasiados códigos para esta encomienda. Inténtalo más tarde.',
            ]);
        }

        RateLimiter::hit($limiteEnvios, 600);

        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($clave, [
            'hash' => Hash::make($codigo),
            'correo_hash' => hash('sha256', $correo),
        ], now()->addMinutes(10));

        try {
            $perfil = optional($encomienda->remitente)->perfil;
            $nombre = trim(($perfil->nombres ?? '') . ' ' . ($perfil->apellidos ?? ''));

            Mail::to($correo)->send(new CodigoDevolucionRemitenteMail(
                $nombre !== '' ? $nombre : 'Remitente',
                $encomienda->codigo_rastreo,
                $codigo
            ));
        } catch (\Throwable $e) {
            Cache::forget($clave);
            report($e);

            return back()->withErrors([
                'verificacion' => 'No fue posible enviar el código al correo registrado. La encomienda continúa pendiente y no se entregó.',
            ]);
        }

        RateLimiter::clear('devolucion-remitente:intentos:' . $clave . ':' . request()->ip());

        return redirect()
            ->route('devoluciones.remitente.index', ['buscar' => $encomienda->codigo_rastreo])
            ->with('codigo_devolucion_remitente_enviado', $encomienda->id_encomienda)
            ->with('success', 'Se envió un código de verificación al correo registrado del remitente. Tiene una vigencia de 10 minutos.');
    }

    /**
     * Verifica el código y registra la entrega al remitente de forma atómica.
     */
    public function confirmar(Request $request, int $id)
    {
        $datos = $request->validate([
            'codigo' => ['required', 'digits:6'],
            'fecha_dispositivo' => ['nullable', 'date'],
        ]);

        $empleadoSucursal = EmpleadoSucursal::where('id_usuario', Auth::id())->first();

        if (!$empleadoSucursal) {
            abort(403, 'Tu usuario de caja no tiene una sucursal asignada.');
        }

        $encomienda = $this->buscarDevolucionPendiente($id, (int) $empleadoSucursal->id_establecimiento);
        $correo = strtolower(trim((string) optional($encomienda->remitente)->correo_electronico));

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors([
                'verificacion' => 'El correo registrado del remitente no es válido. No se puede completar la entrega.',
            ]);
        }

        $clave = $this->claveVerificacion($encomienda, (int) Auth::id());
        $limiteIntentos = 'devolucion-remitente:intentos:' . $clave . ':' . request()->ip();

        if (RateLimiter::tooManyAttempts($limiteIntentos, 5)) {
            return back()->withErrors([
                'verificacion' => 'Se superó el número de intentos. Solicita un nuevo código más tarde.',
            ]);
        }

        $verificacion = Cache::get($clave);

        if (
            !$verificacion
            || !hash_equals((string) ($verificacion['correo_hash'] ?? ''), hash('sha256', $correo))
        ) {
            return back()->withErrors([
                'verificacion' => 'El código expiró o ya no es válido. Solicita uno nuevo.',
            ]);
        }

        RateLimiter::hit($limiteIntentos, 600);

        if (!Hash::check($datos['codigo'], $verificacion['hash'] ?? '')) {
            return back()
                ->withErrors(['verificacion' => 'El código ingresado es incorrecto.'])
                ->with('codigo_devolucion_remitente_enviado', $id)
                ->withInput();
        }

        $fechaHoraEntrega = $this->obtenerFechaHoraEntrega($datos['fecha_dispositivo'] ?? null);

        if (!$fechaHoraEntrega) {
            return back()
                ->withErrors(['verificacion' => 'No fue posible obtener una fecha y hora válida. Comprueba el reloj e inténtalo nuevamente.'])
                ->with('codigo_devolucion_remitente_enviado', $id)
                ->withInput();
        }

        $usuario = Auth::user();

        DB::transaction(function () use ($id, $usuario, $fechaHoraEntrega, $empleadoSucursal) {
            $asignacion = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->lockForUpdate()
                ->first();

            if (!$asignacion || (int) $asignacion->id_establecimiento !== (int) $empleadoSucursal->id_establecimiento) {
                throw ValidationException::withMessages([
                    'verificacion' => 'Tu asignación de sucursal cambió. Actualiza la pantalla e inténtalo nuevamente.',
                ]);
            }

            $encomienda = Encomienda::where('id_encomienda', $id)
                ->where('id_establecimiento_origen', $asignacion->id_establecimiento)
                ->lockForUpdate()
                ->first();

            if (!$encomienda) {
                abort(404, 'La encomienda no pertenece a tu sucursal.');
            }

            if ($encomienda->fecha_entrega_remitente !== null) {
                throw ValidationException::withMessages([
                    'verificacion' => 'Esta encomienda ya fue entregada al remitente.',
                ]);
            }

            if (
                $encomienda->fecha_devolucion_iniciada === null
                || $encomienda->fecha_entrega_destinatario !== null
            ) {
                throw ValidationException::withMessages([
                    'verificacion' => 'La encomienda no cumple las condiciones para entregarse al remitente.',
                ]);
            }

            $ultimoMovimiento = HistorialMovimiento::where('id_encomienda', $encomienda->id_encomienda)
                ->orderByDesc('fecha_hora')
                ->orderByDesc('id_movimiento')
                ->lockForUpdate()
                ->first();

            if (
                !$ultimoMovimiento
                || $ultimoMovimiento->estado_fisico !== 'Devuelto a sucursal de origen'
                || (int) $ultimoMovimiento->id_establecimiento_actual !== (int) $asignacion->id_establecimiento
            ) {
                throw ValidationException::withMessages([
                    'verificacion' => 'La encomienda no se encuentra recibida físicamente en tu sucursal.',
                ]);
            }

            $encomienda->fecha_entrega_remitente = $fechaHoraEntrega;
            $encomienda->id_usuario_entrega_remitente = $usuario->id_usuario;
            $encomienda->save();

            HistorialMovimiento::create([
                'id_encomienda' => $encomienda->id_encomienda,
                'estado_fisico' => 'Devuelto al remitente',
                'id_usuario_gestor' => $usuario->id_usuario,
                'id_establecimiento_actual' => $asignacion->id_establecimiento,
                'fecha_hora' => $fechaHoraEntrega->copy(),
            ]);
        });

        Cache::forget($clave);
        RateLimiter::clear($limiteIntentos);

        return redirect()
            ->route('devoluciones.remitente.index')
            ->with('success', 'La encomienda fue entregada al remitente. El movimiento quedó registrado en el seguimiento.');
    }

    /**
     * Recupera una devolución pendiente solo si su último movimiento confirma
     * que ya fue recibida en la sucursal de origen asignada al cajero.
     */
    private function buscarDevolucionPendiente(int $id, int $idSucursal): Encomienda
    {
        $encomienda = Encomienda::with(['remitente.perfil', 'origen'])
            ->where('id_encomienda', $id)
            ->where('id_establecimiento_origen', $idSucursal)
            ->whereNotNull('fecha_devolucion_iniciada')
            ->whereNull('fecha_entrega_remitente')
            ->whereNull('fecha_entrega_destinatario')
            ->firstOrFail();

        $ultimoMovimiento = HistorialMovimiento::where('id_encomienda', $id)
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id_movimiento')
            ->first();

        if (
            !$ultimoMovimiento
            || $ultimoMovimiento->estado_fisico !== 'Devuelto a sucursal de origen'
            || (int) $ultimoMovimiento->id_establecimiento_actual !== $idSucursal
        ) {
            abort(404, 'La encomienda todavía no está recibida en esta sucursal.');
        }

        return $encomienda;
    }

    private function claveVerificacion(Encomienda $encomienda, int $idCajero): string
    {
        return 'devolucion-remitente:codigo:'
            . $encomienda->id_encomienda . ':'
            . $encomienda->id_usuario_remitente . ':'
            . $idCajero;
    }

    private function enmascararCorreo(string $correo): string
    {
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return 'Correo no disponible';
        }

        [$usuario, $dominio] = explode('@', $correo, 2);
        $visible = substr($usuario, 0, 1);

        return $visible . str_repeat('*', max(3, strlen($usuario) - 1)) . '@' . $dominio;
    }

    /**
     * Hora de internet de El Salvador como fuente principal y dispositivo como respaldo.
     */
    private function obtenerFechaHoraEntrega(?string $fechaDispositivo): ?Carbon
    {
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
                return Carbon::parse($fechaHoraInternet, 'America/El_Salvador');
            }
        } catch (\Throwable $e) {
            // Se utiliza la fecha del dispositivo como respaldo.
        }

        if (is_string($fechaDispositivo) && $fechaDispositivo !== '') {
            try {
                return Carbon::parse($fechaDispositivo, 'UTC')->setTimezone('America/El_Salvador');
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }
}
