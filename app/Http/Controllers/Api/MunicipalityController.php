<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Municipality;
use App\Models\Province;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MunicipalityController extends Controller
{
    public function index(Request $request)
    {
        $query = Municipality::with('province.region');

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($provinceId = $request->input('province_id')) {
            $query->where('province_id', $provinceId);
        }

        return response()->json([
            'data' => $query->orderBy('name')->get()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'province_id' => ['required', 'integer', Rule::exists((new Province)->getTable(), 'id')],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $municipality = Municipality::create($validated);

        return response()->json([
            'message' => 'Municipio creado correctamente.',
            'data' => $municipality->load('province.region')
        ], 201);
    }

    public function show(Municipality $municipality)
    {
        return response()->json([
            'data' => $municipality->load('province.region')
        ]);
    }

    public function update(Request $request, Municipality $municipality)
    {
        $validated = $request->validate([
            'province_id' => ['required', 'integer', Rule::exists((new Province)->getTable(), 'id')],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $municipality->update($validated);

        return response()->json([
            'message' => 'Municipio actualizado correctamente.',
            'data' => $municipality->load('province.region')
        ]);
    }

    public function destroy(Municipality $municipality)
    {
        if ($municipality->products()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el municipio tiene productos asociados.'
            ], 409);
        }

        $municipality->delete();

        return response()->json([
            'message' => 'Municipio eliminado correctamente.'
        ]);
    }
}
