<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ClientModel as Client;

class ClientsController extends Controller
{
    /**
     * GET /api/clientes
     * Filtros:
     *  - q: búsqueda por nombre, apellidos, teléfono o correo
     *  - estatus: 0|1
     *  - per_page: número o "all"
     */
    public function index(Request $request)
    {
        $q       = (string) $request->query('q', '');
        $estatus = $request->has('estatus') ? (bool) $request->query('estatus') : null;
        $perPage = $request->query('per_page', 15);

        $query = Client::query();

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('nombre', 'like', "%{$q}%")
                  ->orWhere('apellido_paterno', 'like', "%{$q}%")
                  ->orWhere('apellido_materno', 'like', "%{$q}%")
                  ->orWhere('telefono', 'like', "%{$q}%")
                  ->orWhere('correo', 'like', "%{$q}%");
            });
        }

        if (!is_null($estatus)) {
            $query->where('estatus', $estatus);
        }

        $query->orderByDesc('id_cliente');

        if ($perPage === 'all') {
            return response()->json([
                'success' => true,
                'data'    => $query->get(),
            ]);
        }

        $perPage = (int) $perPage ?: 15;
        $paginated = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $paginated->items(),
            'meta'    => [
                'current_page' => $paginated->currentPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
                'last_page'    => $paginated->lastPage(),
            ],
        ]);
    }

    /**
     * POST /api/clientes
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre'            => 'required|string|max:255',
            'apellido_paterno'  => 'required|string|max:255',
            'apellido_materno'  => 'nullable|string|max:255',
            'correo'            => 'required|email|max:255',
            'telefono'          => 'nullable|string|max:20',
            'estatus'           => 'nullable|boolean',
        ]);

        // Valor por defecto
        $data['estatus'] = array_key_exists('estatus', $data) ? (bool)$data['estatus'] : true;

        $client = Client::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Cliente creado correctamente',
            'data'    => $client,
        ], 201);
    }

    /**
     * GET /api/clientes/{id}
     */
    public function show($id)
    {
        $client = Client::findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $client,
        ]);
    }

    /**
     * PUT/PATCH /api/clientes/{id}
     */
    public function update(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        $data = $request->validate([
            'nombre'            => 'sometimes|required|string|max:255',
            'apellido_paterno'  => 'sometimes|required|string|max:255',
            'apellido_materno'  => 'sometimes|nullable|string|max:255',
            'correo'            => 'sometimes|required|email',
            'telefono'          => 'sometimes|nullable|string|max:20',
            'estatus'           => 'sometimes|boolean',
        ]);

        $client->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Cliente actualizado correctamente',
            'data'    => $client->refresh(),
        ]);
    }

    /**
     * DELETE /api/clientes/{id}
     */
    public function destroy($id)
    {
        $client = Client::findOrFail($id);
        $client->delete();

        return response()->json([
            'success' => true,
            'message' => 'Cliente eliminado correctamente',
        ]);
    }
}
