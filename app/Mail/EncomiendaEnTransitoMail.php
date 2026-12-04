<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EncomiendaEnTransitoMail extends Mailable
{
    use Queueable, SerializesModels;

    public $nombreRemitente;
    public $codigoRastreo;
    public $nombreSucursalOrigen;
    public $nombreSucursalDestino;
    public $fechaHoraSalida;

    public function __construct(
        string $nombreRemitente,
        string $codigoRastreo,
        string $nombreSucursalOrigen,
        string $nombreSucursalDestino,
        Carbon $fechaHoraSalida
    ) {
        $this->nombreRemitente = $nombreRemitente;
        $this->codigoRastreo = $codigoRastreo;
        $this->nombreSucursalOrigen = $nombreSucursalOrigen;
        $this->nombreSucursalDestino = $nombreSucursalDestino;
        $this->fechaHoraSalida = $fechaHoraSalida;
    }

    public function build()
    {
        return $this->subject('Tu encomienda está en camino - Yendo')
            ->view('Correos.encomienda-en-transito');
    }
}
