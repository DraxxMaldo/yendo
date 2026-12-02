<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\CatalogoPrecio;
use App\Models\Bitacora;

class CatalogoPrecioController extends Controller
{
    // Mostrar la lista de precios del usuario y el formulario de registro
    public function index(Request $request)
    {
        $request->validate([
            'estado' => ['nullable', 'in:todos,activos,inactivos'],
        ]);

        $usuario = Auth::user();
        $estadoFiltro = $request->query('estado', 'todos');

        // Mantener el aislamiento por afiliado y filtrar únicamente sus versiones.
        $consultaPrecios = CatalogoPrecio::where('id_usuario', $usuario->id_usuario);

        if ($estadoFiltro === 'activos') {
            $consultaPrecios->where('estado', true);
        } elseif ($estadoFiltro === 'inactivos') {
            $consultaPrecios->where('estado', false);
        }

        $precios = $consultaPrecios
            ->orderBy('nombre_prenda', 'ASC')
            ->get();

        return view('menu.afiliados.catalogoPrecios', compact('precios', 'estadoFiltro'));
    }

    // Almacenar un nuevo precio en el catálogo
    public function store(Request $request)
    {
        $request->validate([
            'nombre_prenda' => ['required', 'string', 'max:100'],
            'precio'        => ['required', 'numeric', 'min:0'],
        ], [
            'nombre_prenda.required' => 'El nombre de la prenda o servicio es obligatorio.',
            'precio.required'        => 'El precio es obligatorio.',
            'precio.numeric'         => 'El precio debe ser un valor numérico válido.',
            'precio.min'             => 'El precio no puede ser negativo.',
        ]);

        try {
            $usuario = Auth::user();

            CatalogoPrecio::create([
                'id_usuario'    => $usuario->id_usuario,
                'nombre_prenda' => $request->nombre_prenda,
                'precio'        => $request->precio,
                'estado'        => true,
            ]);

            Bitacora::registrar(
                Bitacora::CREADO,
                'Catálogo de Precios',
                $usuario->id_usuario,
                "El usuario agregó la prenda/servicio '{$request->nombre_prenda}' con precio {$request->precio}."
            );

            return back()->with('success', '¡Precio registrado exitosamente en tu catálogo!');

        } catch (\Throwable $e) {
            return back()->with('error', 'Error al registrar el precio: ' . $e->getMessage())->withInput();
        }
    }

    // Crear una nueva versión sin modificar los precios utilizados por encomiendas anteriores.
    public function update(Request $request, int $id)
    {
        $datosValidados = $request->validate([
            'nombre_prenda' => ['required', 'string', 'max:100'],
            'precio'        => ['required', 'numeric', 'min:0'],
        ], [
            'nombre_prenda.required' => 'El nombre de la prenda o servicio es obligatorio.',
            'precio.required'        => 'El precio es obligatorio.',
            'precio.numeric'         => 'El precio debe ser un valor numérico válido.',
            'precio.min'             => 'El precio no puede ser negativo.',
        ]);

        $usuario = Auth::user();

        try {
            $nuevaVersionCreada = DB::transaction(function () use ($usuario, $id, $datosValidados) {
                // Solo se puede editar la versión activa que pertenece al afiliado autenticado.
                $precioActual = CatalogoPrecio::where('id_usuario', $usuario->id_usuario)
                    ->where('estado', true)
                    ->lockForUpdate()
                    ->findOrFail($id);

                $precioAnteriorFormateado = number_format((float) $precioActual->precio, 2, '.', '');
                $precioNuevoFormateado = number_format((float) $datosValidados['precio'], 2, '.', '');

                // Evitar crear una versión nueva cuando no se modificó ningún dato.
                if (
                    $precioActual->nombre_prenda === $datosValidados['nombre_prenda']
                    && $precioAnteriorFormateado === $precioNuevoFormateado
                ) {
                    return false;
                }

                $idVersionAnterior = $precioActual->id_precio;
                $nombreAnterior = $precioActual->nombre_prenda;
                $precioAnterior = $precioActual->precio;

                // Conservar intactos el nombre y precio de la versión anterior.
                $precioActual->update(['estado' => false]);

                // Crear una nueva fila con un ID diferente para las nuevas encomiendas.
                $nuevaVersion = CatalogoPrecio::create([
                    'id_usuario'    => $usuario->id_usuario,
                    'nombre_prenda' => $datosValidados['nombre_prenda'],
                    'precio'        => $datosValidados['precio'],
                    'estado'        => true,
                ]);

                $descripcion = "Se conservó la versión #{$idVersionAnterior} de '{$nombreAnterior}' con precio $" .
                    number_format((float) $precioAnterior, 2) .
                    " y se creó la versión #{$nuevaVersion->id_precio} con precio $" .
                    number_format((float) $nuevaVersion->precio, 2) . ".";

                Bitacora::registrar(
                    Bitacora::ACTUALIZADO,
                    'Catálogo de Precios',
                    $nuevaVersion->id_precio,
                    $descripcion
                );

                return true;
            });

            if (!$nuevaVersionCreada) {
                return back()->with('info', 'No se detectaron cambios en el nombre o precio de esta tarifa.');
            }

            return back()->with('success', 'Catálogo actualizado. La versión anterior se conservó para mantener los precios de las encomiendas registradas.');

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            abort(404);
        } catch (\Throwable $e) {
            return back()
                ->with('error', 'No fue posible actualizar la tarifa. Inténtalo nuevamente.')
                ->withInput();
        }
    }

}
