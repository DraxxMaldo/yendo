<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EncomiendaRecibidaMail extends Mailable
{
    use Queueable, SerializesModels;

    public $nombreRemitente;
    public $codigoRastreo;
    public $nombreSucursalDestino;
    public $fechaHoraRecepcion;
    public $recibidoConDano;
    public $observacionesIncidencia;

    public function __construct(
        string $nombreRemitente,
        string $codigoRastreo,
        string $nombreSucursalDestino,
        Carbon $fechaHoraRecepcion,
        bool $recibidoConDano = false,
        ?string $observacionesIncidencia = null
    ) {
        $this->nombreRemitente = $nombreRemitente;
        $this->codigoRastreo = $codigoRastreo;
        $this->nombreSucursalDestino = $nombreSucursalDestino;
        $this->fechaHoraRecepcion = $fechaHoraRecepcion;
        $this->recibidoConDano = $recibidoConDano;
        $this->observacionesIncidencia = $observacionesIncidencia;
    }

    public function build()
    {
        $asunto = $this->recibidoConDano
            ? 'Tu encomienda llegó con una incidencia - Yendo'
            : 'Tu encomienda llegó a destino - Yendo';

        return $this->subject($asunto)
            ->view('Correos.encomienda-recibida');
    }
}
