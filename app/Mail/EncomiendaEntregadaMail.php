<?php

namespace App\\Mail;

use Carbon\\Carbon;
use Illuminate\\Bus\\Queueable;
use Illuminate\\Mail\\Mailable;
use Illuminate\\Queue\\SerializesModels;

class EncomiendaEntregadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public $nombreRemitente;
    public $codigoRastreo;
    public $nombreSucursalDestino;
    public $fechaHoraEntrega;

    public function __construct(
        string $nombreRemitente,
        string $codigoRastreo,
        string $nombreSucursalDestino,
        Carbon $fechaHoraEntrega
    ) {
        $this->nombreRemitente = $nombreRemitente;
        $this->codigoRastreo = $codigoRastreo;
        $this->nombreSucursalDestino = $nombreSucursalDestino;
        $this->fechaHoraEntrega = $fechaHoraEntrega;
    }

    public function build()
    {
        return $this->subject('Tu encomienda fue entregada - Yendo')
            ->view('Correos.encomienda-entregada');
    }
}
