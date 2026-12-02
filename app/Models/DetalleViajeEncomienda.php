<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DetalleViajeEncomienda extends Model
{
    public const ESTADOS_RECEPCION = [
        'Pendiente',
        'Recibido',
        'Recibido con daño',
        'Faltante',
    ];

    protected $table = 'detalle_viaje_encomiendas';
    public $incrementing = false; // Importante para llaves compuestas
    public $timestamps = false;

    protected $fillable = [
        'id_viaje',
        'id_encomienda',
        'resultado_entrega',
        'estado_recepcion',
        'fecha_recepcion',
        'id_usuario_logistica_recepcion',
        'observaciones_recepcion',
    ];

    protected $casts = [
        'id_viaje' => 'integer',
        'id_encomienda' => 'integer',
        'fecha_recepcion' => 'datetime',
        'id_usuario_logistica_recepcion' => 'integer',
    ];

    public static function validaciones($id = null): array
    {
        return [
            'id_viaje' => ['required', 'integer', 'exists:manifiestos_viaje,id_viaje'],
            'id_encomienda' => ['required', 'integer', 'exists:encomiendas,id_encomienda'],
            // Resultado de entrega al destinatario final; no representa la recepción entre sucursales.
            'resultado_entrega' => [
                'required',
                'string',
                'max:50',
                Rule::in(['Entregado con éxito', 'Devuelto a Bodega', 'Dañado', 'Pendiente'])
            ],
            'estado_recepcion' => [
                'required',
                'string',
                'max:50',
                Rule::in(self::ESTADOS_RECEPCION),
            ],
            'fecha_recepcion' => ['nullable', 'date'],
            'id_usuario_logistica_recepcion' => [
                'nullable',
                'integer',
                Rule::exists('usuarios_credenciales', 'id_usuario')->where(function ($query) {
                    $query->where('id_rol', 5); // 5: Logística
                }),
            ],
            'observaciones_recepcion' => ['nullable', 'string'],
        ];
    }

    public static function rules(array $datos, $id = null): array
    {
        return Validator::make($datos, static::validaciones($id))->validate();
    }

    // RELACIONES
    public function viaje()
    {
        return $this->belongsTo(ManifiestoViaje::class, 'id_viaje', 'id_viaje');
    }

    public function encomienda()
    {
        return $this->belongsTo(Encomienda::class, 'id_encomienda', 'id_encomienda');
    }

    public function usuarioLogisticaRecepcion()
    {
        return $this->belongsTo(
            UsuarioCredencial::class,
            'id_usuario_logistica_recepcion',
            'id_usuario'
        );
    }

    // LECTURA
    public static function mostrarTodos(): Collection
    {
        return DetalleViajeEncomienda::with([
            'viaje',
            'encomienda',
            'usuarioLogisticaRecepcion',
        ])->get();
    }

    public static function contarTodos(): int
    {
        return DetalleViajeEncomienda::count();
    }

    // INSERTAR
    public static function insertar(array $datos): DetalleViajeEncomienda
    {
        return DetalleViajeEncomienda::create($datos);
    }

    // BÚSQUEDA Y ACTUALIZACIÓN COMPUESTA
    public static function buscarXCompuesta(int $id_viaje, int $id_encomienda): ?DetalleViajeEncomienda
    {
        return DetalleViajeEncomienda::where('id_viaje', $id_viaje)
            ->where('id_encomienda', $id_encomienda)
            ->first();
    }

    public static function actualizarCompuesta(array $datos, int $id_viaje, int $id_encomienda): bool
    {
        return DetalleViajeEncomienda::where('id_viaje', $id_viaje)
            ->where('id_encomienda', $id_encomienda)
            ->update($datos);
    }

    public static function eliminarCompuesta(int $id_viaje, int $id_encomienda): bool
    {
        return DetalleViajeEncomienda::where('id_viaje', $id_viaje)
            ->where('id_encomienda', $id_encomienda)
            ->delete();
    }
}
