<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\VentaModel as Venta;
use App\Models\ClientModel;
use Carbon\Carbon;

class VentasController extends Controller
{
    /**
     * GET /api/ventas
     * Filtros:
     *  - q: busca por cliente (nombre/apellidos, o id exacto si q es numérico)
     *  - estatus: pagado|vendido|pendiente
     *  - date_from / date_to: YYYY-MM-DD o YYYY-MM-DD HH:mm:ss (incluyentes)
     *  - per_page: número o 'all'
     */
    public function index(Request $request)
    {
        $q        = (string) $request->query('q', '');
        $estatus  = $request->query('estatus'); // pagado|vendido|pendiente
        $perPage  = $request->query('per_page', 10);

        $request->validate([
            'estatus'   => ['nullable', Rule::in(['pagado','vendido','pendiente'])],
            'date_from' => ['nullable', 'date'],
            'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page'  => ['nullable'],
        ]);

        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->query('date_from'))->startOfDay()
            : null;

        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->query('date_to'))->endOfDay()
            : null;

        $query = Venta::with('cliente');

        if ($q !== '') {
            $pkClient = (new ClientModel)->getKeyName();
            $query->whereHas('cliente', function ($c) use ($q, $pkClient) {
                $c->where('nombre', 'like', "%{$q}%")
                  ->orWhere('apellido_paterno', 'like', "%{$q}%")
                  ->orWhere('apellido_materno', 'like', "%{$q}%");

                if (is_numeric($q)) {
                    $c->orWhere($pkClient, (int) $q);
                }
            });
        }

        if (!empty($estatus)) {
            $query->where('estatus', $estatus);
        }

        if ($dateFrom && $dateTo) {
            $query->whereBetween('created_at', [$dateFrom, $dateTo]);
        } elseif ($dateFrom) {
            $query->where('created_at', '>=', $dateFrom);
        } elseif ($dateTo) {
            $query->where('created_at', '<=', $dateTo);
        }

        $pkVenta = (new Venta)->getKeyName();
        $query->orderByDesc($pkVenta);

        if ($perPage === 'all') {
            return response()->json([
                'success' => true,
                'data'    => $query->get(),
            ]);
        }

        $perPage = (int) $perPage ?: 10;
        $ventas = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data'    => $ventas->items(),
            'meta'    => [
                'current_page' => $ventas->currentPage(),
                'last_page'    => $ventas->lastPage(),
                'per_page'     => $ventas->perPage(),
                'total'        => $ventas->total(),
            ],
        ]);
    }

    /** POST /api/ventas */
    public function store(Request $request)
    {
        $pkClient = (new ClientModel)->getKeyName();

        $data = $request->validate([
            'monto'      => 'required|numeric|min:0',
            'fk_cliente' => ['required', Rule::exists('clientes', $pkClient)],
            'estatus'    => ['required', Rule::in(['pagado','vendido','pendiente'])],
        ]);

        $venta = Venta::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Venta creada correctamente',
            'data'    => $venta,
        ], 201);
    }

    /** GET /api/ventas/{id} */
    public function show($id)
    {
        $venta = Venta::with('cliente')->findOrFail($id);

        return response()->json(['success' => true, 'data' => $venta]);
    }

    /** PUT /api/ventas/{id} */
    public function update(Request $request, $id)
    {
        $venta = Venta::findOrFail($id);
        $pkClient = (new ClientModel)->getKeyName();

        $data = $request->validate([
            'monto'      => 'sometimes|required|numeric|min:0',
            'fk_cliente' => ['sometimes','required', Rule::exists('clientes', $pkClient)],
            'estatus'    => ['sometimes','required', Rule::in(['pagado','vendido','pendiente'])],
        ]);

        $venta->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Venta actualizada correctamente',
            'data'    => $venta->refresh(),
        ]);
    }

    /** DELETE /api/ventas/{id} */
    public function destroy($id)
    {
        $venta = Venta::findOrFail($id);
        $venta->delete();

        return response()->json([
            'success' => true,
            'message' => 'Venta eliminada correctamente',
        ]);
    }
}
