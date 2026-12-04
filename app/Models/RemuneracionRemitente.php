<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemuneracionRemitente extends Model
{
    protected $table = 'remuneraciones_remitentes';
    protected $primaryKey = 'id_remuneracion';
    public $timestamps = false;

    protected $fillable = [
        'codigo_recibo',
        'id_usuario_remitente',
        'id_usuario_cajero',
        'id_establecimiento',
        'fecha_hora',
        'total_remunerado',
        'cantidad_encomiendas',
        'medio_pago',
        'estado_correo',
        'fecha_envio_correo',
    ];

    protected $casts = [
        'id_usuario_remitente' => 'integer',
        'id_usuario_cajero' => 'integer',
        'id_establecimiento' => 'integer',
        'fecha_hora' => 'datetime',
        'total_remunerado' => 'decimal:2',
        'cantidad_encomiendas' => 'integer',
        'fecha_envio_correo' => 'datetime',
    ];

    public function remitente()
    {
        return $this->belongsTo(UsuarioCredencial::class, 'id_usuario_remitente', 'id_usuario');
    }

    public function cajero()
    {
        return $this->belongsTo(UsuarioCredencial::class, 'id_usuario_cajero', 'id_usuario');
    }

    public function establecimiento()
    {
        return $this->belongsTo(Establecimiento::class, 'id_establecimiento', 'id_establecimiento');
    }

    public function detalles()
    {
        return $this->hasMany(DetalleRemuneracionRemitente::class, 'id_remuneracion', 'id_remuneracion');
    }
}
