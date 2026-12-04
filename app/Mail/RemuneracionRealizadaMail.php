<?php

namespace App\Mail;

use App\Models\RemuneracionRemitente;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class RemuneracionRealizadaMail extends Mailable
{
    use Queueable, SerializesModels;

    public $remuneracion;
    protected string $pdf;

    public function __construct(RemuneracionRemitente $remuneracion, string $pdf)
    {
        $this->remuneracion = $remuneracion;
        $this->pdf = $pdf;
    }

    public function build()
    {
        return $this->subject('Tu remuneración fue realizada - Yendo')
            ->view('Correos.remuneracion-realizada')
            ->attachData($this->pdf, 'recibo-' . $this->remuneracion->codigo_recibo . '.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}
