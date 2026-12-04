<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CodigoRemuneracionMail extends Mailable
{
    use Queueable, SerializesModels;

    public $nombreRemitente;
    public $cantidadEncomiendas;
    public $totalRemunerado;
    public $codigo;

    public function __construct(
        string $nombreRemitente,
        int $cantidadEncomiendas,
        string $totalRemunerado,
        string $codigo
    ) {
        $this->nombreRemitente = $nombreRemitente;
        $this->cantidadEncomiendas = $cantidadEncomiendas;
        $this->totalRemunerado = $totalRemunerado;
        $this->codigo = $codigo;
    }

    public function build()
    {
        return $this->subject('Código de verificación para tu remuneración - Yendo')
            ->view('Correos.codigo-remuneracion');
    }
}
