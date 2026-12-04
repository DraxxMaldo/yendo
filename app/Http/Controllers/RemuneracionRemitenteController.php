<?php

namespace App\Http\Controllers;

use App\Mail\CodigoRemuneracionMail;
use App\Models\EmpleadoSucursal;
use App\Models\Encomienda;
use App\Models\HistorialMovimiento;
use App\Models\TransaccionPaquete;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class RemuneracionRemitenteController extends Controller
{
    /**
     * Pantalla principal: solo muestra encomiendas elegibles para la sucursal del cajero.
     */
    public function index(Request $request)
    {
        $empleadoSucursal = $this->obtenerAsignacionCajero();
        $buscar = trim((string) $request->query('buscar', ''));
        $remitente = trim((string) $request->query('remitente', ''));

        $consulta = $this->consultaElegibles((int) $empleadoSucursal->id_establecimiento);
        $pendientes = (clone $consulta)->count();

        $encomiendas = $consulta
            ->with(['remitente.perfil', 'origen', 'destino'])
            ->addSelect([
                'monto_remuneracion' => TransaccionPaquete::select('remuneracion_remitente')
                    ->whereColumn('transacciones_paquetes.id_encomienda', 'encomiendas.id_encomienda')
                    ->where('tipo_transaccion', 'Cobro destinatario')
                    ->where('id_establecimiento', $empleadoSucursal->id_establecimiento)
                    ->orderByDesc('id_transaccion')
                    ->limit(1),
            ])
            ->when($buscar !== '', function ($query) use ($buscar) {
                $query->where('encomiendas.codigo_rastreo', 'like', "%{$buscar}%");
            })
            ->when($remitente !== '', function ($query) use ($remitente) {
                $query->whereHas('remitente', function ($usuarioQuery) use ($remitente) {
                    $usuarioQuery->where('correo_electronico', 'like', "%{$remitente}%")
                        ->orWhereHas('perfil', function ($perfilQuery) use ($remitente) {
                            $perfilQuery->where('nombres', 'like', "%{$remitente}%")
                                ->orWhere('apellidos', 'like', "%{$remitente}%");
                        });
                });
            })
            ->orderByDesc('encomiendas.fecha_entrega_destinatario')
            ->orderByDesc('encomiendas.id_encomienda')
            ->paginate(10)
            ->withQueryString();

        return view('menu.cajero.remuneraciones.index', [
            'encomiendas' => $encomiendas,
            'pendientes' => $pendientes,
            'buscar' => $buscar,
            'remitente' => $remitente,
            'establecimiento' => $empleadoSucursal->establecimiento,
        ]);
    }

    /**
     * Busca por código y devuelve el detalle únicamente si puede remunerarse en esta sucursal.
     */
    public function buscar(Request $request)
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
        ]);

        $empleadoSucursal = $this->obtenerAsignacionCajero();
        $encomienda = Encomienda::where('codigo_rastreo', trim($datos['codigo']))
            ->with(['remitente.perfil', 'origen', 'destino', 'tipoEnvio'])
            ->first();

        if (!$encomienda) {
            return response()->json(['message' => 'No encontramos una encomienda con ese código. Verifica que esté escrito correctamente.'], 404);
        }

        $motivo = $this->motivoNoElegible($encomienda, (int) $empleadoSucursal->id_establecimiento);

        if ($motivo !== null) {
            return response()->json(['message' => $motivo], 422);
        }

        $transaccionRemuneracion = TransaccionPaquete::where('id_encomienda', $encomienda->id_encomienda)
            ->where('tipo_transaccion', 'Cobro destinatario')
            ->orderByDesc('id_transaccion')
            ->first();

        $transaccionInicial = TransaccionPaquete::where('id_encomienda', $encomienda->id_encomienda)
            ->where('tipo_transaccion', 'Cobro remitente')
            ->orderBy('id_transaccion')
            ->first();

        $movimientos = HistorialMovimiento::where('id_encomienda', $encomienda->id_encomienda)
            ->with(['establecimiento', 'gestor.perfil'])
            ->orderBy('fecha_hora')
            ->orderBy('id_movimiento')
            ->get()
            ->map(function ($movimiento) {
                $perfil = optional($movimiento->gestor)->perfil;
                $nombreGestor = trim(($perfil->nombres ?? '') . ' ' . ($perfil->apellidos ?? ''));

                return [
                    'estado' => $movimiento->estado_fisico,
                    'fecha' => optional($movimiento->fecha_hora)->format('d/m/Y H:i'),
                    'sucursal' => optional($movimiento->establecimiento)->nombre ?? 'No indicada',
                    'responsable' => $nombreGestor !== '' ? $nombreGestor : 'No disponible',
                ];
            })->values();

        $perfilRemitente = optional($encomienda->remitente)->perfil;
        $nombreRemitente = trim(($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? ''));

        return response()->json([
            'id' => (int) $encomienda->id_encomienda,
            'codigo' => $encomienda->codigo_rastreo,
            'remitente' => [
                'id' => (int) $encomienda->id_usuario_remitente,
                'nombre' => $nombreRemitente !== '' ? $nombreRemitente : 'Nombre no disponible',
                'correo' => optional($encomienda->remitente)->correo_electronico ?? 'No disponible',
            ],
            'encomienda' => [
                'fecha_registro' => optional($encomienda->fecha_ingreso)->format('d/m/Y H:i') ?? 'No disponible',
                'origen' => optional($encomienda->origen)->nombre ?? 'No disponible',
                'destino' => optional($encomienda->destino)->nombre ?? 'No disponible',
                'tipo_envio' => optional($encomienda->tipoEnvio)->nombre_tipo ?? 'No disponible',
                'valor_declarado' => number_format((float) $encomienda->valor_declarado_producto, 2, '.', ''),
                'contraentrega' => $encomienda->es_pago_contraentrega ? 'Sí' : 'No',
            ],
            'finanzas' => [
                'tarifa_inicial' => $transaccionInicial && $transaccionInicial->tarifa_remitente !== null
                    ? number_format((float) $transaccionInicial->tarifa_remitente, 2, '.', '')
                    : null,
                'valor_contraentrega' => $transaccionRemuneracion->valor_contraentrega !== null
                    ? number_format((float) $transaccionRemuneracion->valor_contraentrega, 2, '.', '')
                    : null,
                'remuneracion' => number_format((float) $transaccionRemuneracion->remuneracion_remitente, 2, '.', ''),
                'estado' => $transaccionRemuneracion->estado_remuneracion,
            ],
            'historial' => $movimientos,
        ]);
    }

    /**
     * Vuelve a comprobar en el servidor la selección del navegador.
     * No crea pagos, lotes ni modifica transacciones; esa operación pertenece a tareas posteriores.
     */
    public function validarSeleccion(Request $request)
    {
        $datos = $request->validate([
            'encomiendas' => ['required', 'array', 'min:1', 'max:100'],
            'encomiendas.*' => ['required', 'integer', 'distinct'],
        ], [
            'encomiendas.required' => 'Agrega al menos una encomienda a la selección.',
            'encomiendas.min' => 'Agrega al menos una encomienda a la selección.',
            'encomiendas.*.distinct' => 'La selección contiene una encomienda repetida.',
        ]);

        $empleadoSucursal = $this->obtenerAsignacionCajero();
        $ids = array_map('intval', $datos['encomiendas']);

        $encomiendas = $this->consultaElegibles((int) $empleadoSucursal->id_establecimiento)
            ->whereIn('encomiendas.id_encomienda', $ids)
            ->with('remitente.perfil')
            ->get();

        if ($encomiendas->count() !== count($ids)) {
            return response()->json([
                'message' => 'Una o más encomiendas ya no cumplen las condiciones para remunerarse. Actualiza la pantalla y revisa la selección.',
            ], 422);
        }

        $remitentes = $encomiendas->pluck('id_usuario_remitente')->unique();

        if ($remitentes->count() !== 1) {
            return response()->json([
                'message' => 'Solo puedes reunir encomiendas que pertenezcan al mismo remitente.',
            ], 422);
        }

        $totalCentavos = 0;

        foreach ($encomiendas as $encomienda) {
            $transaccion = TransaccionPaquete::where('id_encomienda', $encomienda->id_encomienda)
                ->where('tipo_transaccion', 'Cobro destinatario')
                ->where('id_establecimiento', $empleadoSucursal->id_establecimiento)
                ->orderByDesc('id_transaccion')
                ->first();

            $totalCentavos += (int) round(((float) $transaccion->remuneracion_remitente) * 100);
        }

        return response()->json([
            'message' => 'La selección fue revisada correctamente. No se ha realizado ningún pago.',
            'cantidad' => $encomiendas->count(),
            'total' => number_format($totalCentavos / 100, 2, '.', ''),
            'remitente' => optional(optional($encomiendas->first()->remitente)->perfil)->nombres ?? 'Remitente',
        ]);
    }


    /**
     * Emite un código de un solo uso para la selección exacta de encomiendas.
     */
    public function enviarCodigo(Request $request)
    {
        $datos = $request->validate([
            'encomiendas' => ['required', 'array', 'min:1', 'max:100'],
            'encomiendas.*' => ['required', 'integer', 'distinct'],
        ]);

        $contexto = $this->obtenerContextoSeleccion(array_map('intval', $datos['encomiendas']));
        $correo = strtolower(trim((string) $contexto['correo']));

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'message' => 'El remitente no tiene un correo electrónico válido registrado. No se puede verificar su identidad.',
            ], 422);
        }

        $claveBase = $this->claveVerificacionLote(
            (int) $contexto['remitente_id'],
            (int) $contexto['cajero_id'],
            (int) $contexto['establecimiento_id']
        );
        $claveEnvios = $claveBase . ':envios';

        if (RateLimiter::tooManyAttempts($claveEnvios, 3)) {
            return response()->json([
                'message' => 'Se solicitaron demasiados códigos para este remitente. Inténtalo nuevamente después de 10 minutos.',
            ], 429);
        }

        RateLimiter::hit($claveEnvios, 600);

        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $claveCodigo = $claveBase . ':codigo';

        Cache::forget($claveBase . ':autorizacion');
        Cache::put($claveCodigo, [
            'hash' => Hash::make($codigo),
            'huella' => $contexto['huella'],
            'correo_hash' => hash('sha256', $correo),
        ], now()->addMinutes(10));

        try {
            Mail::to($correo)->send(new CodigoRemuneracionMail(
                $contexto['nombre'],
                $contexto['cantidad'],
                number_format($contexto['total_centavos'] / 100, 2, '.', ''),
                $codigo
            ));
        } catch (\Throwable $e) {
            Cache::forget($claveCodigo);
            report($e);

            return response()->json([
                'message' => 'No fue posible enviar el código al correo registrado. La selección continúa sin autorización y no se ha realizado ningún pago.',
            ], 500);
        }

        return response()->json([
            'message' => 'Enviamos un código de verificación al correo registrado del remitente.',
            'correo' => $this->enmascararCorreoRemitente($correo),
            'cantidad' => $contexto['cantidad'],
            'total' => number_format($contexto['total_centavos'] / 100, 2, '.', ''),
            'remitente' => $contexto['nombre'],
            'vigencia_minutos' => 10,
        ]);
    }

    /**
     * Verifica el código contra la misma selección, remitente, cajero, sucursal,
     * transacciones e importes que existían al momento de emitirlo.
     */
    public function verificarCodigo(Request $request)
    {
        $datos = $request->validate([
            'codigo' => ['required', 'digits:6'],
            'encomiendas' => ['required', 'array', 'min:1', 'max:100'],
            'encomiendas.*' => ['required', 'integer', 'distinct'],
        ]);

        $contexto = $this->obtenerContextoSeleccion(array_map('intval', $datos['encomiendas']));
        $claveBase = $this->claveVerificacionLote(
            (int) $contexto['remitente_id'],
            (int) $contexto['cajero_id'],
            (int) $contexto['establecimiento_id']
        );
        $claveCodigo = $claveBase . ':codigo';
        $claveIntentos = $claveBase . ':intentos';

        if (RateLimiter::tooManyAttempts($claveIntentos, 5)) {
            return response()->json([
                'message' => 'Se superó el máximo de 5 intentos en 10 minutos. Solicita un nuevo código más tarde.',
            ], 429);
        }

        $verificacion = Cache::get($claveCodigo);

        if (!$verificacion) {
            return response()->json([
                'message' => 'El código expiró o ya fue utilizado. Solicita uno nuevo.',
            ], 422);
        }

        if (
            !hash_equals((string) ($verificacion['huella'] ?? ''), $contexto['huella'])
            || !hash_equals((string) ($verificacion['correo_hash'] ?? ''), hash('sha256', strtolower(trim((string) $contexto['correo']))))
        ) {
            Cache::forget($claveCodigo);
            Cache::forget($claveBase . ':autorizacion');

            return response()->json([
                'message' => 'La selección o los datos del remitente cambiaron. El código anterior quedó invalidado; solicita uno nuevo.',
            ], 409);
        }

        RateLimiter::hit($claveIntentos, 600);

        if (!Hash::check($datos['codigo'], $verificacion['hash'] ?? '')) {
            return response()->json([
                'message' => 'El código ingresado es incorrecto. Revisa el correo e inténtalo nuevamente.',
                'intentos_restantes' => max(0, 5 - RateLimiter::attempts($claveIntentos)),
            ], 422);
        }

        Cache::forget($claveCodigo);
        Cache::put($claveBase . ':autorizacion', [
            'huella' => $contexto['huella'],
            'remitente_id' => $contexto['remitente_id'],
            'cajero_id' => $contexto['cajero_id'],
            'establecimiento_id' => $contexto['establecimiento_id'],
        ], now()->addMinutes(10));
        RateLimiter::clear($claveIntentos);

        return response()->json([
            'message' => 'Identidad verificada correctamente. La autorización corresponde únicamente a esta selección. Todavía no se ha realizado ningún pago.',
            'cantidad' => $contexto['cantidad'],
            'total' => number_format($contexto['total_centavos'] / 100, 2, '.', ''),
            'autorizado' => true,
        ]);
    }

    /**
     * Reconsulta todas las encomiendas y construye una huella estable del lote.
     * Nunca toma remitente, sucursal, transacciones o importes del navegador.
     */
    private function obtenerContextoSeleccion(array $ids): array
    {
        $empleadoSucursal = $this->obtenerAsignacionCajero();
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        if (count($ids) === 0) {
            throw ValidationException::withMessages([
                'encomiendas' => 'Agrega al menos una encomienda a la selección.',
            ]);
        }

        $encomiendas = $this->consultaElegibles((int) $empleadoSucursal->id_establecimiento)
            ->whereIn('encomiendas.id_encomienda', $ids)
            ->with(['remitente.perfil'])
            ->get();

        if ($encomiendas->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'encomiendas' => 'Una o más encomiendas ya no cumplen las condiciones para remunerarse. Actualiza la selección.',
            ]);
        }

        $remitentes = $encomiendas->pluck('id_usuario_remitente')->unique();

        if ($remitentes->count() !== 1) {
            throw ValidationException::withMessages([
                'encomiendas' => 'Solo puedes verificar un lote que pertenezca a un mismo remitente.',
            ]);
        }

        $detallesHuella = [];
        $totalCentavos = 0;

        foreach ($encomiendas as $encomienda) {
            $transaccion = TransaccionPaquete::where('id_encomienda', $encomienda->id_encomienda)
                ->where('tipo_transaccion', 'Cobro destinatario')
                ->where('id_establecimiento', $empleadoSucursal->id_establecimiento)
                ->orderByDesc('id_transaccion')
                ->first();

            if (
                !$transaccion
                || $transaccion->remuneracion_remitente === null
                || !is_numeric($transaccion->remuneracion_remitente)
                || (float) $transaccion->remuneracion_remitente <= 0
                || $transaccion->estado_remuneracion !== 'Pendiente'
            ) {
                throw ValidationException::withMessages([
                    'encomiendas' => 'Una encomienda ya no tiene una remuneración pendiente y válida. Revisa la selección.',
                ]);
            }

            $montoCentavos = (int) round(((float) $transaccion->remuneracion_remitente) * 100);
            $totalCentavos += $montoCentavos;
            $detallesHuella[] = [
                'id_encomienda' => (int) $encomienda->id_encomienda,
                'id_transaccion' => (int) $transaccion->id_transaccion,
                'monto_centavos' => $montoCentavos,
            ];
        }

        usort($detallesHuella, function ($a, $b) {
            return $a['id_encomienda'] <=> $b['id_encomienda'];
        });

        $remitente = $encomiendas->first()->remitente;
        $perfil = optional($remitente)->perfil;
        $nombre = trim(($perfil->nombres ?? '') . ' ' . ($perfil->apellidos ?? ''));
        $correo = (string) optional($remitente)->correo_electronico;

        $snapshot = [
            'remitente_id' => (int) $remitente->id_usuario,
            'cajero_id' => (int) Auth::id(),
            'establecimiento_id' => (int) $empleadoSucursal->id_establecimiento,
            'encomiendas' => $detallesHuella,
            'total_centavos' => $totalCentavos,
        ];

        return [
            'remitente_id' => (int) $remitente->id_usuario,
            'cajero_id' => (int) Auth::id(),
            'establecimiento_id' => (int) $empleadoSucursal->id_establecimiento,
            'correo' => $correo,
            'nombre' => $nombre !== '' ? $nombre : 'Remitente',
            'cantidad' => count($detallesHuella),
            'total_centavos' => $totalCentavos,
            'huella' => hash('sha256', json_encode($snapshot)),
        ];
    }

    private function claveVerificacionLote(int $idRemitente, int $idCajero, int $idEstablecimiento): string
    {
        // Una sola verificación activa por cajero y sucursal: cualquier cambio de remitente
        // o selección reemplaza/invalida el código anterior.
        return 'remuneracion-remitente:verificacion:'
            . $idCajero . ':' . $idEstablecimiento;
    }

    private function enmascararCorreoRemitente(string $correo): string
    {
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return 'Correo no disponible';
        }

        [$usuario, $dominio] = explode('@', $correo, 2);

        return substr($usuario, 0, 1)
            . str_repeat('*', max(3, strlen($usuario) - 1))
            . '@' . $dominio;
    }

    /**
     * Consulta común de paquetes elegibles, siempre limitada a la sucursal que registró el cobro.
     */
    private function consultaElegibles(int $idEstablecimiento)
    {
        return Encomienda::query()
            ->whereNotNull('encomiendas.id_usuario_remitente')
            ->whereNotNull('encomiendas.fecha_entrega_destinatario')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('historial_movimientos as movimiento_actual')
                    ->whereColumn('movimiento_actual.id_encomienda', 'encomiendas.id_encomienda')
                    ->where('movimiento_actual.estado_fisico', 'Entregado al destinatario')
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
            ->whereExists(function ($query) use ($idEstablecimiento) {
                $query->select(DB::raw(1))
                    ->from('transacciones_paquetes as transaccion_remuneracion')
                    ->whereColumn('transaccion_remuneracion.id_encomienda', 'encomiendas.id_encomienda')
                    ->where('transaccion_remuneracion.tipo_transaccion', 'Cobro destinatario')
                    ->where('transaccion_remuneracion.id_establecimiento', $idEstablecimiento)
                    ->where('transaccion_remuneracion.estado_remuneracion', 'Pendiente')
                    ->whereNotNull('transaccion_remuneracion.remuneracion_remitente')
                    ->where('transaccion_remuneracion.remuneracion_remitente', '>', 0);
            })
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('detalle_remuneracion_remitentes')
                    ->whereColumn('detalle_remuneracion_remitentes.id_encomienda', 'encomiendas.id_encomienda');
            });
    }

    /**
     * Devuelve el motivo concreto por el que una encomienda no puede agregarse.
     */
    private function motivoNoElegible(Encomienda $encomienda, int $idEstablecimiento): ?string
    {
        if (!$encomienda->id_usuario_remitente || !$encomienda->remitente) {
            return 'La encomienda no tiene un remitente asociado.';
        }

        if (!$encomienda->fecha_entrega_destinatario) {
            return 'La encomienda todavía no registra una entrega al destinatario.';
        }

        $ultimoMovimiento = HistorialMovimiento::where('id_encomienda', $encomienda->id_encomienda)
            ->orderByDesc('fecha_hora')
            ->orderByDesc('id_movimiento')
            ->first();

        if (!$ultimoMovimiento || $ultimoMovimiento->estado_fisico !== 'Entregado al destinatario') {
            return 'El último movimiento no indica que la encomienda fue entregada al destinatario.';
        }

        $transaccion = TransaccionPaquete::where('id_encomienda', $encomienda->id_encomienda)
            ->where('tipo_transaccion', 'Cobro destinatario')
            ->orderByDesc('id_transaccion')
            ->first();

        if (!$transaccion) {
            return 'No existe el registro del cobro al destinatario para esta encomienda.';
        }

        if ($transaccion->remuneracion_remitente === null || !is_numeric($transaccion->remuneracion_remitente) || (float) $transaccion->remuneracion_remitente <= 0) {
            return 'La transacción no contiene un importe de remuneración válido.';
        }

        if ($transaccion->estado_remuneracion !== 'Pendiente') {
            return $transaccion->estado_remuneracion === 'Pagada'
                ? 'Esta encomienda ya fue remunerada.'
                : 'Esta encomienda no tiene una remuneración pendiente.';
        }

        if ((int) $transaccion->id_establecimiento !== $idEstablecimiento) {
            return 'Esta encomienda corresponde a otra sucursal. Solo puede consultarse para pago en la sucursal donde se registró el cobro al destinatario.';
        }

        $yaIncluida = DB::table('detalle_remuneracion_remitentes')
            ->where('id_encomienda', $encomienda->id_encomienda)
            ->exists();

        if ($yaIncluida) {
            return 'Esta encomienda ya fue incluida en un lote de remuneración.';
        }

        return null;
    }

    private function obtenerAsignacionCajero(): EmpleadoSucursal
    {
        $empleadoSucursal = EmpleadoSucursal::with('establecimiento')
            ->where('id_usuario', Auth::id())
            ->first();

        if (!$empleadoSucursal) {
            abort(403, 'Tu usuario de caja no tiene una sucursal asignada.');
        }

        return $empleadoSucursal;
    }
}
