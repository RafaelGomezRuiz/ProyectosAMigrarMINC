<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\POA;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * LISTAR PRODUCTOS (PAGINACIÓN + BUSQUEDA + RELACIONES PARA VUE)
     */
    public function index(Request $request)
    {
        $query = Product::with(['poa.strategicObjective']);

        // Buscar por nombre
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Filtrar por POA
        if ($request->filled('poa_id')) {
            $query->where('poa_id', $request->poa_id);
        }

        // Paginación (obligatoria para tu DataTable lazy)
        $perPage = (int) $request->input('per_page', 10);
        $page = (int) $request->input('page', 1);

        return response()->json(
            $query->paginate($perPage, ['*'], 'page', $page)
        );
    }

    /**
     * CREAR PRODUCTO
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'poa_id' => [
                'required',
                'integer',
                Rule::exists((new POA)->getTable(), 'id')
            ],
            'name' => 'required|string|max:255',
            'unit' => 'required|string|max:100',
            'target_value' => 'required|numeric',
            'budget_allocated' => 'required|numeric|min:0',
        ]);

        $product = Product::create($validated);

        return response()->json(
            $product->load(['poa.strategicObjective']),
            201
        );
    }

    /**
     * MOSTRAR PRODUCTO ESPECÍFICO
     */
    public function show(Product $product)
    {
        return response()->json(
            $product->load([
                'poa.strategicObjective',
                'activities',
                'indicators'
            ])
        );
    }

    /**
     * ACTUALIZAR PRODUCTO
     */
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'poa_id' => [
                'sometimes',
                'integer',
                Rule::exists((new POA)->getTable(), 'id')
            ],
            'name' => 'sometimes|string|max:255',
            'unit' => 'sometimes|string|max:100',
            'target_value' => 'sometimes|numeric',
            'budget_allocated' => 'sometimes|numeric|min:0',
        ]);

        $product->update($validated);

        return response()->json(
            $product->load(['poa.strategicObjective'])
        );
    }

    /**
     * ELIMINAR PRODUCTO
     */
    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json(['message' => 'Producto eliminado'], 200);
    }

    /**
     * LISTAR PRODUCTOS DE UN POA
     */
    public function byPoa(POA $poa)
    {
        return response()->json(
            $poa->products()
                ->with([
                    'poa.strategicObjective',
                    'activities',
                    'indicators'
                ])
                ->get()
        );
    }
}
