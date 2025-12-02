<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['poa.strategicObjective']);

        if ($request->filled('poa_id')) {
            $query->where('poa_id', $request->poa_id);
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'poa_id' => 'required|exists:poas,id',
            'name' => 'required|string',
            'unit' => 'required|string',
            'target_value' => 'required|numeric',
            'budget_allocated' => 'required|numeric',
        ]);

        $product = Product::create($validated);

        return response()->json($product->load('poa'), 201);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'poa_id' => 'sometimes|exists:poas,id',
            'name' => 'sometimes|string',
            'unit' => 'sometimes|string',
            'target_value' => 'sometimes|numeric',
            'budget_allocated' => 'sometimes|numeric',
        ]);

        $product->update($validated);

        return response()->json($product->load('poa'));
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json(['message' => 'Producto eliminado']);
    }
}
