<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\POA;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class POAController extends Controller
{
    /**
     * LISTAR POAS
     *
     * Parámetros opcionales:
     *  - year
     *  - status
     *  - responsible_user_id
     *  - search (por año)
     *  - per_page (para paginación)
     */
    public function index(Request $request)
    {
        $query = POA::with(['responsibleUser']);

        // Filtro por año exacto
        if ($request->filled('year')) {
            $query->where('year', $request->year);
        }

        // Filtro por responsable
        if ($request->filled('responsible_user_id')) {
            $query->where('responsible_user_id', $request->responsible_user_id);
        }

        // Filtro por estatus
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Búsqueda simple por año (lo que usas en el front)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('year', 'like', "%{$search}%");
        }

        $query->orderBy('year', 'desc');

        // Si viene per_page, usamos paginación (compatible con parsePayload del front)
        if ($request->filled('per_page')) {
            $perPage = (int) $request->input('per_page', 10);
            $poas = $query->paginate($perPage);
        } else {
            $poas = $query->get();
        }

        return response()->json($poas);
    }

    /**
     * CREAR POA
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'responsible_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
            ],
            'status' => [
                'required',
                'string',
                'max:50',
                Rule::in(['activo', 'inactivo', 'en_proceso', 'finalizado']),
            ],
        ]);

        $poa = POA::create($validated);

        return response()->json(
            $poa->load(['responsibleUser']),
            201
        );
    }

    /**
     * MOSTRAR UN POA
     */
    public function show(POA $poa)
    {
        return response()->json(
            $poa->load([
                'responsibleUser',
                'products',                    // productos del POA
                'products.strategicObjective', // objetivo de cada producto
                'products.department',         // unidad ejecutora de cada producto
            ])
        );
    }

    /**
     * ACTUALIZAR POA
     */
    public function update(Request $request, POA $poa)
    {
        $validated = $request->validate([
            'year' => ['sometimes', 'integer', 'min:2000', 'max:2100'],
            'responsible_user_id' => [
                'sometimes',
                'integer',
                Rule::exists('users', 'id'),
            ],
            'status' => [
                'sometimes',
                'string',
                'max:50',
                Rule::in(['activo', 'inactivo', 'en_proceso', 'finalizado']),
            ],
        ]);

        $poa->update($validated);

        return response()->json(
            $poa->load(['responsibleUser'])
        );
    }

    /**
     * ELIMINAR POA
     */
    public function destroy(POA $poa)
    {
        // Opcional: evitar borrar POA con productos asociados
        if ($poa->products()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar: el POA tiene productos asociados.'
            ], 409);
        }

        $poa->delete();

        return response()->json(null, 204);
    }
}
