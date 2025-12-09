<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\POA;
use App\Models\StrategicObjective;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * LISTAR PRODUCTOS (PAGINACIÓN + BÚSQUEDA + FILTROS)
     *
     * Parámetros opcionales:
     *  - search: por nombre
     *  - poa_id
     *  - strategic_objective_id
     *  - department_id
     *  - year (del POA)
     *  - per_page, page
     */
    public function index(Request $request)
    {
        $query = Product::with([
            'poa',
            'strategicObjective',
            'department',
        ]);

        // Buscar por nombre
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('name', 'like', '%' . $search . '%');
        }

        // Filtrar por POA
        if ($request->filled('poa_id')) {
            $query->where('poa_id', $request->poa_id);
        }

        // Filtrar por Objetivo Estratégico
        if ($request->filled('strategic_objective_id')) {
            $query->where('strategic_objective_id', $request->strategic_objective_id);
        }

        // Filtrar por Departamento (unidad ejecutora)
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Filtrar por año del POA
        if ($request->filled('year')) {
            $year = (int) $request->year;
            $query->whereHas('poa', function ($q) use ($year) {
                $q->where('year', $year);
            });
        }

        // Paginación (para DataTable lazy)
        $perPage = (int) $request->input('per_page', 10);
        $page    = (int) $request->input('page', 1);

        return response()->json(
            $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page)
        );
    }

    /**
     * CREAR PRODUCTO
     *
     * Un producto está vinculado a:
     *  - POA
     *  - Objetivo Estratégico
     *  - Departamento (unidad ejecutora, misional/transversal)
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'poa_id' => [
                'required',
                'integer',
                Rule::exists((new POA)->getTable(), 'id')
            ],
            'strategic_objective_id' => [
                'required',
                'integer',
                Rule::exists((new StrategicObjective)->getTable(), 'id')
            ],
            'department_id' => [
                'required',
                'integer',
                Rule::exists((new Department)->getTable(), 'id')
            ],
            'name'             => 'required|string|max:255',
            'unit'             => 'required|string|max:100',
            'target_value'     => 'required|numeric',
            'budget_allocated' => 'required|numeric|min:0',
        ]);

        $product = Product::create($validated);

        return response()->json(
            $product->load(['poa', 'strategicObjective', 'department']),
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
                'poa',
                'strategicObjective',
                'department',
                'activities',
                'indicators',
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
            'strategic_objective_id' => [
                'sometimes',
                'integer',
                Rule::exists((new StrategicObjective)->getTable(), 'id')
            ],
            'department_id' => [
                'sometimes',
                'integer',
                Rule::exists((new Department)->getTable(), 'id')
            ],
            'name'             => 'sometimes|string|max:255',
            'unit'             => 'sometimes|string|max:100',
            'target_value'     => 'sometimes|numeric',
            'budget_allocated' => 'sometimes|numeric|min:0',
        ]);

        $product->update($validated);

        return response()->json(
            $product->load(['poa', 'strategicObjective', 'department'])
        );
    }

    /**
     * ELIMINAR PRODUCTO
     */
    public function destroy(Product $product)
    {
        // Evitar eliminar si tiene actividades / indicadores asociados
        if ($product->activities()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el producto tiene actividades asociadas.'
            ], 409);
        }

        if ($product->indicators()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el producto tiene indicadores asociados.'
            ], 409);
        }

        $product->delete();

        return response()->json(['message' => 'Producto eliminado'], 200);
    }

    /**
     * LISTAR PRODUCTOS DE UN POA
     *
     * GET /api/admin/poas/{poa}/products
     */
    public function byPoa(POA $poa)
    {
        return response()->json(
            $poa->products()
                ->with([
                    'poa',
                    'strategicObjective',
                    'department',
                    'activities',
                    'indicators',
                ])
                ->orderBy('name')
                ->get()
        );
    }
}
