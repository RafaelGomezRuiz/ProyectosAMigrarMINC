<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Indicator;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IndicatorController extends Controller
{
    public function index(Request $request)
    {
        $query = Indicator::query()->with('product');

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->get('product_id'));
        }

        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists((new Product)->getTable(), 'id'),
            ],
            'name' => ['required', 'string', 'max:255'],
            'verification_method' => ['required', 'string', 'max:255'],
        ]);

        $indicator = Indicator::create($validated);

        return response()->json($indicator->load('product'), 201);
    }

    public function show(Indicator $indicator)
    {
        $indicator->load('product');

        return response()->json($indicator);
    }

    public function update(Request $request, Indicator $indicator)
    {
        $validated = $request->validate([
            'product_id' => [
                'sometimes',
                'integer',
                Rule::exists((new Product)->getTable(), 'id'),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'verification_method' => ['sometimes', 'required', 'string', 'max:255'],
        ]);

        $indicator->update($validated);

        return response()->json($indicator->load('product'));
    }

    public function destroy(Indicator $indicator)
    {
        $indicator->delete();

        return response()->json(null, 204);
    }
}
