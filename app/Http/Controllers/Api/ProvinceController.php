<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Province;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProvinceController extends Controller
{
    public function index(Request $request)
    {
        $query = Province::with('region');

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($regionId = $request->input('region_id')) {
            $query->where('region_id', $regionId);
        }

        return response()->json([
            'data' => $query->orderBy('name')->get()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'region_id' => ['required', 'integer', Rule::exists((new Region)->getTable(), 'id')],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $province = Province::create($validated);

        return response()->json([
            'message' => 'Provincia creada correctamente.',
            'data' => $province->load('region')
        ], 201);
    }

    public function show(Province $province)
    {
        return response()->json([
            'data' => $province->load(['region', 'municipalities'])
        ]);
    }

    public function update(Request $request, Province $province)
    {
        $validated = $request->validate([
            'region_id' => ['required', 'integer', Rule::exists((new Region)->getTable(), 'id')],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $province->update($validated);

        return response()->json([
            'message' => 'Provincia actualizada correctamente.',
            'data' => $province->load('region')
        ]);
    }

    public function destroy(Province $province)
    {
        if ($province->municipalities()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: la provincia tiene municipios asociados.'
            ], 409);
        }

        $province->delete();

        return response()->json([
            'message' => 'Provincia eliminada correctamente.'
        ]);
    }
}
