<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $query = Activity::with(['product']);

        // Filtro por producto
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        // Búsqueda
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where('name', 'LIKE', "%$s%");
        }

        return response()->json(
            $query->orderBy('id', 'desc')->get()
        );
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
            'responsible_unit' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $activity = Activity::create($validated);

        return response()->json($activity->load('product'), 201);
    }

    public function show(Activity $activity)
    {
        return response()->json(
            $activity->load(['product', 'progresses'])
        );
    }

    public function update(Request $request, Activity $activity)
    {
        $validated = $request->validate([
            'product_id' => [
                'sometimes',
                'integer',
                Rule::exists((new Product)->getTable(), 'id'),
            ],
            'name' => ['sometimes', 'string', 'max:255'],
            'responsible_unit' => ['sometimes', 'string', 'max:255'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
        ]);

        $activity->update($validated);

        return response()->json($activity->load('product'));
    }

    public function destroy(Activity $activity)
    {
        $activity->delete();
        return response()->json(null, 204);
    }
}
