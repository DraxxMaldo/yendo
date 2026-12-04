<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Encomienda;
use App\Models\Establecimiento;
use App\Models\TipoEnvio;
use App\Models\UsuarioCredencial;
use App\Models\EmpleadoSucursal;
use App\Models\CatalogoPrecio;
use App\Models\Bitacora;
use App\Mail\EncomiendaRegistradaMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class EncomiendaController extends Controller
{
    public function create()
    {
        $usuario = Auth::user();

        // 1. Obtener la sucursal del cajero y su establecimiento asociado
        $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)->with('establecimiento')->first();
        $establecimientoOrigen = $empleadoSucursal ? $empleadoSucursal->establecimiento : null;

        // 2. Identificar al Afiliado (Dueño de la empresa) a través del establecimiento de origen
        $idAfiliadoDueño = $establecimientoOrigen ? $establecimientoOrigen->id_usuario : null;

        // 3. Recuperar el nombre del negocio desde la tabla perfiles_personas del afiliado dueño
        $nombreNegocio = null;
        if ($idAfiliadoDueño) {
            $perfilPersona = DB::table('perfiles_personas')->where('id_usuario', $idAfiliadoDueño)->first();
            $nombreNegocio = $perfilPersona ? $perfilPersona->nombre_negocio : null;
        }

        // 4. Filtrar el catálogo de precios estrictamente por el dueño de la empresa (Afiliado)
        $preciosCatalogo = collect();
        if ($idAfiliadoDueño) {
            $preciosCatalogo = CatalogoPrecio::where('estado', true)
                ->where('id_usuario', $idAfiliadoDueño)
                ->get();
        }

        // Mostrar como destinos únicamente los establecimientos de la empresa del cajero.
        $establecimientos = collect();
        if ($idAfiliadoDueño) {
            $establecimientos = Establecimiento::where('id_usuario', $idAfiliadoDueño)->get();
        }
        $tiposEnvio = TipoEnvio::all();
        // Solo permitir como remitentes a clientes Básicos activos con perfil registrado.
        $remitentes = UsuarioCredencial::where('id_rol', 3)
            ->where('estado_cuenta', true)
            ->whereHas('perfil')
            ->with('perfil')
            ->orderBy('correo_electronico')
            ->get();

        $codigoSugerido = self::generarCodigoUnico();

        $tipoEnvioSugerido = TipoEnvio::where('nombre_tipo', 'like', '%Sucursal a Sucursal%')->first();
        $idTipoSucursalXSucursal = $tipoEnvioSugerido ? $tipoEnvioSugerido->id_tipo_envio : null;

        return view('menu.cajero.registrarEncomienda', compact(
            'establecimientos',
            'tiposEnvio',
            'remitentes',
            'codigoSugerido',
            'establecimientoOrigen',
            'idTipoSucursalXSucursal',
            'preciosCatalogo',
            'nombreNegocio'
        ));
    }

    public function store(Request $request)
    {
        try {
            $usuario = Auth::user();

            // Obtener el establecimiento asignado al cajero y determinar su afiliado propietario.
            $empleadoSucursal = EmpleadoSucursal::where('id_usuario', $usuario->id_usuario)
                ->with('establecimiento')
                ->first();

            if (!$empleadoSucursal || !$empleadoSucursal->establecimiento) {
                return back()->with('error', 'No tienes ningún establecimiento válido asignado como personal. Contacta al administrador.');
            }

            $idAfiliadoDueño = $empleadoSucursal->establecimiento->id_usuario;

            // No permitir utilizar un catálogo global cuando no se puede identificar al propietario.
            if (!$idAfiliadoDueño) {
                return back()->with('error', 'No se pudo determinar la empresa propietaria de tu establecimiento. Contacta al administrador.');
            }

            // Validar que cada tarifa exista, pertenezca al afiliado del cajero y siga activa.
            $request->validate([
                'id_usuario_remitente' => [
                    'required',
                    'integer',
                    Rule::exists('usuarios_credenciales', 'id_usuario')->where(function ($query) {
                        $query->where('id_rol', 3)
                            ->where('estado_cuenta', true)
                            ->whereIn('id_usuario', DB::table('perfiles_personas')->select('id_usuario'));
                    }),
                ],
                'id_precios'   => ['required', 'array', 'min:1'],
                'id_precios.*' => [
                    'required',
                    'integer',
                    Rule::exists('catalogo_precios', 'id_precio')->where(function ($query) use ($idAfiliadoDueño) {
                        $query->where('id_usuario', $idAfiliadoDueño)
                            ->where('estado', true);
                    }),
                ],
                'id_establecimiento_destino' => [
                    'nullable',
                    'integer',
                    Rule::exists('establecimientos', 'id_establecimiento')->where(function ($query) use ($idAfiliadoDueño) {
                        $query->where('id_usuario', $idAfiliadoDueño);
                    }),
                ],
                'valor_declarado_producto' => ['required', 'numeric', 'min:0'],
                'es_pago_contraentrega'    => ['required', 'boolean'],
                'fecha_dispositivo'        => ['nullable', 'date'],
            ], [
                'id_usuario_remitente.required' => 'Debes seleccionar un cliente como remitente.',
                'id_usuario_remitente.exists' => 'El remitente seleccionado no es un cliente activo válido o no tiene un perfil registrado. Selecciona otro cliente.',
                'id_precios.*.exists' => 'Una o más tarifas no pertenecen a tu empresa o se encuentran inactivas. Actualiza el formulario e inténtalo nuevamente.',
                'id_establecimiento_destino.exists' => 'El establecimiento de destino seleccionado no pertenece a tu empresa.',
            ]);

            // Sumar únicamente tarifas que sigan perteneciendo al afiliado y estén activas.
            $sumaTarifas = 0;
            foreach ($request->id_precios as $idPrecioItem) {
                $itemCatalogo = CatalogoPrecio::where('id_precio', $idPrecioItem)
                    ->where('id_usuario', $idAfiliadoDueño)
                    ->where('estado', true)
                    ->first();

                // Reconfirmar la disponibilidad por si la tarifa cambió después de la validación.
                if (!$itemCatalogo) {
                    return back()
                        ->withErrors(['id_precios' => 'Una o más tarifas ya no están disponibles. Actualiza el formulario e inténtalo nuevamente.'])
                        ->withInput()
                        ->with('error', 'No fue posible registrar la encomienda porque una tarifa dejó de estar disponible.');
                }

                $sumaTarifas += floatval($itemCatalogo->precio);
            }

            $valorDeclarado = floatval($request->valor_declarado_producto);
            $esContraentrega = boolval($request->es_pago_contraentrega);

            // En el registro solo se cobra al remitente la tarifa inicial.
            // El valor contraentrega y la tarifa de destino se cobrarán al retirar
            // la encomienda en la sucursal destino.
            $montoTotalTransaccion = $sumaTarifas;

            // Generar código único y armar datos (asignamos el primer id_precio al campo principal de encomienda)
            $codigoUnicoSeguro = self::generarCodigoUnico();

            // Intentar obtener primero la hora de internet para El Salvador.
            $fechaHoraRegistro = null;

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
                        $fechaHoraRegistro = Carbon::parse($fechaHoraInternet, 'America/El_Salvador');
                    } catch (\Throwable $e) {
                        $fechaHoraRegistro = null;
                    }
                }
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                // Si no hay conexión, se utilizará la hora enviada por el dispositivo como respaldo.
                $fechaHoraRegistro = null;
            }

            // Si internet falla o devuelve una respuesta inválida, utilizar la fecha del dispositivo.
            if (!$fechaHoraRegistro) {
                $fechaHoraDispositivo = $request->input('fecha_dispositivo');

                if (is_string($fechaHoraDispositivo) && $fechaHoraDispositivo !== '') {
                    try {
                        $fechaHoraRegistro = Carbon::parse(
                            $fechaHoraDispositivo,
                            'UTC'
                        )->setTimezone('America/El_Salvador');
                    } catch (\Throwable $e) {
                        $fechaHoraRegistro = null;
                    }
                }
            }

            // No registrar sin una fecha válida obtenida de alguna de las dos fuentes.
            if (!$fechaHoraRegistro) {
                return back()
                    ->withInput()
                    ->with('error', 'No fue posible obtener una fecha y hora válida desde internet ni desde tu dispositivo. Comprueba el reloj del equipo e inténtalo nuevamente.');
            }

            DB::beginTransaction();

            $request->merge([
                'codigo_rastreo'            => $codigoUnicoSeguro,
                'id_establecimiento_origen' => $empleadoSucursal->id_establecimiento,
                'id_precio'                 => $request->id_precios[0],
                'fecha_ingreso'             => $fechaHoraRegistro
            ]);

            $datosValidados = Encomienda::rules($request->all());

            // Revalidar y bloquear el remitente dentro de la transacción para evitar
            // registrar encomiendas a cuentas desactivadas o modificadas durante el proceso.
            $remitente = UsuarioCredencial::where('id_usuario', $datosValidados['id_usuario_remitente'])
                ->where('id_rol', 3)
                ->where('estado_cuenta', true)
                ->whereHas('perfil')
                ->with('perfil')
                ->lockForUpdate()
                ->first();

            if (!$remitente) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'id_usuario_remitente' => 'El remitente seleccionado ya no es un cliente activo válido. Selecciona otro cliente e inténtalo nuevamente.',
                ]);
            }

            $perfilRemitente = $remitente->perfil;
            $nombreRemitente = trim(
                ($perfilRemitente->nombres ?? '') . ' ' . ($perfilRemitente->apellidos ?? '')
            );

            if ($nombreRemitente === '') {
                $nombreRemitente = 'Usuario';
            }

            $correoRemitente = $remitente->correo_electronico;
            $nombreSucursalOrigen = $empleadoSucursal->establecimiento->nombre;

            // Insertar encomienda
            $encomienda = Encomienda::insertar($datosValidados);

            // Registrar el ingreso inicial de la encomienda en su sucursal de origen.
            // La consulta previa evita duplicar el movimiento si ya existe historial para este paquete.
            if (!$encomienda->historialMovimientos()->exists()) {
                $encomienda->historialMovimientos()->create([
                    'estado_fisico' => 'Ingresado',
                    'id_usuario_gestor' => $usuario->id_usuario,
                    'id_establecimiento_actual' => $empleadoSucursal->id_establecimiento,
                    'fecha_hora' => $fechaHoraRegistro,
                ]);
            }

            // Obtener un concepto específico; no depender del primer concepto
            // que exista en la tabla, porque podría ser de otro tipo de operación.
            $conceptoInicial = DB::table('conceptos_financieros')
                ->where('nombre_concepto', 'Cobro inicial al remitente')
                ->where('tipo_movimiento', 'Ingreso')
                ->first();

            $idConceptoInicial = $conceptoInicial
                ? $conceptoInicial->id_concepto
                : DB::table('conceptos_financieros')->insertGetId([
                    'nombre_concepto' => 'Cobro inicial al remitente',
                    'tipo_movimiento' => 'Ingreso',
                ]);

            // Guardar el primer movimiento de dinero: tarifa pagada por el remitente.
            // Los importes quedan congelados como fotografía financiera de esta encomienda.
            DB::table('transacciones_paquetes')->insert([
                'id_encomienda' => $encomienda->id_encomienda,
                'id_concepto' => $idConceptoInicial,
                'monto' => $montoTotalTransaccion,
                'fecha_transaccion' => $fechaHoraRegistro,
                'id_usuario_cajero' => $usuario->id_usuario,
                'tipo_transaccion' => 'Cobro remitente',
                'tarifa_remitente' => $sumaTarifas,
                'tarifa_destinatario' => $sumaTarifas,
                'valor_contraentrega' => $esContraentrega ? $valorDeclarado : 0,
                'remuneracion_remitente' => null,
                'comision_sucursal' => null,
                'id_establecimiento' => $empleadoSucursal->id_establecimiento,
            ]);

            Bitacora::registrar(
                Bitacora::CREADO,
                'Encomiendas y Transacciones',
                $usuario->id_usuario,
                "Se registró la encomienda {$encomienda->codigo_rastreo} y se cobró al remitente la tarifa inicial de $" . number_format($montoTotalTransaccion, 2) . "."
            );

            DB::commit();

            // Enviar el correo únicamente después de confirmar el registro en la base de datos.
            $mensajeExito = '¡Encomienda registrada con éxito! Tarifa inicial cobrada al remitente: ;

            try {
                Mail::to($correoRemitente)->send(new EncomiendaRegistradaMail(
                    $nombreRemitente,
                    $correoRemitente,
                    $nombreSucursalOrigen,
                    $fechaHoraRegistro->copy()->setTimezone('America/El_Salvador'),
                    $encomienda->codigo_rastreo
                ));
            } catch (\Throwable $errorCorreo) {
                report($errorCorreo);

                return redirect()->route('encomiendas.create')
                    ->with('success', $mensajeExito)
                    ->with('warning', 'La encomienda fue guardada, pero no se pudo enviar el correo de notificación al remitente.');
            }

            return redirect()->route('encomiendas.create')
                ->with('success', $mensajeExito);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return back()->withErrors($e->errors())->withInput()->with('error', 'Por favor, corrige los errores en el formulario.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Error al registrar la encomienda: ' . $e->getMessage())->withInput();
        }
    }

    private static function generarCodigoUnico(): string
    {
        do {
            $caracteres = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $codigoAleatorio = '';
            for ($i = 0; $i < 6; $i++) {
                $codigoAleatorio .= $caracteres[mt_rand(0, strlen($caracteres) - 1)];
            }
            $codigo = 'YND-' . $codigoAleatorio;
        } while (Encomienda::where('codigo_rastreo', $codigo)->exists());

        return $codigo;
    }
}
 . number_format($montoTotalTransaccion, 2);

            try {
                Mail::to($correoRemitente)->send(new EncomiendaRegistradaMail(
                    $nombreRemitente,
                    $correoRemitente,
                    $nombreSucursalOrigen,
                    $fechaHoraRegistro->copy()->setTimezone('America/El_Salvador'),
                    $encomienda->codigo_rastreo
                ));
            } catch (\Throwable $errorCorreo) {
                report($errorCorreo);

                return redirect()->route('encomiendas.create')
                    ->with('success', $mensajeExito)
                    ->with('warning', 'La encomienda fue guardada, pero no se pudo enviar el correo de notificación al remitente.');
            }

            return redirect()->route('encomiendas.create')
                ->with('success', $mensajeExito);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return back()->withErrors($e->errors())->withInput()->with('error', 'Por favor, corrige los errores en el formulario.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Error al registrar la encomienda: ' . $e->getMessage())->withInput();
        }
    }

    private static function generarCodigoUnico(): string
    {
        do {
            $caracteres = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $codigoAleatorio = '';
            for ($i = 0; $i < 6; $i++) {
                $codigoAleatorio .= $caracteres[mt_rand(0, strlen($caracteres) - 1)];
            }
            $codigo = 'YND-' . $codigoAleatorio;
        } while (Encomienda::where('codigo_rastreo', $codigo)->exists());

        return $codigo;
    }
}
