<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleRemuneracionRemitente extends Model
{
    protected $table = 'detalle_remuneracion_remitentes';
    protected $primaryKey = 'id_detalle';
    public $timestamps = false;

    protected $fillable = [
        'id_remuneracion',
        'id_encomienda',
        'id_transaccion_origen',
        'monto_remunerado',
    ];

    protected $casts = [
        'id_remuneracion' => 'integer',
        'id_encomienda' => 'integer',
        'id_transaccion_origen' => 'integer',
        'monto_remunerado' => 'decimal:2',
    ];

    public function remuneracion()
    {
        return $this->belongsTo(RemuneracionRemitente::class, 'id_remuneracion', 'id_remuneracion');
    }

    public function encomienda()
    {
        return $this->belongsTo(Encomienda::class, 'id_encomienda', 'id_encomienda');
    }

    public function transaccionOrigen()
    {
        return $this->belongsTo(TransaccionPaquete::class, 'id_transaccion_origen', 'id_transaccion');
    }
}
