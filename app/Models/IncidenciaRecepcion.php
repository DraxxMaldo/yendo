<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IncidenciaRecepcion extends Model
{
    public const TIPOS = [
        'Faltante',
        'Dañado',
        'No coincide con manifiesto',
    ];

    protected $table = 'incidencias_recepcion';
    protected $primaryKey = 'id_incidencia';
    public $timestamps = false;

    protected $fillable = [
        'id_viaje',
        'id_encomienda',
        'codigo_rastreo_reportado',
        'tipo_incidencia',
        'observaciones',
        'id_usuario_logistica_reporta',
        'fecha_hora',
    ];

    protected $casts = [
        'id_viaje' => 'integer',
        'id_encomienda' => 'integer',
        'id_usuario_logistica_reporta' => 'integer',
        'fecha_hora' => 'datetime',
    ];

    public function viaje()
    {
        return $this->belongsTo(ManifiestoViaje::class, 'id_viaje', 'id_viaje');
    }

    public function encomienda()
    {
        return $this->belongsTo(Encomienda::class, 'id_encomienda', 'id_encomienda');
    }

    public function usuarioLogistica()
    {
        return $this->belongsTo(
            UsuarioCredencial::class,
            'id_usuario_logistica_reporta',
            'id_usuario'
        );
    }
}
