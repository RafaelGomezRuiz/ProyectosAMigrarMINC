<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegionController extends Controller
{
    public function index(Request $request)
    {
        $query = Region::query();

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        return response()->json([
            'data' => $query->orderBy('name')->get()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('regions', 'name')],
        ]);

        $region = Region::create($validated);

        return response()->json([
            'message' => 'Región creada correctamente.',
            'data' => $region
        ], 201);
    }

    public function show(Region $region)
    {
        return response()->json([
            'data' => $region->load('provinces')
        ]);
    }

    public function update(Request $request, Region $region)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('regions', 'name')->ignore($region->id)],
        ]);

        $region->update($validated);

        return response()->json([
            'message' => 'Región actualizada correctamente.',
            'data' => $region
        ]);
    }

    public function destroy(Region $region)
    {
        if ($region->provinces()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: la región tiene provincias asociadas.'
            ], 409);
        }

        $region->delete();

        return response()->json([
            'message' => 'Región eliminada correctamente.'
        ]);
    }
}
