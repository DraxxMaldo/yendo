<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CodigoDevolucionRemitenteMail extends Mailable
{
    use Queueable, SerializesModels;

    public $nombreRemitente;
    public $codigoRastreo;
    public $codigo;

    public function __construct(string $nombreRemitente, string $codigoRastreo, string $codigo)
    {
        $this->nombreRemitente = $nombreRemitente;
        $this->codigoRastreo = $codigoRastreo;
        $this->codigo = $codigo;
    }

    public function build()
    {
        return $this->subject('Código para recuperar tu encomienda - Yendo')
            ->view('Correos.codigo-devolucion-remitente');
    }
}
