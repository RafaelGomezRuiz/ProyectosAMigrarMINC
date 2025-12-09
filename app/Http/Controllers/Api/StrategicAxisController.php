<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StrategicAxis;
use Illuminate\Http\Request;

class StrategicAxisController extends Controller
{
    /**
     * GET /api/admin/strategic-axes
     *
     * Devuelve los ejes estratégicos con sus objetivos
     * y productos (y el POA de cada producto).
     */
    public function index(Request $request)
    {
        $axes = StrategicAxis::with([
            'objectives.products.poa',      // Objetivos -> Productos -> POA
        ])->orderBy('name')->get();

        return response()->json($axes);
    }

    /**
     * POST /api/admin/strategic-axes
     *
     * Crea un nuevo eje estratégico.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $axis = StrategicAxis::create($validated);

        return response()->json($axis, 201);
    }

    /**
     * GET /api/admin/strategic-axes/{strategicAxis}
     *
     * Muestra un eje con sus objetivos y productos asociados.
     */
    public function show(StrategicAxis $strategicAxis)
    {
        $strategicAxis->load([
            'objectives.products.poa',
        ]);

        return response()->json($strategicAxis);
    }

    /**
     * PUT/PATCH /api/admin/strategic-axes/{strategicAxis}
     *
     * Actualiza un eje estratégico.
     */
    public function update(Request $request, StrategicAxis $strategicAxis)
    {
        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $strategicAxis->update($validated);

        return response()->json($strategicAxis);
    }

    /**
     * DELETE /api/admin/strategic-axes/{strategicAxis}
     *
     * Evita borrar si tiene objetivos o productos asociados.
     */
    public function destroy(StrategicAxis $strategicAxis)
    {
        // Si tiene objetivos asociados, no permitir eliminar
        if ($strategicAxis->objectives()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el eje tiene objetivos estratégicos asociados.'
            ], 409);
        }

        $strategicAxis->delete();

        return response()->json(null, 204);
    }
}
