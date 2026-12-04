<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ManifiestoViaje extends Model
{
    protected $table = 'manifiestos_viaje';
    protected $primaryKey = 'id_viaje';
    public $timestamps = false;

    protected $fillable = [
        'tipo_viaje',
        'id_usuario_repartidor',
        'id_establecimiento_origen',
        'id_establecimiento_destino',
        'id_usuario_logistica_creador',
        'id_usuario_logistica_despacho',
        'placa_vehiculo',
        'fecha_salida',
        'estado_viaje',
    ];

    protected $casts = [
        'tipo_viaje' => 'string',
        'id_usuario_repartidor' => 'integer',
        'id_establecimiento_origen' => 'integer',
        'id_establecimiento_destino' => 'integer',
        'id_usuario_logistica_creador' => 'integer',
        'id_usuario_logistica_despacho' => 'integer',
        'fecha_salida' => 'datetime',
    ];

    public static function validaciones($id = null): array
    {
        return [
            'tipo_viaje' => ['sometimes', 'required', 'string', Rule::in(['Normal', 'Devolucion'])],
            'id_usuario_repartidor' => ['required', 'integer', 'exists:usuarios_credenciales,id_usuario'],
            'id_establecimiento_origen' => ['required', 'integer', 'exists:establecimientos,id_establecimiento'],
            'id_establecimiento_destino' => ['required', 'integer', 'exists:establecimientos,id_establecimiento'],
            'id_usuario_logistica_creador' => [
                'required',
                'integer',
                Rule::exists('usuarios_credenciales', 'id_usuario')->where(function ($query) {
                    $query->where('id_rol', 5); // 5: Logística
                }),
            ],
            'id_usuario_logistica_despacho' => [
                'nullable',
                'integer',
                Rule::exists('usuarios_credenciales', 'id_usuario')->where(function ($query) {
                    $query->where('id_rol', 5); // 5: Logística
                }),
            ],
            'placa_vehiculo' => ['required', 'string', 'max:20'],
            'fecha_salida' => ['nullable', 'date'],
            'estado_viaje' => [
                'required',
                'string',
                'max:50',
                Rule::in(['Programado', 'En Curso', 'Finalizado', 'Cancelado'])
            ],
        ];
    }

    public static function rules(array $datos, $id = null): array
    {
        return Validator::make($datos, static::validaciones($id))->validate();
    }

    // RELACIONES
    public function repartidor()
    {
        return $this->belongsTo(UsuarioCredencial::class, 'id_usuario_repartidor', 'id_usuario');
    }

    public function sucursalOrigen()
    {
        return $this->belongsTo(Establecimiento::class, 'id_establecimiento_origen', 'id_establecimiento');
    }

    public function sucursalDestino()
    {
        return $this->belongsTo(Establecimiento::class, 'id_establecimiento_destino', 'id_establecimiento');
    }

    public function creadorLogistica()
    {
        return $this->belongsTo(UsuarioCredencial::class, 'id_usuario_logistica_creador', 'id_usuario');
    }

    public function confirmadorDespacho()
    {
        return $this->belongsTo(UsuarioCredencial::class, 'id_usuario_logistica_despacho', 'id_usuario');
    }

    public function detallesViaje()
    {
        return $this->hasMany(DetalleViajeEncomienda::class, 'id_viaje', 'id_viaje');
    }

    // LECTURA
    public static function mostrarTodos(): Collection
    {
        return ManifiestoViaje::with([
            'repartidor',
            'sucursalOrigen',
            'sucursalDestino',
            'creadorLogistica',
            'confirmadorDespacho',
        ])->orderBy('id_viaje', 'DESC')->get();
    }

    public static function contarTodos(): int
    {
        return ManifiestoViaje::count();
    }

    // INSERTAR, MODIFICAR, ELIMINAR
    public static function insertar(array $datos): ManifiestoViaje
    {
        return ManifiestoViaje::create($datos);
    }

    public static function buscarXId(int $id): ?ManifiestoViaje
    {
        return ManifiestoViaje::find($id);
    }

    public static function actualizar(array $datos, int $id): bool
    {
        return ManifiestoViaje::find($id)->update($datos);
    }

    public static function eliminar(int $id): bool
    {
        return ManifiestoViaje::find($id)->delete();
    }
}
