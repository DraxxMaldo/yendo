<?php

namespace App\\Http\\Controllers;

use App\\Models\\Departamento;
use App\\Models\\Distrito;
use App\\Models\\Establecimiento;
use App\\Models\\PerfilPersona;
use App\\Models\\Zona;
use Illuminate\\Http\\Request;

class DestinoController extends Controller
{
    public function index(Request $request)
    {
        // La vista es pública: se muestran establecimientos de todos los afiliados.
        // Solo se exponen datos comerciales y de ubicación, nunca datos de acceso o contacto personal.
        $consulta = Establecimiento::query()
            ->with([
                'creador.perfil',
                'distrito.municipio.departamento.zona',
            ]);

        if ($request->filled('negocio')) {
            $consulta->whereHas('creador.perfil', function ($query) use ($request) {
                $query->where('nombre_negocio', $request->input('negocio'));
            });
        }

        if ($request->filled('departamento')) {
            $consulta->whereHas('distrito.municipio', function ($query) use ($request) {
                $query->where('id_departamento', $request->input('departamento'));
            });
        }

        if ($request->filled('distrito')) {
            $consulta->where('id_distrito', $request->input('distrito'));
        }

        if ($request->filled('zona')) {
            $consulta->whereHas('distrito.municipio.departamento', function ($query) use ($request) {
                $query->where('id_zona', $request->input('zona'));
            });
        }

        if ($request->filled('buscar')) {
            $termino = trim($request->input('buscar'));
            $consulta->where(function ($query) use ($termino) {
                $query->where('nombre', 'like', '%' . $termino . '%')
                    ->orWhere('direccion_exacta', 'like', '%' . $termino . '%')
                    ->orWhereHas('creador.perfil', function ($perfil) use ($termino) {
                        $perfil->where('nombre_negocio', 'like', '%' . $termino . '%');
                    });
            });
        }

        $destinos = $consulta
            ->orderBy('nombre')
            ->orderBy('id_establecimiento')
            ->paginate(9)
            ->withQueryString();

        $negocios = PerfilPersona::query()
            ->whereNotNull('nombre_negocio')
            ->where('nombre_negocio', '<>', '')
            ->select('nombre_negocio')
            ->distinct()
            ->orderBy('nombre_negocio')
            ->pluck('nombre_negocio');

        $departamentos = Departamento::orderBy('nombre_departamento')->get();
        $distritos = Distrito::with('municipio')
            ->orderBy('nombre_distrito')
            ->get();
        $zonas = Zona::orderBy('nombre_zona')->get();

        return view('Nav.destinos', compact(
            'destinos',
            'negocios',
            'departamentos',
            'distritos',
            'zonas'
        ));
    }
}
