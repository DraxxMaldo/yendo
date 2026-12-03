<?php

namespace App\Http\Controllers;

use App\Models\ManifiestoViaje;
use Illuminate\Support\Facades\Auth;

class RepartidorController extends Controller
{
    /**
     * Muestra únicamente los manifiestos asignados al repartidor autenticado.
     */
    public function index()
    {
        $usuario = Auth::user();

        $viajes = ManifiestoViaje::query()
            ->where('id_usuario_repartidor', $usuario->id_usuario)
            ->where('estado_viaje', '<>', 'Cancelado')
            ->with([
                'sucursalOrigen',
                'sucursalDestino',
                'detallesViaje.encomienda.remitente.perfil',
                'detallesViaje.encomienda.tipoEnvio',
            ])
            ->withCount('detallesViaje')
            ->orderByDesc('id_viaje')
            ->paginate(6)
            ->withQueryString();

        return view('menu.repartidor.viajes', compact('viajes'));
    }
}
