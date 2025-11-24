<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\POA;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::query()->with(['poa']);

        if ($request->filled('poa_id')) {
            $query->where('poa_id', $request->get('poa_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'poa_id' => [
                'required',
                'integer',
                Rule::exists((new POA)->getTable(), 'id'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'target_value' => ['required', 'numeric'],
            'budget_allocated' => ['required', 'numeric', 'min:0'],
        ]);

        $product = Product::create($validated);

        return response()->json($product->load('poa'), 201);
    }

    public function show(Product $product)
    {
        $product->load(['poa', 'activities', 'indicators']);

        return response()->json($product);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'poa_id' => [
                'sometimes',
                'integer',
                Rule::exists((new POA)->getTable(), 'id'),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'unit' => ['sometimes', 'required', 'string', 'max:50'],
            'target_value' => ['sometimes', 'required', 'numeric'],
            'budget_allocated' => ['sometimes', 'required', 'numeric', 'min:0'],
        ]);

        $product->update($validated);

        return response()->json($product->load('poa'));
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json(null, 204);
    }

    /**
     * Opcional: listar productos por POA explícitamente
     */
    public function byPoa(POA $poa)
    {
        return response()->json(
            $poa->products()->with('activities', 'indicators')->get()
        );
    }
}
