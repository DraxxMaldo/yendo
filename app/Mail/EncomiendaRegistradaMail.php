<?php

namespace App\Mail;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EncomiendaRegistradaMail extends Mailable
{
    use Queueable, SerializesModels;

    public $nombreRemitente;
    public $correoRemitente;
    public $nombreSucursalOrigen;
    public $fechaHoraRegistro;
    public $codigoRastreo;

    public function __construct(
        string $nombreRemitente,
        string $correoRemitente,
        string $nombreSucursalOrigen,
        Carbon $fechaHoraRegistro,
        string $codigoRastreo
    ) {
        $this->nombreRemitente = $nombreRemitente;
        $this->correoRemitente = $correoRemitente;
        $this->nombreSucursalOrigen = $nombreSucursalOrigen;
        $this->fechaHoraRegistro = $fechaHoraRegistro;
        $this->codigoRastreo = $codigoRastreo;
    }

    public function build()
    {
        return $this->subject('Tu encomienda fue registrada correctamente - Yendo')
            ->view('Correos.encomienda-registrada');
    }
}
