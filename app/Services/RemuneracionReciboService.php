<?php

namespace App\Services;

use App\Models\RemuneracionRemitente;
use Barryvdh\DomPDF\Facade\Pdf;

class RemuneracionReciboService
{
    /**
     * Genera el recibo usando exclusivamente los datos persistidos del lote y sus detalles.
     */
    public function generar(RemuneracionRemitente $remuneracion): string
    {
        $remuneracion->loadMissing([
            'remitente.perfil',
            'cajero.perfil',
            'establecimiento',
            'detalles.encomienda',
        ]);

        return Pdf::loadView('pdf.remuneraciones.recibo', [
            'remuneracion' => $remuneracion,
        ])->setPaper('letter')->output();
    }
}
